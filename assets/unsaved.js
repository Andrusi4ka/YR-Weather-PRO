/* Asks before a widget's edit screen or the settings are left with changes not saved. */
jQuery(function ($) {
  const $form = $('#post:has(.yrwp-editor), .yrwp-settings__fields').first();
  if (!$form.length) return;

  function state() {
    return ($form.is('#post') ? $form.find('.yrwp-editor :input, #title') : $form).serialize();
  }

  const saved = state();
  let leaving = false;

  $form.on('submit', function () {
    leaving = true;
    // Still here: something else stopped the form.
    window.setTimeout(function () { leaving = false; }, 4000);
  });

  window.addEventListener('beforeunload', function (e) {
    if (leaving || state() === saved) return;
    e.preventDefault();
    e.returnValue = ''; // Older browsers ask only then; the text is the browser's own.
  });
});
