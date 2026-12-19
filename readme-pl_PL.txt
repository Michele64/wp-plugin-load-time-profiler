=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Mierzy czas ładowania każdej wtyczki i pokazuje, gdzie tracony jest czas przy logowaniu i w backendzie.

== Description ==
Przy aktywacji wtyczka przenosi się na pierwsze miejsce w kolejności ładowania i za pomocą hooka plugin_loaded mierzy, jak długo ładuje się każda wtyczka (wraz z liczbą dołączonych plików PHP). Żądanie jest też rozbijane na fazy (przed wtyczkami, plugins_loaded, motyw, init, wp_loaded, admin_init, rest). Mediana zapisanych próbek jest pokazywana w Narzędzia → Load Time Profiler. Dodatkowe funkcje: pomiar hooków na wtyczkę, status OPcache, benchmark serwera (CPU, system plików, baza danych) oraz eksport do JSON/CSV.

== Installation ==

1. Pobierz najnowszy plik ZIP z [repozytorium GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Prześlij go w Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer i aktywuj
3. Włącz pomiar w Narzędzia → Load Time Profiler

Aktualizacje są dostarczane automatycznie przez repozytorium GitHub.

== Changelog ==

= 1.6.5 =
* Poprawiono: status OPcache zawierał zakodowaną na stałe niemiecką frazę („MB von”), której nie można było przetłumaczyć; wiersz pamięci jest teraz w pełni tłumaczalny.
* „Requires at least” podniesiono do WordPress 5.3, ponieważ powiadomienia timera używają wp_date() (dostępne od WordPress 5.3).
* Usunięto martwy kod: hook mu_plugin_loaded nigdy nie jest wywoływany dla zwykłej wtyczki, więc wtyczki must-use są objęte tylko fazą „before”.
* Usunięto pusty plik, który przypadkowo trafił do ZIP-a wydania.
* Eksport CSV: fputcsv() przekazuje teraz parametr escape jawnie (jego wartość domyślna jest przestarzała od PHP 8.4).

= 1.6.4 =
* Dodano tłumaczenia: hiszpański, portugalski (Brazylia), niderlandzki, polski, japoński i chiński (uproszczony); są ładowane zgodnie z językiem witryny. Okno „Szczegóły” korzysta teraz także z tego samego języka (np. de_AT pokazuje tekst niemiecki); „Przetestowano do” zaktualizowano do WordPress 7.2.

= 1.6.3 =
* Eksport wyraźnie stosuje teraz wybór dokonany w wynikach (typ żądania): przyciski eksportu go nazywają, uwaga go wyjaśnia, a nazwa pliku zawiera typ żądania.

= 1.6.2 =
* Angielski jest teraz językiem źródłowym (wyświetlana nazwa: Plugin Load Time Profiler); niemiecki jest dostępny jako tłumaczenie (de_DE). Nieprzekładalne symbole zastępcze OPcache („nieustawione”, „puste”, „nieczytelne”) są teraz tłumaczalne.

= 1.6.1 =
* Nowość: przy pierwszej instalacji pomiar startuje automatycznie (z domyślnym timerem 1 godziny). Aktualizacje zachowują istniejące ustawienia.

= 1.6.0 =
* Nowość: wybierany timer pomiaru (5/15/30 minut, 1/3/24 godziny lub bez limitu). Po jego upływie pomiar sam się wyłącza i nie zużywa już zasobów; informuje o tym komunikat w backendzie.

Historię wcześniejszych wersji znajdziesz w [historii commitów na GitHubie](https://github.com/Michele64/wp-plugin-load-time-profiler/commits/main).
