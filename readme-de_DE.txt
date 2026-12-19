=== Plugin-Ladezeit-Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Misst pro Plugin die Ladezeit und zeigt, wo bei Login und Backend die Zeit verloren geht.

== Description ==
Das Plugin sortiert sich beim Aktivieren an die erste Stelle der Ladereihenfolge und misst über den Hook plugin_loaded, wie lange das Einbinden jedes Plugins dauert (inkl. Anzahl eingebundener PHP-Dateien). Zusätzlich wird eine Anfrage in Phasen zerlegt (vor den Plugins, plugins_loaded, Theme, init, wp_loaded, admin_init, Rest). Ausgewertet wird der Median über die gespeicherten Messungen unter Werkzeuge → Ladezeit-Profiler.

Übersetzungen: Englisch (Quellsprache), Deutsch, Dänisch, Italienisch, Französisch, Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch (vereinfacht).

== Installation ==

1. Die aktuelle ZIP-Datei aus dem [GitHub-Repository](https://github.com/Michele64/wp-plugin-load-time-profiler/releases) herunterladen
2. Unter Plugins → Installieren → Plugin hochladen hochladen und aktivieren
3. Unter Werkzeuge → Ladezeit-Profiler die Messung einschalten

Updates werden automatisch über das GitHub-Repository bezogen.

== Upgrade Notice ==

= 1.5.0 =
Neuer Plugin-Ordner und Dateiname (wp-plugin-load-time-profiler). Das alte Plugin deaktivieren und löschen, dann das neue aktivieren.

== Versionierung ==
major x.0.0 = inkompatible Änderungen, minor 0.x.0 = neue Funktionen, patch 0.0.x = Fehlerbehebungen.

== Changelog ==
= 1.6.5 =
* Fix: In der OPcache-Anzeige war ein deutscher Text („MB von“) fest verdrahtet und nicht übersetzbar; die Speicher-Zeile ist jetzt vollständig übersetzbar.
* „Requires at least“ auf WordPress 5.3 angehoben, da die Timer-Hinweise wp_date() verwenden (ab WordPress 5.3 verfügbar).
* Toten Code entfernt: Der Hook mu_plugin_loaded feuert bei einem regulären Plugin nie, Must-use-Plugins werden nur über die Phase „before“ erfasst.
* Eine versehentlich im Release-ZIP enthaltene leere Datei entfernt.
* CSV-Export: fputcsv() übergibt den Escape-Parameter jetzt explizit (dessen Standardwert ist ab PHP 8.4 veraltet).

= 1.6.4 =
* Übersetzungen ergänzt: Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch (vereinfacht). Das Popup „Details ansehen“ greift jetzt auch auf dieselbe Sprache zurück (z. B. zeigt de_AT den deutschen Text). „Getestet bis“ auf WordPress 7.2 angehoben.

= 1.6.3 =
* Der Export übernimmt jetzt sichtbar die Auswahl in der Auswertung (Anfragetyp): Die Export-Schaltflächen nennen sie, ein Hinweis erklärt es und der Dateiname enthält den Anfragetyp.

= 1.6.2 =
* Ausgangssprache ist jetzt Englisch (Anzeigename: Plugin Load Time Profiler); Deutsch ist als Übersetzung (de_DE) enthalten. Die OPcache-Platzhalter („nicht gesetzt“, „leer“, „nicht lesbar“) sind jetzt übersetzbar.

= 1.6.1 =
* Neu: Bei der Erstinstallation startet die Messung automatisch (mit dem Standard-Timer von 1 Stunde). Bei Updates bleiben die vorhandenen Einstellungen unverändert.

= 1.6.0 =
* Neu: Wählbarer Timer für die Messung (5/15/30 Minuten, 1/3/24 Stunden oder unbegrenzt). Nach Ablauf schaltet sich die Messung automatisch aus und verbraucht keine Ressourcen mehr; ein Hinweis im Backend zeigt das an.

= 1.5.0 =
* Neu: Automatische Updates über GitHub-Releases (Plugin Update Checker). Optional per Konstante PLP_GITHUB_TOKEN in der wp-config.php authentifizierbar.
* Plugin-URI im Header zeigt auf das GitHub-Repository.
* Umbenennung auf den englischen Slug wp-plugin-load-time-profiler (Ordner, Datei, Textdomain, Backend-Seite). Anzeigename bleibt Deutsch.
* Lokalisierte Readme-Dateien (en_US, da_DK, it_IT, fr_FR) für das Popup "Details ansehen".

= 1.4.0 =
* Neu: Hook-Messung. Zeigt pro Plugin (und Theme/Kern), wie viel Zeit in plugins_loaded, init, admin_init, wp_head usw. verbraucht wird. Wird auch in JSON/CSV exportiert und lässt sich in den Einstellungen abschalten.

= 1.3.0 =
* Neu: Export der Messungen als JSON (alle Daten inkl. Serverumgebung, OPcache-Werte, letztes Benchmark-Ergebnis) und als CSV (Plugin-Tabelle, Semikolon, UTF-8).

= 1.2.0 =
* Neu: Server-Benchmark (CPU, Dateisystem, Datenbank) und Anzeige der OPcache-ini-Werte, auch wenn die Statusabfrage gesperrt ist.
* Fix: CGI-Hinweis wird nur noch bei SAPI cgi/cgi-fcgi angezeigt.

= 1.1.1 =
* Fix: OPcache-Anzeige unterscheidet jetzt zwischen "Erweiterung nicht geladen", "ausgeschaltet" und "Statusabfrage gesperrt" und zeigt Rohwerte (SAPI, opcache.enable).

= 1.1.0 =
* Neu: OPcache-Statusanzeige (Trefferquote, Speicher, gecachte Skripte, Hinweise bei vollem Cache).

= 1.0.0 =
* Erste Version: Messung pro Plugin, Phasenanalyse, Auswertung im Backend, Übersetzungen (en, da, it, fr).
