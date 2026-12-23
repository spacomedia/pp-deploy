<?php

namespace App\Services;

use App\Models\Article;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thrown when a TTS provider reports that its free allowance / quota is
 * used up (HTTP 429, or a quota error body). It lives in this file on
 * purpose: the provider rotation ships as ONE file, and this exception is
 * only ever thrown and caught inside AudioTtsService.
 */
class TtsQuotaException extends \Exception
{
}

/**
 * Article narration (the Listen button).
 *
 * MULTI-PROVIDER ROTATION (prepared 2026-11-19, owner's plan): narration
 * is drawn from several providers' free allowances in the order google ->
 * azure -> polly, with openai kept as a final fallback when its key is
 * set. Google goes first to burn the remaining Google Cloud trial credit;
 * Azure's free tier (F0) is next; Polly joins once its AWS account exists.
 * A provider that reports its monthly free allowance used up is recorded
 * in a small state file (storage/app/tts-provider-state.json) and skipped
 * until the 1st of next month. Cached MP3s are stored per provider
 * (article_<id>_<voice>_<provider>.mp3); pre-rotation files keep the
 * legacy name (article_<id>_<voice>.mp3) and are still served.
 */
class AudioTtsService
{
    /**
     * Provider rotation order: burn Google's remaining trial credit first,
     * then Azure's free tier, then Polly.
     */
    protected const PROVIDER_ORDER = ['google', 'azure', 'polly'];

    /**
     * Per-provider voice names for the site's male/female reader voices.
     * Google names are the CURRENT live ones, unchanged. Azure uses the
     * closest standard en-US neural pair (Guy = male, Jenny = female).
     * Polly names are the standard en-US neural pair, ready for when the
     * Polly synthesis is implemented.
     */
    protected const VOICE_MAP = [
        'google' => ['male' => 'en-US-Neural2-D', 'female' => 'en-US-Neural2-F'],
        'azure'  => ['male' => 'en-US-GuyNeural', 'female' => 'en-US-JennyNeural'],
        'polly'  => ['male' => 'Matthew', 'female' => 'Joanna'],
        'openai' => ['male' => 'onyx', 'female' => 'nova'],
    ];

    /**
     * Get the storage path for an article's cached MP3 audio file.
     * With no provider given this is the legacy (pre-rotation) path.
     */
    public static function getAudioStoragePath(int $articleId, string $voice = 'male', ?string $provider = null): string
    {
        $dir = public_path('storage/audio/articles');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if ($provider !== null && $provider !== '') {
            return $dir . "/article_{$articleId}_{$voice}_{$provider}.mp3";
        }
        return $dir . "/article_{$articleId}_{$voice}.mp3";
    }

    /**
     * Get the public URL for an article's cached MP3.
     * With no provider given this is the legacy (pre-rotation) URL.
     */
    public static function getAudioPublicUrl(int $articleId, string $voice = 'male', ?string $provider = null): string
    {
        if ($provider !== null && $provider !== '') {
            return "/storage/audio/articles/article_{$articleId}_{$voice}_{$provider}.mp3";
        }
        return "/storage/audio/articles/article_{$articleId}_{$voice}.mp3";
    }

    /**
     * Check if a valid cached audio file exists for an article.
     * With no provider given, any cached file counts (legacy or any
     * provider's); with a provider, only that provider's file counts.
     */
    public static function hasCachedAudio(int $articleId, string $voice = 'male', ?string $provider = null): bool
    {
        if ($provider !== null) {
            $path = self::getAudioStoragePath($articleId, $voice, $provider);
            return file_exists($path) && filesize($path) > 1000;
        }
        return self::findCachedAudioProvider($articleId, $voice) !== null;
    }

    /**
     * Find which cached MP3 exists for an article + voice. Returns '' for
     * a legacy (pre-rotation) file, the provider name for a
     * provider-suffixed file, or null when no valid cached file exists.
     * The legacy name is checked first so narrations made before the
     * rotation keep being served exactly as before.
     */
    protected static function findCachedAudioProvider(int $articleId, string $voice): ?string
    {
        $legacy = self::getAudioStoragePath($articleId, $voice);
        if (file_exists($legacy) && filesize($legacy) > 1000) {
            return '';
        }
        $providers = array_merge(self::PROVIDER_ORDER, ['openai']);
        foreach ($providers as $provider) {
            $path = self::getAudioStoragePath($articleId, $voice, $provider);
            if (file_exists($path) && filesize($path) > 1000) {
                return $provider;
            }
        }
        return null;
    }

    /**
     * Delete cached audio for an article (e.g. when content is edited).
     * Removes the legacy files and every provider-suffixed variant.
     */
    public static function clearCachedAudio(int $articleId): void
    {
        $dir = public_path('storage/audio/articles');
        if (!is_dir($dir)) return;

        $providers = array_merge(self::PROVIDER_ORDER, ['openai']);
        foreach (['male', 'female', 'auto'] as $voice) {
            $path = "{$dir}/article_{$articleId}_{$voice}.mp3";
            if (file_exists($path)) {
                @unlink($path);
            }
            if (file_exists($path . '.hash')) {
                @unlink($path . '.hash');
            }
            foreach ($providers as $provider) {
                $providerPath = "{$dir}/article_{$articleId}_{$voice}_{$provider}.mp3";
                if (file_exists($providerPath)) {
                    @unlink($providerPath);
                }
                if (file_exists($providerPath . '.hash')) {
                    @unlink($providerPath . '.hash');
                }
            }
        }
    }

    /**
     * Clean and prepare text for speech synthesis.
     */
    public static function prepareTextForTts(Article $article): string
    {
        $title = trim($article->title ?? '');
        $excerpt = trim($article->excerpt ?? '');
        $content = $article->content_html ?? '';

        // Remove non-readable blocks ENTIRELY before stripping tags.
        // strip_tags() alone keeps the TEXT inside <style>/<script> blocks,
        // which made the narrator read raw CSS (e.g. the mobile readability
        // wrap) aloud at the start of wrapped articles.
        $content = preg_replace('#<(style|script|iframe|noscript|svg)[^>]*>.*?</\\1>#is', ' ', $content);
        // Drop the Listen pill's own container if it was ever embedded in a body.
        $content = preg_replace('#<[^>]+id=["\']pp-listen-btn["\'][^>]*>.*?</div>#is', ' ', $content);
        // Drop the "First posted on Instagram" attribution block ENTIRELY
        // (owner's rule, 2026-11-18: the narrator must never read it). It sits
        // in its own <p> at the top of IG-sourced bodies: an icon <img> plus
        // the link text. The tempered pattern cannot cross a </p>, so only
        // the paragraph carrying the line is removed.
        $content = preg_replace('#<p[^>]*>(?:(?!</p>).)*First posted on Instagram(?:(?!</p>).)*</p>#is', ' ', $content);
        // Drop the photo/video SLIDES carousel ENTIRELY (owner's rule,
        // 2026-11-29: the narrator must never read slide captions — the
        // figcaption text under carousel photos/videos is page furniture,
        // not the story). The pp-slides block holds only <figure> children
        // (no nested <div>), so the match ends at its own closing tag.
        $content = preg_replace('#<div[^>]*class=["\'][^"\']*pp-slides[^"\']*["\'][^>]*>.*?</div>#is', ' ', $content);

        // Strip remaining HTML tags
        $cleanContent = strip_tags($content);

        // Normalize whitespaces and remove URLs
        $cleanContent = preg_replace('/https?:\/\/\S+/i', '', $cleanContent);
        $cleanContent = html_entity_decode($cleanContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleanContent = preg_replace('/\s+/', ' ', $cleanContent);
        $cleanContent = trim($cleanContent);

        // Backstop: if the attribution line survived in any other form,
        // remove the phrase itself so it is never spoken.
        $cleanContent = preg_replace('/First posted on Instagram\.?/i', ' ', $cleanContent);
        $cleanContent = preg_replace('/\s+/', ' ', $cleanContent);
        $cleanContent = trim($cleanContent);

        // Cut the advert tail (owner's rule, 2026-11-18: the narrator reads
        // the story and stops — never the adverts placed after the news).
        // The promo block appended under stories starts with the Member News
        // promo heading and runs to the end of the body (Telegram promo
        // follows it). Everything from the earliest promo marker on is cut.
        $cutPos = null;
        foreach (['ProfiloPolitics Member News', 'Join ProfiloPolitics on Telegram', 'Join us on Telegram', 'share it and earn credit', 'Members choose the news they want', 'brings you the news that matters', 'for every update on this story'] as $promoMarker) {
            $promoPos = mb_strpos($cleanContent, $promoMarker);
            if ($promoPos !== false && ($cutPos === null || $promoPos < $cutPos)) {
                $cutPos = $promoPos;
            }
        }
        if ($cutPos !== null) {
            $cleanContent = trim(mb_substr($cleanContent, 0, $cutPos));
            // The promo heading is preceded by its emoji (e.g. the newspaper
            // emoji) — strip any trailing symbols so the narration ends on
            // the story's last word, not on a spoken emoji name.
            $cleanContent = preg_replace('/[^\p{L}\p{N}\.\!\?"\']+$/u', '', $cleanContent);
            $cleanContent = trim($cleanContent);
        }

        // Narration script = the HEADLINE, then the article body, stopping
        // where the post stops (owner's rule, 2026-11-29 — this replaces the
        // 2026-11-01 body-only rule: "the audio should only read from
        // headline and stop at where the post stop"). The headline is read
        // first, then the cleaned body above — never the excerpt/deck,
        // never slide captions, never footer items or adverts.
        $titleText = html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $titleText = preg_replace('/\s+/', ' ', trim($titleText));
        if ($titleText !== '') {
            if (!preg_match('/[.!?]$/', $titleText)) {
                $titleText .= '.';
            }
            return $titleText . ' ' . $cleanContent;
        }
        return $cleanContent;
    }

    /**
     * Split long text into manageable chunks without breaking sentences.
     */
    public static function chunkText(string $text, int $maxChunkLength = 4000): array
    {
        if (mb_strlen($text) <= $maxChunkLength) {
            return [$text];
        }

        $chunks = [];
        // Split on sentence boundaries (. ! ?)
        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $currentChunk = '';

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if (empty($sentence)) continue;

            if (mb_strlen($currentChunk . ' ' . $sentence) > $maxChunkLength) {
                if (!empty($currentChunk)) {
                    $chunks[] = trim($currentChunk);
                    $currentChunk = '';
                }

                // If a single sentence is exceptionally long, split it by comma or word
                if (mb_strlen($sentence) > $maxChunkLength) {
                    $words = explode(' ', $sentence);
                    $subChunk = '';
                    foreach ($words as $word) {
                        if (mb_strlen($subChunk . ' ' . $word) > $maxChunkLength) {
                            $chunks[] = trim($subChunk);
                            $subChunk = $word;
                        } else {
                            $subChunk .= (empty($subChunk) ? '' : ' ') . $word;
                        }
                    }
                    if (!empty($subChunk)) {
                        $currentChunk = $subChunk;
                    }
                } else {
                    $currentChunk = $sentence;
                }
            } else {
                $currentChunk .= (empty($currentChunk) ? '' : ' ') . $sentence;
            }
        }

        if (!empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
        }

        return $chunks;
    }

    /**
     * Synthesize and cache speech for an article.
     * Returns array with status, audio_url, and provider details.
     *
     * Providers are tried in rotation order (google -> azure -> polly,
     * openai last when configured). A provider whose free allowance is
     * used up falls through to the next provider for this request and is
     * skipped for the rest of the month.
     */
    public function getOrSynthesizeAudio(Article $article, ?string $requestedVoice = null): array
    {
        $settings = SiteSetting::getTypedSettings();
        $voice = $requestedVoice ?: ($settings['listen_voice'] ?? 'male');
        if (!in_array($voice, ['male', 'female'])) {
            $voice = 'male';
        }
        $rate = (float) ($settings['listen_rate'] ?? 1.0);

        // 1. Check if already cached (legacy name first, then per-provider)
        $cachedProvider = self::findCachedAudioProvider($article->id, $voice);
        if ($cachedProvider !== null) {
            // Edit rule (owner, 2026-11-22: "when there is edit the audio
            // has to remake"): a recording is only valid for the exact
            // words it was made from. Each recording carries a sidecar
            // .hash file holding the hash of the narration text at the
            // time it was made. If the article's current narration text
            // hashes differently, the words changed after the recording
            // was made — drop the recording and remake it below.
            $cachedPath = self::getAudioStoragePath($article->id, $voice, $cachedProvider === '' ? null : $cachedProvider);
            $hashPath = $cachedPath . '.hash';
            $currentHash = hash('sha256', self::prepareTextForTts($article));
            $storedHash = file_exists($hashPath) ? trim((string) file_get_contents($hashPath)) : null;
            if ($storedHash === null) {
                // First request since this rule landed: adopt the existing
                // recording as-is and record the text it now stands for,
                // so no saved narration is lost or remade by this change.
                @file_put_contents($hashPath, $currentHash);
            } elseif (!hash_equals($storedHash, $currentHash)) {
                self::clearCachedAudio($article->id);
                $cachedProvider = null;
            }
        }
        if ($cachedProvider !== null) {
            return [
                'status'    => 'cached',
                'audio_url' => self::getAudioPublicUrl($article->id, $voice, $cachedProvider === '' ? null : $cachedProvider),
                'voice'     => $voice,
                'cached'    => true,
            ];
        }

        // 1b. R2 cache (owner's storage move, 2026-12-23): a narration
        // uploaded to Cloudflare R2 keeps only its .hash sidecar on this
        // server. If a provider-suffixed sidecar exists with NO local MP3
        // beside it, and the sidecar still matches the article's current
        // narration text, and the object is really in R2, serve the R2
        // URL. A sidecar whose words no longer match is stale: drop it
        // and let the synthesis below remake the recording.
        $currentHash = hash('sha256', self::prepareTextForTts($article));
        foreach (array_merge(self::PROVIDER_ORDER, ['openai']) as $r2Provider) {
            $r2LocalPath = self::getAudioStoragePath($article->id, $voice, $r2Provider);
            $r2HashPath = $r2LocalPath . '.hash';
            if (file_exists($r2LocalPath) || !file_exists($r2HashPath)) {
                continue;
            }
            $r2StoredHash = trim((string) file_get_contents($r2HashPath));
            if (!hash_equals($r2StoredHash, $currentHash)) {
                @unlink($r2HashPath);
                continue;
            }
            $r2Key = 'audio/articles/' . basename($r2LocalPath);
            $r2Url = self::r2PublicUrl(basename($r2LocalPath));
            if ($r2Url !== null && self::r2Exists($r2Key)) {
                return [
                    'status'    => 'cached',
                    'audio_url' => $r2Url,
                    'provider'  => $r2Provider,
                    'voice'     => $voice,
                    'cached'    => true,
                ];
            }
        }

        // 2. Build the chain of configured, not-yet-exhausted providers
        $chain = $this->providerChain();

        // If no cloud provider is configured, return fallback instruction for browser player
        if (empty($chain)) {
            return [
                'status'           => 'fallback',
                'provider'         => 'browser',
                'voice'            => $voice,
                'rate'             => $rate,
                'text'             => self::prepareTextForTts($article),
                'message'          => 'No cloud TTS API key configured. Utilizing enhanced browser narrator.',
            ];
        }

        $text = self::prepareTextForTts($article);
        if (empty($text)) {
            return [
                'status'  => 'error',
                'message' => 'Article has no readable text content.',
            ];
        }

        // 3. Try each provider in order until one succeeds
        $lastError = null;
        foreach ($chain as $provider) {
            try {
                $audioBinary = $this->synthesizeWith($provider, $text, $voice, $rate);

                if (empty($audioBinary) || strlen($audioBinary) < 1000) {
                    throw new \Exception("Empty or invalid audio returned from provider: {$provider}");
                }

                // Save under the provider-suffixed name, so a narration made
                // by one provider is never served as another provider's.
                $destPath = self::getAudioStoragePath($article->id, $voice, $provider);
                file_put_contents($destPath, $audioBinary);
                // Record the exact narration text this recording was made
                // from, so a later edit to the article remakes it (see the
                // edit rule in step 1).
                @file_put_contents($destPath . '.hash', hash('sha256', $text));

                // Storage move (owner, 2026-12-23): new recordings live in
                // Cloudflare R2, not on this server's disk. Upload the
                // MP3 to R2; on success the local MP3 is removed
                // (its .hash sidecar stays, so step 1b can find and verify
                // the R2 copy) and the R2 URL is served. Any R2 failure
                // falls back to the local file and URL exactly as before,
                // so narration never breaks over storage.
                $r2Url = self::pushAudioToR2($destPath);
                if ($r2Url !== null) {
                    @unlink($destPath);
                    return [
                        'status'    => 'success',
                        'audio_url' => $r2Url,
                        'provider'  => $provider,
                        'voice'     => $voice,
                        'cached'    => false,
                    ];
                }

                return [
                    'status'    => 'success',
                    'audio_url' => self::getAudioPublicUrl($article->id, $voice, $provider),
                    'provider'  => $provider,
                    'voice'     => $voice,
                    'cached'    => false,
                ];
            } catch (TtsQuotaException $e) {
                // Free allowance used up: record it so later requests this
                // month skip straight past this provider, and fall through
                // to the next provider for this request.
                self::markProviderExhausted($provider, $e->getMessage());
                Log::warning("TTS provider {$provider} free allowance exhausted for article {$article->id}: " . $e->getMessage());
                $lastError = $e;
            } catch (\Throwable $e) {
                Log::error("TTS Synthesis error ({$provider}) for article {$article->id}: " . $e->getMessage());
                $lastError = $e;
            }
        }

        return [
            'status'   => 'fallback',
            'provider' => 'browser',
            'voice'    => $voice,
            'rate'     => $rate,
            'text'     => $text,
            'error'    => $lastError ? $lastError->getMessage() : 'All TTS providers failed.',
            'message'  => 'Cloud synthesis failed. Seamlessly switched to browser narrator.',
        ];
    }

    /**
     * Public R2 URL for a stored audio filename, built from the AWS_URL
     * env value (the bucket's public base). Null when R2 is not set up.
     */
    protected static function r2PublicUrl(string $filename): ?string
    {
        $base = rtrim((string) env('AWS_URL', ''), '/');
        if ($base === '') {
            return null;
        }
        return $base . '/audio/articles/' . $filename;
    }

    /**
     * Whether an object exists in Cloudflare R2. Any storage error
     * reads as "not there", so a storage problem can never break
     * narration — the caller just remakes the recording.
     */
    protected static function r2Exists(string $key): bool
    {
        try {
            return self::r2Request('HEAD', $key) === 200;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Upload a freshly made MP3 to Cloudflare R2 under audio/articles/.
     * Returns the public R2 URL on success, null on any failure (the
     * caller then keeps the local copy, exactly as before this move).
     */
    protected static function pushAudioToR2(string $localPath): ?string
    {
        try {
            $body = file_get_contents($localPath);
            if ($body === false) {
                return null;
            }
            $code = self::r2Request('PUT', 'audio/articles/' . basename($localPath), $body);
            if ($code !== 200) {
                Log::warning('R2 audio upload failed for ' . basename($localPath) . ': HTTP ' . $code);
                return null;
            }
            return self::r2PublicUrl(basename($localPath));
        } catch (\Throwable $e) {
            Log::warning('R2 audio upload failed for ' . basename($localPath) . ': ' . $e->getMessage());
            return null;
        }
    }

    /**
     * One signed request to the bucket's S3 endpoint (path style),
     * AWS Signature V4. This talks to R2 directly because the backend
     * has no flysystem-aws-s3-v3 package, so Laravel's s3 disk cannot
     * run here. Credentials come from the AWS_* env values (the
     * profilo-blog-audio-2 token: this bucket only). Returns the HTTP
     * status code.
     */
    protected static function r2Request(string $method, string $key, ?string $body = null): int
    {
        $access = (string) env('AWS_ACCESS_KEY_ID', '');
        $secret = (string) env('AWS_SECRET_ACCESS_KEY', '');
        $endpoint = rtrim((string) env('AWS_ENDPOINT', ''), '/');
        $bucket = trim((string) env('AWS_BUCKET', ''), '/');
        $region = (string) env('AWS_DEFAULT_REGION', 'auto');
        if ($access === '' || $secret === '' || $endpoint === '' || $bucket === '') {
            return 0;
        }
        $host = (string) parse_url($endpoint, PHP_URL_HOST);
        $uri = '/' . $bucket . '/' . $key;
        $payloadHash = hash('sha256', $body ?? '');
        $now = gmdate('Ymd\THis\Z');
        $day = gmdate('Ymd');
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonical = $method . "\n" . $uri . "\n\n"
            . 'host:' . $host . "\n"
            . 'x-amz-content-sha256:' . $payloadHash . "\n"
            . 'x-amz-date:' . $now . "\n\n"
            . $signedHeaders . "\n" . $payloadHash;
        $scope = $day . '/' . $region . '/s3/aws4_request';
        $toSign = "AWS4-HMAC-SHA256\n" . $now . "\n" . $scope . "\n" . hash('sha256', $canonical);
        $kDay = hash_hmac('sha256', $day, 'AWS4' . $secret, true);
        $kRegion = hash_hmac('sha256', $region, $kDay, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $toSign, $kSigning);
        $headers = [
            'Authorization: AWS4-HMAC-SHA256 Credential=' . $access . '/' . $scope . ', SignedHeaders=' . $signedHeaders . ', Signature=' . $signature,
            'x-amz-date: ' . $now,
            'x-amz-content-sha256: ' . $payloadHash,
        ];
        if ($method === 'PUT') {
            $headers[] = 'Content-Type: audio/mpeg';
        }
        $ch = curl_init($endpoint . $uri);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_TIMEOUT => 25,
        ]);
        if ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '');
        }
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $code;
    }

    /**
     * The ordered list of providers to try for a synthesis request.
     * A provider appears only when it is configured and not recorded as
     * quota-exhausted for the current month. An explicit tts_provider
     * Site Setting is tried first (as under the old single-provider
     * code), then the rotation order, with openai last.
     */
    protected function providerChain(): array
    {
        $chain = [];

        $forced = SiteSetting::get('tts_provider', env('TTS_PROVIDER', 'auto'));
        if (in_array($forced, ['google', 'azure', 'polly', 'openai'], true) && $this->providerConfigured($forced)) {
            $chain[] = $forced;
        }

        foreach (self::PROVIDER_ORDER as $provider) {
            if (!in_array($provider, $chain, true) && $this->providerConfigured($provider)) {
                $chain[] = $provider;
            }
        }

        if (!in_array('openai', $chain, true) && $this->providerConfigured('openai')) {
            $chain[] = 'openai';
        }

        return array_values(array_filter($chain, function ($provider) {
            return !self::providerExhausted($provider);
        }));
    }

    /**
     * Whether a provider has the configuration it needs. A provider with
     * no config is skipped silently.
     */
    protected function providerConfigured(string $provider): bool
    {
        switch ($provider) {
            case 'google':
                return $this->googleApiKey() !== '';
            case 'azure':
                return $this->azureKey() !== '' && $this->azureRegion() !== '';
            case 'polly':
                return $this->pollyConfigured();
            case 'openai':
                return $this->openAiApiKey() !== '';
        }
        return false;
    }

    /**
     * Dispatch one synthesis request to a provider.
     */
    protected function synthesizeWith(string $provider, string $text, string $voice, float $rate): string
    {
        switch ($provider) {
            case 'google':
                return $this->synthesizeGoogleCloud($text, $voice, $this->googleApiKey(), $rate);
            case 'azure':
                return $this->synthesizeAzure($text, $voice, $rate);
            case 'polly':
                return $this->synthesizePolly($text, $voice, $rate);
            case 'openai':
                return $this->synthesizeOpenAi($text, $voice, $this->openAiApiKey(), $rate);
        }
        throw new \Exception("Unknown TTS provider: {$provider}");
    }

    /**
     * Resolve the Google API key with the same rules the old service
     * used: the tts_api_key Site Setting / TTS_API_KEY env value first
     * (an "sk-" value in that slot is an OpenAI key, never a Google
     * key), then GOOGLE_TTS_API_KEY.
     */
    protected function googleApiKey(): string
    {
        $apiKey = SiteSetting::get('tts_api_key', env('TTS_API_KEY', ''));

        if (!empty($apiKey)) {
            if (str_starts_with($apiKey, 'sk-')) {
                return '';
            }
            return $apiKey;
        }

        return env('GOOGLE_TTS_API_KEY', '') ?: '';
    }

    /**
     * Resolve the OpenAI API key with the old service's rules: the shared
     * tts_api_key slot when tts_provider is "openai" or the key is an
     * "sk-" key, otherwise OPENAI_API_KEY (checked only when the shared
     * slot is empty, as before).
     */
    protected function openAiApiKey(): string
    {
        $provider = SiteSetting::get('tts_provider', env('TTS_PROVIDER', 'auto'));
        $apiKey = SiteSetting::get('tts_api_key', env('TTS_API_KEY', ''));

        if (!empty($apiKey)) {
            if ($provider === 'openai' || str_starts_with($apiKey, 'sk-')) {
                return $apiKey;
            }
            return '';
        }

        return env('OPENAI_API_KEY', '') ?: '';
    }

    /**
     * Azure Speech key: tts_azure_key Site Setting, else the
     * AZURE_SPEECH_KEY env value. Never hardcoded.
     */
    protected function azureKey(): string
    {
        return SiteSetting::get('tts_azure_key', env('AZURE_SPEECH_KEY', '')) ?: '';
    }

    /**
     * Azure Speech region (e.g. "eastus"): tts_azure_region Site Setting,
     * else the AZURE_SPEECH_REGION env value. Never hardcoded.
     */
    protected function azureRegion(): string
    {
        return SiteSetting::get('tts_azure_region', env('AZURE_SPEECH_REGION', '')) ?: '';
    }

    /**
     * Polly reports itself unconfigured until AWS credentials exist in
     * the env (AWS_TTS_ACCESS_KEY_ID / AWS_TTS_SECRET_ACCESS_KEY, or the
     * standard AWS_ACCESS_KEY_ID / AWS_SECRET_ACCESS_KEY pair). The AWS
     * account does not exist yet — the owner's plan is to open it later,
     * because its free year starts at signup.
     */
    protected function pollyConfigured(): bool
    {
        $key = env('AWS_TTS_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID', ''));
        $secret = env('AWS_TTS_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY', ''));
        return !empty($key) && !empty($secret);
    }

    /**
     * Path of the small JSON state file recording which providers have
     * used up their free allowance, and until when.
     */
    protected static function providerStatePath(): string
    {
        return storage_path('app/tts-provider-state.json');
    }

    /**
     * Read the provider exhaustion state. State IO must never break
     * narration, so every failure here reads as "no state".
     */
    protected static function readProviderState(): array
    {
        $path = self::providerStatePath();
        if (!file_exists($path)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    /**
     * Whether a provider is recorded as quota-exhausted right now.
     */
    protected static function providerExhausted(string $provider): bool
    {
        $state = self::readProviderState();
        $until = $state[$provider]['exhausted_until'] ?? null;
        if (!$until) {
            return false;
        }
        return strtotime($until) > time();
    }

    /**
     * Record a provider's free allowance as used up. Free allowances
     * reset monthly, so the provider is skipped until the 1st of next
     * month.
     */
    protected static function markProviderExhausted(string $provider, string $reason): void
    {
        $state = self::readProviderState();
        $state[$provider] = [
            'exhausted_until' => date('Y-m-01 00:00:00', strtotime('first day of next month')),
            'reason'           => mb_substr($reason, 0, 300),
            'marked_at'        => date('c'),
        ];
        @file_put_contents(self::providerStatePath(), json_encode($state, JSON_PRETTY_PRINT));
    }

    /**
     * Synthesize using Google Cloud Text-to-Speech REST API (4M chars free/month).
     */
    protected function synthesizeGoogleCloud(string $text, string $voice, string $apiKey, float $rate = 1.0): string
    {
        // Google Cloud Neural2 voices:
        // en-US-Neural2-D: Deep, authoritative male news broadcaster
        // en-US-Neural2-F: Articulate, clear female news anchor
        $voiceName = self::VOICE_MAP['google'][$voice] ?? 'en-US-Neural2-D';

        $chunks = self::chunkText($text, 4500);
        $fullAudio = '';

        foreach ($chunks as $chunk) {
            $payload = [
                'input' => ['text' => $chunk],
                'voice' => [
                    'languageCode' => 'en-US',
                    'name'         => $voiceName,
                ],
                'audioConfig' => [
                    'audioEncoding' => 'MP3',
                    'speakingRate'  => max(0.8, min(1.5, $rate)),
                    'pitch'         => 0.0,
                ],
            ];

            $response = Http::timeout(30)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://texttospeech.googleapis.com/v1/text:synthesize?key={$apiKey}", $payload);

            if (!$response->successful()) {
                $err = $response->json('error.message') ?? $response->body();
                if ($response->status() === 429 || stripos((string) $err, 'quota') !== false || stripos((string) $err, 'RESOURCE_EXHAUSTED') !== false) {
                    throw new TtsQuotaException("Google TTS quota error: " . $err);
                }
                throw new \Exception("Google TTS API error: " . $err);
            }

            $audioContent = $response->json('audioContent');
            if (empty($audioContent)) {
                throw new \Exception("Google TTS returned empty audioContent.");
            }

            $fullAudio .= base64_decode($audioContent);
        }

        return $fullAudio;
    }

    /**
     * Synthesize using the Microsoft Azure Speech REST API.
     * Free tier (F0): 0.5M neural characters per month. The reading rate
     * is sent as an SSML prosody percentage (100% = normal speed).
     */
    protected function synthesizeAzure(string $text, string $voice, float $rate = 1.0): string
    {
        $key = $this->azureKey();
        $region = $this->azureRegion();
        // en-US-GuyNeural: standard male neural voice
        // en-US-JennyNeural: closest standard female neural counterpart
        $voiceName = self::VOICE_MAP['azure'][$voice] ?? 'en-US-GuyNeural';

        $chunks = self::chunkText($text, 3000);
        $fullAudio = '';

        foreach ($chunks as $chunk) {
            // Azure calibration (measured 2026-11-22 by transcribing the
            // output): the Azure neural voices read far faster than the old
            // Google voices at the same nominal rate — 348 wpm at 100%
            // against Google's 173 wpm — and the prosody response is
            // compressed (50% read 263 wpm, 20% 210, 11% 195). Scale Azure
            // separately so listen_rate 1.0 lands at the old pace (~173 wpm).
            $ratePercent = (int) round(max(0.05, min(1.5, $rate * 0.08)) * 100);
            $escaped = htmlspecialchars($chunk, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            // Punctuation must do its duty (owner's order, 2026-11-22: "Make
            // it understand that the full stops and comma has its duties"):
            // the neural voice's own pauses at punctuation are too weak, so
            // every sentence end gets an explicit 400ms break and every
            // comma a 260ms break. Sentence pattern needs a following
            // capital/digit/quote so decimals (1.29) and mid-sentence marks
            // are untouched; the comma pattern needs a following space so
            // thousands separators (1,000) are untouched.
            // Abbreviations keep their dots protected through the sentence
            // pass, so "U.S. Senate" and "Washington, D.C." do not earn a
            // full-stop break in the middle of a name.
            $abbr = ['U.S.', 'U.K.', 'D.C.', 'Mr.', 'Mrs.', 'Ms.', 'Dr.', 'St.', 'Sen.', 'Rep.', 'Gov.', 'Gen.', 'Sgt.', 'Capt.', 'Lt.', 'Col.', 'etc.', 'vs.', 'e.g.', 'i.e.', 'No.'];
            $escaped = str_replace($abbr, array_map(static fn ($a) => str_replace('.', 'PPDOTPP', $a), $abbr), $escaped);
            $escaped = preg_replace('/([.!?])((?:&quot;|&apos;)?)(?=\s+(?:[A-Z0-9&(]|$))/u', '$1$2 <break time="400ms"/>', $escaped);
            $escaped = preg_replace('/,\s+/u', ', <break time="260ms"/> ', $escaped);
            $escaped = str_replace('PPDOTPP', '.', $escaped);
            $ssml = '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="en-US">'
                . '<voice name="' . $voiceName . '">'
                . '<prosody rate="' . $ratePercent . '%">'
                . $escaped
                . '</prosody></voice></speak>';

            $response = Http::timeout(30)
                ->withHeaders([
                    'Ocp-Apim-Subscription-Key' => $key,
                    'Content-Type'              => 'application/ssml+xml',
                    'X-Microsoft-OutputFormat'  => 'audio-16khz-128kbitrate-mono-mp3',
                ])
                ->withBody($ssml, 'application/ssml+xml')
                ->send('POST', "https://{$region}.tts.speech.microsoft.com/cognitiveservices/v1");

            if (!$response->successful()) {
                $body = (string) $response->body();
                if ($response->status() === 429 || stripos($body, 'quota') !== false) {
                    throw new TtsQuotaException("Azure Speech quota error: " . mb_substr($body, 0, 300));
                }
                throw new \Exception("Azure Speech API error ({$response->status()}): " . mb_substr($body, 0, 300));
            }

            $fullAudio .= $response->body();
        }

        return $fullAudio;
    }

    /**
     * Amazon Polly — STUB, not yet implemented.
     *
     * The AWS account does not exist yet (owner's plan: open it later —
     * its free year starts at signup). When it exists, implement it as a
     * REST call signed with AWS Signature Version 4 by hand — there is
     * no AWS SDK in this app and none should be added for this:
     *   POST https://polly.<region>.amazonaws.com/v1/speech
     *   JSON body: {"Text": <chunk>, "VoiceId": <voice>, "OutputFormat":
     *   "mp3", "Engine": "neural", "LanguageCode": "en-US"}
     *   Credentials: env AWS_TTS_ACCESS_KEY_ID / AWS_TTS_SECRET_ACCESS_KEY
     *   / AWS_TTS_REGION. Voices: Matthew (male) / Joanna (female) — see
     *   VOICE_MAP. Chunk at 3000 chars (Polly's per-request text limit).
     * Until then this throws a plain (non-quota) exception, so if Polly
     * ever enters the chain before its implementation lands, the request
     * falls through to the browser narrator and the error is logged.
     */
    protected function synthesizePolly(string $text, string $voice, float $rate = 1.0): string
    {
        throw new \Exception('Amazon Polly synthesis is not implemented yet (awaiting the AWS account).');
    }

    /**
     * Synthesize using OpenAI TTS API (tts-1).
     */
    protected function synthesizeOpenAi(string $text, string $voice, string $apiKey, float $rate = 1.0): string
    {
        // OpenAI voices:
        // onyx: Deep authoritative male narrator
        // nova: Warm, articulate female narrator
        $voiceName = self::VOICE_MAP['openai'][$voice] ?? 'onyx';

        $chunks = self::chunkText($text, 4000);
        $fullAudio = '';

        foreach ($chunks as $chunk) {
            $payload = [
                'model'           => 'tts-1',
                'input'           => $chunk,
                'voice'           => $voiceName,
                'response_format' => 'mp3',
                'speed'           => max(0.8, min(1.5, $rate)),
            ];

            $response = Http::timeout(60)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/audio/speech', $payload);

            if (!$response->successful()) {
                $err = $response->json('error.message') ?? $response->body();
                if ($response->status() === 429 || stripos((string) $err, 'quota') !== false) {
                    throw new TtsQuotaException("OpenAI TTS quota error: " . $err);
                }
                throw new \Exception("OpenAI TTS API error: " . $err);
            }

            $fullAudio .= $response->body();
        }

        return $fullAudio;
    }
}
