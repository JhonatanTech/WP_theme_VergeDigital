<?php get_header(); ?>

<div class="category">

    <div class="container header-category">
        <div class="header-category__texto">
            <h1 class=""><?php is_category('todos') ? print('Todos os nossos projetos') : single_cat_title(); ?></h1><?php /* Nome da categoria */ ?>
            <?php
            // Introdução da categoria (texto próprio em Posts → Categorias →
            // Descrição; senão o texto padrão do serviço em inc/seo.php).
            // Sem ela a página tinha só imagens e ~110 palavras de menu.
            $vd_intro = trim(category_description());
            if ('' === $vd_intro) {
                $vd_intro = '<p>' . esc_html(vergedigital_descricao()) . '</p>';
            }
            ?>
            <div class="category-intro"><?php echo wp_kses_post($vd_intro); ?></div>
        </div>

        <div class="category-buttons">
            <?php
            // "Todos" aponta para a categoria todos (que lista todos os posts).
            // Ela, a "Exibir na home" (de uso interno) e a categoria aberta
            // ficam fora do loop.
            $todos = get_category_by_slug('todos');
            $home  = get_category_by_slug('exibir-na-home');
            ?>
            <?php if (!is_category('todos')) : ?>
                <a href="<?php echo esc_url($todos ? get_category_link($todos) : home_url('/')); ?>">Todos os nossos projetos</a>
            <?php endif; ?>

            <?php
            $categories = get_categories([
                'orderby' => 'name',
                'order'   => 'ASC',
                'exclude' => array_filter([
                    $todos ? $todos->term_id : 0,
                    $home ? $home->term_id : 0,
                    get_queried_object_id(),
                ]),
            ]);

            foreach ($categories as $category) :
                $slug = esc_attr($category->slug);
            ?>
                <a href="<?php echo get_category_link($category->term_id); ?>"
                    class="category-<?php echo $slug; ?>">
                    <?php echo esc_html($category->name); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <section class="container">
        <?php if (have_posts()) {
            while (have_posts()) {
                the_post(); ?><?php /* Loop de posts */ ?>
                <div class="post">
                    <?php /* O card só tem imagem: o aria-label dá ao link um nome para leitores de tela. */ ?>
                    <a href="<?php echo esc_url(get_permalink()); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>">
                        <?php
                        // "medium_large" (768px) + sizes: antes ia a imagem original
                        // ("full"), com PNGs de 2–3 MB na grade.
                        echo has_post_thumbnail()
                            ? get_the_post_thumbnail(get_the_ID(), 'medium_large', array('sizes' => '(max-width: 770px) 100vw, (max-width: 900px) 50vw, 408px', 'alt' => ''))
                            : '<img src="' . get_stylesheet_directory_uri() . '/img/thumbnail.jpg" alt="" width="1024" height="701" loading="lazy">'; ?>
                    </a>
                </div>
            <?php }
        } else { ?>
            <div class="container erro-404">
                <?php if (!array_key_exists(get_queried_object()->slug, vergedigital_servico_textos())) : ?>
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/img/404.svg" alt="">
                <?php endif; ?>
                <?php /* <p> e não <h1>: a página já tem o H1 com o nome da categoria.
                     Categoria vazia e sem texto sai com noindex (inc/seo.php). */ ?>
                <p class="erro-404__titulo">Ainda não publicamos projetos nesta categoria. Que tal ser o primeiro?</p>
            </div>
        <?php } ?>
    </section>
</div>

<?php
// Nas categorias de serviço, abaixo do portfólio: o que entregamos, como
// funciona e perguntas frequentes (a página passa a responder quem busca
// pelo serviço, não só mostrar imagens). Só na primeira página da lista.
if (!is_paged()) {
    vergedigital_servico_detalhes(get_queried_object()->slug);
}
?>

<div class="container orcar">
    <a href="<?php echo esc_url(vergedigital_whatsapp('Olá, Vergê! Vi os projetos de ' . single_cat_title('', false) . ' no site e quero orçar o meu.')); ?>" class="contato">quero orçar meu projeto
        <span class="material-icons-round">arrow_outward</span></a>
</div>

<div class="container pagination">
    <?php wordpress_pagination(); ?>
</div>
<?php get_footer(); ?>