/* The widget list, the shortcode box and the settings page. */
jQuery(function ($) {
  function toast(message) {
    let $toast = $('#yrwp-admin-toast');
    if (!$toast.length) {
      $toast = $('<div id="yrwp-admin-toast" class="yrwp-admin-toast" role="status"></div>').appendTo('body');
    }
    $toast.text(message).addClass('is-visible');
    window.clearTimeout(toast.timer);
    toast.timer = window.setTimeout(function () {
      $toast.removeClass('is-visible');
    }, 1800);
  }

  // Where the browser has no clipboard for us (a site without HTTPS).
  function copyByHand(text) {
    const $field = $('<input type="text" class="screen-reader-text" aria-hidden="true">').val(text).appendTo('body');
    $field.trigger('focus').trigger('select');
    document.execCommand('copy');
    $field.remove();
  }

  $(document).on('click', '.yrwp-copy-shortcode', function () {
    const text = String($(this).data('shortcode'));
    const done = function () { toast(YRWP_ADMIN.copied); };
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(done, function () {
        copyByHand(text);
        done();
      });
    } else {
      copyByHand(text);
      done();
    }
  });

  // Choosing a file is enough: it is uploaded at once.
  $('.yrwp-icon-file').on('change', function () {
    if (this.files.length) this.form.submit();
  });

  $('.yrwp-icon-reset').on('click', function () {
    return window.confirm(YRWP_ADMIN.confirmReset);
  });

  // Adding and deleting need editing (class-yrwp-roles.php).
  $('.yrwp-roles').on('change', 'input', function () {
    const $boxes = $(this).closest('tr').find('input');
    if (this.dataset.action === 'edit') {
      if (!this.checked) $boxes.prop('checked', false);
    } else if (this.checked) {
      $boxes.filter('[data-action="edit"]').prop('checked', true);
    }
  });
});
