<?php get_header(); ?>

<div class="category">

    <div class="container header-category">
        <h1 class=""><?php is_category('todos') ? print('Todos os nossos projetos') : single_cat_title(); ?></h1><!-- Nome da categoria -->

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
                the_post(); ?><!-- Loop de posts -->
                <div class="post">
                    <!-- O card só tem imagem: o aria-label dá ao link um nome para leitores de tela. -->
                    <a href="<?php echo esc_url(get_permalink()); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>">
                        <?php echo get_the_post_thumbnail(get_the_ID(), 'full') ? get_the_post_thumbnail(get_the_ID(), 'full') : '<img src="' . get_stylesheet_directory_uri() . '/img/thumbnail.jpg" alt="" width="1024" height="701" loading="lazy">'; ?>
                    </a>
                </div>
            <?php }
        } else { ?>
            <div class="container erro-404">
                <img src="<?php echo get_stylesheet_directory_uri(); ?>/img/404.svg">
                <h1>Ops! Conteúdo não encontrado nesta categoria.</h1>
            </div>
        <?php } ?>
    </section>
</div>

<div class="container orcar">
    <a href="<?php echo esc_url(vergedigital_whatsapp('Olá, Vergê! Vi os projetos de ' . single_cat_title('', false) . ' no site e quero orçar o meu.')); ?>" class="contato">quero orçar meu projeto
        <span class="material-icons-round">arrow_outward</span></a>
</div>

<div class="container pagination">
    <?php wordpress_pagination(); ?>
</div>
<?php get_footer(); ?>