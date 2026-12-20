# Plugin Load Time Profiler (wp-plugin-load-time-profiler)

**Version:** 1.6.5

WordPress plugin that measures how long each plugin takes to load and shows where time is lost on login and in the backend. The admin UI is English by default (source language) and ships with German, Danish, Italian, French, Spanish, Portuguese (Brazil), Dutch, Polish, Japanese and Chinese (Simplified) translations.

## Features

- Load time per plugin (including the number of included PHP files) via the `plugin_loaded` hook
- Request phase analysis (before plugins, `plugins_loaded`, theme, `init`, `wp_loaded`, `admin_init`, rest)
- Hook measurement per plugin, theme and core (can be switched off)
- OPcache status and ini values
- Server benchmark (CPU, filesystem, database)
- Export of the samples as JSON and CSV; the export applies the request type selected in the results
- Median evaluation under **Tools → Load Time Profiler**
- Selectable timer (5/15/30 minutes, 1/3/24 hours or unlimited): measuring switches itself off when it runs out, so it stops using resources
- Measuring starts automatically on first installation (default timer: 1 hour)
- Automatic updates via GitHub releases

## Installation

1. Download the ZIP from the latest [release](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Upload it under **Plugins → Add New → Upload Plugin** and activate it
3. Switch measuring on under **Tools → Load Time Profiler**

On activation the plugin moves itself to the first position in the load order.

## Automatic updates

Updates are delivered through GitHub releases using the Plugin Update Checker 6.0 (bundled in `lib/`). On 403 errors (API rate limit) or for a private repository, define a fine-grained personal access token (*Contents: read-only*, this repository only) in `wp-config.php`:

```php
define( 'PLP_GITHUB_TOKEN', 'github_pat_...' );
```

## Translations

English (source language), German, Danish, Italian, French, Spanish, Portuguese (Brazil), Dutch, Polish, Japanese, Chinese (Simplified). The "View details" popup uses `readme-<locale>.txt` when available (`readme.txt` is the English default).

## Versioning

`major.minor.patch` — major x.0.0 (breaking changes), minor 0.x.0 (new features), patch 0.0.x (bug fixes). The version is kept in `wp-plugin-load-time-profiler.php` (header and `PLP_VERSION`), `readme.txt`, `readme-<locale>.txt`, `README.md` and `wp-plugin-load-time-profiler.md`.

## Release

```bash
./release.sh          # reads the version, asks, commits, pushes, creates the GitHub release
./release.sh --yes    # without confirmation
```

`release.sh` never modifies tracked files; update the version in all files first. It leaves the release ZIP as `<slug>-<version>.zip` in the parent folder (project folder, gitignored). Requires `git` and `gh` (logged in).

## Changelog

See [readme.txt](readme.txt).

## License

GPL-2.0-or-later
