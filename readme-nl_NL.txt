=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Meet de laadtijd van elke plugin en toont waar tijd verloren gaat bij het inloggen en in de backend.

== Description ==
Bij activering verplaatst de plugin zichzelf naar de eerste plek in de laadvolgorde en meet via de hook plugin_loaded hoe lang elke plugin nodig heeft om te laden (inclusief het aantal ingesloten PHP-bestanden). Een verzoek wordt ook opgesplitst in fasen (vóór de plugins, plugins_loaded, thema, init, wp_loaded, admin_init, rest). De mediaan van de opgeslagen metingen wordt getoond onder Extra → Load Time Profiler. Verdere functies: hookmeting per plugin, OPcache-status, serverbenchmark (CPU, bestandssysteem, database) en export als JSON/CSV.

== Installation ==

1. Download de nieuwste ZIP uit de [GitHub-repository](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Upload hem via Plugins → Nieuwe plugin → Plugin uploaden en activeer hem
3. Schakel de meting in onder Extra → Load Time Profiler

Updates worden automatisch geleverd via de GitHub-repository.

== Changelog ==

= 1.6.5 =
* Opgelost: de OPcache-status bevatte een hardgecodeerde Duitse tekst ("MB von") die niet vertaald kon worden; de geheugenrij is nu volledig vertaalbaar.
* "Requires at least" verhoogd naar WordPress 5.3, omdat de timer-meldingen wp_date() gebruiken (beschikbaar sinds WordPress 5.3).
* Dode code verwijderd: de hook mu_plugin_loaded wordt nooit aangeroepen voor een reguliere plugin, dus must-use-plugins worden alleen gedekt door de fase "before".
* Een leeg bestand dat per ongeluk in de release-ZIP zat, verwijderd.
* CSV-export: fputcsv() geeft nu expliciet de escape-parameter door (de standaardwaarde is verouderd vanaf PHP 8.4).

= 1.6.4 =
* Vertalingen toegevoegd voor Spaans, Portugees (Brazilië), Nederlands, Pools, Japans en Chinees (vereenvoudigd); ze worden geladen op basis van de sitetaal. De popup “Details bekijken” valt nu ook terug op dezelfde taal (bijv. de_AT toont de Duitse tekst); “Getest tot” bijgewerkt naar WordPress 7.2.

= 1.6.3 =
* De export past nu duidelijk de in de resultaten gemaakte selectie (verzoektype) toe: de exportknoppen noemen haar, een opmerking legt haar uit en de bestandsnaam bevat het verzoektype.

= 1.6.2 =
* Engels is nu de brontaal (weergavenaam: Plugin Load Time Profiler); Duits wordt als vertaling geleverd (de_DE). Onvertaalbare OPcache-plaatsaanduidingen (“niet ingesteld”, “leeg”, “onleesbaar”) zijn nu vertaalbaar.

= 1.6.1 =
* Nieuw: bij de eerste installatie start het meten automatisch (met de standaardtimer van 1 uur). Updates behouden de bestaande instellingen.

= 1.6.0 =
* Nieuw: selecteerbare timer voor het meten (5/15/30 minuten, 1/3/24 uur of onbeperkt). Als hij afloopt, schakelt het meten zichzelf uit en gebruikt het geen middelen meer; een melding in de backend toont dit.

De geschiedenis van eerdere versies staat in de [commitgeschiedenis op GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/commits/main).
