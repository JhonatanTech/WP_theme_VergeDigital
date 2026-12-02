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
    if (false === mb_stripos($partes['title'], $nome)) {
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

    $schema = array(
        '@context' => 'https://schema.org',
        '@graph'   => array(
            $pagina,
            vergedigital_schema_breadcrumb(array(array('Início', home_url('/')), array($nome, '')), $url),
            vergedigital_schema_organizacao(),
            vergedigital_schema_site(),
        ),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
}
add_action('wp_head', 'vergedigital_head_categoria', 2);

// ---------------------------------------------------------------------------
// Robots, sitemap e feeds
// ---------------------------------------------------------------------------

// noindex,follow em busca interna e em categorias sem projetos (página vazia
// com "Ops! Conteúdo não encontrado" era um soft 404 para o Google).
function vergedigital_robots($robots)
{
    $vazia = is_category() && !have_posts();
    if (is_search() || $vazia) {
        unset($robots['index'], $robots['max-image-preview']);
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
}
add_filter('wp_robots', 'vergedigital_robots', 30);

// O sitemap nativo (/wp-sitemap.xml) saía vazio porque o plugin de sitemap
// assume o lugar dele; o sitemap válido é o /sitemap.xml do plugin.
add_filter('wp_sitemaps_enabled', '__return_false');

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
    $sitemap = 'Sitemap: ' . home_url('/sitemap.xml');
    if (false === stripos($saida, $sitemap)) {
        $saida .= "\n\n" . $sitemap;
    }
    return $saida . "\n";
}
add_filter('robots_txt', 'vergedigital_robots_txt', 100, 2);

// Feeds RSS não servem a um portfólio: some o link deles do <head>.
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'feed_links_extra', 3);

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
    foreach (array_keys(vergedigital_servicos()) as $slug) {
        $mapa[$slug] = home_url('/category/' . $slug . '/');
    }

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
