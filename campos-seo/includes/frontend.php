<?php
/**
 * Saída no front-end: título, meta descrição, canônica, robots, Open Graph,
 * Twitter, JSON-LD e o título do breadcrumb.
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Título do breadcrumb do post, caindo para o título do post.
 *
 * @param int $post_id ID do post.
 * @return string
 */
function cseo_breadcrumb_title( $post_id ) {
	$post_id = (int) $post_id;
	$title   = cseo_get( $post_id, 'bctitle' );
	return '' !== $title ? $title : get_the_title( $post_id );
}

/**
 * Substitui as variáveis no formato do Yoast (%%title%%, %%sitename%% etc.),
 * para que valores já gravados pelo Yoast funcionem com CSEO_PREFIX = '_yoast_wpseo_'.
 * Variáveis desconhecidas são removidas.
 *
 * @param string  $text Texto com variáveis.
 * @param WP_Post $post Post.
 * @return string
 */
function cseo_replace_vars( $text, $post ) {
	if ( false === strpos( $text, '%%' ) ) {
		return $text;
	}

	$category = '';
	$primary  = (int) cseo_get( $post->ID, 'primary_category' );
	$term     = $primary ? get_term( $primary, 'category' ) : null;
	if ( $term && ! is_wp_error( $term ) ) {
		$category = $term->name;
	} else {
		$terms = get_the_category( $post->ID );
		if ( $terms ) {
			$category = $terms[0]->name;
		}
	}

	$vars = array(
		'%%title%%'            => wp_strip_all_tags( get_the_title( $post ) ),
		'%%sitename%%'         => get_bloginfo( 'name' ),
		'%%sitedesc%%'         => get_bloginfo( 'description' ),
		'%%sep%%'              => apply_filters( 'document_title_separator', '-' ),
		'%%excerpt%%'          => wp_strip_all_tags( get_the_excerpt( $post ) ),
		'%%category%%'         => $category,
		'%%primary_category%%' => $category,
		'%%currentyear%%'      => wp_date( 'Y' ),
		'%%page%%'             => '',
	);

	$text = strtr( $text, $vars );
	$text = preg_replace( '/%%[a-z0-9_]+%%/i', '', $text );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Post exibido no front-end, se for uma página individual de tipo suportado.
 *
 * @return WP_Post|null
 */
function cseo_frontend_post() {
	if ( ! is_singular() ) {
		return null;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, cseo_post_types(), true ) ) {
		return null;
	}
	return $post;
}

/**
 * Título SEO pronto para exibir (com variáveis substituídas), ou ''.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function cseo_seo_title( $post ) {
	return cseo_replace_vars( cseo_get( $post->ID, 'title' ), $post );
}

/**
 * Meta descrição pronta para exibir, ou ''.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function cseo_meta_description( $post ) {
	return cseo_replace_vars( cseo_get( $post->ID, 'metadesc' ), $post );
}

/**
 * Indica se o plugin deve imprimir a saída no front-end. Com o Yoast ativo,
 * fica desligado para não duplicar as tags (filtro: cseo_frontend_enabled).
 *
 * @return bool
 */
function cseo_frontend_enabled() {
	return (bool) apply_filters( 'cseo_frontend_enabled', ! defined( 'WPSEO_VERSION' ) );
}

/**
 * <title>: usa o Título SEO quando preenchido.
 *
 * @param string $title Título vindo de outros filtros.
 * @return string
 */
function cseo_document_title( $title ) {
	$post = cseo_frontend_post();
	if ( $post ) {
		$seo_title = cseo_seo_title( $post );
		if ( '' !== $seo_title ) {
			return $seo_title;
		}
	}
	return $title;
}

/**
 * Canônica personalizada.
 *
 * @param string  $url  URL canônica padrão.
 * @param WP_Post $post Post.
 * @return string
 */
function cseo_canonical_url( $url, $post ) {
	$custom = cseo_get( $post->ID, 'canonical' );
	return '' !== $custom ? $custom : $url;
}

/**
 * Diretivas de robots do post.
 *
 * @param array $robots Diretivas atuais.
 * @return array
 */
function cseo_wp_robots( $robots ) {
	$post = cseo_frontend_post();
	if ( ! $post ) {
		return $robots;
	}

	// '2' (index) não força nada: se o site inteiro estiver bloqueado para buscadores, isso prevalece.
	if ( '1' === cseo_get( $post->ID, 'meta-robots-noindex' ) ) {
		$robots['noindex'] = true;
		unset( $robots['index'] );
	}
	if ( '1' === cseo_get( $post->ID, 'meta-robots-nofollow' ) ) {
		$robots['nofollow'] = true;
		unset( $robots['follow'] );
	}

	$adv_field = cseo_fields()['meta-robots-adv'];
	$adv       = cseo_sanitize_value( $adv_field, cseo_get( $post->ID, 'meta-robots-adv' ) );
	foreach ( array_filter( explode( ',', $adv ) ) as $directive ) {
		$robots[ $directive ] = true;
	}
	if ( isset( $robots['noimageindex'] ) || isset( $robots['nosnippet'] ) ) {
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}

/**
 * Imagem de Open Graph: campo do Facebook ou imagem destacada.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function cseo_og_image( $post ) {
	$image = cseo_get( $post->ID, 'opengraph-image' );
	if ( '' === $image && has_post_thumbnail( $post ) ) {
		$image = (string) get_the_post_thumbnail_url( $post, 'full' );
	}
	return $image;
}

/**
 * Monta os valores sociais e de schema do post.
 *
 * @param WP_Post $post Post.
 * @return array
 */
function cseo_social_data( $post ) {
	$seo_title = cseo_seo_title( $post );
	$metadesc  = cseo_meta_description( $post );

	$og_title = cseo_replace_vars( cseo_get( $post->ID, 'opengraph-title' ), $post );
	if ( '' === $og_title ) {
		$og_title = '' !== $seo_title ? $seo_title : wp_strip_all_tags( get_the_title( $post ) );
	}
	$og_desc = cseo_replace_vars( cseo_get( $post->ID, 'opengraph-description' ), $post );
	if ( '' === $og_desc ) {
		$og_desc = $metadesc;
	}
	$og_image = cseo_og_image( $post );

	$tw_title = cseo_replace_vars( cseo_get( $post->ID, 'twitter-title' ), $post );
	$tw_desc  = cseo_replace_vars( cseo_get( $post->ID, 'twitter-description' ), $post );
	$tw_image = cseo_get( $post->ID, 'twitter-image' );

	$data = array(
		'url'      => (string) wp_get_canonical_url( $post ),
		'title'    => $seo_title,
		'desc'     => $metadesc,
		'og_type'  => 'post' === $post->post_type ? 'article' : 'website',
		'og_title' => $og_title,
		'og_desc'  => $og_desc,
		'og_image' => $og_image,
		'tw_title' => '' !== $tw_title ? $tw_title : $og_title,
		'tw_desc'  => '' !== $tw_desc ? $tw_desc : $og_desc,
		'tw_image' => '' !== $tw_image ? $tw_image : $og_image,
	);

	/**
	 * Permite ao tema completar o que ficou vazio (descrição, imagem padrão etc.).
	 *
	 * @param array   $data Valores sociais e de schema.
	 * @param WP_Post $post Post.
	 */
	return (array) apply_filters( 'cseo_social_data', $data, $post );
}

/**
 * Nó JSON-LD da página e, em posts, do artigo.
 *
 * @param WP_Post $post Post.
 * @param array   $data Dados de cseo_social_data().
 * @return array
 */
function cseo_schema_graph( $post, $data ) {
	$url     = '' !== $data['url'] ? $data['url'] : get_permalink( $post );
	$page_id = $url . '#webpage';

	$page_type = cseo_get( $post->ID, 'schema_page_type' );
	if ( ! array_key_exists( $page_type, cseo_schema_page_types() ) || '' === $page_type ) {
		$page_type = 'WebPage';
	}

	$page = array(
		'@type'         => $page_type,
		'@id'           => $page_id,
		'url'           => $url,
		// wp_get_document_title() devolve entidades HTML (&#8211;); no JSON-LD vão como texto.
		'name'          => html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' ),
		'inLanguage'    => get_bloginfo( 'language' ),
		'datePublished' => get_post_time( 'c', true, $post ),
		'dateModified'  => get_post_modified_time( 'c', true, $post ),
	);
	if ( '' !== $data['desc'] ) {
		$page['description'] = $data['desc'];
	}
	if ( '' !== $data['og_image'] ) {
		$page['primaryImageOfPage'] = array(
			'@type' => 'ImageObject',
			'url'   => $data['og_image'],
		);
	}

	$graph = array( $page );

	if ( 'post' === $post->post_type ) {
		$article_type = cseo_get( $post->ID, 'schema_article_type' );
		if ( ! array_key_exists( $article_type, cseo_schema_article_types() ) || '' === $article_type ) {
			$article_type = 'Article';
		}

		if ( 'None' !== $article_type ) {
			$article = array(
				'@type'            => $article_type,
				'@id'              => $url . '#article',
				'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
				'datePublished'    => get_post_time( 'c', true, $post ),
				'dateModified'     => get_post_modified_time( 'c', true, $post ),
				'mainEntityOfPage' => array( '@id' => $page_id ),
				'isPartOf'         => array( '@id' => $page_id ),
				'inLanguage'       => get_bloginfo( 'language' ),
				'author'           => array(
					'@type' => 'Person',
					'name'  => get_the_author_meta( 'display_name', (int) $post->post_author ),
				),
			);
			if ( '' !== $data['desc'] ) {
				$article['description'] = $data['desc'];
			}
			if ( '' !== $data['og_image'] ) {
				$article['image'] = $data['og_image'];
			}
			$primary = (int) cseo_get( $post->ID, 'primary_category' );
			$term    = $primary ? get_term( $primary, 'category' ) : null;
			if ( $term && ! is_wp_error( $term ) ) {
				$article['articleSection'] = $term->name;
			}
			$graph[] = $article;
		}
	}

	return (array) apply_filters( 'cseo_schema_graph', $graph, $post );
}

/**
 * Imprime meta descrição, Open Graph, Twitter e JSON-LD no <head>.
 */
function cseo_head() {
	$post = cseo_frontend_post();
	if ( ! $post ) {
		return;
	}
	$data = cseo_social_data( $post );

	echo "\n<!-- Campos SEO -->\n";
	if ( '' !== $data['desc'] ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $data['desc'] ) );
	}

	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $data['og_type'] ) );
	if ( '' !== $data['url'] ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $data['url'] ) );
	}
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $data['og_title'] ) );
	if ( '' !== $data['og_desc'] ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $data['og_desc'] ) );
	}
	if ( '' !== $data['og_image'] ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $data['og_image'] ) );
	}

	printf( '<meta name="twitter:card" content="%s">' . "\n", '' !== $data['tw_image'] ? 'summary_large_image' : 'summary' );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $data['tw_title'] ) );
	if ( '' !== $data['tw_desc'] ) {
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $data['tw_desc'] ) );
	}
	if ( '' !== $data['tw_image'] ) {
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $data['tw_image'] ) );
	}

	$schema = array(
		'@context' => 'https://schema.org',
		'@graph'   => cseo_schema_graph( $post, $data ),
	);
	// JSON_HEX_TAG impede que um "</script>" dentro de algum texto feche o bloco.
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo "<!-- /Campos SEO -->\n";
}

/**
 * Liga os filtros do front-end.
 */
function cseo_frontend_init() {
	if ( is_admin() || ! cseo_frontend_enabled() ) {
		return;
	}
	add_filter( 'pre_get_document_title', 'cseo_document_title', 20 );
	add_filter( 'get_canonical_url', 'cseo_canonical_url', 10, 2 );
	add_filter( 'wp_robots', 'cseo_wp_robots', 20 );
	add_action( 'wp_head', 'cseo_head', 2 );
}
add_action( 'wp', 'cseo_frontend_init' );
