/* pp-newsletter-link.js v3 (2026-12-20) - newsletter buttons go to the paid newsletter page.
   v2: footer label "Join Free Newsletter" becomes "Join Newsletter" (the newsletter
   costs $4.99/month, so "Free" is wrong). The bundle renders the old label; this
   script rewrites it as the page renders and the click handler accepts both.
   v3: article-body Member News links to /join/ are repointed to the paid
   newsletter page; their visible words are unchanged. Admin screens untouched.
*/
(function () {
  'use strict';
  if (/^\/admin\b/.test(location.pathname)) return;
  var MEMBER = 'https://profilopolitics.com/newsletter/?utm_source=blog-article-membernews&utm_medium=promotion&utm_campaign=newsletter-launch';
  function clean() {
    var els = document.querySelectorAll('button, a');
    for (var i = 0; i < els.length; i++) {
      var t = (els[i].textContent || '').replace(/\s+/g, ' ').trim();
      if (t === 'Join Free Newsletter') {
        // replace only the text nodes so any inner markup survives
        var walker = document.createTreeWalker(els[i], NodeFilter.SHOW_TEXT, null, false);
        var node;
        while ((node = walker.nextNode())) {
          if (node.nodeValue.indexOf('Join Free Newsletter') !== -1) {
            node.nodeValue = node.nodeValue.replace('Join Free Newsletter', 'Join Newsletter');
          }
        }
        if ((els[i].textContent || '').replace(/\s+/g, ' ').trim() === 'Join Free Newsletter') {
          els[i].textContent = 'Join Newsletter';
        }
      }
    }
    var links = document.querySelectorAll('a[href="/join/"], a[href="https://profilopolitics.com/join/"]');
    for (var j = 0; j < links.length; j++) {
      links[j].setAttribute('href', MEMBER);
    }
  }
  clean();
  var mo = new MutationObserver(function () { clean(); });
  function start() {
    if (document.body) mo.observe(document.body, { childList: true, subtree: true });
    clean();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
  document.addEventListener('click', function (ev) {
    var el = (ev.target && ev.target.closest) ? ev.target.closest('button, a') : null;
    if (!el) return;
    var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
    var src = null;
    if (t === 'Newsletter') src = 'blog-article';
    else if (t === 'Join Free Newsletter' || t === 'Join Newsletter') src = 'blog-footer';
    if (!src) return;
    ev.preventDefault();
    ev.stopPropagation();
    if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
    window.location.href = 'https://profilopolitics.com/newsletter/?utm_source=' + src +
      '&utm_medium=promotion&utm_campaign=newsletter-launch';
  }, true);
})();
