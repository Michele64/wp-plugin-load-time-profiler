# Plugin Load Time Profiler (wp-plugin-load-time-profiler)

**Version:** 1.6.5

Entwicklerdokumentation. Deutscher Anzeigename in der Übersetzung: „Plugin-Ladezeit-Profiler“.

## Zweck

Findet heraus, welche Plugins Login, Backend oder Frontend verlangsamen. Entstanden wegen eines langsamen Backends (wp-login.php) auf einer Kundenseite.

## Dateien

| Datei | Inhalt |
|---|---|
| `wp-plugin-load-time-profiler.php` | Hauptdatei, Klasse `PLP_Profiler` (Messung, Admin-Seite, Benchmark, Export), Initialisierung des Updaters |
| `uninstall.php` | Entfernt die Optionen `plp_settings`, `plp_samples`, `plp_version`, `plp_bench` |
| `languages/` | `.po`/`.mo` für de_DE, da_DK, it_IT, fr_FR, es_ES, pt_BR, nl_NL, pl_PL, ja, zh_CN (Ausgangssprache Englisch) |
| `lib/plugin-update-checker/` | Plugin Update Checker 6.0 (MIT) für GitHub-Updates |
| `readme.txt`, `readme-<locale>.txt` | WordPress-Readme (Englisch) und lokalisierte Readmes mit Changelog |
| `release.sh` | Commit, Push, GitHub-Release (liest die Version nur) |

## Funktionsweise

- Sortiert sich bei der Aktivierung an die erste Stelle von `active_plugins` (der Filter `pre_update_option_active_plugins` hält die Position).
- `plugin_loaded` mit Priorität `PHP_INT_MIN` misst die Zeit zwischen zwei Plugin-Ladevorgängen. Must-use-Plugins laden davor und erscheinen nur in der Phase „before“ (der Hook `mu_plugin_loaded` feuert, bevor reguläre Plugins geladen werden, und ist von hier aus nicht erreichbar).
- Marker bei `plugins_loaded`, `after_setup_theme`, `init`, `wp_loaded`, `admin_init`, `shutdown` liefern die Phasenanalyse.
- Die Hook-Messung umschließt die Callbacks ausgewählter Hooks (`WRAP_HOOKS`) und ordnet sie Plugin/Theme/Kern zu.
- Die Messungen (Median über `max_samples`) liegen in der Option `plp_samples`.
- Export: `handle_export()` übernimmt den in der Auswertung gewählten Anfragetyp (`type`-Parameter); die Export-Schaltflächen nennen die Auswahl, der Dateiname enthält den Typ, im JSON steht `filter_type`.

## Sprachen

Ausgangssprache der UI-Texte ist Englisch. `load_textdomain()` lädt die mitgelieferte Übersetzung anhand der Sprache (de, da, it, fr, es, pt, nl, pl, ja und zh_CN) aus `languages/`; für Englisch wird keine Datei benötigt. Neue Texte immer auf Englisch in `__()` / `esc_html__()` schreiben und danach `.pot`, `.po` und `.mo` für alle Sprachen ergänzen.

## Timer

- Einstellungen `duration` (Minuten, 0 = unbegrenzt) und `until` (Unix-Zeitstempel). Der Timer startet (neu), wenn die Messung eingeschaltet, die Dauer geändert oder der Timer abgelaufen ist.
- `PLP_Profiler::maybe_expire()` läuft in `boot()`: Ist `until` überschritten, setzt es `enabled` auf 0 und speichert `expired_at`, was einen Hinweis im Backend auslöst.
- Bei der ersten Aktivierung (noch keine Option `plp_settings`) speichert `activate()` die Standardwerte mit `enabled = 1` und `until = jetzt + duration`. Bestehende Installationen behalten ihre Einstellungen.

## Updater

- Wird bei `init` (Priorität 20) nur im Backend und bei Cron initialisiert, damit die Messungen nicht verfälscht werden.
- Repository: `https://github.com/Michele64/wp-plugin-load-time-profiler/`, Branch `main`, Release-Assets aktiviert.
- Optionale Konstante `PLP_GITHUB_TOKEN` (Fine-grained PAT, Contents: read-only).
- Ein Ergebnisfilter ersetzt die Abschnitte im Popup „Details ansehen“ durch `readme-<locale>.txt`, sofern vorhanden.

## Release-ZIP

Das Release-Asset muss den Ordner `wp-plugin-load-time-profiler/` (ohne Versionsnummer) enthalten. `.gitattributes` hält Doku und Skripte aus dem Git-Archiv heraus; `release.sh` baut daraus `wp-plugin-load-time-profiler.zip` (GitHub-Asset) und legt zusätzlich eine Kopie als `wp-plugin-load-time-profiler-<version>.zip` im übergeordneten Projektordner ab (Elternverzeichnis des Plugin-Ordners, wegen `*.zip` in `.gitignore` nicht versioniert).

## Versionsverlauf (Auszug)

- **1.6.5** – Fix: hartkodierter deutscher String in der OPcache-Speicherzeile jetzt übersetzbar (neue msgid in .pot/.po/.mo); „Requires at least“ auf 5.3 angehoben (wp_date() ab WP 5.3); toter Code (`mu_plugin_loaded`) und leere Datei `standard` entfernt; `fputcsv()` mit explizitem Escape-Parameter (PHP 8.4).
- **1.6.4** – Übersetzungen für Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch (vereinfacht); `load_textdomain()` und der Details-Popup-Filter (Sprach-Fallback, z. B. `de_AT` → `de_DE`) erweitert; „Tested up to“ 7.2.

## Versionierung

major.minor.patch (x.0.0 / 0.x.0 / 0.0.x). Bei jeder Änderung den Changelog in `readme.txt` und allen `readme-<locale>.txt` pflegen.
