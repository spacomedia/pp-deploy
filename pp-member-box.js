/* ProfiloPolitics - Member News box v6 (v6: 2026-12-21)
   v6 change (Profilo, Dec 21, 2026): the newsletter is NOT in the app and
   the app carries no payment association. When an article page is opened
   from inside the Profilo Community app (the app adds ?fromapp=1 to the
   story address), the paid newsletter Subscribe box is removed instead of
   rendered, every Newsletter / Join Newsletter button is hidden, and no
   click is rerouted to /newsletter/. The normal website is unchanged.
   (v5: 2026-12-20)
   v5 change (Profilo, Dec 20, 2026): NO new banner. The existing article-end
   subscribe box stays; its Subscribe button now goes to the launched paid
   newsletter, https://profilopolitics.com/newsletter/, instead of /join/.
   The box gains Profilo's own urging line, "Join our newsletter — it is a
   way to bring the news to you!", plus a small "$4.99 a month. Cancel
   anytime." line by the button. Nothing else changes: the Member News
   box, design, placement and other words are untouched. This script's
   Newsletter / Join Free Newsletter click handler also sends clicks to
   /newsletter/ now, so the footer can't fall back to /join/ if script
   order ever flips. Earlier history (v4: 2026-11-03)
   v4 change (owner's Nov 3 video + standing order: "Anywhere our
   newsletter is make sure you check that is linked like that"):
   every newsletter button on the website — the header "Newsletter"
   button, the mobile-menu one, and the rail/footer "Join Free
   Newsletter" buttons (Civic Dispatch card) — opened the site bundle's
   signup MODAL instead of going to the join page. This overlay now
   intercepts clicks on any button whose text is exactly "Newsletter"
   or "Join Free Newsletter" (capture phase, before the bundle's own
   handlers) and sends the click to https://profilopolitics.com/join/,
   the ONE page where the person chooses Join free or Paid — the join
   page shows ONLY behind a Subscribe-to-newsletter click.
   v3 changes (owner's Nov 3 rulings):
   1. The box's Join free button now points to the app's clean address,
      https://app.profilopolitics.com (link sweep). The loose-paragraph
      matcher still looks for the OLD hostingersite link, because that is
      what the article bodies carry.
   2. The article page's newsletter box (rendered by the site bundle as
      section.pp-newsletter-box, with a signup FORM and the stale heading
      "Register on our newsletter — it is free till 3rd of November") is
      replaced at render time with a plain Subscribe block: heading
      "Subscribe to our newsletter", the bundle's own line under it, and
      one Subscribe button to https://profilopolitics.com/join/.
   v2 (2026-11-01; owner's design correction: NO red edge on the box, and
   the red Join free button faded to 85% strength - rgba(200,16,46,.85))
   Owner's order, with his phone screenshot of article #1260:
   "There should be a box for this instead of it coming in this way."
   Staff-published articles end with a LOOSE paragraph of text:
   "ProfiloPolitics Member News - choose your news, share it, earn
   credit: https://white-curlew-963569.hostingersite.com" - plain
   text with the naked URL, sitting right above the Telegram box,
   which IS a proper box. This overlay converts that loose
   paragraph, at render time, into a box in the exact style of the
   Telegram box under it (navy #0b1e3a, red #c8102e border, rounded,
   centred, red button). It edits no article body and no other
   lane's file, so it covers every article carrying the loose form,
   old and new. The in-article Member News STRIP (after the first
   paragraph, different wording) is not touched. */
(function () {
  var FROMAPP = /[?&]fromapp=1([&#]|$)/.test(location.search);
  var APP = 'https://app.profilopolitics.com';
  var NEWSLETTER = 'https://profilopolitics.com/newsletter/';
  var NL_BOX = NEWSLETTER + '?utm_source=blog-article-box&utm_medium=promotion&utm_campaign=newsletter-launch';
  var BOX_HTML =
    '<p style="color:#ffffff;font-size:18px;font-weight:700;margin:0 0 8px">ProfiloPolitics Member News</p>' +
    '<p style="color:#d7e3f4;margin:0 0 12px">Choose your news, share it, earn credit.</p>' +
    '<p style="margin:0"><a href="' + APP + '" target="_blank" rel="noopener" ' +
    'style="background:rgba(200,16,46,.85);color:#ffffff;padding:10px 22px;border-radius:8px;text-decoration:none;font-weight:700;display:inline-block">Join free</a></p>';
  var NL_HTML =
    '<h3>Subscribe to our newsletter</h3>' +
    '<p>Get ProfiloPolitics in your inbox — the day\'s verified stories, first.</p>' +
    '<p style="font-weight:700">Join our newsletter — it is a way to bring the news to you!</p>' +
    '<p style="margin:0"><a href="' + NL_BOX + '" ' +
    'style="background:#d0122c;color:#ffffff;padding:10px 22px;border-radius:8px;text-decoration:none;font-weight:700;display:inline-block">Subscribe</a></p>' +
    '<p style="margin:8px 0 0;font-size:13px;opacity:.8">$4.99 a month. Cancel anytime.</p>';
  /* v4, repointed in v5: newsletter buttons go to /newsletter/, never the modal or /join/. */
  document.addEventListener('click', function (ev) {
    if (FROMAPP) return;
    var el = (ev.target && ev.target.closest) ? ev.target.closest('button, a') : null;
    if (!el) return;
    var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (t === 'Newsletter' || t === 'Join Free Newsletter') {
      ev.preventDefault();
      ev.stopPropagation();
      if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
      var where = el.closest('footer') ? 'blog-footer'
                : location.pathname.indexOf('/article/') === 0 ? 'blog-article' : 'blog-header';
      window.location.href = NEWSLETTER + '?utm_source=' + where + '&utm_medium=promotion&utm_campaign=newsletter-launch';
    }
  }, true);
  function isLoose(p) {
    var t = (p.textContent || '');
    if (t.indexOf('Member News') === -1) return false;
    if (t.indexOf('earn credit') === -1) return false;
    var a = p.querySelector('a[href*="white-curlew-963569.hostingersite.com"]');
    return !!a;
  }
  function fixNewsletter() {
    document.querySelectorAll('section.pp-newsletter-box').forEach(function (box) {
      if (FROMAPP) { box.remove(); return; }
      if (box.getAttribute('data-pp-nl') === '1') return;
      box.setAttribute('data-pp-nl', '1');
      box.innerHTML = NL_HTML;
    });
    if (FROMAPP) {
      document.querySelectorAll('button, a').forEach(function (el) {
        var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
        if (t === 'Newsletter' || t === 'Join Newsletter' || t === 'Join Free Newsletter') el.style.display = 'none';
      });
    }
  }
  function convert() {
    document.querySelectorAll('p').forEach(function (p) {
      if (!isLoose(p)) return;
      var box = document.createElement('div');
      box.className = 'pp-member-cta';
      box.setAttribute('style', 'background:#0b1e3a;border-radius:12px;padding:18px 20px;margin:24px 0;text-align:center');
      box.innerHTML = BOX_HTML;
      p.replaceWith(box);
    });
    fixNewsletter();
  }
  convert();
  var pending = false;
  var mo = new MutationObserver(function () {
    if (pending) return;
    pending = true;
    setTimeout(function () { pending = false; convert(); }, 300);
  });
  mo.observe(document.documentElement, { childList: true, subtree: true });
  setInterval(convert, 2500);
})();
