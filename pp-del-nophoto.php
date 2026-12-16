<?php
// ONE-TIME, token-gated room-case deleter (Dec 16, 2026).
// Deletes ONLY the audited no-real-photo cases listed in $SLUGS (matched by slug),
// plus their rows in tac_case_updates. Default mode=preview deletes NOTHING.
// Deploy in the room web root, run preview first, then apply, then DELETE THIS FILE.
if (($_GET['t'] ?? '') !== 'ppdel-e9d718ff210a9fec') { http_response_code(404); exit; }
$env = [];
foreach (file('/home/u335020501/domains/profilopolitics.com/2nd-amendment-chat/.env') as $line) {
    if (strpos($line, '=') !== false) {
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\"'");
    }
}
$m = new mysqli($env['TAC_DB_HOST'], $env['TAC_DB_USER'], $env['TAC_DB_PASS'], $env['TAC_DB_NAME'], (int)($env['TAC_DB_PORT'] ?? 3306));
if ($m->connect_error) { http_response_code(500); exit('db connect fail'); }
$m->set_charset('utf8mb4');
header('Content-Type: text/plain; charset=utf-8');
$SLUGS = [
    'san-antonio-texas-a-52-year-old-man-killed-and-a-59-year-old-man-in-custody-after-an-argument-at-a-home-on-pine-count',
    'grove-city-oh-grove-city-police-shoot-an-off-duty-franklin-county-sheriff-s-deputy-who-pointed-a-firearm-at-officers',
    'birmingham-al-a-man-shot-dead-and-another-man-wounded-near-eighth-avenue-west-and-arkadelphia-road',
    'lancaster-county-pennsylvania-man-shot-dead-at-mobile-home-park-in-east-cocalico-township',
    'atlanta-georgia-usa-nigerian-man-sent-back-from-benin-to-face-charges-in-100-million-stolen-identity-tax-refund-sch',
    'brooklyn-new-york-shots-fired-on-sunday-morning-early-report-unconfirmed',
    'knoxville-tennessee-26-year-old-man-shot-dead-in-a-parking-lot-on-east-magnolia-avenue',
    'hobbs-new-mexico-guadalupe-adrian-carmona-34-arrested-in-the-october-5-homicide-investigation',
    'portland-oregon-shots-fired-in-the-4900-block-of-sw-56th-avenue',
    'brooklyn-new-york-shots-fired-in-the-early-hours-police-mobilisation',
    'queens-new-york-shooting-reported-near-the-jackson-heights-roosevelt-avenue-station-in-elmhurst',
    'albany-georgia-man-at-large-after-assaulting-his-mother-and-taking-her-handgun-on-broadway-street',
    'kokomo-indiana-17-year-old-arrested-after-two-teens-shot',
    'acton-maine-six-people-found-dead-after-a-fire-destroys-a-home-on-flat-ground-road',
    'albuquerque-new-mexico-a-driver-shot-dead-by-police-after-firing-at-officers-through-a-pursuit-across-north-albuquerq',
    'americus-georgia-a-man-killed-and-a-woman-injured-in-a-shooting-at-a-home-on-hanson-drive',
    'atlanta-georgia-34-year-old-man-shot-dead-at-landing-square-apartments-on-greenbriar-parkway',
    'atlanta-georgia-a-20-year-old-man-found-with-multiple-gunshot-wounds-near-2931-middleton-road-nw',
    'austin-texas-ramon-soto-carias-arrested-and-charged-with-attempted-sexual-assault-in-the-downtown-colorado-street-par',
    'avon-park-florida-a-four-month-old-girl-killed-by-a-pet-raccoon-at-an-unlicensed-home-daycare-cynthia-and-robert-roe',
    'baguio-city-philippines-three-people-killed-and-two-injured-in-a-house-fire-in-pinsao-pilot',
    'baltimore-maryland-a-25-year-old-man-killed-and-a-woman-wounded-in-a-shooting-on-west-lexington-street',
    'baltimore-maryland-man-53-shot-dead-in-the-4100-block-of-norfolk-avenue',
    'baton-rouge-louisiana-one-person-shot-dead-and-another-critically-wounded-inside-a-lockhaven-avenue-home',
    'berwyn-illinois-a-24-year-old-cicero-man-shot-dead-on-grove-avenue-as-bars-closed-two-handguns-recovered-and-several',
    'birmingham-alabama-a-man-shot-dead-and-another-man-wounded-near-eighth-avenue-west-and-arkadelphia-road',
    'bloomington-indiana-usa-seven-people-hurt-in-shooting-on-kirkwood-avenue-near-indiana-university',
    'boston-massachusetts-judge-rejects-tsarnaev-bid-to-overturn-death-sentence-over-juror-bias',
    'bronx-new-york-five-charged-in-alleged-scheme-cashing-about-1-429-stolen-treasury-checks-worth-over-2-7-million-at-a',
    'brooklyn-center-minnesota-fatal-police-shooting-of-eddie-duncan-23-county-attorney-finds-officers-acted-lawfully-d',
    'burke-county-north-carolina-voluntary-evacuation-ordered-for-antioch-road-campground-as-flood-water-rises',
    'burns-oregon-a-burns-police-officer-fatally-shoots-a-woman-in-the-reid-s-country-store-parking-lot',
    'carlsbad-california-a-carlsbad-officer-shoots-a-52-year-old-man-in-the-leg-at-a-tesla-charging-station-after-he-resis',
    'charlotte-north-carolina-dennis-sanchez-19-shot-dead-on-tory-place-three-people-charged-with-first-degree-murder',
    'chicago-illinois-a-27-year-old-man-shot-dead-and-a-17-year-old-girl-critically-wounded-inside-a-home-on-south-drexel',
    'chicago-illinois-a-30-year-old-man-shot-dead-and-two-people-wounded-on-west-division-street-in-austin',
    'chicago-illinois-a-31-year-old-man-shot-dead-in-an-auburn-gresham-basement-after-an-argument',
    'cidra-puerto-rico-man-shoots-stepdaughter-in-chest-then-takes-his-own-life-in-beatriz-ward',
    'cleveland-ohio-a-man-found-dead-after-a-shooting-near-west-68th-street-and-lawn-avenue-in-detroit-shoreway',
    'colorado-springs-colorado-five-residents-indicted-on-fentanyl-methamphetamine-and-firearms-trafficking-charges-a-gr',
    'council-bluffs-iowa-a-35-year-old-man-shot-dead-on-john-street-after-a-physical-disturbance-at-a-residence',
    'dallas-texas-suspect-in-custody-after-officer-involved-shooting-involving-a-dallas-isd-police-officer-near-5-mile-dri',
    'dfw-airport-texas-a-man-in-his-20s-shot-dead-in-the-amazon-warehouse-parking-lot-on-south-airfield-drive',
    'douglasville-georgia-damian-j-baedke-18-named-as-the-man-arrested-in-the-fatal-shooting-of-a-17-year-old',
    'ecuador-declares-a-90-day-national-emergency-over-el-ni-o-flooding-and-landslides-63-dead-since-august',
    'edinburgh-indiana-inmate-austin-jewell-escapes-from-the-edinburgh-correctional-facility-picked-up-in-a-black-camaro',
    'flint-michigan-usa-woman-shot-dead-and-two-boys-among-3-wounded-at-halloween-party',
    'flushing-queens-new-york-licensed-gun-owner-shoots-two-suspected-robbers-killing-one',
    'ford-river-township-michigan-a-30-year-old-bark-river-man-shot-dead-by-state-troopers-serving-a-felony-warrant',
    'fort-worth-texas-11-venezuelan-nationals-linked-to-tren-de-aragua-indicted-for-trafficking-girls-as-young-as-14-throu',
    'franklin-tennessee-a-man-shot-dead-inside-a-calgary-court-home-a-brentwood-man-charged-with-criminal-homicide',
    'gainesville-florida-usa-two-people-killed-in-early-morning-shooting-near-university-of-florida-campus',
    'gardena-california-three-arrested-in-the-plot-to-stalk-and-silence-the-93-million-covid-tax-fraud-ringleader-who-was',
    'green-lake-wisconsin-a-man-airlifted-to-a-madison-hospital-after-a-house-fire-on-ernest-street',
    'grove-city-ohio-grove-city-police-shoot-an-off-duty-franklin-county-sheriff-s-deputy-who-pointed-a-firearm-at-officer',
    'hamilton-new-zealand-three-people-found-dead-after-a-house-fire-on-ohaupo-road-in-glenview',
    'hampton-virginia-two-women-leaving-a-business-shot',
    'hartford-kentucky-a-man-found-shot-dead-on-hickory-lake-road-his-son-samuel-woodman-19-arrested-in-indiana-after-a',
    'hephzibah-georgia-man-shot-dead-on-james-drive-his-sister-charged-with-murder',
    'jackson-mississippi-joseph-davis-shot-dead-at-a-family-gathering-at-county-line-plaza-corleon-jones-surrenders-and-i',
    'jeruk-manis-waterfall-east-lombok-indonesia-a-flash-flood-during-a-canyoning-outing-kills-three-people-and-the-park',
    'jerusalem-israel-firefighters-rescue-53-people-from-a-fire-in-the-city-tower-on-ben-yehuda-street-the-building-has-h',
    'kintamani-bali-indonesia-a-flash-flood-in-the-sanghyang-bratan-river-sweeps-away-four-people-on-a-motorcycle-three',
    'las-cruces-new-mexico-man-shot-dead-in-young-park-parking-lot-sunday-afternoon',
    'lawrenceville-georgia-a-father-and-his-12-year-old-son-found-shot-dead-in-a-vehicle-under-a-bridge-police-say-murder',
    'lincoln-nebraska-a-39-year-old-woman-found-dead-after-a-house-fire-near-south-81st-street-and-kallum-drive-three-chi',
    'los-altos-california-three-people-found-dead-in-a-ravenswood-drive-home-a-16-year-old-girl-killed-and-a-60-year-old',
    'los-angeles-california-former-model-adva-lavie-sentenced-to-four-years-in-prison-for-robbing-people-she-met-on-dating',
    'los-angeles-california-pacoima-warehouses-received-more-than-3-million-in-stolen-freight-four-men-arrested-on-a-fed',
    'los-lunas-new-mexico-at-least-four-people-wounded-and-a-suspect-detained-in-a-shooting-on-tierra-verde-loop',
    'macon-georgia-howard-wayne-gary-iii-25-shot-dead-near-commerce-drive-and-emery-highway',
    'maldives-president-muizzu-tours-thaa-atoll-islands-hit-hardest-by-cyclone-kaani',
    'marietta-georgia-a-woman-and-a-1-year-old-shot-at-the-walton-ridge-apartments-demarcus-d-campbell-21-arrested',
    'miami-florida-former-bahamas-police-commissioner-clayton-fernander-arrested-in-miami-on-u-s-drug-and-money-launderin',
    'minneapolis-minnesota-border-patrol-agent-jesus-ochoa-charged-with-second-degree-murder-in-the-shooting-of-alex-prett',
    'miramar-florida-adult-and-juvenile-wounded-when-gunman-fires-from-passing-car-at-house-party',
    'mobile-alabama-a-man-was-shot-at-the-walgreens-on-airport-boulevard-on-monday-afternoon-and-a-male-subject-was-detain',
    'nashua-new-hampshire-a-juvenile-shot-in-the-leg-on-kendrick-street-tristain-albert-19-charged-with-first-degree-as',
    'new-york-new-york-financier-jia-ju-tom-tao-arrested-over-a-phony-manhattan-skyscraper-investment-scheme-that-took-o',
    'new-york-new-york-two-aircraft-tails-collide-on-the-jfk-airport-terminal-ramp-three-people-slightly-hurt',
    'newark-new-jersey-anton-zalesov-indicted-for-helping-russia-s-veb-bank-secretly-buy-a-czech-steel-company-and-run-ove',
    'norfolk-virginia-a-30-year-old-man-shot-dead-on-peachtree-street-in-west-ocean-view-a-second-wounded-man-may-be-conn',
    'north-hollywood-los-angeles-california-armed-suspect-in-custody-after-a-shooting-near-magnolia-boulevard-and-cartwri',
    'north-versailles-pennsylvania-uber-driver-found-shot-dead-in-first-street-home-isaiah-thomas-22-arrested',
    'ocean-shores-washington-matthew-brenchley-35-arrested-on-a-federal-indictment-over-the-seatown-sudz-fentanyl-and',
    'operation-dystopia-akira-ransomware-network-disrupted-suspect-arrested-in-romania',
    'petah-tikva-israel-a-woman-of-about-70-killed-in-a-residential-building-fire-on-shaul-hamelech-street-two-children-r',
    'philadelphia-pennsylvania-a-25-unit-apartment-building-evacuated-in-flooding-at-4th-and-morris-streets',
    'phoenix-arizona-20-people-indicted-in-operation-belt-fed-christmas-gun-smuggling-ring-that-moved-hundreds-of-firearms',
    'phoenix-arizona-a-man-shot-dead-at-a-business-near-27th-avenue-and-bethany-home-road',
    'pittsburgh-pennsylvania-a-man-shot-dead-on-frankstown-avenue-in-homewood',
    'pukapuka-and-nassau-cook-islands-severe-tropical-cyclone-yani-category-3-hurricane-warning-and-state-of-emergency',
    'randallstown-maryland-man-killed-and-off-duty-mta-officer-seriously-injured-in-a-shooting-inside-a-cherrybrook-road-h',
    'richland-township-pennsylvania-shots-fired-in-the-walmart-parking-lot-on-town-centre-drive-alleged-shooting-suspect',
    'roswell-georgia-olivia-wolff-and-christopher-spohn-found-dead-from-stab-wounds-in-an-avana-woods-apartment-police-sa',
    'san-mateo-california-two-people-arrested-after-a-weekend-crash-turned-into-a-shooting-on-east-25th-avenue',
    'santa-rosa-nueva-ecija-philippines-six-members-of-one-family-killed-in-an-early-morning-fire-that-burned-more-than-2',
    'seattle-washington-two-police-officers-fatally-shoot-a-50-year-old-man-during-a-felony-warrant-arrest-on-capitol-hill',
    'shallotte-north-carolina-one-person-dead-and-two-injured-in-a-tern-court-shooting-john-robert-bevalet-charged-with-m',
    'sunnyside-washington-a-man-shot-dead-on-yakima-valley-highway-a-suspect-in-custody',
    'tamatea-napier-new-zealand-one-person-killed-in-a-house-fire-on-wynyard-crescent',
    'tampa-florida-a-man-found-shot-dead-in-a-car-at-live-oaks-square-on-east-hillsborough-avenue-a-suspect-taken-into-cu',
    'tampa-florida-a-man-in-his-mid-20s-found-shot-dead-inside-a-home-on-east-18th-avenue',
    'toledo-ohio-man-shot-dead-outside-a-tremainsville-road-bar-man-charged-with-murder',
    'tulsa-oklahoma-an-officer-fatally-shoots-a-man-who-refused-commands-near-41st-street-and-garnett-road',
    'uganda-floods-and-storms-affect-39-683-people-in-seven-districts-ifrc-launches-emergency-operation-mdrug060',
    'union-county-north-carolina-gregory-dayton-67-found-shot-dead-on-river-run-drive-wife-and-another-man-charged-with',
    'united-states-ai-powered-robocall-scam-impersonating-the-fcc-drains-bank-accounts-100-000-loss-reported',
    'yuba-city-california-six-men-charged-and-three-still-wanted-after-a-shooting-and-a-stabbing-at-sikh-parade-weekend'
];
function cols($m, $t) { $c = []; $r = $m->query("SHOW COLUMNS FROM `$t`"); while ($row = $r->fetch_assoc()) { $c[] = $row['Field']; } return $c; }
$cc = cols($m, 'tac_cases');
$slugcol = in_array('slug', $cc) ? 'slug' : null;
if (!$slugcol) { foreach ($cc as $c) { if (strpos($c, 'slug') !== false) { $slugcol = $c; break; } } }
if (!$slugcol) { exit('no slug column in tac_cases: ' . implode(',', $cc)); }
$uc = cols($m, 'tac_case_updates');
$link = in_array('case_id', $uc) ? 'case_id' : null;
if (!$link) { foreach ($uc as $c) { if (substr($c, -7) === 'case_id') { $link = $c; break; } } }
if (!$link) { exit('no case link column in tac_case_updates: ' . implode(',', $uc)); }
echo "tac_cases slug column: $slugcol ; tac_case_updates link column: $link\n";
$r = $m->query("SHOW TABLES");
while ($row = $r->fetch_array()) { if (strpos($row[0], 'case') !== false) { echo "table: {$row[0]}\n"; } }
$mode = $_GET['mode'] ?? 'preview';
$found = 0; $delCases = 0; $delUpdates = 0;
foreach ($SLUGS as $slug) {
    $stmt = $m->prepare("SELECT id FROM tac_cases WHERE `$slugcol` = ?");
    $stmt->bind_param('s', $slug); $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) { echo "NOT FOUND: $slug\n"; continue; }
    while ($row = $res->fetch_assoc()) {
        $id = (int)$row['id']; $found++;
        $cnt = $m->query("SELECT COUNT(*) c FROM tac_case_updates WHERE `$link` = $id")->fetch_assoc()['c'];
        if ($mode === 'apply') {
            $m->query("DELETE FROM tac_case_updates WHERE `$link` = $id"); $du = $m->affected_rows;
            $m->query("DELETE FROM tac_cases WHERE id = $id"); $dc = $m->affected_rows;
            $delCases += $dc; $delUpdates += $du;
            echo "DELETED id=$id updates=$du case=$dc slug=$slug\n";
        } else {
            echo "MATCH id=$id updates=$cnt slug=$slug\n";
        }
    }
    $stmt->close();
}
echo "DONE mode=$mode matched=$found deletedCases=$delCases deletedUpdates=$delUpdates of " . count($SLUGS) . " slugs\n";
