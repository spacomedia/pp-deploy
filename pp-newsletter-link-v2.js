/* ProfiloPolitics — Newsletter buttons go to the paid newsletter page.
   The site has no Newsletter link in its markup: the header, mobile menu
   and footer buttons live inside the built React bundle and open the old
   free-signup modal. Rather than patch a minified bundle, this catches
   those exact buttons before React sees the click and sends the reader
   to /newsletter/ with a source tag, so we can tell blog signups apart
   from Instagram or Telegram ones. Removing this one script tag from
   index.html restores the old modal exactly.
   v2 (2026-12-20, Profilo's pick): the bundle's footer button still
   says "Join Free Newsletter", but the newsletter is $4.99 a month.
   This takes the word "Free" out of that button as it renders, so it
   reads "Join Newsletter", and the click handler accepts both labels.
   Admin screens are never touched. */
(function () {
  if (window.__ppNewsletterLink) return;
  window.__ppNewsletterLink = true;
  if (location.pathname.indexOf('/admin') === 0) return;

  function cleanLabel() {
    var els = document.querySelectorAll('button,a');
    for (var i = 0; i < els.length; i++) {
      var el = els[i];
      var label = (el.textContent || '').replace(/\s+/g, ' ').trim();
      if (label !== 'Join Free Newsletter') continue;
      var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
      var node, done = false;
      while ((node = walker.nextNode())) {
        if (node.nodeValue.indexOf('Join Free Newsletter') !== -1) {
          node.nodeValue = node.nodeValue.replace('Join Free Newsletter', 'Join Newsletter');
          done = true;
        }
      }
      if (!done) el.textContent = 'Join Newsletter';
    }
  }
  cleanLabel();
  if (window.MutationObserver && document.documentElement) {
    var queued = false;
    new MutationObserver(function () {
      if (queued) return;
      queued = true;
      setTimeout(function () { queued = false; cleanLabel(); }, 50);
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  document.addEventListener('click', function (ev) {
    if (location.pathname.indexOf('/admin') === 0) return;
    var el = ev.target.closest ? ev.target.closest('button,a') : null;
    if (!el) return;
    var label = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (label !== 'Newsletter' && label !== 'Join Free Newsletter' && label !== 'Join Newsletter') return;
    ev.preventDefault(); ev.stopPropagation(); ev.stopImmediatePropagation();
    var where = el.closest('footer') ? 'blog-footer'
              : location.pathname.indexOf('/article/') === 0 ? 'blog-article' : 'blog-header';
    location.href = '/newsletter/?utm_source=' + where + '&utm_medium=promotion&utm_campaign=newsletter-launch';
  }, true);
})();
