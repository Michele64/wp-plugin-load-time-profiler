=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Mide el tiempo de carga de cada plugin y muestra dónde se pierde tiempo en el inicio de sesión y en el backend.

== Description ==
Al activarse, el plugin se coloca en la primera posición del orden de carga y usa el hook plugin_loaded para medir cuánto tarda en cargarse cada plugin (incluido el número de archivos PHP incluidos). Además, una solicitud se desglosa en fases (antes de los plugins, plugins_loaded, tema, init, wp_loaded, admin_init, rest). La mediana de las muestras almacenadas se muestra en Herramientas → Load Time Profiler. Otras funciones: medición de hooks por plugin, estado de OPcache, prueba de rendimiento del servidor (CPU, sistema de archivos, base de datos) y exportación como JSON/CSV.

== Installation ==

1. Descarga el ZIP más reciente desde el [repositorio de GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Súbelo en Plugins → Añadir nuevo → Subir plugin y actívalo
3. Activa la medición en Herramientas → Load Time Profiler

Las actualizaciones se entregan automáticamente a través del repositorio de GitHub.

== Changelog ==

= 1.6.5 =
* Corregido: el estado de OPcache contenía una cadena alemana fija ("MB von") que no se podía traducir; la fila de memoria ahora es totalmente traducible.
* "Requires at least" elevado a WordPress 5.3, ya que los avisos del temporizador usan wp_date() (disponible desde WordPress 5.3).
* Eliminado código muerto: el hook mu_plugin_loaded nunca se ejecuta para un plugin regular, por lo que los plugins must-use solo se cubren con la fase "before".
* Eliminado un archivo vacío incluido por error en el ZIP de la release.
* Exportación CSV: fputcsv() ahora pasa el parámetro escape explícitamente (su valor predeterminado está obsoleto desde PHP 8.4).

= 1.6.4 =
* Añadidas traducciones al español, portugués (Brasil), neerlandés, polaco, japonés y chino (simplificado); se cargan según el idioma del sitio. La ventana «Ver detalles» ahora también recurre al mismo idioma (p. ej., de_AT muestra el texto en alemán); «Probado hasta» actualizado a WordPress 7.2.

= 1.6.3 =
* La exportación aplica ahora claramente la selección hecha en los resultados (tipo de solicitud): los botones de exportación la nombran, una nota la explica y el nombre del archivo contiene el tipo de solicitud.

= 1.6.2 =
* El inglés es ahora el idioma de origen (nombre mostrado: Plugin Load Time Profiler); el alemán se ofrece como traducción (de_DE). Los marcadores de OPcache no traducibles («sin definir», «vacío», «ilegible») ahora son traducibles.

= 1.6.1 =
* Nuevo: en la primera instalación la medición se inicia automáticamente (con el temporizador predeterminado de 1 hora). Las actualizaciones conservan los ajustes existentes.

= 1.6.0 =
* Nuevo: temporizador seleccionable para la medición (5/15/30 minutos, 1/3/24 horas o ilimitado). Al expirar, la medición se desactiva sola y deja de consumir recursos; un aviso en el backend lo indica.

El historial de versiones anteriores está en el [historial de commits de GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/commits/main).
