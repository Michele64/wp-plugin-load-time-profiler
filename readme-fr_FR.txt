=== Profileur de temps de chargement des extensions ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Mesure le temps de chargement de chaque extension et montre où le temps est perdu à la connexion et dans l'administration.

== Description ==
À l'activation, l'extension se place en première position dans l'ordre de chargement et mesure, via le hook plugin_loaded, le temps de chargement de chaque extension (y compris le nombre de fichiers PHP inclus). Une requête est en outre décomposée en phases (avant les extensions, plugins_loaded, thème, init, wp_loaded, admin_init, reste). La médiane des mesures enregistrées est affichée sous Outils → Profileur de chargement. Autres fonctions : mesure des hooks par extension, état d'OPcache, benchmark du serveur (CPU, système de fichiers, base de données) et export en JSON/CSV.

== Installation ==

1. Télécharger le dernier fichier ZIP depuis le [dépôt GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Le téléverser via Extensions → Ajouter → Téléverser une extension, puis l'activer
3. Activer la mesure sous Outils → Profileur de chargement

Les mises à jour sont récupérées automatiquement via le dépôt GitHub.

== Upgrade Notice ==

= 1.5.0 =
Nouveau dossier et nouveau nom de fichier (wp-plugin-load-time-profiler). Désactiver et supprimer l'ancienne extension, puis activer la nouvelle.

== Changelog ==
= 1.6.5 =
* Correction : le statut OPcache contenait une chaîne allemande en dur (« MB von ») non traducible ; la ligne mémoire est désormais entièrement traducible.
* « Requires at least » porté à WordPress 5.3, car les notices du minuteur utilisent wp_date() (disponible depuis WordPress 5.3).
* Code mort supprimé : le hook mu_plugin_loaded ne se déclenche jamais pour un plugin classique ; les plugins must-use ne sont couverts que par la phase « before ».
* Suppression d'un fichier vide inclus par erreur dans le ZIP de release.
* Export CSV : fputcsv() passe désormais explicitement le paramètre escape (sa valeur par défaut est dépréciée depuis PHP 8.4).

= 1.6.4 =
* Ajout de traductions : espagnol, portugais (Brésil), néerlandais, polonais, japonais et chinois (simplifié). La fenêtre « Voir les détails » se rabat désormais aussi sur la même langue (p. ex. de_AT affiche le texte allemand). « Tested up to » passé à WordPress 7.2.

= 1.6.3 =
* L'exportation applique désormais visiblement la sélection faite dans l'évaluation (type de requête) : les boutons d'exportation la nomment, une note l'explique et le nom du fichier contient le type de requête.

= 1.6.2 =
* La langue source est désormais l'anglais (nom affiché : Plugin Load Time Profiler) ; l'allemand est fourni comme traduction (de_DE). Les espaces réservés OPcache sont désormais traduisibles.

= 1.6.1 =
* Nouveau : lors de la première installation, la mesure démarre automatiquement (avec le minuteur par défaut d'1 heure). Les mises à jour conservent les réglages existants.

= 1.6.0 =
* Nouveau : minuteur sélectionnable pour la mesure (5/15/30 minutes, 1/3/24 heures ou illimité). À l'expiration, la mesure se désactive d'elle-même et ne consomme plus de ressources ; un avis dans l'administration l'indique.

= 1.5.0 =
* Nouveau : mises à jour automatiques via les versions GitHub (Plugin Update Checker). Authentification facultative avec la constante PLP_GITHUB_TOKEN dans wp-config.php.
* L'URI de l'extension dans l'en-tête pointe vers le dépôt GitHub.
* Renommée avec le slug anglais wp-plugin-load-time-profiler (dossier, fichier, text domain, page d'administration). Le nom affiché reste en allemand.
* Fichiers readme localisés (en_US, da_DK, it_IT, fr_FR) pour la fenêtre « Afficher les détails ».
