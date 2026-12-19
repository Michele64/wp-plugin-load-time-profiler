=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Measures the load time of each plugin and shows where time is lost on login and in the backend.

== Description ==
On activation the plugin moves itself to the first position in the load order and uses the plugin_loaded hook to measure how long each plugin takes to load (including the number of PHP files included). A request is also broken down into phases (before plugins, plugins_loaded, theme, init, wp_loaded, admin_init, rest). The median over the stored samples is shown under Tools → Load Time Profiler. Further features: per-plugin hook measurement, OPcache status, server benchmark (CPU, filesystem, database) and export as JSON/CSV.

== Installation ==

1. Download the latest ZIP from the [GitHub repository](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Upload it under Plugins → Add New → Upload Plugin and activate it
3. Switch measuring on under Tools → Load Time Profiler

Updates are delivered automatically via the GitHub repository.

== Upgrade Notice ==

= 1.5.0 =
New plugin folder and file name (wp-plugin-load-time-profiler). Deactivate and delete the old plugin, then activate the new one.

== Changelog ==
= 1.6.5 =
* Fixed a hardcoded German string in the OPcache status ("MB von") that could not be translated; the memory row is now fully translatable.
* "Requires at least" raised to WordPress 5.3, as the timer notices use wp_date() (available since WordPress 5.3).
* Removed dead code: the mu_plugin_loaded hook never fires for a regular plugin, so must-use plugins are only covered by the "before" phase.
* Removed an empty file that was accidentally included in the release ZIP.
* CSV export: fputcsv() now passes the escape parameter explicitly (relying on its default is deprecated as of PHP 8.4).

= 1.6.4 =
* Added translations for Spanish, Portuguese (Brazil), Dutch, Polish, Japanese and Chinese (Simplified). The "View details" popup now also falls back to the same language (e.g. de_AT shows the German text). "Tested up to" raised to WordPress 7.2.

= 1.6.3 =
* The export now clearly applies the selection made in the results (request type): the export buttons name it, a note explains it and the file name contains the request type.

= 1.6.2 =
* Source language is now English (display name: Plugin Load Time Profiler); German is now provided as a translation (de_DE). Untranslatable OPcache placeholders ('not set', 'empty', 'unreadable') are now translatable.

= 1.6.1 =
* New: on first installation measuring starts automatically (with the default timer of 1 hour). Updates keep the existing settings unchanged.

= 1.6.0 =
* New: selectable timer for measuring (5/15/30 minutes, 1/3/24 hours or unlimited). When it runs out, measuring switches itself off and no longer uses resources; a notice in the backend shows this.

= 1.5.0 =
* New: automatic updates via GitHub releases (Plugin Update Checker). Optionally authenticate with the PLP_GITHUB_TOKEN constant in wp-config.php.
* Plugin URI in the header points to the GitHub repository.
* Renamed to the English slug wp-plugin-load-time-profiler (folder, file, text domain, admin page). The display name stays German.
* Localized readme files (en_US, da_DK, it_IT, fr_FR) for the "View details" popup.
