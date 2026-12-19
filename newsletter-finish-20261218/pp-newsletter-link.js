/* ProfiloPolitics — Newsletter buttons go to the paid newsletter page.
   The site has no Newsletter link in its markup: the header, mobile menu
   and footer buttons live inside the built React bundle and open the old
   free-signup modal. Rather than patch a minified bundle, this catches
   those exact buttons before React sees the click and sends the reader
   to /newsletter/ with a source tag, so we can tell blog signups apart
   from Instagram or Telegram ones. Removing this one script tag from
   index.html restores the old modal exactly.
   Admin screens are never touched. */
(function () {
  if (window.__ppNewsletterLink) return;
  window.__ppNewsletterLink = true;
  document.addEventListener('click', function (ev) {
    if (location.pathname.indexOf('/admin') === 0) return;
    var el = ev.target.closest ? ev.target.closest('button,a') : null;
    if (!el) return;
    var label = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (label !== 'Newsletter' && label !== 'Join Free Newsletter') return;
    ev.preventDefault(); ev.stopPropagation(); ev.stopImmediatePropagation();
    var where = el.closest('footer') ? 'blog-footer'
              : location.pathname.indexOf('/article/') === 0 ? 'blog-article' : 'blog-header';
    location.href = '/newsletter/?utm_source=' + where + '&utm_medium=promotion&utm_campaign=newsletter-launch';
  }, true);
})();
