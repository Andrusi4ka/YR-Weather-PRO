<img src="docs/icon.svg" width="96" alt="" align="right">

# YR Weather Pro

Weather widgets for WordPress with data from MET Norway (yr.no): current weather, today, 7 or 9 days.

![9 days, compact template](assets/images/screen-12.png)

![Choosing a period and a template, with the preview beside it](docs/screenshot-look.png)

![Your own HTML with tokens](docs/screenshot-template.png)

![Update frequency and custom CSS](docs/screenshot-advanced.png)

![The list of widgets](docs/screenshot-list.png)

![What each role may do](docs/screenshot-roles.png)

## Installation and updates

1. Download `yr-weather-pro.zip` from the latest [release](https://github.com/Andrusi4ka/YR-Weather-PRO/releases).
2. In WordPress go to `Plugins -> Add New -> Upload Plugin`, upload the zip and activate it.
3. Under `YR Weather -> Settings` enter a contact e-mail: MET asks for one in requests.

Newer versions then appear under `Plugins` like any other update. Widgets and settings are kept. After an update a window shows what is new, once for each user who may edit widgets.

Needs WordPress 6.0 and PHP 7.4 or newer.

## A widget

`YR Weather -> Add Weather Widget`. Settings on the left, a live preview on the right: as on a computer, a tablet or a phone, light or dark. Nothing is saved until you press Update, and you are warned before leaving with changes not saved.

- **Location**: a city (with search), coordinates, or the visitor's location from the browser.
- **Look**: the period (current weather, today, 7 or 9 days) and the template: default, compact, your own HTML or JSON.
- **Template**: your own HTML, when that is chosen in Look.
- **Advanced**: how often the forecast is updated, a CSS class and custom CSS.

Put it in a page with its shortcode, `[yr_weather id="123"]`.

Times, dates and days follow the time zone of the widget's place.

### Your own HTML

Tokens such as `{{ temperature }}` are replaced with the forecast's values; a click on one in the list beside the editor puts it in. PHP is not run. The hours of "today" and the days of "7/9 days" have a template of their own, which `{{ hourly_blocks }}` and `{{ daily_blocks }}` repeat.

```html
<div class="my-clock">{{ location-now-time }}</div>
<div class="my-date">{{ weekday }}, {{ date }}</div>
```

### Templates in a theme

A copy of a file from `templates/` in `your-theme/yr-weather-pro/`, with the same name, is used instead of the plugin's. Copies made from older versions keep working.

## Settings

- **General**: the language of the plugin's screens (for you alone; widgets follow the site's language) and the contact e-mail.
- **Weather icons**, **Detail icons**: put your own SVG in the place of a built-in one. It is cleaned of everything that could run, and kept in `wp-content/uploads/yrwp-icons/` or `yrwp-detail-icons/`.
- **Roles**: which roles may edit, add or delete widgets. Administrators always may, and only they open the settings. Own HTML and CSS can be changed only by those WordPress lets put any code on the site (`unfiltered_html`).
- **Info**: where the data comes from and what is stored.

## Where the data comes from

- Forecasts: [MET Norway](https://api.met.no/weatherapi/locationforecast/2.0/documentation), licensed under CC BY 4.0. The ready-made templates show a credit line, which a widget can switch off when the site credits MET elsewhere.
- City search and time zones: [Open-Meteo](https://open-meteo.com/).

A forecast is kept per place and shared by its widgets. When MET does not answer it is left alone for 5 minutes, and the last forecast, up to 6 hours old, is shown meanwhile.

## REST API

Open to everyone, like the widgets themselves:

- `GET /wp-json/yrwp/v1/weather?id=123`: the widget as HTML (`ok`, `html` or `error`).
- `GET /wp-json/yrwp/v1/data?id=123&period=7`: its forecast as JSON; `period` is `current`, `today`, `7` or `9`.

`lat` and `lon` are used only by a widget with the visitor's location, rounded to about 1 km. New places are limited: 20 per visitor and 200 per site in ten minutes (then status 429).

## What is stored

Widgets are posts of the type `yrwp_widget` with their settings in the meta `_yrwp`; options `yrwp_options`, `yrwp_roles`, `yrwp_version`, `yrwp_updated_from`; transients `yrwp_*`. No tables of its own. Deleting the plugin removes all of it, your own icons and widgets in the trash too, on every site of a network.

## Reports to Relevant

Once a day, and when one of Relevant's plugins is installed, updated, activated, deactivated or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

See [beacon/README.md](beacon/README.md).

## For developers

| Where | What |
|---|---|
| `includes/class-yrwp-shortcode.php` | The shortcode: a widget on the site |
| `includes/class-yrwp-forecast.php`, `-met.php`, `-location.php` | The forecast, its requests and cache, the place and its time zone |
| `includes/class-yrwp-settings.php` | A widget's settings: cleaning, saving, reading older ones |
| `includes/class-yrwp-own-html.php`, `includes/own-html/` | Tokens and the HTML to start from |
| `includes/class-yrwp-editor.php`, `-preview.php` | The edit screen and its preview |
| `includes/class-yrwp-roles.php`, `-whats-new.php`, `-icons.php`, `-svg.php` | Roles, the news window, own icons |
| `includes/languages/` | Texts in English, Norwegian and Ukrainian |
| `templates/`, `assets/` | Templates, scripts, styles, icons |
| `tests/` | PHPUnit tests, see [tests/README.md](tests/README.md) |

Files stay within 400 lines and functions within 60; a test checks it.

To publish a version: raise `Version` and `YRWP_VERSION` in `yr-weather-pro.php`, `Stable tag` and the changelog in `readme.txt` (its text is also the "What's new" window), commit, then push a tag `vX.Y.Z`. The release workflow runs the tests, builds `yr-weather-pro.zip` and `update.json` (`.github/update-json.php`) and attaches both to the release. Sites read `update.json`, not GitHub's API, which allows only 60 requests an hour from one server. A git working copy is never offered updates.

Changes: [readme.txt](readme.txt); versions before 9: [docs/HISTORY.md](docs/HISTORY.md).
