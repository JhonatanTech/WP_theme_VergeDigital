<?php get_header(); ?>

<?php /* Busca interna: sai com noindex (inc/seo.php). Antes o template usava
   uma variável $p que não existia (avisos de PHP e cards sem link) e um H1
   vazio (single_cat_title() não vale na busca). */ ?>
<div class="container">
    <h1>Resultados para “<?php echo esc_html(get_search_query()); ?>”</h1>
</div>
<div class="category">
    <section class="container">
        <?php if (have_posts()) {
            while (have_posts()) {
                the_post(); ?>
                <div class="post">
                    <a href="<?php echo esc_url(get_permalink()); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>">
                        <?php echo has_post_thumbnail()
                            ? get_the_post_thumbnail(get_the_ID(), 'medium_large', array('sizes' => '(max-width: 770px) 100vw, (max-width: 900px) 50vw, 408px', 'alt' => ''))
                            : '<img src="' . get_stylesheet_directory_uri() . '/img/thumbnail.jpg" alt="" width="1024" height="701" loading="lazy">'; ?>
                    </a>
                    <div class="preview">
                        <h3><?php the_title(); ?></h3>
                        <p><?php echo esc_html(get_the_excerpt()); ?></p>
                        <a href="<?php echo esc_url(get_permalink()); ?>">Ver projeto<span class="material-icons-round">arrow_forward</span></a>
                    </div>
                </div>
            <?php }
        } else { ?>
            <div class="container erro-404">
                <img src="<?php echo get_stylesheet_directory_uri(); ?>/img/404.svg" alt="">
                <p class="erro-404__titulo">Nada encontrado para essa busca.</p>
            </div>
        <?php } ?>
    </section>
</div>
<div class="container pagination">
    <?php wordpress_pagination(); ?>
</div>
<?php get_footer(); ?>
