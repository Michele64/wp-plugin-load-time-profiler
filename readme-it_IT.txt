=== Profilatore tempo di caricamento plugin ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Misura il tempo di caricamento di ogni plugin e mostra dove si perde tempo al login e nel backend.

== Description ==
All'attivazione il plugin si posiziona per primo nell'ordine di caricamento e, tramite l'hook plugin_loaded, misura quanto tempo richiede il caricamento di ogni plugin (incluso il numero di file PHP inclusi). Inoltre una richiesta viene suddivisa in fasi (prima dei plugin, plugins_loaded, tema, init, wp_loaded, admin_init, resto). La mediana delle misurazioni salvate viene mostrata in Strumenti → Profilatore di caricamento. Altre funzioni: misurazione degli hook per plugin, stato di OPcache, benchmark del server (CPU, file system, database) ed esportazione in JSON/CSV.

== Installation ==

1. Scaricare l'ultimo file ZIP dal [repository GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Caricarlo in Plugin → Aggiungi nuovo → Carica plugin e attivarlo
3. Attivare la misurazione in Strumenti → Profilatore di caricamento

Gli aggiornamenti vengono ricevuti automaticamente tramite il repository GitHub.

== Upgrade Notice ==

= 1.5.0 =
Nuova cartella e nuovo nome file del plugin (wp-plugin-load-time-profiler). Disattivare ed eliminare il vecchio plugin, poi attivare quello nuovo.

== Changelog ==
= 1.6.5 =
* Corretto: nello stato OPcache era codificata una stringa tedesca ("MB von") non traducibile; la riga della memoria ora è completamente traducibile.
* "Requires at least" portato a WordPress 5.3, perché gli avvisi del timer usano wp_date() (disponibile da WordPress 5.3).
* Rimosso codice morto: l'hook mu_plugin_loaded non viene mai eseguito per un plugin regolare, quindi i plugin must-use sono coperti solo dalla fase "before".
* Rimosso un file vuoto incluso per errore nello ZIP di rilascio.
* Esportazione CSV: fputcsv() ora passa esplicitamente il parametro escape (il suo valore predefinito è deprecato da PHP 8.4).

= 1.6.4 =
* Aggiunte traduzioni: spagnolo, portoghese (Brasile), olandese, polacco, giapponese e cinese (semplificato). Il popup «Visualizza dettagli» ripiega ora anche sulla stessa lingua (ad es. de_AT mostra il testo tedesco). «Tested up to» portato a WordPress 7.2.

= 1.6.3 =
* L'esportazione applica ora in modo visibile la selezione fatta nella valutazione (tipo di richiesta): i pulsanti di esportazione la indicano, una nota la spiega e il nome del file contiene il tipo di richiesta.

= 1.6.2 =
* La lingua di origine è ora l'inglese (nome visualizzato: Plugin Load Time Profiler); il tedesco è incluso come traduzione (de_DE). I segnaposto OPcache sono ora traducibili.

= 1.6.1 =
* Novità: alla prima installazione la misurazione parte automaticamente (con il timer predefinito di 1 ora). Gli aggiornamenti lasciano invariate le impostazioni esistenti.

= 1.6.0 =
* Novità: timer selezionabile per la misurazione (5/15/30 minuti, 1/3/24 ore o illimitato). Allo scadere la misurazione si disattiva da sola e non consuma più risorse; un avviso nel backend lo segnala.

= 1.5.0 =
* Novità: aggiornamenti automatici tramite le release di GitHub (Plugin Update Checker). Autenticazione opzionale con la costante PLP_GITHUB_TOKEN in wp-config.php.
* L'URI del plugin nell'intestazione punta al repository GitHub.
* Rinominato con lo slug inglese wp-plugin-load-time-profiler (cartella, file, text domain, pagina di amministrazione). Il nome visualizzato resta in tedesco.
* File readme localizzati (en_US, da_DK, it_IT, fr_FR) per il popup "Visualizza dettagli".
