/* The preview beside a widget's settings (class-yrwp-preview.php): the form's
   values, saved or not, drawn again after each change. The page is drawn at
   the device's size and scaled down to the column. */
jQuery(function ($) {
  const $editor = $('.yrwp-editor');
  const $preview = $editor.find('.yrwp-preview');
  if (!$preview.length) return;

  const devices = $preview.data('devices');
  const stage = $preview.find('.yrwp-preview__stage')[0];
  const frame = $preview.find('.yrwp-preview__frame')[0];
  const $drawings = $preview.find('.yrwp-preview__device');
  const $turn = $preview.find('.yrwp-preview__turn');
  const $dark = $preview.find('.yrwp-preview__dark');

  /* Kept for the next visit, in this browser only */

  const STORE = 'yrwp-preview';
  let state = {};
  try {
    state = JSON.parse(window.localStorage.getItem(STORE)) || {};
  } catch (e) { /* Private window: starts as new. */ }
  state = { device: devices[state.device] ? state.device : 'desktop', turned: state.turned || {}, dark: !!state.dark };

  function keep() {
    try {
      window.localStorage.setItem(STORE, JSON.stringify(state));
    } catch (e) { /* See above. */ }
  }

  /* The frame in its device */

  function fit() {
    const width = stage.clientWidth;
    if (!width) return; // The box is closed: fitted when it opens.

    const device = devices[state.device];
    const canTurn = state.device !== 'desktop';
    const turned = canTurn && !!state.turned[state.device];
    const unit = device.size[0] / device.screen[2];
    const upright = [device.drawing[0] * unit, device.drawing[1] * unit];
    const outer = turned ? [upright[1], upright[0]] : upright;
    // A quarter turn clockwise takes a point (x, y) to (height - y, x).
    const offset = turned
      ? [(device.drawing[1] - device.screen[1] - device.screen[3]) * unit, device.screen[0] * unit]
      : [device.screen[0] * unit, device.screen[1] * unit];
    const height = Math.max(300, window.innerHeight - 190);
    const scale = Math.min(1, width / outer[0], height / outer[1]);
    const left = (width - outer[0] * scale) / 2;

    Object.assign(frame.style, {
      width: device.size[turned ? 1 : 0] + 'px',
      height: device.size[turned ? 0 : 1] + 'px',
      left: left + offset[0] * scale + 'px',
      top: offset[1] * scale + 'px',
      borderRadius: device.radius * unit + 'px',
      transform: 'scale(' + scale + ')',
    });
    $drawings.each(function () {
      this.hidden = this.dataset.device !== state.device;
      Object.assign(this.style, {
        width: upright[0] * scale + 'px',
        height: upright[1] * scale + 'px',
        left: left + (turned ? outer[0] * scale : 0) + 'px',
        transform: turned ? 'rotate(90deg)' : '',
      });
    });
    stage.style.height = Math.ceil(outer[1] * scale) + 'px';

    $turn.prop('disabled', !canTurn).attr('aria-pressed', turned);
    $preview.find('[data-device]').filter('button').each(function () {
      $(this).attr('aria-pressed', this.dataset.device === state.device);
    });
  }

  function darken() {
    $dark.attr('aria-pressed', state.dark);
    $preview.toggleClass('is-dark', state.dark);
    const page = frame.contentDocument;
    if (page && page.documentElement) page.documentElement.classList.toggle('yrwp-dark', state.dark);
  }

  $preview.on('click', '.yrwp-preview__devices button', function () {
    state.device = this.dataset.device;
    keep();
    fit();
  });
  $turn.on('click', function () {
    state.turned[state.device] = !state.turned[state.device];
    keep();
    fit();
  });
  $dark.on('click', function () {
    state.dark = !state.dark;
    keep();
    darken();
  });
  $(window).on('resize', fit);
  if (window.ResizeObserver) {
    let width = 0;
    new ResizeObserver(function () {
      if (stage.clientWidth !== width) {
        width = stage.clientWidth;
        fit();
      }
    }).observe(stage);
  }

  /* Its page */

  // Change nothing in the picture: whether it is on, how often it updates, the name of a city not picked yet.
  const UNSEEN = ['yrwp[enabled]', 'yrwp[refresh]', 'yrwp[city_name]'];
  let shown = '';
  let request = null;
  let timer = null;

  function fields() {
    const data = new URLSearchParams();
    $editor.find(':input').serializeArray().forEach(function (item) {
      if (UNSEEN.indexOf(item.name) < 0 && item.name.indexOf('yrwp[') === 0) data.append(item.name, item.value);
    });
    data.append('title', $('#title').val() || '');
    return data;
  }

  function note(name, on) {
    $preview.find('[data-note="' + name + '"]').prop('hidden', !on);
  }

  function syncNotes() {
    const field = function (name) {
      return Number($editor.find('input[name="yrwp[' + name + ']"]').val()) || 0;
    };
    const mode = $editor.find('input[name="yrwp[location_mode]"]:checked').val();
    const prefix = mode === 'city' ? 'city_' : '';
    note('visitor', mode === 'visitor_geo');
    note('no_place', mode !== 'visitor_geo' && !field(prefix + 'lat') && !field(prefix + 'lon'));
    note('off', !$editor.find('input[name="yrwp[enabled]"]').prop('checked'));
  }

  function show(html) {
    const old = frame.contentWindow;
    const scroll = old ? old.scrollY : 0;
    const url = URL.createObjectURL(new Blob([state.dark ? html.replace('<html ', '<html class="yrwp-dark" ') : html], { type: 'text/html' }));
    $(frame).one('load', function () {
      URL.revokeObjectURL(url);
      frame.contentWindow.scrollTo(0, scroll);
      $preview.removeClass('is-loading');
      darken();
    });
    // Replaced, not added to the browser's history: Back still leaves the screen.
    old.location.replace(url);
  }

  function draw(force) {
    clearTimeout(timer);
    syncNotes();
    const data = fields();
    const key = data.toString();
    if (key === shown && !force) return;
    shown = key;

    data.append('action', 'yrwp_preview');
    data.append('post_id', $preview.data('post'));
    data.append('nonce', $preview.data('nonce'));
    if (request) request.abort();
    const mine = new AbortController();
    request = mine;
    $preview.addClass('is-loading');

    window.fetch(YRWP_EDITOR.ajax, { method: 'POST', body: data, credentials: 'same-origin', signal: mine.signal })
      .then(function (answer) {
        if (!answer.ok) throw new Error(answer.status);
        return answer.text();
      })
      .then(function (html) {
        if (request !== mine) return;
        note('failed', false);
        show(html);
      })
      .catch(function () {
        if (request !== mine) return; // A newer one is on its way.
        shown = '';
        $preview.removeClass('is-loading');
        note('failed', true);
      });
  }

  function drawSoon() {
    clearTimeout(timer);
    timer = setTimeout(draw, 700);
  }

  $preview.find('.yrwp-preview__update').on('click', function () {
    draw(true);
  });
  // editor.js: a city picked, the browser's place found.
  $editor.on('yrwp:place', function () {
    draw();
  });
  // Coordinates wait for the whole number: each place is a request to MET.
  $editor.on('change', 'input, select, textarea', function () {
    draw();
  });
  $editor.on('input', 'textarea, input[name="yrwp[custom_class]"], input[name="yrwp[custom_short_text]"]', drawSoon);
  $('#title').on('input', drawSoon);

  // The long text's visual editor writes to its field only on saving.
  function followEditor(editor) {
    editor.on('change keyup', function () {
      editor.save();
      drawSoon();
    });
  }
  if (window.tinymce) window.tinymce.editors.forEach(followEditor);
  $(document).on('tinymce-editor-init', function (e, editor) {
    followEditor(editor);
  });

  fit();
  darken();
  draw();
});
