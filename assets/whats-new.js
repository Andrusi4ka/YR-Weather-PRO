/* The "What's new" window (class-yrwp-whats-new.php): opens by itself on the
   plugin's screens, from the notice on the Dashboard. Closing it, or the
   notice, marks the version as seen for this user. */
jQuery(function ($) {
  const $news = $('.yrwp-news').appendTo(document.body);
  const $notice = $('.yrwp-news-notice');
  let opener = null;
  let told = false;
  if (!$news.length) return;

  function seen() {
    if (told) return;
    told = true;
    $.post(YRWP_NEWS.ajax, { action: YRWP_NEWS.action, nonce: YRWP_NEWS.nonce });
  }

  function open() {
    opener = document.activeElement;
    $news.prop('hidden', false);
    $('body').addClass('yrwp-news-open');
    $news.find('.yrwp-news__done').trigger('focus');
  }

  function close() {
    $news.prop('hidden', true);
    $('body').removeClass('yrwp-news-open');
    $notice.remove();
    seen();
    if (opener && document.body.contains(opener)) opener.focus();
  }

  $news.on('click', '.yrwp-news__done, .yrwp-news__close, .yrwp-news__backdrop', close);
  $news.on('keydown', function (e) {
    if (e.key === 'Escape') close();
    if (e.key !== 'Tab') return;
    // The focus stays in the window.
    const $stops = $news.find('a, button');
    const end = e.shiftKey ? $stops[0] : $stops[$stops.length - 1];
    if (document.activeElement === end) {
      e.preventDefault();
      $stops[e.shiftKey ? $stops.length - 1 : 0].focus();
    }
  });

  $notice.on('click', '.yrwp-news-open', open);
  $notice.on('click', '.notice-dismiss', seen);

  // wp_localize_script() makes strings of it: '1' or ''.
  if (YRWP_NEWS.opens) open();
});
