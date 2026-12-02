<?php
function social_share_links($post_id) {
    $post_url = urlencode(get_permalink($post_id)); // URL do post
    $post_title = urlencode(get_the_title($post_id)); // Título do post

    // Links de compartilhamento
    $facebook_link = "https://www.facebook.com/sharer/sharer.php?u=$post_url";
    $twitter_link  = "https://twitter.com/intent/tweet?text=$post_title&url=$post_url";
    $linkedin_link = "https://www.linkedin.com/sharing/share-offsite/?url=$post_url";
    $whatsapp_link = "https://api.whatsapp.com/send?text=$post_title%20-%20$post_url";

    echo '<ul class="social_share_links">';
    echo '<li><a href="' . $facebook_link . '" target="_blank"><span class="icon-facebook"></span></a></li>';
    echo '<li><a href="' . $twitter_link  . '" target="_blank"><span class="icon-twitter-bird"></span></a></li>';
    echo '<li><a href="' . $linkedin_link . '" target="_blank"><span class="icon-linkedin"></span></a></li>';
    echo '<li><a href="' . $whatsapp_link . '" target="_blank"><span class="icon-whatsapp"></span></a></li>';
    echo '</ul>';
}
?>

<?php get_header(); ?>

<?php
// Entra no loop (in_the_loop() = true): filtros do conteúdo, como o alt
// automático das imagens em inc/seo.php, dependem disso.
the_post();

// Título (H1) do case vem do tema — antes só o conteúdo era impresso e 7 de 8
// cases ficavam sem nenhum título. Se o conteúdo também tiver um H1, troque-o
// por H2 no editor.
$vd_servico = vergedigital_servico_do_post();
$vd_servico_nome = $vd_servico ? vergedigital_servicos()[$vd_servico->slug]['nome'] : '';
?>
<section class="container">
    <header class="case-header">
        <?php if ($vd_servico) : ?>
            <a class="case-header__servico" href="<?php echo esc_url(get_category_link($vd_servico)); ?>"><?php echo esc_html($vd_servico_nome); ?></a>
        <?php endif; ?>
        <h1 class="case-header__titulo"><?php the_title(); ?></h1>
    </header>

    <div class="content"><?php the_content(); ?></div>
</section>

<?php
// Fim do case: chamada para orçamento e outros projetos do mesmo serviço
// (links internos entre cases e para a página do serviço).
$vd_relacionados = get_posts(array(
    'numberposts'  => 3,
    'post__not_in' => array(get_the_ID()),
    'cat'          => $vd_servico ? $vd_servico->term_id : 0,
    'meta_key'     => '_thumbnail_id',
));
?>
<section class="container case-footer">
    <div class="case-footer__cta">
        <h2>Quer um projeto assim para a sua marca?</h2>
        <a class="primary" href="<?php echo esc_url(vergedigital_whatsapp('Olá, Vergê! Vi o projeto "' . get_the_title() . '" no site e quero orçar o meu.')); ?>" target="_blank" rel="noopener noreferrer">Peça seu orçamento <span class="material-icons-round">arrow_outward</span></a>
    </div>

    <?php if ($vd_relacionados) : ?>
        <h2 class="case-footer__titulo"><?php echo $vd_servico ? 'Mais projetos de ' . esc_html(mb_strtolower($vd_servico_nome)) : 'Outros projetos'; ?></h2>
        <div class="case-footer__lista">
            <?php foreach ($vd_relacionados as $vd_rel) : ?>
                <a href="<?php echo esc_url(get_permalink($vd_rel)); ?>">
                    <?php echo get_the_post_thumbnail($vd_rel, 'medium_large', array('sizes' => '(max-width: 770px) 100vw, 408px', 'loading' => 'lazy', 'alt' => '')); ?>
                    <span><?php echo esc_html(get_the_title($vd_rel)); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <a class="case-footer__todos" href="<?php echo esc_url($vd_servico ? get_category_link($vd_servico) : home_url('/category/todos/')); ?>">
        <?php echo $vd_servico ? 'Ver todos os projetos de ' . esc_html(mb_strtolower($vd_servico_nome)) : 'Ver todos os projetos'; ?>
        <span class="material-icons-round">arrow_outward</span>
    </a>
</section>

<?php get_footer(); ?>

<!-- <?php social_share_links(get_the_ID()); ?> -->