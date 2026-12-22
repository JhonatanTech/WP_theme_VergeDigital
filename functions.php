<?php

add_theme_support('post-thumbnails');

require_once get_template_directory() . '/inc/briefing.php';
require_once get_template_directory() . '/inc/seo.php';

function vergedigital_scripts()
{
    wp_enqueue_style('vergedigital-style', get_stylesheet_directory_uri() . '/css/style.css', array(), filemtime(get_stylesheet_directory() . '/css/style.css'));
    // animate.css (CDN) saiu: o tema só usava 3 animações dele (backInUp,
    // backInLeft, backInRight), que agora estão em css/sass/_keyframes.scss.

    // jQuery no rodapé: no <head> ele bloqueava a renderização da página.
    // Só é carregado na home (o único uso é o Slick); nas outras páginas ele
    // custava ~220 ms de CPU no celular à toa. Se algum plugin depender dele,
    // o WordPress ainda o carrega pela dependência, porque fica registrado.
    wp_deregister_script('jquery');
    wp_register_script('jquery', 'https://code.jquery.com/jquery-3.7.1.min.js', array(), '3.7.1', true);
    // jquery-migrate saiu: nenhum código do tema precisa dele. O nome continua
    // registrado (vazio) para não quebrar plugin que o liste como dependência.
    wp_deregister_script('jquery-migrate');
    wp_register_script('jquery-migrate', false, array('jquery'), null, true);

    // Slick (carrossel de clientes/projetos) só existe na home — não precisa
    // pesar nas outras páginas. O <model-viewer> é carregado mais abaixo.
    if (is_front_page()) {
        wp_enqueue_script('jquery');
        wp_enqueue_style('slick-carousel', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css', array(), '1.8.1');
        wp_enqueue_style('slick-carousel-theme', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css', array('slick-carousel'), '1.8.1');
        wp_enqueue_script('slick-carousel-js', 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js', array('jquery'), '1.9.0', true);
    }

    // GSAP + plugins (100% grátis desde a v3.13) via CDN — anima hero,
    // serviços, projetos, contato e footer. "defer": baixam em paralelo e só
    // rodam depois do HTML lido, sem disputar a CPU com a primeira pintura.
    $defer = array('in_footer' => true, 'strategy' => 'defer');
    wp_enqueue_script('gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js', array(), '3.13.0', $defer);
    wp_enqueue_script('gsap-scrolltrigger', 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js', array('gsap'), '3.13.0', $defer);
    wp_enqueue_script('gsap-splittext', 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/SplitText.min.js', array('gsap'), '3.13.0', $defer);
    wp_enqueue_script('vergedigital-animations', get_stylesheet_directory_uri() . '/js/animations.js', array('gsap', 'gsap-scrolltrigger', 'gsap-splittext'), filemtime(get_stylesheet_directory() . '/js/animations.js'), $defer);
}
add_action('wp_enqueue_scripts', 'vergedigital_scripts');

// <model-viewer> (logo 3D do hero): o script (255 KB) + o logo.glb (291 KB)
// eram o caminho crítico mais longo da home. Agora só começam a baixar depois
// do "load", fora do caminho crítico; o 3D aparece logo em seguida.
function vergedigital_model_viewer_deferred()
{
    if (!is_front_page()) {
        return;
    }
    ?>
    <script>
        (function () {
            var carregado = false;
            function carregar() {
                if (carregado) return;
                carregado = true;
                var s = document.createElement('script');
                s.type = 'module';
                s.src = 'https://cdn.jsdelivr.net/npm/@google/model-viewer@4.1.0/dist/model-viewer.min.js';
                document.head.appendChild(s);
            }

            // No celular o model-viewer (Three.js) travava a CPU por ~0,5 s e
            // derrubava o Total Blocking Time. Lá ele só carrega na primeira
            // interação (toque, rolagem, tecla); até isso o logo em SVG
            // (slot="poster" em front-page.php) ocupa o lugar do 3D.
            if (window.matchMedia('(max-width: 770px)').matches) {
                ['pointerdown', 'touchstart', 'scroll', 'keydown'].forEach(function (evento) {
                    window.addEventListener(evento, carregar, { once: true, passive: true });
                });
            } else {
                window.addEventListener('load', carregar);
            }
        })();
    </script>
    <?php
}
add_action('wp_footer', 'vergedigital_model_viewer_deferred', 30);

// CSS que não participa da primeira pintura (carrossel e animações de
// entrada) carrega sem bloquear a renderização: media="print" + troca pra
// "all" quando termina de baixar.
function vergedigital_async_styles($tag, $handle)
{
    if (!in_array($handle, array('slick-carousel', 'slick-carousel-theme'), true)) {
        return $tag;
    }
    $async = str_replace("media='all'", "media='print' onload=\"this.media='all'\"", $tag);
    return $async . '<noscript>' . $tag . '</noscript>';
}
add_filter('style_loader_tag', 'vergedigital_async_styles', 10, 2);

// Pré-carrega as fontes (texto e ícones): sem isso o navegador só descobre os
// arquivos depois de baixar e ler o style.css (mais um degrau na cadeia de
// requisições — o fontello era o fim da cadeia crítica no Lighthouse).
function vergedigital_preload_font()
{
    $dir = get_stylesheet_directory_uri() . '/fonts/';
    $fonts = array(
        'Rethink_Sans/RethinkSans-VariableFont_wght.woff2',
        'MaterialIconsRound-subset.woff2',
        'fontello/font/fontello.woff2',
    );
    foreach ($fonts as $font) {
        echo '<link rel="preload" href="' . esc_url($dir . $font) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    }
}
add_action('wp_head', 'vergedigital_preload_font', 1);

// O WordPress calcula o "sizes" das imagens pela largura original (ex.: 1920px),
// então o navegador baixava o arquivo cheio mesmo com a coluna tendo no
// máximo 1224px (.container). Limitando aqui, ele escolhe uma versão menor.
function vergedigital_content_image_sizes($sizes, $size)
{
    $width = is_array($size) ? (int) $size[0] : 0;
    if ($width > 1224) {
        return '(max-width: 1224px) 100vw, 1224px';
    }
    return $sizes;
}
add_filter('wp_calculate_image_sizes', 'vergedigital_content_image_sizes', 10, 2);

// Novos uploads em PNG/JPEG ganham as versões redimensionadas em WebP (bem
// mais leves). Se o servidor não suportar WebP, o WordPress mantém o formato
// original. Não afeta imagens já enviadas nem o arquivo original.
function vergedigital_webp_subsizes($formats)
{
    $formats['image/png'] = 'image/webp';
    $formats['image/jpeg'] = 'image/webp';
    return $formats;
}
add_filter('image_editor_output_format', 'vergedigital_webp_subsizes');

// O script de emojis do WordPress (wp-emoji-release.min.js + CSS inline) só
// serve para navegadores antigos sem emoji nativo — era JS a mais no carregamento.
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
remove_filter('the_content_feed', 'wp_staticize_emoji');
remove_filter('comment_text_rss', 'wp_staticize_emoji');
remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

function register_my_menus()
{
    register_nav_menus(
        array(
            'header' => __('Header Menu'),
            'other' => __('Other Menu')
        )
    );
}
add_action('init', 'register_my_menus');

function wordpress_pagination()
{
    global $wp_query;

    $big = 999999999;

    echo paginate_links(
        array(
            'base' => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
            'format' => '?paged=%#%',
            'current' => max(1, get_query_var('paged')),
            'total' => $wp_query->max_num_pages,
            'prev_text' => '<span class="material-icons-round menu-mobile">navigate_before</span>',
            'next_text' => '<span class="material-icons-round menu-mobile">navigate_next</span>'
        )
    );
}

// O WordPress gera o <title> (o header.php não monta mais o título na mão).
add_theme_support('title-tag');

// Título da home: "Vergê Digital – Estúdio de Design e Programação em São
// Paulo" (59 caracteres, cabe inteiro no Google) em vez de "Home - Vergê
// Digital". Se um plugin de SEO definir o título, ele tem prioridade (usa
// pre_get_document_title, que roda antes).
function vergedigital_titulo_home($partes)
{
    if (is_front_page()) {
        $partes = array(
            'title'   => get_bloginfo('name'),
            'tagline' => 'Estúdio de Design e Programação em São Paulo',
        );
    }
    return $partes;
}
add_filter('document_title_parts', 'vergedigital_titulo_home');

// og:title e og:type saem do header.php (por página); aqui ficam só as tags
// que valem para o site inteiro, sem duplicar. Com o Yoast SEO ativo, ele
// cuida da descrição e do Open Graph (editáveis no painel) e o tema não repete.
// Meta description da home (≈155 caracteres, o que o Google costuma exibir).
function vergedigital_descricao_home()
{
    return 'Vergê Digital: estúdio criativo que une design e programação. Identidade visual, sites, design editorial, gráfico e social media para sua marca decolar.';
}

// A descrição das demais páginas (vergedigital_descricao) fica em inc/seo.php.

// Com o Yoast: usa a descrição da home só se o campo "Meta descrição" da
// página Home estiver vazio no Yoast — o que for preenchido lá tem prioridade.
function vergedigital_yoast_descricao_home($descricao)
{
    if (is_front_page() && trim((string) $descricao) === '') {
        return vergedigital_descricao_home();
    }
    return $descricao;
}
add_filter('wpseo_metadesc', 'vergedigital_yoast_descricao_home');
add_filter('wpseo_opengraph_desc', 'vergedigital_yoast_descricao_home');
add_filter('wpseo_twitter_description', 'vergedigital_yoast_descricao_home');

function add_meta_tags()
{
    if (defined('WPSEO_VERSION')) {
        return;
    }

    // Com o Campos SEO cuidando desta página, a description sai dele (já
    // completada pelo tema em inc/seo.php) — aqui ela sairia duplicada.
    // og:description e twitter:description saem do header.php, com o mesmo texto.
    // (A meta keywords saiu: o Google a ignora.)
    if (!vergedigital_plugin_cuida_das_tags()) {
        echo '<meta name="description" content="' . esc_attr(vergedigital_descricao()) . '">' . "\n";
    }
    echo '<meta property="og:site_name" content="Vergê Digital" />' . "\n";
}
add_action('wp_head', 'add_meta_tags');

/* add classe de sobre no body*/
function adicionar_classe_sobre_no_body($classes) {
    if (is_page('sobre')) {
        $classes[] = 'pagina-sobre';
    }
    return $classes;
}
add_filter('body_class', 'adicionar_classe_sobre_no_body');

// Categorias fixas do tema (links dos serviços, "ver mais" e a lista de
// projetos da home). Elas sempre existem: são recriadas se faltarem e não
// podem ser excluídas pelo painel.
function vergedigital_categorias_fixas()
{
    return array(
        'identidade-visual' => 'Identidade visual',
        'design-grafico'    => 'Design gráfico',
        'editorial'         => 'Editorial',
        'exibir-na-home'    => 'Exibir na home',
        'sites'             => 'Sites',
        'social-media'      => 'Social media',
        'todos'             => 'Todos',
    );
}

// Recria as que estiverem faltando. Roda só no painel, com uma única
// consulta para conferir todas de uma vez.
function vergedigital_garantir_categorias()
{
    $fixas = vergedigital_categorias_fixas();

    $existentes = get_terms(array(
        'taxonomy'   => 'category',
        'slug'       => array_keys($fixas),
        'hide_empty' => false,
        'fields'     => 'id=>slug',
    ));
    if (is_wp_error($existentes)) {
        return;
    }

    foreach (array_diff(array_keys($fixas), $existentes) as $slug) {
        wp_insert_term($fixas[$slug], 'category', array('slug' => $slug));
    }
}
add_action('admin_init', 'vergedigital_garantir_categorias');

// Bloqueia a exclusão (individual, em massa ou via REST) das categorias fixas.
function vergedigital_bloquear_exclusao_categoria($term_id, $taxonomy)
{
    if ('category' !== $taxonomy) {
        return;
    }

    $term = get_term($term_id, 'category');
    if ($term && !is_wp_error($term) && array_key_exists($term->slug, vergedigital_categorias_fixas())) {
        wp_die(
            esc_html(sprintf('A categoria "%s" é usada pelo tema e não pode ser excluída.', $term->name)),
            'Categoria protegida',
            array('response' => 403, 'back_link' => true)
        );
    }
}
add_action('pre_delete_term', 'vergedigital_bloquear_exclusao_categoria', 10, 2);

// Esconde o link "Excluir" dessas categorias na lista de Posts → Categorias.
function vergedigital_ocultar_excluir_categoria($actions, $term)
{
    if (array_key_exists($term->slug, vergedigital_categorias_fixas())) {
        unset($actions['delete']);
    }
    return $actions;
}
add_filter('category_row_actions', 'vergedigital_ocultar_excluir_categoria', 10, 2);

// A categoria Todos ("Projetos" no menu de categorias) lista todos os posts
// publicados, mesmo os que não foram marcados nela.
function vergedigital_todos_lista_tudo($query)
{
    if (is_admin() || !$query->is_main_query() || !$query->is_category('todos')) {
        return;
    }

    // Guarda a categoria antes de soltar o filtro, para o título e o
    // single_cat_title() continuarem mostrando "Todos".
    $query->get_queried_object();
    $query->set('category_name', '');
    $query->set('cat', '');
}
add_action('pre_get_posts', 'vergedigital_todos_lista_tudo');

// No menu do header, troca os links de categoria por um único "Projetos",
// que leva para a categoria Todos.
function vergedigital_menu_header_projetos($items, $args)
{
    if ('header' !== $args->theme_location) {
        return $items;
    }

    $todos = get_category_by_slug('todos');
    $menu  = array();
    $removidos = array();
    $projetos  = null;

    foreach ($items as $item) {
        $eh_categoria = 'taxonomy' === $item->type && 'category' === $item->object;

        if ($eh_categoria || in_array((int) $item->menu_item_parent, $removidos, true)) {
            $removidos[] = (int) $item->ID;

            if ($todos && empty($projetos)) {
                $projetos = clone $item;
                $projetos->title            = 'Projetos';
                $projetos->url              = get_category_link($todos);
                $projetos->object_id        = $todos->term_id;
                $projetos->menu_item_parent = 0;
                $projetos->current          = is_category('todos');
                $projetos->classes          = array_merge(
                    array('menu-item', 'menu-item-type-taxonomy', 'menu-item-object-category'),
                    $projetos->current ? array('current-menu-item') : array()
                );
            }
            continue;
        }

        $menu[] = $item;
    }

    if (!$projetos) {
        return $menu;
    }

    // Ordem do header: Home, Projetos, Sobre. Projetos entra logo depois da
    // Home (ou no início, se a Home não estiver no menu).
    $posicao = 0;
    foreach ($menu as $i => $item) {
        if (in_array('menu-item-home', (array) $item->classes, true)) {
            $posicao = $i + 1;
            break;
        }
    }
    array_splice($menu, $posicao, 0, array($projetos));

    return $menu;
}
add_filter('wp_nav_menu_objects', 'vergedigital_menu_header_projetos', 10, 2);

// Monta o link do WhatsApp com uma mensagem pronta (já codificada para URL).
// Use sempre com esc_url() no href: esc_url(vergedigital_whatsapp("Olá!"))
function vergedigital_whatsapp($mensagem = '', $numero = '5511974554227')
{
    $url = 'https://api.whatsapp.com/send?phone=' . $numero;
    if ('' !== $mensagem) {
        $url .= '&text=' . rawurlencode($mensagem);
    }
    return $url;
}

// llms.txt: resumo do site em Markdown para agentes e modelos de IA (auditoria
// "Navegação agêntica" do Lighthouse). O arquivo precisa estar na raiz do
// domínio, fora do tema — então é gerado aqui quando /llms.txt é pedido, e
// fica sempre em dia com os serviços e projetos publicados.
function vergedigital_llms_txt()
{
    $caminho = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $base = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($caminho !== $base . '/llms.txt') {
        return;
    }

    // Uma linha de Markdown: remove tags, marcadores de idioma do plugin de
    // tradução ("[pt]", "[:en]", "[:]") e quebras que quebrariam a lista.
    $limpar = function ($texto) {
        $texto = preg_replace('/\[:?[a-z]{0,2}\]/i', ' ', wp_strip_all_tags((string) $texto));
        return trim(preg_replace('/\s+/', ' ', $texto));
    };

    $linhas = array(
        '# Vergê Digital',
        '',
        '> Estúdio criativo brasileiro que une design e programação: identidade visual, design editorial, design gráfico, sites e social media para marcas e negócios.',
        '',
        'A Vergê Digital nasceu em 2025, formada por amigos criativos que se complementam entre design e desenvolvimento. Atende pedidos de orçamento pelo WhatsApp e mostra o portfólio organizado por área de serviço.',
        '',
        '## Serviços',
        '',
    );

    $servicos = array(
        'identidade-visual' => 'O primeiro passo da marca: logo, cores e diretrizes para um reconhecimento visual sólido.',
        'editorial'         => 'Livros, revistas, catálogos e apresentações com conteúdo visual bem estruturado.',
        'design-grafico'    => 'Materiais visuais para impressão ou digital, com identidade e profissionalismo.',
        'sites'             => 'Sites e plataformas funcionais, responsivas e impactantes (webdesign e programação).',
        'social-media'      => 'Posts, templates e identidade digital para engajar o público nas redes.',
    );
    foreach ($servicos as $slug => $descricao) {
        $categoria = get_category_by_slug($slug);
        if ($categoria) {
            $linhas[] = '- [' . $categoria->name . '](' . get_category_link($categoria) . '): ' . $descricao;
        }
    }

    $linhas[] = '';
    $linhas[] = '## Páginas';
    $linhas[] = '';
    $linhas[] = '- [Início](' . home_url('/') . '): apresentação do estúdio, serviços, projetos em destaque e formulário de contato.';
    $sobre = get_page_by_path('sobre');
    if ($sobre) {
        $linhas[] = '- [Sobre](' . get_permalink($sobre) . '): história, essência e serviços do estúdio.';
    }
    $todos = get_category_by_slug('todos');
    if ($todos) {
        $linhas[] = '- [Portfólio completo](' . get_category_link($todos) . '): todos os projetos publicados.';
    }

    $projetos = get_posts(array('numberposts' => 30, 'orderby' => 'date', 'order' => 'DESC'));
    if ($projetos) {
        $linhas[] = '';
        $linhas[] = '## Projetos';
        $linhas[] = '';
        foreach ($projetos as $projeto) {
            $resumo = $limpar(get_the_excerpt($projeto));
            $linhas[] = '- [' . $limpar(get_the_title($projeto)) . '](' . get_permalink($projeto) . ')' . ($resumo !== '' ? ': ' . wp_trim_words($resumo, 30, '…') : '');
        }
    }

    $linhas[] = '';
    $linhas[] = '## Contato';
    $linhas[] = '';
    $linhas[] = '- [WhatsApp](' . vergedigital_whatsapp('Olá, Vergê! Gostaria de pedir um orçamento.') . '): canal principal para orçamentos (+55 11 97455-4227).';
    $linhas[] = '- [Instagram](https://www.instagram.com/vergedigital_/): trabalhos recentes e bastidores.';
    $linhas[] = '- [Behance](https://www.behance.net/vergedigital_): estudos de caso completos.';
    $linhas[] = '';

    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo implode("\n", $linhas);
    exit;
}
add_action('init', 'vergedigital_llms_txt', 1);

// Verificação de propriedade do site no Google Search Console.
function vergedigital_google_site_verification()
{
    echo '<meta name="google-site-verification" content="9Wmu1cVN03JUtRzwRJWCbT010LF0rLpfmqkrQWHYYNU">' . "\n";
}
add_action('wp_head', 'vergedigital_google_site_verification', 1);

// /favicon.ico: quando a requisição chega ao WordPress e não há "Ícone do site"
// no Personalizar, redireciona para o ícone do tema em vez do logo do WordPress.
function vergedigital_favicon_ico()
{
    if (!has_site_icon()) {
        wp_redirect(get_stylesheet_directory_uri() . '/img/favicon/favicon.ico', 301);
        exit;
    }
}
add_action('do_faviconico', 'vergedigital_favicon_ico', 5);
