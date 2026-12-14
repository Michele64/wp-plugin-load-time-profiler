# Plugin-Ladezeit-Profiler (wp-plugin-load-time-profiler)

**Version:** 1.6.1

Developer documentation.

## Purpose

Finds out which plugins slow down login, backend or frontend. Created because of a slow backend (wp-login.php) on a client site.

## Files

| File | Content |
|---|---|
| `wp-plugin-load-time-profiler.php` | Main file, class `PLP_Profiler` (measuring, admin page, benchmark, export), updater initialisation |
| `uninstall.php` | Removes the options `plp_settings`, `plp_samples`, `plp_version`, `plp_bench` |
| `languages/` | `.po`/`.mo` for en_US, da_DK, it_IT, fr_FR (source language German) |
| `lib/plugin-update-checker/` | Plugin Update Checker 6.0 (MIT) for GitHub updates |
| `readme.txt`, `readme-<locale>.txt` | WordPress readme (German) and localized readmes with changelog |
| `release.sh` | Commit, push, GitHub release (only reads the version) |

## How it works

- Registers itself first in `active_plugins` on activation (the `pre_update_option_active_plugins` filter keeps the position).
- `plugin_loaded` / `mu_plugin_loaded` at priority `PHP_INT_MIN` measure the time between two plugin loads.
- Markers on `plugins_loaded`, `after_setup_theme`, `init`, `wp_loaded`, `admin_init`, `shutdown` give the phase analysis.
- Hook measurement wraps the callbacks of selected hooks (`WRAP_HOOKS`) and attributes them to plugin/theme/core.
- Samples (median over `max_samples`) are stored in the option `plp_samples`.

## Timer

- Settings `duration` (minutes, 0 = unlimited) and `until` (Unix timestamp). The timer (re)starts when measuring is switched on, the duration changes or it has run out.
- `PLP_Profiler::maybe_expire()` runs in `boot()`: once `until` has passed it sets `enabled` to 0 and stores `expired_at`, which triggers an admin notice.

- On first activation (no `plp_settings` option yet) `activate()` stores the defaults with `enabled = 1` and `until = now + duration`. Existing installs keep their settings.

## Updater

- Initialised on `init` (priority 20) in the backend and on cron only, so measurements are not skewed.
- Repository: `https://github.com/Michele64/wp-plugin-load-time-profiler/`, branch `main`, release assets enabled.
- Optional constant `PLP_GITHUB_TOKEN` (fine-grained PAT, contents: read-only).
- A result filter replaces the "View details" sections with `readme-<locale>.txt` when present.

## Release ZIP

The release asset must contain the folder `wp-plugin-load-time-profiler/` (without a version number). `.gitattributes` keeps docs and scripts out of the git archive; `release.sh` builds `wp-plugin-load-time-profiler.zip` from it.

## Versioning

major.minor.patch (x.0.0 / 0.x.0 / 0.0.x). Update the changelog in `readme.txt` and all `readme-<locale>.txt` files with every change.
