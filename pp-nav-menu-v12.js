/* ProfiloPolitics - desktop extra menu + HOMEPAGE section bar
   v10 (2026-12-18, owner's approved v8 design, his words: "Only one
   and two will change" / about the blog "Don't change this one"):
   on the HOMEPAGE ONLY (pathname "/"), the inline desktop nav is
   replaced by a dark section bar under the slim navy header -
   Home, 2nd Amendment Chat Room, Blog (third, much bigger, red,
   italic - his order), Victims Real Stories, America's Next Big
   Events, Elections, App, Contact, Careers - and the hamburger
   carries only Questions, Our Mission, Democracy, What We Do,
   Company. The wordmark and "ONE MAN, ONE VOTE. EACH VOTE COUNTS."
   sit beside the logo; Search, English, Newsletter and Support Us
   are untouched. On phones the same bar is a sideways-swipeable
   strip with an arrow hint, Blog visible when the page opens, and
   Support Us + the hamburger stay in the header.
   EVERY OTHER PAGE KEEPS v9 EXACTLY: the blog (.primary-nav is never
   touched here), the room, events, Victims and all main-site pages
   get the old hamburger links and no section bar. The script
   re-checks the route on every mutation tick, so SPA navigation
   away from "/" removes the bar and restores the v9 menu, and
   coming home rebuilds it.
   Earlier history: v3 removed the blog-header button ("home page");
   v5 hid four inline links that live in the menu so the header fits;
   v8 removed the phone menu buttons on other pages; v9 added
   Questions to the panel. */
(function () {
  var OLD_LINKS = [
    ["America's Next Big Events", '/events/'],
    ['Questions', '/questions/'],
    ['Democracy', '/democracy'],
    ['Elections', '/elections'],
    ['What We Do', '/what-we-do'],
    ['Company', '/company']
  ];
  var HOME_MENU = [
    ['Questions', '/questions/'],
    ['Our Mission', '/our-mission'],
    ['Democracy', '/democracy'],
    ['What We Do', '/what-we-do'],
    ['Company', '/company']
  ];
  var BAR_LINKS = [
    ['Home', '/'],
    ['2nd Amendment Chat Room', '/2nd-amendment-chat'],
    ['Blog', '/blog', 'pp-bloglink'],
    ['Victims Real Stories', '/the-receipts'],
    ["America's Next Big Events", '/events/'],
    ['Elections', '/elections'],
    ['App', 'https://app.profilopolitics.com'],
    ['Contact', '/contact'],
    ['Careers', '/careers']
  ];
  var CSS = [
    /* v9, unchanged, for every page */
    '.pp-extramenu{position:relative;display:flex;align-items:center;margin-left:2px}',
    '.pp-extramenu-btn{background:transparent;border:none;cursor:pointer;width:44px;height:40px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;padding:0}',
    '.pp-extramenu-btn span{display:block;width:26px;height:3px;border-radius:2px;background:#ffffff}',
    '.pp-extramenu-panel{position:absolute;top:calc(100% + 12px);right:0;width:250px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 18px 40px rgba(2,8,23,.28);padding:10px;display:none;z-index:1200}',
    '.pp-extramenu.open .pp-extramenu-panel{display:block}',
    '.pp-extramenu-panel a{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:8px;text-decoration:none;color:#102038;font-family:var(--font-sans);font-weight:800;font-size:.95rem;letter-spacing:.04em;text-transform:uppercase}',
    '.pp-extramenu-panel a:hover{background:#f1f5f9}',
    '.pp-extramenu-panel a i{width:4px;height:22px;border-radius:2px;background:#d0122c;flex:none}',
    '@media (max-width:991px){header:has(.desktop-actions) .mobile-toggle{display:none!important}}',
    'header .desktop-nav a[href="/democracy"],header .desktop-nav a[href="/elections"],header .desktop-nav a[href="/what-we-do"],header .desktop-nav a[href="/company"]{display:none!important}',
    /* homepage only */
    'body.pp-homenav header .desktop-nav{display:none!important}',
    'body.pp-homenav header>div:first-child{padding:4px 0!important}',
    'body.pp-homenav header>nav{padding:6px 0!important;border-bottom:none!important}',
    'body.pp-homenav header>nav img[alt="ProfiloPolitics"]{height:38px!important}',
    'body.pp-homenav header .pp-extramenu-panel{top:calc(100% + 72px)}',
    '.pp-brandtext{margin-left:13px;line-height:1.1;font-family:var(--font-sans)}',
    '.pp-wordmark{color:#fff;font-size:25px;font-weight:800;letter-spacing:-.3px;white-space:nowrap}',
    '.pp-wordmark em{font-style:normal;color:#f59e0b}',
    '.pp-concept{color:#f87171;font-size:9.5px;font-weight:800;letter-spacing:1.35px;white-space:nowrap;margin-top:3px}',
    '.pp-sectionbar{background:#071120;border-top:2px solid #d0122c;box-shadow:0 2px 10px rgba(0,0,0,.15);position:relative;z-index:20;font-family:var(--font-sans)}',
    '.pp-sectionbar nav{display:flex;align-items:center;justify-content:flex-start;gap:11px;min-height:58px}',
    '.pp-sectionbar a{color:#dbe4f0;font-size:16px;font-weight:700;letter-spacing:.1px;white-space:nowrap;padding:7px 8px;border-radius:4px;text-decoration:none}',
    '.pp-sectionbar a:first-child{color:#fff;background:rgba(255,255,255,.12)}',
    '.pp-sectionbar a:hover{color:#fff}',
    '.pp-sectionbar a.pp-bloglink{color:#f87171;font-size:20.4px;font-weight:800;font-style:italic}',
    '.pp-sectionbar a.pp-bloglink:hover{color:#f87171}',
    /* below the container width the nine names swipe instead of clipping */
    '@media (max-width:1199px){.pp-sectionbar nav{overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}.pp-sectionbar nav::-webkit-scrollbar{display:none}.pp-sectionbar::after{content:"\\203A";position:absolute;right:0;top:0;bottom:0;width:38px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:24px;font-weight:700;background:linear-gradient(90deg,rgba(7,17,32,0),#071120 55%);z-index:5;pointer-events:none}.pp-wordmark{font-size:21px}}',
    '@media (max-width:991px){',
    'body.pp-homenav header .desktop-actions{display:flex!important;align-items:center;gap:6px}',
    'body.pp-homenav header .desktop-actions .pp-hide-phone{display:none!important}',
    'body.pp-homenav header>nav>.container{gap:10px!important}',
    '.pp-sectionbar .container{padding:0 8px!important}',
    '.pp-sectionbar nav{min-height:54px;gap:1px;padding-right:34px}',
    '.pp-sectionbar a{font-size:14.5px;padding:8px 6px}',
    'body.pp-homenav header>div:first-child .container>div:first-child span:last-child{display:none}',
    '.pp-sectionbar a.pp-bloglink{font-size:17.5px}',
    '.pp-concept{display:none}',
    '.pp-wordmark{font-size:17px}',
    '.pp-brandtext{margin-left:9px}',
    'body.pp-homenav header>nav img[alt="ProfiloPolitics"]{height:30px!important}',
    'body.pp-homenav header .pp-extramenu-panel{top:calc(100% + 66px);width:232px}',
    '}'
  ].join('');
  function ensureStyle() {
    if (!document.getElementById('pp-extramenu-style')) {
      var s = document.createElement('style');
      s.id = 'pp-extramenu-style';
      s.textContent = CSS;
      document.head.appendChild(s);
    }
  }
  function isHome() { return location.pathname === '/'; }
  function fillPanel(panel, links, mode) {
    if (panel.getAttribute('data-pp-mode') === mode) return;
    panel.setAttribute('data-pp-mode', mode);
    panel.innerHTML = '';
    links.forEach(function (l) {
      var a = document.createElement('a');
      a.href = l[1];
      a.innerHTML = '<i></i>' + l[0];
      panel.appendChild(a);
    });
  }
  function closeAll() {
    document.querySelectorAll('.pp-extramenu.open').forEach(function (w) {
      w.classList.remove('open');
      var b = w.querySelector('.pp-extramenu-btn');
      if (b) b.setAttribute('aria-expanded', 'false');
    });
  }
  function buildMenu() {
    var wrap = document.createElement('div');
    wrap.className = 'pp-extramenu';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pp-extramenu-btn';
    btn.setAttribute('aria-label', 'More pages');
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<span></span><span></span><span></span>';
    var panel = document.createElement('div');
    panel.className = 'pp-extramenu-panel';
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = wrap.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    panel.addEventListener('click', function (e) { e.stopPropagation(); });
    wrap.appendChild(btn);
    wrap.appendChild(panel);
    return wrap;
  }
  function buildBar() {
    var bar = document.createElement('div');
    bar.className = 'pp-sectionbar';
    var c = document.createElement('div');
    c.className = 'container';
    var nav = document.createElement('nav');
    nav.setAttribute('aria-label', 'Sections');
    nav.setAttribute('data-receipts-added', '1'); /* pp-receipts.js inserts Victims+Events after every 2nd Amendment link; the approved bar already carries both, with Blog third, so mark it done BEFORE it enters the DOM */
    BAR_LINKS.forEach(function (l) {
      var a = document.createElement('a');
      a.href = l[1];
      a.textContent = l[0];
      if (l[2]) a.className = l[2];
      nav.appendChild(a);
    });
    c.appendChild(nav);
    bar.appendChild(c);
    return bar;
  }
  function apply() {
    var header = document.querySelector('header:has(.desktop-actions)');
    if (!header) return;
    ensureStyle();
    var actions = header.querySelector('.desktop-actions');
    var menu = actions.querySelector('.pp-extramenu');
    if (!menu) { menu = buildMenu(); actions.appendChild(menu); }
    var home = isHome();
    document.body.classList.toggle('pp-homenav', home);
    fillPanel(menu.querySelector('.pp-extramenu-panel'),
              home ? HOME_MENU : OLD_LINKS, home ? 'home' : 'site');
    var bar = header.querySelector('.pp-sectionbar');
    var brand = header.querySelector('.pp-brandtext');
    if (!home) {
      if (bar) bar.remove();
      if (brand) brand.remove();
      return;
    }
    /* tag Search / language / Newsletter so phones keep only Support Us */
    Array.prototype.forEach.call(actions.children, function (el) {
      if (el === menu) return;
      var t = (el.textContent || '').trim();
      if (t === 'Support Us') el.classList.remove('pp-hide-phone');
      else el.classList.add('pp-hide-phone');
    });
    if (!brand) {
      var logoLink = header.querySelector('nav a[href="/"]');
      if (logoLink) {
        brand = document.createElement('span');
        brand.className = 'pp-brandtext';
        brand.innerHTML = '<div class="pp-wordmark">Profilo<em>Politics</em></div>' +
          '<div class="pp-concept">ONE MAN, ONE VOTE. EACH VOTE COUNTS.</div>';
        logoLink.appendChild(brand);
      }
    }
    if (!bar) header.appendChild(buildBar());
  }
  document.addEventListener('click', closeAll);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
  apply();
  var pending = false;
  var mo = new MutationObserver(function () {
    if (pending) return;
    pending = true;
    setTimeout(function () { pending = false; apply(); }, 300);
  });
  mo.observe(document.documentElement, { childList: true, subtree: true });
  setInterval(apply, 1500);
})();
