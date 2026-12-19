=== Plugin-indlæsningstidsprofiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Måler indlæsningstiden for hvert plugin og viser, hvor tiden går tabt ved login og i backend.

== Description ==
Ved aktivering placerer pluginet sig først i indlæsningsrækkefølgen og måler via hooket plugin_loaded, hvor lang tid hvert plugin tager at indlæse (inkl. antal inkluderede PHP-filer). En forespørgsel opdeles desuden i faser (før plugins, plugins_loaded, tema, init, wp_loaded, admin_init, resten). Medianen af de gemte målinger vises under Værktøjer → Indlæsningstidsprofiler. Yderligere funktioner: hook-måling pr. plugin, OPcache-status, serverbenchmark (CPU, filsystem, database) og eksport som JSON/CSV.

== Installation ==

1. Download den nyeste ZIP-fil fra [GitHub-repositoriet](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Upload den under Plugins → Tilføj nyt → Upload plugin, og aktivér den
3. Slå måling til under Værktøjer → Indlæsningstidsprofiler

Opdateringer hentes automatisk via GitHub-repositoriet.

== Upgrade Notice ==

= 1.5.0 =
Ny plugin-mappe og filnavn (wp-plugin-load-time-profiler). Deaktivér og slet det gamle plugin, og aktivér derefter det nye.

== Changelog ==
= 1.6.5 =
* Rettet: OPcache-statusset indeholdt en hårdkodet tysk tekst ("MB von"), som ikke kunne oversættes; hukommelsesrækken er nu fuldt oversættelig.
* "Requires at least" hævet til WordPress 5.3, da timer-meddelelserne bruger wp_date() (tilgængelig siden WordPress 5.3).
* Død kode fjernet: hooket mu_plugin_loaded affyres aldrig for et almindeligt plugin, så must-use-plugins dækkes kun af fasen "before".
* En tom fil, der ved en fejl var medtaget i release-ZIP-filen, er fjernet.
* CSV-eksport: fputcsv() angiver nu escape-parameteren eksplicit (standardværdien er forældet fra PHP 8.4).

= 1.6.4 =
* Tilføjet oversættelser: spansk, portugisisk (Brasilien), hollandsk, polsk, japansk og kinesisk (forenklet). Popup'en „Vis detaljer“ falder nu også tilbage til samme sprog (fx viser de_AT den tyske tekst). „Tested up to“ hævet til WordPress 7.2.

= 1.6.3 =
* Eksporten anvender nu tydeligt det valg, der er truffet i evalueringen (anmodningstype): Eksportknapperne nævner det, en note forklarer det, og filnavnet indeholder anmodningstypen.

= 1.6.2 =
* Kildesproget er nu engelsk (visningsnavn: Plugin Load Time Profiler); tysk følger med som oversættelse (de_DE). OPcache-pladsholdere kan nu oversættes.

= 1.6.1 =
* Nyt: ved førstegangsinstallation starter målingen automatisk (med standardtimeren på 1 time). Opdateringer bevarer de eksisterende indstillinger uændret.

= 1.6.0 =
* Nyt: valgfri timer til måling (5/15/30 minutter, 1/3/24 timer eller ubegrænset). Når den udløber, slår målingen sig selv fra og bruger ikke længere ressourcer; en besked i backend viser det.

= 1.5.0 =
* Nyt: automatiske opdateringer via GitHub-udgivelser (Plugin Update Checker). Valgfri godkendelse med konstanten PLP_GITHUB_TOKEN i wp-config.php.
* Plugin-URI i headeren peger på GitHub-repositoriet.
* Omdøbt til den engelske slug wp-plugin-load-time-profiler (mappe, fil, tekstdomæne, adminside). Visningsnavnet forbliver tysk.
* Lokaliserede readme-filer (en_US, da_DK, it_IT, fr_FR) til popup'en "Vis detaljer".
