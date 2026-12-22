<?php
/**
 * SEO do tema: dados da empresa, descrições, Open Graph, schema (JSON-LD),
 * canônicas, robots, sitemap, cabeçalhos de segurança e redirecionamentos.
 *
 * Com o plugin Campos SEO (1.1.0+) ativo, ele imprime as tags dos posts e
 * páginas e este arquivo só completa o que ficou vazio (cseo_social_data) e
 * acrescenta empresa, site e breadcrumb ao JSON-LD (cseo_schema_graph). Nas
 * categorias, que o plugin não cobre, o tema imprime tudo.
 */

defined('ABSPATH') || exit;

// ---------------------------------------------------------------------------
// Dados fixos
// ---------------------------------------------------------------------------

// Dados públicos da empresa: usados no schema, no rodapé e no llms.txt.
function vergedigital_empresa()
{
    return array(
        'nome'       => 'Vergê Digital',
        'telefone'   => '+55 11 97455-4227',
        'email'      => 'contato@vergedigital.com.br',
        'cidade'     => 'São Paulo',
        'estado'     => 'SP',
        'pais'       => 'BR',
        'fundacao'   => '2025',
        'cnpj'       => '64.031.478/0001-61',
        'instagram'  => 'https://www.instagram.com/vergedigital_/',
        'behance'    => 'https://www.behance.net/vergedigital_',
    );
}

// Serviços (= categorias do portfólio): nome do serviço e descrição usada na
// meta description e na introdução da página da categoria.
function vergedigital_servicos()
{
    return array(
        'identidade-visual' => array(
            'nome'      => 'Identidade visual',
            'descricao' => 'Projetos de identidade visual da Vergê Digital: logo, cores, tipografia e manual de marca para negócios que querem ser reconhecidos de longe.',
        ),
        'editorial'         => array(
            'nome'      => 'Design editorial',
            'descricao' => 'Projetos de design editorial da Vergê Digital: capa, miolo e diagramação de livros, revistas, catálogos e apresentações, para impressão ou digital.',
        ),
        'design-grafico'    => array(
            'nome'      => 'Design gráfico',
            'descricao' => 'Projetos de design gráfico da Vergê Digital: cartões, embalagens, apresentações e materiais impressos ou digitais com a cara da sua marca.',
        ),
        'sites'             => array(
            'nome'      => 'Criação de sites',
            'descricao' => 'Sites criados pela Vergê Digital: webdesign e programação de sites e plataformas responsivas, rápidas e pensadas para converter.',
        ),
        'social-media'      => array(
            'nome'      => 'Social media',
            'descricao' => 'Projetos de social media da Vergê Digital: posts, templates e identidade visual para redes sociais que engajam e vendem.',
        ),
    );
}

// Categoria de serviço de um post: a principal do Campos SEO, senão a
// primeira que for de serviço (ignora "Todos" e "Exibir na home").
function vergedigital_servico_do_post($post = null)
{
    $post = get_post($post);
    if (!$post) {
        return null;
    }
    $servicos = vergedigital_servicos();

    $principal = (int) get_post_meta($post->ID, '_yoast_wpseo_primary_category', true);
    if (function_exists('cseo_get')) {
        $principal = (int) cseo_get($post->ID, 'primary_category') ?: $principal;
    }
    if ($principal) {
        $termo = get_term($principal, 'category');
        if ($termo && !is_wp_error($termo) && isset($servicos[$termo->slug])) {
            return $termo;
        }
    }

    foreach (get_the_category($post->ID) as $termo) {
        if (isset($servicos[$termo->slug])) {
            return $termo;
        }
    }
    return null;
}

// Link do card de serviço: a categoria do portfólio se já tiver projetos;
// senão, a seção de contato da home (evita mandar o visitante para uma
// página vazia).
function vergedigital_link_servico($slug)
{
    $categoria = get_category_by_slug($slug);
    if ($categoria && $categoria->count > 0) {
        return get_category_link($categoria);
    }
    return home_url('/#contato');
}

// Imagem de compartilhamento padrão (1200x630) para páginas sem imagem destacada.
function vergedigital_og_imagem_padrao()
{
    return get_stylesheet_directory_uri() . '/img/og-default.jpg';
}

// Texto puro de um HTML: sem tags, sem marcadores de idioma ("[:pt]") e sem
// quebras repetidas.
function vergedigital_texto_puro($html)
{
    $texto = wp_strip_all_tags(strip_shortcodes((string) $html));
    $texto = preg_replace('/\[:?[a-z]{0,2}\]/i', ' ', $texto);
    return trim(preg_replace('/\s+/', ' ', html_entity_decode($texto, ENT_QUOTES, 'UTF-8')));
}

// Corta no limite de caracteres sem quebrar palavra.
function vergedigital_cortar($texto, $limite = 155)
{
    if (mb_strlen($texto) <= $limite) {
        return $texto;
    }
    $corte = mb_substr($texto, 0, $limite - 1);
    $espaco = mb_strrpos($corte, ' ');
    return rtrim(mb_substr($corte, 0, $espaco ?: $limite - 1), " ,.;:–-") . '…';
}

// ---------------------------------------------------------------------------
// Descrição (meta description / og:description)
// ---------------------------------------------------------------------------

// Descrição da página atual. Ordem: home → resumo do post → início do texto
// do post → modelo por serviço → descrição da categoria → texto geral.
function vergedigital_descricao()
{
    if (is_front_page()) {
        return vergedigital_descricao_home();
    }

    if (is_singular()) {
        $post = get_queried_object();
        if (has_excerpt($post)) {
            return vergedigital_cortar(vergedigital_texto_puro(get_the_excerpt($post)));
        }
        if (is_page('sobre')) {
            return 'Conheça a Vergê Digital, estúdio de design e programação em São Paulo desde 2025: identidade visual, design editorial e gráfico, sites e social media.';
        }
        if ('post' === get_post_type($post)) {
            $texto = vergedigital_texto_puro($post->post_content);
            if (mb_strlen($texto) >= 110) {
                return vergedigital_cortar($texto);
            }
            $servico = vergedigital_servico_do_post($post);
            $nome = $servico ? mb_strtolower(vergedigital_servicos()[$servico->slug]['nome']) : 'design';
            return vergedigital_cortar(sprintf(
                '%s: projeto de %s criado pela Vergê Digital, estúdio de design e programação em São Paulo. Veja o case completo.',
                vergedigital_texto_puro(get_the_title($post)),
                $nome
            ));
        }
    }

    if (is_category()) {
        $categoria = get_queried_object();
        $propria = vergedigital_texto_puro(category_description($categoria->term_id));
        if ('' !== $propria) {
            return vergedigital_cortar($propria);
        }
        $servicos = vergedigital_servicos();
        if (isset($servicos[$categoria->slug])) {
            return $servicos[$categoria->slug]['descricao'];
        }
        if ('todos' === $categoria->slug) {
            return 'Portfólio completo da Vergê Digital: identidade visual, design editorial, design gráfico, sites e social media para marcas, editoras e artistas.';
        }
    }

    return 'Um estúdio multifuncional que une design e programação para transformar ideias em soluções visuais e digitais. Fortaleça sua marca com a Vergê Digital.';
}

// ---------------------------------------------------------------------------
// Título
// ---------------------------------------------------------------------------

// Cases: acrescenta o serviço ao título ("Ele vive | Design editorial –
// Vergê Digital"), para o Google saber do que é a página. Só vale quando o
// título SEO do Campos SEO estiver vazio (ele tem prioridade).
function vergedigital_titulo_case($partes)
{
    if (!is_singular('post')) {
        return $partes;
    }
    $servico = vergedigital_servico_do_post();
    if (!$servico) {
        return $partes;
    }
    $nome = vergedigital_servicos()[$servico->slug]['nome'];
    // Título já longo fica sem o serviço: o Google cortaria o fim
    // (" – Vergê Digital" soma 16 caracteres; o teto é 65).
    $tamanho = mb_strlen($partes['title'] . ' | ' . $nome) + 16;
    if (false === mb_stripos($partes['title'], $nome) && $tamanho <= 65) {
        $partes['title'] .= ' | ' . $nome;
    }
    return $partes;
}
add_filter('document_title_parts', 'vergedigital_titulo_case');

// ---------------------------------------------------------------------------
// Quem imprime as tags: plugin ou tema
// ---------------------------------------------------------------------------

// true quando o Campos SEO 1.1.0+ cuida das tags desta página (posts e
// páginas). A versão 1.0.0 não tem o filtro cseo_social_data: aí o tema
// continua imprimindo as próprias tags.
function vergedigital_plugin_cuida_das_tags()
{
    return defined('CSEO_VERSION')
        && version_compare(CSEO_VERSION, '1.1.0', '>=')
        && function_exists('cseo_frontend_enabled')
        && cseo_frontend_enabled()
        && cseo_frontend_post();
}

// URL da página atual para og:url (get_permalink() em arquivo de categoria
// devolvia o último post da lista).
function vergedigital_url_atual()
{
    if (is_singular()) {
        return (string) wp_get_canonical_url();
    }
    if (is_category() || is_tag() || is_tax()) {
        $link = get_term_link(get_queried_object());
        return is_wp_error($link) ? home_url('/') : $link;
    }
    return home_url(add_query_arg(array()));
}

// Imagem de compartilhamento da página atual.
function vergedigital_og_imagem()
{
    if (is_singular() && has_post_thumbnail()) {
        return (string) get_the_post_thumbnail_url(null, 'full');
    }
    if (is_category()) {
        // Capa do projeto mais recente da categoria.
        $posts = get_posts(array(
            'numberposts' => 1,
            'cat'         => 'todos' === get_queried_object()->slug ? 0 : get_queried_object_id(),
            'meta_key'    => '_thumbnail_id',
        ));
        if ($posts) {
            return (string) get_the_post_thumbnail_url($posts[0], 'full');
        }
    }
    return vergedigital_og_imagem_padrao();
}

// Completa os dados do Campos SEO quando os campos do post estão vazios.
function vergedigital_completar_campos_seo($data, $post)
{
    if ('' === $data['desc']) {
        $data['desc'] = vergedigital_descricao();
    }
    if ('' === $data['og_desc']) {
        $data['og_desc'] = $data['desc'];
    }
    if ('' === $data['tw_desc']) {
        $data['tw_desc'] = $data['og_desc'];
    }

    // Sem imagem própria: a padrão, para o link não aparecer sem foto.
    if ('' === $data['og_image']) {
        $data['og_image'] = vergedigital_og_imagem_padrao();
    }
    if ('' === $data['tw_image']) {
        $data['tw_image'] = $data['og_image'];
    }

    // Na home o og:title saía "Home" (título da página no painel).
    if (is_front_page() && '' === $data['title']) {
        $titulo = html_entity_decode(wp_get_document_title(), ENT_QUOTES, 'UTF-8');
        if ($data['og_title'] === wp_strip_all_tags(get_the_title($post))) {
            $data['og_title'] = $titulo;
        }
        if ($data['tw_title'] === wp_strip_all_tags(get_the_title($post))) {
            $data['tw_title'] = $titulo;
        }
    }
    return $data;
}
add_filter('cseo_social_data', 'vergedigital_completar_campos_seo', 10, 2);

// ---------------------------------------------------------------------------
// Schema (JSON-LD)
// ---------------------------------------------------------------------------

function vergedigital_schema_organizacao()
{
    $e = vergedigital_empresa();
    $logo = get_stylesheet_directory_uri() . '/img/favicon/favicon-512.png';

    return array(
        '@type'        => array('Organization', 'ProfessionalService'),
        '@id'          => home_url('/#organization'),
        'name'         => $e['nome'],
        'url'          => home_url('/'),
        'description'  => vergedigital_descricao_home(),
        'logo'         => array(
            '@type'  => 'ImageObject',
            '@id'    => home_url('/#logo'),
            'url'    => $logo,
            'width'  => 512,
            'height' => 512,
        ),
        'image'        => array('@id' => home_url('/#logo')),
        'email'        => $e['email'],
        'telephone'    => $e['telefone'],
        'foundingDate' => $e['fundacao'],
        'taxID'        => $e['cnpj'],
        'address'      => array(
            '@type'           => 'PostalAddress',
            'addressLocality' => $e['cidade'],
            'addressRegion'   => $e['estado'],
            'addressCountry'  => $e['pais'],
        ),
        'areaServed'   => array('@type' => 'Country', 'name' => 'Brasil'),
        'knowsAbout'   => array_values(wp_list_pluck(vergedigital_servicos(), 'nome')),
        'sameAs'       => array($e['instagram'], $e['behance']),
        'contactPoint' => array(
            '@type'             => 'ContactPoint',
            'contactType'       => 'customer service',
            'telephone'         => $e['telefone'],
            'email'             => $e['email'],
            'availableLanguage' => 'Portuguese',
        ),
    );
}

function vergedigital_schema_site()
{
    return array(
        '@type'      => 'WebSite',
        '@id'        => home_url('/#website'),
        'url'        => home_url('/'),
        'name'       => 'Vergê Digital',
        'inLanguage' => 'pt-BR',
        'publisher'  => array('@id' => home_url('/#organization')),
    );
}

// Breadcrumb: lista de [nome, url].
function vergedigital_schema_breadcrumb($itens, $url)
{
    $lista = array();
    foreach (array_values($itens) as $i => $item) {
        $elemento = array(
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $item[0],
        );
        if (!empty($item[1])) {
            $elemento['item'] = $item[1];
        }
        $lista[] = $elemento;
    }
    return array(
        '@type'           => 'BreadcrumbList',
        '@id'             => $url . '#breadcrumb',
        'itemListElement' => $lista,
    );
}

// Acrescenta empresa, site, breadcrumb e publisher ao JSON-LD do Campos SEO.
function vergedigital_schema_campos_seo($graph, $post)
{
    $org = array('@id' => home_url('/#organization'));
    $url = '';

    foreach ($graph as &$no) {
        $tipo = isset($no['@type']) ? $no['@type'] : '';

        if (isset($no['@id']) && '#webpage' === substr($no['@id'], -8)) {
            $url = $no['url'];
            $no['isPartOf'] = array('@id' => home_url('/#website'));
            if (is_front_page()) {
                $no['about'] = $org;
            } else {
                $no['breadcrumb'] = array('@id' => $url . '#breadcrumb');
            }
            if ('WebPage' === $tipo && 'sobre' === $post->post_name) {
                $no['@type'] = 'AboutPage';
                $no['about'] = $org;
            }
            continue;
        }

        // Artigo (case): o estúdio é quem publica.
        if (isset($no['@id']) && '#article' === substr($no['@id'], -8)) {
            $no['publisher'] = $org;
            $servico = vergedigital_servico_do_post($post);
            if ($servico && empty($no['articleSection'])) {
                $no['articleSection'] = vergedigital_servicos()[$servico->slug]['nome'];
            }
        }
    }
    unset($no);

    $graph[] = vergedigital_schema_organizacao();
    $graph[] = vergedigital_schema_site();

    if ($url && !is_front_page()) {
        $itens = array(array('Início', home_url('/')));
        if ('post' === $post->post_type) {
            $servico = vergedigital_servico_do_post($post);
            if ($servico) {
                $itens[] = array(vergedigital_servicos()[$servico->slug]['nome'], get_category_link($servico));
            }
        }
        $itens[] = array(vergedigital_texto_puro(get_the_title($post)), '');
        $graph[] = vergedigital_schema_breadcrumb($itens, $url);
    }

    return $graph;
}
add_filter('cseo_schema_graph', 'vergedigital_schema_campos_seo', 10, 2);

// Categorias: o Campos SEO não cobre arquivos, então o tema imprime meta
// description, canônica e JSON-LD (CollectionPage) aqui.
function vergedigital_head_categoria()
{
    if (!is_category()) {
        return;
    }
    $categoria = get_queried_object();
    $url = get_category_link($categoria);
    $paginado = max(1, (int) get_query_var('paged'));
    $canonica = $paginado > 1 ? get_pagenum_link($paginado) : $url;

    echo '<link rel="canonical" href="' . esc_url($canonica) . '">' . "\n";

    $servicos = vergedigital_servicos();
    $nome = isset($servicos[$categoria->slug]) ? $servicos[$categoria->slug]['nome'] : $categoria->name;
    if ('todos' === $categoria->slug) {
        $nome = 'Portfólio';
    }

    $pagina = array(
        '@type'       => 'CollectionPage',
        '@id'         => $url . '#webpage',
        'url'         => $url,
        'name'        => html_entity_decode(wp_get_document_title(), ENT_QUOTES, 'UTF-8'),
        'description' => vergedigital_descricao(),
        'inLanguage'  => 'pt-BR',
        'isPartOf'    => array('@id' => home_url('/#website')),
        'about'       => array('@id' => home_url('/#organization')),
        'breadcrumb'  => array('@id' => $url . '#breadcrumb'),
    );

    $grafo = array(
        $pagina,
        vergedigital_schema_breadcrumb(array(array('Início', home_url('/')), array($nome, '')), $url),
        vergedigital_schema_organizacao(),
        vergedigital_schema_site(),
    );
    $servico = vergedigital_schema_servico($categoria->slug, $url);
    if ($servico) {
        $grafo[0]['mainEntity'] = array('@id' => $servico['@id']);
        $grafo[] = $servico;
    }
    $schema = array(
        '@context' => 'https://schema.org',
        '@graph'   => $grafo,
    );
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
}
add_action('wp_head', 'vergedigital_head_categoria', 2);

// ---------------------------------------------------------------------------
// Robots, sitemap e feeds
// ---------------------------------------------------------------------------

// noindex,follow em busca interna e em categorias sem projetos e sem texto
// próprio (página vazia era um soft 404 para o Google). Serviço com texto em
// vergedigital_servico_textos() é indexado mesmo sem projeto.
function vergedigital_robots($robots)
{
    $vazia = is_category() && !have_posts()
        && !array_key_exists(get_queried_object()->slug, vergedigital_servico_textos());
    // Arquivos sem conteúdo próprio: tags, autor, datas e as categorias
    // internas ("Exibir na home" e "Sem categoria").
    $arquivo = is_tag() || is_author() || is_date()
        || is_category(array('exibir-na-home', 'uncategorized'));
    if (is_search() || $vazia || $arquivo) {
        unset($robots['index'], $robots['max-image-preview']);
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
}
add_filter('wp_robots', 'vergedigital_robots', 30);

// O plugin Google XML Sitemaps está instalado e ativo?
function vergedigital_tem_plugin_sitemap()
{
    return class_exists('GoogleSitemapGeneratorLoader');
}

// URL do sitemap válido: o /sitemap.xml do plugin, ou o nativo do WordPress
// (/wp-sitemap.xml) quando o plugin não estiver ativo.
function vergedigital_url_sitemap()
{
    return home_url(vergedigital_tem_plugin_sitemap() ? '/sitemap.xml' : '/wp-sitemap.xml');
}

// Com o plugin ativo, o sitemap nativo saía vazio (o plugin assume o lugar
// dele): fica desligado. Sem o plugin, o nativo é o sitemap do site.
function vergedigital_sitemap_nativo_ativo()
{
    return !vergedigital_tem_plugin_sitemap();
}
add_filter('wp_sitemaps_enabled', 'vergedigital_sitemap_nativo_ativo');

// Sitemap nativo: sem a lista de usuários (não há páginas de autor públicas).
function vergedigital_sitemap_sem_usuarios($provider, $nome)
{
    return 'users' === $nome ? false : $provider;
}
add_filter('wp_sitemaps_add_provider', 'vergedigital_sitemap_sem_usuarios', 10, 2);

// Sitemap nativo: só categorias (tags e formatos de post ficam fora).
function vergedigital_sitemap_taxonomias($taxonomias)
{
    return array_intersect_key($taxonomias, array('category' => true));
}
add_filter('wp_sitemaps_taxonomies', 'vergedigital_sitemap_taxonomias');

// Sitemap nativo: os serviços com projeto ou texto próprio e o portfólio
// (Todos, que lista todos os posts mesmo com contagem 0). Ficam fora as
// categorias internas e as que têm noindex.
function vergedigital_sitemap_categorias($args, $taxonomia)
{
    if ('category' !== $taxonomia) {
        return $args;
    }
    $ids = array();
    $termos = get_terms(array('taxonomy' => 'category', 'hide_empty' => false));
    if (!is_wp_error($termos)) {
        foreach ($termos as $termo) {
            $servico = array_key_exists($termo->slug, vergedigital_servicos())
                && ((int) $termo->count > 0 || array_key_exists($termo->slug, vergedigital_servico_textos()));
            if ($servico || 'todos' === $termo->slug) {
                $ids[] = (int) $termo->term_id;
            }
        }
    }
    $args['include'] = $ids ? $ids : array(0);
    $args['hide_empty'] = false;
    return $args;
}
add_filter('wp_sitemaps_taxonomies_query_args', 'vergedigital_sitemap_categorias', 10, 2);

// Sitemap nativo: sem as páginas de briefing (têm noindex).
function vergedigital_sitemap_sem_briefing($args, $tipo)
{
    if ('page' === $tipo) {
        $args['post__not_in'] = array_merge(
            isset($args['post__not_in']) ? (array) $args['post__not_in'] : array(),
            vergedigital_briefing_ids()
        );
    }
    return $args;
}
add_filter('wp_sitemaps_posts_query_args', 'vergedigital_sitemap_sem_briefing', 10, 2);

// robots.txt (virtual, gerado pelo WordPress): só o sitemap válido, sem o
// sitemap.html (que é HTML, não XML) e sem páginas de busca.
function vergedigital_robots_txt($saida, $publico)
{
    if (!$publico) {
        return $saida;
    }
    $linhas = preg_split('/\r?\n/', (string) $saida);
    $linhas = array_filter($linhas, function ($linha) {
        return !preg_match('#^\s*Sitemap:\s*\S*(wp-sitemap\.xml|sitemap\.html)\s*$#i', $linha);
    });
    $saida = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $linhas)));

    if (false === stripos($saida, 'Disallow: /?s=')) {
        $saida = preg_replace('#(User-agent:\s*\*\s*\n)#i', "$1Disallow: /?s=\nDisallow: /search/\n", $saida, 1);
    }
    // O Google XML Sitemaps escreve a própria linha "Sitemap:" logo depois
    // deste filtro (ação do_robots); sem ele, a linha do sitemap nativo sai
    // daqui (a que o WordPress põe foi removida acima com as demais).
    $sitemap = 'Sitemap: ' . vergedigital_url_sitemap();
    if (!vergedigital_tem_plugin_sitemap() && false === stripos($saida, $sitemap)) {
        $saida .= "\n\n" . $sitemap;
    }
    return $saida . "\n";
}
add_filter('robots_txt', 'vergedigital_robots_txt', 100, 2);

// Feeds RSS não servem a um portfólio: some o link deles do <head>.
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'feed_links_extra', 3);

// Mais links do <head> que o site não usa: oEmbed (incorporação por outros
// sites), RSD (edição remota via XML-RPC), link curto e versão do WordPress.
// A API REST continua funcionando; só o aviso dela some do <head>.
remove_action('wp_head', 'wp_oembed_add_discovery_links');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head', 10);
remove_action('wp_head', 'rest_output_link_wp_head', 10);
remove_action('wp_head', 'wp_generator');

// ---------------------------------------------------------------------------
// Cabeçalhos HTTP
// ---------------------------------------------------------------------------

function vergedigital_cabecalhos_seguranca()
{
    if (is_admin() || headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    if (is_ssl()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
}
add_action('send_headers', 'vergedigital_cabecalhos_seguranca');

// ---------------------------------------------------------------------------
// Redirecionamentos de URLs antigas ou adivinhadas
// ---------------------------------------------------------------------------

function vergedigital_redirecionar_404()
{
    if (!is_404()) {
        return;
    }
    $caminho = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $base = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ('' !== $base && 0 === strpos($caminho, $base . '/')) {
        $caminho = substr($caminho, strlen($base) + 1);
    }

    $mapa = array(
        'contato'   => home_url('/#contato'),
        'orcamento' => home_url('/#contato'),
        'portfolio' => home_url('/category/todos/'),
        'projetos'  => home_url('/category/todos/'),
        'servicos'  => home_url('/#servicos'),
        'sobre-2'   => home_url('/sobre/'),
    );
    // Sem o plugin de sitemap, o endereço antigo (já enviado ao Search
    // Console) leva ao sitemap nativo.
    if (!vergedigital_tem_plugin_sitemap()) {
        $mapa['sitemap.xml'] = vergedigital_url_sitemap();
        $mapa['sitemap_index.xml'] = vergedigital_url_sitemap();
    }
    foreach (array_keys(vergedigital_servicos()) as $slug) {
        $mapa[$slug] = home_url('/category/' . $slug . '/');
    }
    // Nomes de serviço que as pessoas digitam e que não são o slug da categoria.
    $mapa['criacao-de-sites']  = home_url('/category/sites/');
    $mapa['design-editorial']  = home_url('/category/editorial/');

    if (isset($mapa[$caminho])) {
        wp_safe_redirect($mapa[$caminho], 301);
        exit;
    }
}
add_action('template_redirect', 'vergedigital_redirecionar_404', 1);

// ---------------------------------------------------------------------------
// Texto alternativo das imagens dos cases
// ---------------------------------------------------------------------------

// Imagens do conteúdo sem alt: usa o "Texto alternativo" da biblioteca de
// mídia; se também estiver vazio, "<título do case> – imagem N". O ideal
// continua sendo um alt descritivo preenchido na biblioteca de mídia.
function vergedigital_alt_imagens($conteudo)
{
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $conteudo;
    }
    $titulo = vergedigital_texto_puro(get_the_title());
    $n = 0;

    return preg_replace_callback('/<img\b[^>]*>/i', function ($m) use ($titulo, &$n) {
        $tag = $m[0];
        $n++;
        if (preg_match('/\salt\s*=\s*"[^"]+"/i', $tag)) {
            return $tag;
        }
        $alt = '';
        if (preg_match('/wp-image-(\d+)/', $tag, $id)) {
            $alt = trim((string) get_post_meta((int) $id[1], '_wp_attachment_image_alt', true));
        }
        if ('' === $alt) {
            $alt = $titulo . ' – imagem ' . $n;
        }
        $tag = preg_replace('/\salt\s*=\s*(""|\'\')/i', '', $tag);
        return preg_replace('/^<img\b/i', '<img alt="' . esc_attr($alt) . '"', $tag);
    }, $conteudo);
}
add_filter('the_content', 'vergedigital_alt_imagens', 20);

// GIF animado → vídeo: um GIF de 6 MB (00.gif, no case Siqueira Lima) pesa
// ~94% mais que o mesmo trecho em MP4. Se existir, na mesma pasta do GIF,
// um MP4 com o mesmo nome (00.gif → 00.mp4), a imagem é trocada por um
// <video> que roda sozinho, em loop e sem som, como o GIF. Sem o MP4, o GIF
// continua como está. Basta subir o MP4 em Mídia → Adicionar novo.
// URL do MP4 com esse nome de arquivo na biblioteca de mídia ('' se não há).
function vergedigital_mp4_da_biblioteca($arquivo)
{
    global $wpdb;
    $chave = 'vd_mp4_' . md5($arquivo);
    $url = get_transient($chave);
    if (false === $url) {
        $id = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND (meta_value = %s OR meta_value LIKE %s) ORDER BY post_id DESC LIMIT 1",
            $arquivo,
            '%/' . $wpdb->esc_like($arquivo)
        ));
        $url = $id ? (string) wp_get_attachment_url($id) : '';
        set_transient($chave, $url, '' === $url ? 10 * MINUTE_IN_SECONDS : DAY_IN_SECONDS);
    }
    return $url;
}

function vergedigital_gif_para_video($conteudo)
{
    if (!is_singular('post') || !in_the_loop() || !is_main_query() || false === stripos($conteudo, '.gif')) {
        return $conteudo;
    }

    return preg_replace_callback('/<img\b[^>]*>/i', function ($m) {
        $tag = $m[0];
        if (!preg_match('/\ssrc="([^"]+\.gif)(?:\?[^"]*)?"/i', $tag, $src)) {
            return $tag;
        }
        // Versões redimensionadas (nome-1024x654.gif) usam o MP4 do original.
        $gif = preg_replace('/-\d+x\d+(\.gif)$/i', '$1', $src[1]);
        $mp4 = preg_replace('/\.gif$/i', '.mp4', $gif);
        $caminho = vergedigital_caminho_upload($mp4);
        if ('' === $caminho || !file_exists($caminho)) {
            // O WordPress grava o upload na pasta do mês em que ele foi
            // feito: procura o MP4 de mesmo nome em qualquer pasta da biblioteca.
            $mp4 = vergedigital_mp4_da_biblioteca(basename($mp4));
            if ('' === $mp4) {
                return $tag;
            }
        }

        $atributos = '';
        foreach (array('width', 'height') as $nome) {
            if (preg_match('/\s' . $nome . '="(\d+)"/i', $tag, $v)) {
                $atributos .= ' ' . $nome . '="' . (int) $v[1] . '"';
            }
        }
        if (preg_match('/\sclass="([^"]*)"/i', $tag, $v)) {
            $atributos .= ' class="' . esc_attr($v[1]) . '"';
        }
        if (preg_match('/\sstyle="([^"]*)"/i', $tag, $v)) {
            $atributos .= ' style="' . esc_attr($v[1]) . '"';
        }
        $alt = preg_match('/\salt="([^"]*)"/i', $tag, $v) ? html_entity_decode($v[1], ENT_QUOTES, 'UTF-8') : '';
        $acessivel = '' !== $alt ? ' role="img" aria-label="' . esc_attr($alt) . '"' : ' aria-hidden="true"';

        return '<video src="' . esc_url($mp4) . '"' . $atributos . $acessivel
            . ' autoplay loop muted playsinline preload="metadata" disablepictureinpicture></video>';
    }, $conteudo);
}
add_filter('the_content', 'vergedigital_gif_para_video', 21);

// ---------------------------------------------------------------------------
// Detalhes do serviço nas categorias (o que entregamos, como funciona, FAQ)
// ---------------------------------------------------------------------------

// O que cada serviço entrega — baseado no que o próprio site já descreve.
// Revise e ajuste à vontade: é texto de vitrine, não promessa contratual.
function vergedigital_servico_entregas()
{
    return array(
        'identidade-visual' => array(
            'Logotipo e suas variações (horizontal, vertical, ícone)',
            'Paleta de cores e tipografia da marca',
            'Elementos gráficos de apoio (padrões, ícones, grafismos)',
            'Diretrizes de uso da marca, para tudo sair padronizado',
            'Aplicações em peças do dia a dia: cartão, redes sociais, papelaria',
        ),
        'editorial' => array(
            'Projeto gráfico de livros, revistas, catálogos e apresentações',
            'Capa, contracapa e lombada',
            'Diagramação do miolo, com hierarquia de títulos e leitura confortável',
            'Arquivos finais prontos para a gráfica ou para versão digital',
        ),
        'design-grafico' => array(
            'Cartões de visita e papelaria',
            'Apresentações comerciais e institucionais',
            'Embalagens e rótulos',
            'Peças para impressão ou digital, sempre dentro da identidade da marca',
        ),
        'sites' => array(
            'Layout do site pensado para a sua marca e o seu público',
            'Programação responsiva: funciona bem no celular, no tablet e no computador',
            'Estrutura pensada para carregar rápido e ser encontrada no Google',
            'Formulários e botões que levam o visitante a falar com você',
        ),
        'social-media' => array(
            'Identidade visual para as redes sociais',
            'Templates de posts, carrosséis e stories',
            'Artes para campanhas e lançamentos',
            'Materiais que mantêm o perfil consistente e reconhecível',
        ),
    );
}

// Texto de apoio de cada serviço (introdução, para quem é, o que influencia
// prazo e orçamento e perguntas extras). Não traz preço nem prazo: eles só
// entram aqui quando forem definidos (marque com "A PREENCHER" e revise).
function vergedigital_servico_textos()
{
    return array(
        'identidade-visual' => array(
            'intro' => array(
                'A identidade visual é o conjunto de elementos que faz as pessoas reconhecerem a sua marca antes mesmo de ler o nome: logotipo, cores, tipografia, grafismos e o jeito de aplicar tudo isso. Quando ela é bem pensada, o negócio passa a parecer o mesmo no Instagram, no cartão de visita, na embalagem e no site.',
                'Na Vergê Digital, o projeto começa pela conversa, não pelo desenho. Entendemos o que a marca faz, para quem fala e como quer ser vista, e só então partimos para a criação. O resultado é uma identidade com motivo para cada escolha, e não só um logo bonito.',
            ),
            'para_quem' => array(
                'Quem está abrindo um negócio e quer começar com uma marca profissional.',
                'Quem já tem logo, mas ele não funciona em todos os lugares ou não reflete mais o negócio.',
                'Profissionais autônomos, artistas e criadores que querem uma imagem própria e consistente.',
                'Empresas que precisam padronizar materiais feitos por pessoas diferentes.',
            ),
            'influencia' => array(
                'Se é uma marca nova ou a renovação de uma que já existe.',
                'Quantas aplicações entram no projeto (papelaria, redes sociais, embalagens, sinalização).',
                'Se o projeto inclui um manual de marca completo ou só as diretrizes essenciais.',
                'O tempo que a sua equipe leva para dar retorno em cada etapa.',
            ),
            'faq' => array(
                array('O que vem no projeto de identidade visual?', 'Logotipo e variações, paleta de cores, tipografia, elementos de apoio e diretrizes de uso. O que entra exatamente é combinado na proposta, conforme o que a sua marca precisa.'),
                array('Posso renovar um logo que já tenho?', 'Pode. Fazemos desde a atualização de uma marca existente, mantendo o que já é reconhecido, até a criação de uma identidade do zero.'),
            ),
        ),
        'editorial' => array(
            'intro' => array(
                'Design editorial é o trabalho de transformar conteúdo em leitura: a capa que convida a abrir o livro, a hierarquia de títulos que guia o olhar, a mancha de texto que cansa menos, as imagens no lugar certo. Vale para livros, revistas, catálogos, e-books, relatórios e apresentações.',
                'Na Vergê Digital, cuidamos do projeto gráfico e da diagramação, e entregamos os arquivos já preparados para a gráfica ou para a versão digital. Também ajudamos a decidir formato, papel e acabamento quando o material vai para impressão.',
            ),
            'para_quem' => array(
                'Autores e autoras que vão lançar um livro, por editora ou de forma independente.',
                'Editoras e selos que precisam de capa e miolo com acabamento profissional.',
                'Empresas com catálogos, relatórios e apresentações extensas.',
                'Artistas e instituições com portfólios, revistas ou materiais de exposição.',
            ),
            'influencia' => array(
                'Número de páginas e complexidade do miolo (imagens, tabelas, notas, boxes).',
                'Se o texto chega revisado e se há material visual pronto ou para criar.',
                'Formato, papel e acabamento, quando o material vai para impressão.',
                'Quantidade de rodadas de revisão e o prazo para o retorno de cada uma.',
            ),
            'faq' => array(
                array('Vocês fazem só a capa ou também o miolo?', 'As duas coisas, juntas ou separadas. A capa e o miolo conversam entre si, por isso recomendamos o projeto completo, mas aceitamos só a parte de que você precisa.'),
                array('Os arquivos saem prontos para a gráfica?', 'Sim. Entregamos o arquivo preparado para impressão e, se o projeto pedir, a versão digital (PDF ou e-book).'),
            ),
        ),
        'design-grafico' => array(
            'intro' => array(
                'Design gráfico é o dia a dia visual de uma marca: o cartão que você entrega, a apresentação que manda para um cliente, a embalagem que chega na casa de alguém, o folder, o cartaz, o convite. São as peças em que a identidade aparece de verdade.',
                'Criamos esses materiais seguindo a identidade que você já tem. Se ela ainda não existe, podemos criá-la primeiro, para que cada peça nova reforce a anterior em vez de parecer de outra marca.',
            ),
            'para_quem' => array(
                'Negócios que já têm identidade visual e precisam de materiais profissionais.',
                'Quem vai participar de um evento, feira ou lançamento e precisa de peças para a ocasião.',
                'Empresas que vendem produtos e querem embalagens e rótulos com personalidade.',
                'Quem precisa de uma apresentação comercial clara e bem desenhada.',
            ),
            'influencia' => array(
                'Quantas peças fazem parte do pedido e se formam uma série.',
                'Se a identidade visual já está pronta ou se precisa ser definida antes.',
                'Tipo de material: impresso (com especificações da gráfica) ou digital.',
                'Se há textos e imagens prontos ou se eles também precisam ser produzidos.',
            ),
            'faq' => array(
                array('Preciso ter identidade visual para pedir peças gráficas?', 'Não. Se ainda não existe, começamos por ela ou criamos um conjunto básico, para que as peças tenham uma base comum.'),
                array('Vocês acompanham a impressão?', 'Entregamos o arquivo com as especificações da gráfica e orientamos na escolha de papel e acabamento. A produção fica com a gráfica que você escolher.'),
            ),
        ),
        'sites' => array(
            'intro' => array(
                'Um site é a sede digital da sua marca: onde as pessoas confirmam que você existe, entendem o que você faz e decidem entrar em contato. Por isso ele precisa ser claro, rápido no celular e fácil de manter.',
                'A Vergê Digital une design e programação no mesmo estúdio. A mesma equipe que desenha o layout cuida do código, o que evita o descompasso entre o que foi projetado e o que vai ao ar. Cuidamos também da estrutura que ajuda o site a ser encontrado no Google.',
            ),
            'para_quem' => array(
                'Quem ainda não tem site e quer uma presença profissional na internet.',
                'Quem tem um site antigo, lento ou difícil de usar no celular.',
                'Profissionais e estúdios que precisam de um portfólio bem apresentado.',
                'Empresas que querem levar o visitante a pedir um orçamento ou chamar no WhatsApp.',
            ),
            'influencia' => array(
                'Quantas páginas e seções o site terá, e se o conteúdo já está escrito.',
                'Funções específicas: portfólio, blog, formulários, integrações, área de clientes.',
                'Se haverá identidade visual nova ou o site seguirá a que já existe.',
                'Se é um site novo ou a migração de um que já existe, com seus endereços e conteúdos.',
            ),
            'faq' => array(
                array('O site funciona bem no celular?', 'Sim. Todo projeto é pensado primeiro para telas pequenas e testado em diferentes tamanhos de tela.'),
                array('Consigo editar o conteúdo depois?', 'Podemos configurar o site para que você mesmo atualize textos e imagens sem depender de programação. Isso é combinado na proposta.'),
            ),
        ),
        'social-media' => array(
            'intro' => array(
                'Redes sociais funcionam melhor quando o perfil é reconhecível à primeira vista. Isso depende de um conjunto visual consistente: cores, tipografia, estilo de imagem e modelos de post que se repetem sem ficarem monótonos.',
                'Na Vergê Digital, criamos a identidade visual das redes e os modelos de posts, carrosséis e stories para você aplicar com facilidade. Também desenhamos as artes de campanhas e lançamentos, sempre alinhadas ao restante da marca.',
            ),
            'para_quem' => array(
                'Negócios e profissionais que postam com frequência e querem um perfil mais coeso.',
                'Quem tem pressa e precisa de modelos prontos para usar no dia a dia.',
                'Marcas que vão lançar um produto, curso ou serviço e precisam de artes de campanha.',
                'Quem já tem identidade visual e quer adaptá-la para as redes.',
            ),
            'influencia' => array(
                'Quantos formatos entram: feed, carrossel, stories, capas de destaque.',
                'Se haverá um pacote de modelos reutilizáveis ou artes únicas de campanha.',
                'Se a identidade visual da marca já está definida.',
                'A frequência com que as artes serão produzidas.',
            ),
            'faq' => array(
                array('Vocês gerenciam as redes sociais?', 'Nosso foco é o design: identidade, modelos e artes. A rotina de postar e responder fica com você ou com a sua equipe.'),
                array('Recebo modelos para editar sozinho?', 'Sim, se o projeto incluir modelos editáveis, você os recebe nos formatos combinados na proposta para aplicar no dia a dia.'),
            ),
        ),
    );
}

function vergedigital_servico_detalhes($slug)
{
    $servicos = vergedigital_servicos();
    $entregas = vergedigital_servico_entregas();
    if (!isset($servicos[$slug], $entregas[$slug])) {
        return;
    }
    $nome = $servicos[$slug]['nome'];
    $textos = vergedigital_servico_textos();
    $texto = isset($textos[$slug]) ? $textos[$slug] : array();
    $objeto = array(
        'identidade-visual' => 'uma identidade visual',
        'sites'             => 'um site',
    );
    $passos = array(
        array('Conversa', 'Você conta sobre a sua marca, o projeto e o que espera dele.'),
        array('Proposta', 'Enviamos escopo, prazo e orçamento combinados com você.'),
        array('Criação', 'Desenvolvemos o projeto, do conceito aos detalhes.'),
        array('Ajustes', 'Você revisa e afinamos juntos até ficar do jeito certo.'),
        array('Entrega', 'Você recebe os arquivos finais, prontos para usar.'),
    );
    $faq = array(
        array(
            'Quanto custa ' . (isset($objeto[$slug]) ? $objeto[$slug] : 'um projeto de ' . mb_strtolower($nome)) . '?',
            'Depende do tamanho e do escopo do projeto. Conte o que você precisa pelo WhatsApp ou pelo formulário de contato e enviamos um orçamento personalizado.',
        ),
        array(
            'Quanto tempo leva?',
            'O prazo varia conforme o projeto e é definido na proposta, antes de começarmos — assim você sabe quando vai receber cada etapa.',
        ),
        array(
            'Posso ver projetos parecidos com o meu?',
            'Sim: os projetos acima são trabalhos reais da Vergê Digital. Você também encontra estudos de caso completos no nosso Behance.',
        ),
    );
    if (!empty($texto['faq'])) {
        $faq = array_merge($texto['faq'], $faq);
    }
    ?>
    <section class="container servico-detalhes" aria-labelledby="servico-detalhes-titulo">
        <h2 id="servico-detalhes-titulo"><?php echo esc_html($nome); ?> na Vergê Digital</h2>

        <?php if (!empty($texto['intro'])) : ?>
            <div class="servico-detalhes__intro">
                <?php foreach ($texto['intro'] as $paragrafo) : ?>
                    <p><?php echo esc_html($paragrafo); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="servico-detalhes__grade">
            <div>
                <h3>O que entregamos</h3>
                <ul>
                    <?php foreach ($entregas[$slug] as $item) : ?>
                        <li><?php echo esc_html($item); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h3>Como funciona</h3>
                <ol>
                    <?php foreach ($passos as $passo) : ?>
                        <li><strong><?php echo esc_html($passo[0]); ?>:</strong> <?php echo esc_html($passo[1]); ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>

        <?php if (!empty($texto['para_quem']) || !empty($texto['influencia'])) : ?>
            <div class="servico-detalhes__grade">
                <?php if (!empty($texto['para_quem'])) : ?>
                    <div>
                        <h3>Para quem é</h3>
                        <ul>
                            <?php foreach ($texto['para_quem'] as $item) : ?>
                                <li><?php echo esc_html($item); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if (!empty($texto['influencia'])) : ?>
                    <div>
                        <h3>O que influencia prazo e orçamento</h3>
                        <ul>
                            <?php foreach ($texto['influencia'] as $item) : ?>
                                <li><?php echo esc_html($item); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h3>Perguntas frequentes</h3>
        <div class="servico-detalhes__faq">
            <?php foreach ($faq as $item) : ?>
                <details>
                    <summary><?php echo esc_html($item[0]); ?></summary>
                    <p><?php echo esc_html($item[1]); ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

// Nó "Service" do JSON-LD da categoria de serviço.
function vergedigital_schema_servico($slug, $url)
{
    $servicos = vergedigital_servicos();
    if (!isset($servicos[$slug])) {
        return null;
    }
    return array(
        '@type'       => 'Service',
        '@id'         => $url . '#service',
        'name'        => $servicos[$slug]['nome'],
        'serviceType' => $servicos[$slug]['nome'],
        'description' => $servicos[$slug]['descricao'],
        'provider'    => array('@id' => home_url('/#organization')),
        'areaServed'  => array('@type' => 'Country', 'name' => 'Brasil'),
        'url'         => $url,
    );
}

// ---------------------------------------------------------------------------
// Conteúdo dos cases
// ---------------------------------------------------------------------------

// O tema já imprime o H1 do case (single.php): um H1 escrito dentro do
// conteúdo vira H2, para a página ter um H1 só.
function vergedigital_rebaixar_h1($conteudo)
{
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $conteudo;
    }
    return preg_replace(array('/<h1(\s|>)/i', '/<\/h1>/i'), array('<h2$1', '</h2>'), $conteudo);
}
add_filter('the_content', 'vergedigital_rebaixar_h1', 9);

// URL de um arquivo de /uploads → caminho no disco ('' se for de fora).
function vergedigital_caminho_upload($url)
{
    $up = wp_get_upload_dir();
    $url = preg_replace('#^https?:#', '', strtok((string) $url, '?'));
    $base = preg_replace('#^https?:#', '', $up['baseurl']);
    if (0 !== strpos($url, $base . '/')) {
        return '';
    }
    return $up['basedir'] . rawurldecode(substr($url, strlen($base)));
}

// Imagens do conteúdo apontando para um tamanho que não existe mais no
// servidor (404 em UBIQ_LOMBADAS-1024x654.png e titulo-1-1024x836.png):
// troca pelo arquivo original e tira do srcset as versões que faltam.
function vergedigital_imagem_sem_arquivo($tag, $contexto, $anexo_id)
{
    if (!preg_match('/\ssrc="([^"]+)"/', $tag, $src)) {
        return $tag;
    }
    $caminho = vergedigital_caminho_upload($src[1]);
    if ('' !== $caminho && !file_exists($caminho)) {
        $original = $anexo_id ? (string) wp_get_attachment_url($anexo_id) : '';
        if ('' === $original || !file_exists(vergedigital_caminho_upload($original))) {
            $original = preg_replace('/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $src[1]);
        }
        $caminho_original = vergedigital_caminho_upload($original);
        if ('' !== $caminho_original && file_exists($caminho_original)) {
            $tag = str_replace($src[0], ' src="' . esc_url($original) . '"', $tag);
        }
    }

    if (preg_match('/\ssrcset="([^"]+)"/', $tag, $srcset)) {
        $validos = array();
        foreach (explode(',', $srcset[1]) as $candidato) {
            $partes = preg_split('/\s+/', trim($candidato));
            $arquivo = vergedigital_caminho_upload($partes[0]);
            if ('' === $arquivo || file_exists($arquivo)) {
                $validos[] = trim($candidato);
            }
        }
        $tag = $validos
            ? str_replace($srcset[0], ' srcset="' . esc_attr(implode(', ', $validos)) . '"', $tag)
            : preg_replace('/\s(srcset|sizes)="[^"]*"/', '', $tag);
    }
    return $tag;
}
add_filter('wp_content_img_tag', 'vergedigital_imagem_sem_arquivo', 20, 3);

// Gera, aos poucos, os tamanhos de imagem que faltam (ex.: "medium_large"
// das capas, sem o qual a home baixava o PNG original de 2–3 MB) e refaz os
// que constam nos dados mas sumiram do disco. Roda no painel, um lote curto
// por visita, até passar por toda a biblioteca; depois para sozinho. Os
// novos tamanhos saem em WebP (vergedigital_webp_subsizes em functions.php).
function vergedigital_regenerar_tamanhos()
{
    if (wp_doing_ajax() || !current_user_can('upload_files')) {
        return;
    }
    $estado = get_option('vergedigital_regenerar_tamanhos', array('ultimo' => 0, 'fim' => false));
    if (!empty($estado['fim'])) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $inicio = microtime(true);
    $ids = get_posts(array(
        'post_type'        => 'attachment',
        'post_mime_type'   => array('image/jpeg', 'image/png', 'image/webp'),
        'post_status'      => 'inherit',
        'fields'           => 'ids',
        'orderby'          => 'ID',
        'order'            => 'ASC',
        'posts_per_page'   => 20,
        'suppress_filters' => false,
        'vd_id_maior'      => (int) $estado['ultimo'],
    ));

    if (!$ids) {
        $estado['fim'] = true;
        update_option('vergedigital_regenerar_tamanhos', $estado, false);
        return;
    }

    foreach ($ids as $id) {
        if (microtime(true) - $inicio > 8) {
            break;
        }
        $estado['ultimo'] = $id;
        $arquivo = get_attached_file($id);
        if (!$arquivo || !file_exists($arquivo)) {
            continue;
        }

        $meta = wp_get_attachment_metadata($id);
        if (is_array($meta) && !empty($meta['sizes'])) {
            $pasta = dirname($arquivo);
            $mudou = false;
            foreach ($meta['sizes'] as $nome => $dados) {
                if (empty($dados['file']) || !file_exists($pasta . '/' . $dados['file'])) {
                    unset($meta['sizes'][$nome]);
                    $mudou = true;
                }
            }
            if ($mudou) {
                wp_update_attachment_metadata($id, $meta);
            }
        }

        if (wp_get_missing_image_subsizes($id)) {
            wp_update_image_subsizes($id);
        }
    }
    update_option('vergedigital_regenerar_tamanhos', $estado, false);
}
add_action('admin_init', 'vergedigital_regenerar_tamanhos');

// Apoio ao lote acima: "ID maior que" para percorrer a biblioteca em partes.
function vergedigital_where_id_maior($where, $query)
{
    $maior = (int) $query->get('vd_id_maior');
    if ($maior > 0) {
        global $wpdb;
        $where .= $wpdb->prepare(" AND {$wpdb->posts}.ID > %d", $maior);
    }
    return $where;
}
add_filter('posts_where', 'vergedigital_where_id_maior', 10, 2);

// ---------------------------------------------------------------------------
// Plugin de sitemap (Google XML Sitemaps)
// ---------------------------------------------------------------------------

// Ajusta as opções do plugin pelo tema, sem depender do painel:
// - sem sitemap.html (é HTML, não XML; aparecia no robots.txt e no sitemap)
// - sitemap nativo do WordPress desligado (saía vazio)
// - categorias incluídas (as vazias o próprio plugin ignora)
// Se alguém salvar as configurações do plugin, estes valores são gravados.
function vergedigital_opcoes_sitemap($opcoes)
{
    if (!is_array($opcoes)) {
        return $opcoes;
    }
    $opcoes['sm_b_html'] = false;
    $opcoes['sm_wp_sitemap_status'] = false;
    $opcoes['sm_in_cats'] = true;
    return $opcoes;
}
add_filter('option_sm_options', 'vergedigital_opcoes_sitemap');

// Fora do sitemap: páginas com noindex (o /briefing/).
function vergedigital_sitemap_excluir_posts($ids)
{
    $ids = is_array($ids) ? $ids : array();
    return array_merge($ids, vergedigital_briefing_ids());
}
add_filter('sm_exclude_from_sitemap_by_post_ids', 'vergedigital_sitemap_excluir_posts');

// Fora do sitemap: categorias que não são serviço nem o portfólio
// ("Exibir na home", de uso interno, e "Sem categoria").
function vergedigital_sitemap_excluir_termos($ids)
{
    $ids = is_array($ids) ? $ids : array();
    $publicas = array_merge(array_keys(vergedigital_servicos()), array('todos'));
    $todas = get_terms(array('taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'id=>slug'));
    if (!is_wp_error($todas)) {
        foreach ($todas as $id => $slug) {
            if (!in_array($slug, $publicas, true)) {
                $ids[] = (int) $id;
            }
        }
    }
    return $ids;
}
add_filter('sm_exclude_from_sitemap_by_term_ids', 'vergedigital_sitemap_excluir_termos');

// ---------------------------------------------------------------------------
// llms.txt antigo do All in One SEO
// ---------------------------------------------------------------------------

// O AIOSEO (já desinstalado) deixou um llms.txt físico na raiz do site, com
// texto de template ("The Irish Cafe") e páginas de teste. Arquivo físico é
// servido antes do WordPress, então o llms.txt do tema nunca aparecia. Aqui
// ele é renomeado (não apagado) para llms.txt.aioseo-antigo, uma única vez,
// e só se for mesmo o do AIOSEO e o plugin não estiver ativo.
function vergedigital_aposentar_llms_aioseo()
{
    if (defined('AIOSEO_VERSION') || get_option('vergedigital_llms_aioseo_verificado')) {
        return;
    }
    $arquivo = ABSPATH . 'llms.txt';
    if (is_file($arquivo)) {
        $inicio = (string) file_get_contents($arquivo, false, null, 0, 300);
        if (false === stripos($inicio, 'All in One SEO')) {
            update_option('vergedigital_llms_aioseo_verificado', 1);
            return;
        }
        if (!@rename($arquivo, ABSPATH . 'llms.txt.aioseo-antigo')) {
            return; // sem permissão: tenta de novo na próxima visita
        }
    }
    update_option('vergedigital_llms_aioseo_verificado', 1);
}
add_action('init', 'vergedigital_aposentar_llms_aioseo', 0);
