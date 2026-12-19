=== Plugin Load Time Profiler ===
Contributors: michelechesi
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.5
License: GPLv2 or later

Mede o tempo de carregamento de cada plugin e mostra onde o tempo é perdido no login e no backend.

== Description ==
Na ativação, o plugin se move para a primeira posição na ordem de carregamento e usa o hook plugin_loaded para medir quanto tempo cada plugin leva para carregar (incluindo o número de arquivos PHP incluídos). Uma requisição também é dividida em fases (antes dos plugins, plugins_loaded, tema, init, wp_loaded, admin_init, rest). A mediana das amostras armazenadas é exibida em Ferramentas → Load Time Profiler. Outros recursos: medição de hooks por plugin, status do OPcache, benchmark do servidor (CPU, sistema de arquivos, banco de dados) e exportação em JSON/CSV.

== Installation ==

1. Baixe o ZIP mais recente no [repositório do GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/releases)
2. Envie-o em Plugins → Adicionar novo → Enviar plugin e ative-o
3. Ative a medição em Ferramentas → Load Time Profiler

As atualizações são entregues automaticamente pelo repositório do GitHub.

== Changelog ==

= 1.6.5 =
* Corrigido: o status do OPcache continha uma string alemã fixa ("MB von") que não podia ser traduzida; a linha de memória agora é totalmente traduzível.
* "Requires at least" elevado para WordPress 5.3, pois os avisos do temporizador usam wp_date() (disponível desde WordPress 5.3).
* Código morto removido: o hook mu_plugin_loaded nunca é disparado para um plugin regular, então plugins must-use são cobertos apenas pela fase "before".
* Removido um arquivo vazio incluído por engano no ZIP de release.
* Exportação CSV: fputcsv() agora passa o parâmetro escape explicitamente (seu valor padrão está obsoleto a partir do PHP 8.4).

= 1.6.4 =
* Adicionadas traduções para espanhol, português (Brasil), holandês, polonês, japonês e chinês (simplificado); elas são carregadas conforme o idioma do site. O popup “Ver detalhes” agora também recorre ao mesmo idioma (p. ex., de_AT mostra o texto em alemão); “Testado até” atualizado para o WordPress 7.2.

= 1.6.3 =
* A exportação agora aplica claramente a seleção feita nos resultados (tipo de requisição): os botões de exportação a nomeiam, uma observação a explica e o nome do arquivo contém o tipo de requisição.

= 1.6.2 =
* O inglês agora é o idioma de origem (nome exibido: Plugin Load Time Profiler); o alemão é fornecido como tradução (de_DE). Os marcadores do OPcache não traduzíveis (“não definido”, “vazio”, “ilegível”) agora são traduzíveis.

= 1.6.1 =
* Novo: na primeira instalação, a medição começa automaticamente (com o timer padrão de 1 hora). Atualizações mantêm as configurações existentes.

= 1.6.0 =
* Novo: timer selecionável para a medição (5/15/30 minutos, 1/3/24 horas ou ilimitado). Quando expira, a medição se desliga sozinha e deixa de consumir recursos; um aviso no backend informa isso.

O histórico de versões anteriores está no [histórico de commits do GitHub](https://github.com/Michele64/wp-plugin-load-time-profiler/commits/main).
