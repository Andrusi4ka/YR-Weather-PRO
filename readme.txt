=== YR Weather Pro ===
Contributors: andrusi4ka
Tags: weather, forecast, yr, met norway, widget
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 9.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Weather widgets with data from MET Norway (yr.no): current weather, today, 7 or 9 days, with ready-made, manual or JSON templates.

== Description ==

YR Weather Pro adds a "YR Weather" menu where administrators, and the roles they choose, create weather widgets and place them with `[yr_weather id="123"]`.

* Any number of widgets, each with its own location: coordinates, a city (with search) or the visitor's location from the browser.
* Periods: current weather, today, 7 days, 9 days.
* Templates: default, compact, manual (your own HTML with tokens) and JSON.
* A live preview beside the settings, as on a computer, a tablet or a phone.
* Custom texts, CSS class and CSS per widget.
* What each role may do: edit, add or delete widgets.
* Own SVG icons from `wp-content/uploads/yrwp-icons/`, theme template overrides in `your-theme/yr-weather-pro/`.
* One cached forecast per place, shared by its widgets; texts in English, Norwegian and Ukrainian, following the WordPress language.

Weather data: [MET Norway](https://www.met.no/), licensed under CC BY 4.0 (the default templates show a credit line, which each widget can switch off). City search and time zones: [Open-Meteo](https://open-meteo.com/).

Bundles [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5 (MIT).

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

== Installation ==

1. Download `yr-weather-pro.zip` from the latest release on https://github.com/Andrusi4ka/YR-Weather-PRO/releases.
2. In WordPress go to Plugins > Add New > Upload Plugin and upload the zip, then activate it.
3. Under YR Weather > Settings enter a contact e-mail (MET asks for one in requests).
4. Add a widget, choose its location and template, and paste its shortcode into a page.

Later versions are offered under Plugins like any other update.

== Frequently Asked Questions ==

= What is removed when I delete the plugin? =

Everything it stored: its settings, all weather widgets (those in the trash too), your own icons in the uploads folder and the cached forecasts, on every site of a network.

= Where do updates come from? =

From this plugin's GitHub releases. The plugin header's "Update URI" stops WordPress from offering a wordpress.org plugin of the same folder name.

== Changelog ==

= 9.3.0 =
* New edit screen for a widget: Location, Look, Template and Advanced, pictures of the templates to choose from, and a live preview on a computer, a tablet or a phone, light or dark.
* The list of widgets shows where each one is, how it looks and whether it is on. Icons and Info are now tabs under Settings.
* Roles: under Settings > Roles administrators choose which roles may edit, add or delete widgets. Own HTML and CSS stay with those WordPress lets put any code on the site.
* Ukrainian, Norwegian or English for your own settings screens, whatever the site's language.
* A warning before you leave a widget or the settings with changes not saved, and this window with the news after an update.
* Times, dates and the days of a forecast follow the place's own time zone, also "Updated", which used the site's.
* Widgets of the same place share one request to MET Norway. When MET does not answer, the last forecast is shown and pages no longer wait.
* Fixed: saving a widget on WordPress 7.2 broke the classes and styles in your own HTML. Templates it broke are repaired when they are shown; a second class or a style that was lost has to be written again.
* Fixed: a widget with the visitor's location and your own HTML or JSON stayed at "Loading", as did any visitor widget on a page kept in a cache for a day.
* Fixed: a widget in the trash was still shown; custom CSS with "<" was cut off.
* Security: own SVG icons are cleaned more strictly, and one visitor can no longer make the site fetch forecasts for any number of made-up places.
* Deleting the plugin removes everything it stored, also widgets in the trash and your own icons, on every site of a network.

= 9.2.0 =
* Norwegian texts with å, æ and ø, on the site ("Søndag", "Tåke", "Snø") and in the admin.
* Editing a widget: the remaining English texts are translated into Norwegian and Ukrainian.
* Reports to Relevant: the site tells Relevant AS which version of YR Weather Pro it has and when it is installed, updated, switched on or off or deleted, so Relevant knows where an update is needed, and can update it from afar. No widgets, visitor locations or contact e-mail are sent; what is sent is listed in the plugin's description. The widgets work as before.
* Updates: the site reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.

= 9.1.1 =
* "Settings" link next to Deactivate in the Plugins list.

= 9.1.0 =
* Removed the access key: the plugin works as soon as it is activated (weather, city search, REST). A key saved by an older version is ignored and dropped on the next settings save.
* Removed the language setting: texts follow the WordPress language (the user's in the admin, the site's on the site); Ukrainian and Norwegian have their own texts, other languages get English.
* New widget setting "Data credit": the MET Norway credit line can be switched off per widget (on by default, also for existing widgets).
* Icons page: both tables show the manual template placeholder; the outdated note about matching file names is gone (an uploaded SVG can have any name).
* Fixed: the time zone of a widget at fixed coordinates was never found (the Open-Meteo address used does not exist); it now comes from Open-Meteo's forecast API.

= 9.0.0 =
* Updates from GitHub releases, shown under Plugins like any other update.
* Security: the REST endpoints take coordinates only for widgets in visitor location mode, rounded to about 1 km, so they can no longer be used to make the site fetch and cache forecasts for any number of places.
* Security: weather widgets (with their CSS and templates) can be created and edited by administrators only; before, any user who could write posts could.
* Fixed: custom CSS turned ">" into "&gt;", breaking child selectors. CSS saved that way is repaired when shown.
* The stylesheets and script load only on pages with a weather widget, not on every page.
* Default templates show a "MET Norway" credit line, as the data licence asks.
* Loading and error texts on the site follow the plugin language.
* Template previews in the admin are animated WebP instead of GIF: the plugin is about 18 MB smaller.
* Fixed: a visitor location widget with a manual or JSON template closed a tag it had not opened.
* The cached time zones are removed when the plugin is deleted.
* Code cleanup.

= 8.4 =
* Last version before GitHub releases.
