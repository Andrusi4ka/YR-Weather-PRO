/* The widget's edit screen: its menu, what is shown for the chosen place, period
   and template, code editors with tokens, city search. */
jQuery(function ($) {
  const $editor = $('.yrwp-editor');
  if (!$editor.length) return;

  const texts = YRWP_EDITOR.texts;
  const editors = {};
  const storageKey = 'yrwp-tab-' + $editor.data('widget');

  /* Tabs */

  function showTab(name) {
    const $tab = $('#yrwp-tab-' + name);
    if (!$tab.length || $tab.prop('disabled')) name = 'location';
    $editor.find('.yrwp-tab').each(function () {
      const on = this.id === 'yrwp-tab-' + name;
      $(this).attr({ 'aria-selected': on, tabindex: on ? 0 : -1 });
    });
    $editor.find('.yrwp-panel').each(function () {
      $(this).toggleClass('is-active', this.id === 'yrwp-panel-' + name);
    });
    try {
      window.sessionStorage.setItem(storageKey, name);
    } catch (e) { /* Private window: the tab is just not remembered. */ }
    startEditors();
  }

  $editor.on('click', '.yrwp-tab', function () {
    showTab(this.id.replace('yrwp-tab-', ''));
  });

  $editor.on('keydown', '.yrwp-tab', function (e) {
    const step = { ArrowDown: 1, ArrowUp: -1 }[e.key];
    if (!step) return;
    e.preventDefault();
    const $tabs = $editor.find('.yrwp-tab').filter(function () { return !this.disabled; });
    $tabs.eq(($tabs.index(this) + step) % $tabs.length).trigger('focus').trigger('click');
  });

  /* What belongs to the chosen place, period and template */

  function chosen(name) {
    return String($editor.find('input[name="' + name + '"]:checked').val() || '');
  }

  function update() {
    const period = chosen('yrwp[period]') || 'current';
    const now = {
      location: chosen('yrwp[location_mode]'),
      periods: period,
      templates: chosen('yrwp[template_map][' + period + ']').replace(period + '-', '') || 'default',
    };
    $('#yrwp-tab-template').prop('disabled', now.templates !== 'manual');
    $editor.find('[data-location], [data-periods], [data-templates]').each(function () {
      const el = this;
      el.hidden = Object.keys(now).some(function (key) {
        return el.dataset[key] !== undefined && el.dataset[key].split(' ').indexOf(now[key]) < 0;
      });
    });
    startEditors();
  }

  $editor.on('change', 'input[type="radio"]', update);

  /* Code editors: started when first seen, hidden ones cannot measure themselves */

  function startEditors() {
    $editor.find('.yrwp-code:visible').each(function () {
      const textarea = $(this).find('textarea')[0];
      const settings = YRWP_EDITOR[$(this).data('mode')];
      if (editors[textarea.id]) {
        editors[textarea.id].refresh();
      } else if (settings && window.wp && wp.codeEditor) {
        editors[textarea.id] = wp.codeEditor.initialize(textarea, settings).codemirror;
        editors[textarea.id].setOption('readOnly', textarea.readOnly);
        // The field follows, for the preview (preview.js).
        editors[textarea.id].on('change', function (editor) {
          editor.save();
          $(textarea).trigger('input');
        });
      }
    });
  }

  $editor.on('click', '.yrwp-token', function () {
    const id = $(this).data('editor');
    const token = $(this).text();
    const textarea = document.getElementById(id);
    if (textarea.readOnly) return;
    if (editors[id]) {
      editors[id].replaceSelection(token);
      editors[id].focus();
      return;
    }
    textarea.setRangeText(token, textarea.selectionStart, textarea.selectionEnd, 'end');
    textarea.focus();
  });

  /* Place */

  const $city = $editor.find('.yrwp-city');
  const $status = $editor.find('.yrwp-city-status');
  const fields = ['city_lat', 'city_lon', 'city_timezone'];
  const field = function (name) {
    return $editor.find('input[name="yrwp[' + name + ']"]');
  };
  const read = function () {
    return { label: $city.val(), values: fields.map(function (name) { return field(name).val(); }) };
  };
  let picked = read();
  let timer = null;
  let asked = 0;

  function setCity(values) {
    fields.forEach(function (name, i) { field(name).val(values[i]); });
    const isSet = values[0] !== '' && values[1] !== '';
    $status.toggleClass('is-set', isSet).text(isSet ? values[0] + ', ' + values[1] : texts.pick);
  }

  function closeList() {
    $editor.find('.yrwp-city-dd').remove();
  }

  function showCities(results) {
    closeList();
    const $list = $('<div class="yrwp-city-dd"></div>');
    results.forEach(function (city) {
      $('<button type="button" class="yrwp-city-item"></button>').text(city.label).on('click', function () {
        $city.val(city.label);
        setCity([String(city.lat), String(city.lon), city.timezone || '']);
        picked = read();
        closeList();
        $city.trigger('focus');
        $editor.trigger('yrwp:place');
      }).appendTo($list);
    });
    if (!results.length) $list.append($('<p></p>').text(texts.noCity));
    $city.after($list);
  }

  $city.on('input', function () {
    const q = $city.val().trim();
    // Other text than the city picked: its position no longer holds.
    setCity($city.val() === picked.label ? picked.values : ['', '', '']);
    clearTimeout(timer);
    asked += 1;
    if (q.length < 2) return closeList();
    const mine = asked;
    timer = setTimeout(function () {
      $.get(YRWP_EDITOR.ajax, { action: 'yrwp_city_search', nonce: YRWP_EDITOR.nonce, q: q })
        .done(function (answer) {
          if (mine === asked) showCities(answer && answer.success ? answer.data.results || [] : []);
        })
        .fail(function () {
          if (mine === asked) showCities([]);
        });
    }, 250);
  });

  $city.on('keydown', function (e) {
    const $items = $editor.find('.yrwp-city-item');
    // Enter would save the whole widget before a city is picked.
    if (e.key === 'Enter') {
      e.preventDefault();
      $items.first().trigger('click');
    } else if (e.key === 'ArrowDown' && $items.length) {
      e.preventDefault();
      $items.first().trigger('focus');
    } else if (e.key === 'Escape') {
      closeList();
    }
  });

  $editor.on('keydown', '.yrwp-city-item', function (e) {
    const $next = { ArrowDown: $(this).next(), ArrowUp: $(this).prev() }[e.key];
    if (!$next) return;
    e.preventDefault();
    ($next.length ? $next : $city).trigger('focus');
  });

  $(document).on('click', function (e) {
    if (!$(e.target).closest('.yrwp-city-field').length) closeList();
  });

  $editor.find('.yrwp-use-browser-geo').on('click', function () {
    if (!navigator.geolocation) return window.alert(texts.geoUnsupported);
    navigator.geolocation.getCurrentPosition(function (position) {
      field('lat').val(position.coords.latitude.toFixed(6));
      field('lon').val(position.coords.longitude.toFixed(6));
      $editor.trigger('yrwp:place');
    }, function () {
      window.alert(texts.geoDenied);
    });
  });

  update();
  let last = '';
  try {
    last = window.sessionStorage.getItem(storageKey);
  } catch (e) { /* See showTab(). */ }
  showTab(last || 'location');
});
