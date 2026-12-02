=== Campos SEO ===
Contributors: vergedigital
Tags: seo, meta description, open graph, schema, robots
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Caixa de campos de SEO no editor de posts, no modelo do Yoast SEO, sem depender de nenhum outro plugin.

== Description ==

O Campos SEO adiciona ao editor (de blocos e clássico) uma caixa com abas para preencher os dados de SEO de cada post, página ou tipo de post público:

* **SEO**: frase-chave de foco, título SEO e meta descrição com contador de caracteres, frases-chave relacionadas, sinônimos, conteúdo pilar e categoria principal, com prévia do resultado no Google.
* **Avançado**: index/noindex, follow/nofollow, diretivas avançadas de robots, título do breadcrumb e URL canônica.
* **Schema**: tipo de página e tipo de artigo (schema.org).
* **Social**: imagem, título e descrição para Facebook (Open Graph) e X/Twitter.
* **Análise**: nota de SEO, nota de legibilidade e tempo estimado de leitura, calculados ao salvar, com a lista de verificações.

No front-end, em posts e páginas individuais, o plugin imprime o `<title>`, a meta descrição, a URL canônica, as diretivas de robots, as tags Open Graph e Twitter e um bloco JSON-LD com o nó da página e, em posts, o nó do artigo.

Para temas, há a função `cseo_breadcrumb_title( $post_id )`, que devolve o título do breadcrumb ou, se vazio, o título do post.

= Usar as metas do Yoast SEO =

Por padrão as metas são gravadas com o prefixo `_cseo_`. Para ler e gravar nas mesmas metas do Yoast (por exemplo, ao migrar um site), adicione ao `wp-config.php`:

`define( 'CSEO_PREFIX', '_yoast_wpseo_' );`

Se o Yoast SEO estiver ativo, o Campos SEO não imprime nada no front-end, para não duplicar as tags. O filtro `cseo_frontend_enabled` muda esse comportamento.

= Filtros =

* `cseo_post_types` — tipos de post em que a caixa aparece.
* `cseo_fields` — definição dos campos.
* `cseo_schema_graph` — nós do JSON-LD antes da impressão.
* `cseo_frontend_enabled` — liga ou desliga a saída no front-end.

== Installation ==

1. No painel, vá em Plugins > Adicionar novo > Enviar plugin e envie o arquivo `campos-seo.zip`.
2. Ative o plugin.
3. Abra qualquer post ou página: a caixa "Campos SEO" aparece abaixo do conteúdo.

== Frequently Asked Questions ==

= A análise não atualizou depois de salvar no editor de blocos =

As notas são calculadas no servidor ao salvar. No editor de blocos, recarregue a página depois de salvar para ver a análise nova.

= Os campos aparecem em categorias, tags ou no perfil do usuário? =

Não. Esta versão cobre só posts, páginas e tipos de post públicos.

== Changelog ==

= 1.1.0 =
* Filtro cseo_social_data para o tema completar descrição e imagem vazias.
* O "name" do JSON-LD sai sem entidades HTML (&#8211;).

= 1.0.0 =
* Primeira versão.
