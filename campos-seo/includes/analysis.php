<?php
/**
 * Análise de SEO e legibilidade, calculada ao salvar o post.
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normaliza texto para comparação: minúsculas, sem acentos, espaços simples.
 *
 * @param string $text Texto.
 * @return string
 */
function cseo_normalize( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = remove_accents( $text );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Indica se a frase-chave aparece no texto.
 *
 * @param string $keyword Frase-chave.
 * @param string $text    Texto onde procurar.
 * @return bool
 */
function cseo_contains_keyword( $keyword, $text ) {
	$keyword = cseo_normalize( $keyword );
	return '' !== $keyword && false !== strpos( cseo_normalize( $text ), $keyword );
}

/**
 * Conta palavras de um texto puro (aceita letras acentuadas).
 *
 * @param string $text Texto sem HTML.
 * @return int
 */
function cseo_word_count( $text ) {
	$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
	return (int) preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\'’\-]*/u', $text );
}

/**
 * Prepara o HTML do conteúdo para análise: remove comentários de bloco e
 * shortcodes e aplica os parágrafos automáticos do editor clássico.
 *
 * @param string $content post_content bruto.
 * @return string
 */
function cseo_content_html( $content ) {
	$content = preg_replace( '/<!--.*?-->/s', '', (string) $content );
	$content = strip_shortcodes( $content );
	return wpautop( $content );
}

/**
 * Texto de cada elemento de um tipo de tag (ex.: 'p'), sem HTML.
 *
 * @param string $html HTML.
 * @param string $tags Tags em formato de regex (ex.: 'p' ou 'h[2-4]').
 * @return string[]
 */
function cseo_tag_texts( $html, $tags ) {
	$texts = array();
	if ( preg_match_all( '#<(' . $tags . ')(\s[^>]*)?>(.*?)</\1>#is', $html, $matches ) ) {
		foreach ( $matches[3] as $inner ) {
			$text = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $text ) {
				$texts[] = $text;
			}
		}
	}
	return $texts;
}

/**
 * Classifica os links do conteúdo em internos e externos.
 *
 * @param string $html HTML.
 * @return array{internal:int,external:int}
 */
function cseo_count_links( $html ) {
	$counts    = array(
		'internal' => 0,
		'external' => 0,
	);
	$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$home_host = preg_replace( '/^www\./', '', $home_host );

	if ( ! preg_match_all( '#<a\s[^>]*href\s*=\s*(["\'])(.*?)\1#is', $html, $matches ) ) {
		return $counts;
	}

	foreach ( $matches[2] as $href ) {
		$href = trim( html_entity_decode( $href, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $href || '#' === $href[0] || preg_match( '#^(mailto|tel|javascript|sms):#i', $href ) ) {
			continue;
		}
		if ( 0 === strpos( $href, '//' ) ) {
			$href = 'https:' . $href;
		}
		$host = wp_parse_url( $href, PHP_URL_HOST );
		if ( empty( $host ) ) {
			// URL relativa: aponta para o próprio site.
			$counts['internal']++;
			continue;
		}
		$host = preg_replace( '/^www\./', '', strtolower( $host ) );
		if ( $host === $home_host ) {
			$counts['internal']++;
		} else {
			$counts['external']++;
		}
	}
	return $counts;
}

/**
 * Indica se há pelo menos uma imagem com texto alternativo não vazio.
 *
 * @param string $html HTML.
 * @return bool
 */
function cseo_has_image_with_alt( $html ) {
	if ( ! preg_match_all( '#<img\s[^>]*>#is', $html, $images ) ) {
		return false;
	}
	foreach ( $images[0] as $img ) {
		if ( preg_match( '#\salt\s*=\s*(["\'])(.*?)\1#is', $img, $alt ) && '' !== trim( $alt[2] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Divide um texto em frases.
 *
 * @param string $text Texto puro.
 * @return string[]
 */
function cseo_sentences( $text ) {
	$parts = preg_split( '/(?<=[.!?…])\s+/u', trim( $text ) );
	return array_values( array_filter( array_map( 'trim', (array) $parts ), 'strlen' ) );
}

/**
 * Executa a análise de um post.
 *
 * Os valores dos campos vêm das metas já gravadas, a menos que sejam passados
 * em $values (sufixo => valor).
 *
 * @param WP_Post|int $post   Post.
 * @param array       $values Valores dos campos que substituem as metas.
 * @return array{seo:array,readability:array,seo_score:int,readability_score:int,words:int,reading_time:int}
 */
function cseo_analyze( $post, $values = array() ) {
	$post = get_post( $post );
	$get  = static function ( $suffix ) use ( $post, $values ) {
		return array_key_exists( $suffix, $values ) ? (string) $values[ $suffix ] : cseo_get( $post->ID, $suffix );
	};

	$keyword  = $get( 'focuskw' );
	$title    = $get( 'title' );
	$metadesc = $get( 'metadesc' );
	$html     = cseo_content_html( $post->post_content );
	$text     = trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	$words    = cseo_word_count( $text );

	// O título efetivo é o Título SEO; vazio, vale o título do post (é o que vai para o <title>).
	$seo_title = '' !== $title ? cseo_replace_vars( $title, $post ) : $post->post_title;
	$title_len = function_exists( 'mb_strlen' ) ? mb_strlen( $seo_title, 'UTF-8' ) : strlen( $seo_title );
	$desc_len  = function_exists( 'mb_strlen' ) ? mb_strlen( $metadesc, 'UTF-8' ) : strlen( $metadesc );

	$paragraphs = cseo_tag_texts( $html, 'p' );
	$first_para = isset( $paragraphs[0] ) ? $paragraphs[0] : '';
	$slug       = '' !== $post->post_name ? urldecode( $post->post_name ) : sanitize_title( $post->post_title );
	$links      = cseo_count_links( $html );
	$has_kw     = '' !== trim( $keyword );

	$seo = array(
		array(
			'label' => __( 'Frase-chave de foco preenchida', 'campos-seo' ),
			'pass'  => $has_kw,
		),
		array(
			'label' => __( 'Frase-chave aparece no título SEO', 'campos-seo' ),
			'pass'  => $has_kw && cseo_contains_keyword( $keyword, $seo_title ),
		),
		array(
			'label' => __( 'Frase-chave aparece na meta descrição', 'campos-seo' ),
			'pass'  => $has_kw && cseo_contains_keyword( $keyword, $metadesc ),
		),
		array(
			'label' => __( 'Frase-chave aparece no primeiro parágrafo', 'campos-seo' ),
			'pass'  => $has_kw && cseo_contains_keyword( $keyword, $first_para ),
		),
		array(
			'label' => __( 'Frase-chave aparece no slug', 'campos-seo' ),
			'pass'  => $has_kw && '' !== sanitize_title( $keyword ) && false !== strpos( $slug, sanitize_title( $keyword ) ),
		),
		array(
			/* translators: %d: tamanho atual do título. */
			'label' => sprintf( __( 'Título SEO entre 30 e 60 caracteres (atual: %d)', 'campos-seo' ), $title_len ),
			'pass'  => $title_len >= 30 && $title_len <= 60,
		),
		array(
			/* translators: %d: tamanho atual da meta descrição. */
			'label' => sprintf( __( 'Meta descrição entre 120 e 155 caracteres (atual: %d)', 'campos-seo' ), $desc_len ),
			'pass'  => $desc_len >= 120 && $desc_len <= 155,
		),
		array(
			/* translators: %d: número de palavras. */
			'label' => sprintf( __( 'Conteúdo com pelo menos 300 palavras (atual: %d)', 'campos-seo' ), $words ),
			'pass'  => $words >= 300,
		),
		array(
			/* translators: 1: links internos, 2: links externos. */
			'label' => sprintf( __( 'Pelo menos um link interno e um externo (internos: %1$d, externos: %2$d)', 'campos-seo' ), $links['internal'], $links['external'] ),
			'pass'  => $links['internal'] > 0 && $links['external'] > 0,
		),
		array(
			'label' => __( 'Pelo menos uma imagem com texto alternativo', 'campos-seo' ),
			'pass'  => cseo_has_image_with_alt( $html ),
		),
	);

	// Legibilidade: frases e parágrafos vêm dos blocos de texto (p, li, títulos).
	$blocks    = cseo_tag_texts( $html, 'p|li|h[1-6]|blockquote' );
	$sentences = array();
	foreach ( $blocks as $block ) {
		$sentences = array_merge( $sentences, cseo_sentences( $block ) );
	}
	$long_sentences = 0;
	foreach ( $sentences as $sentence ) {
		if ( cseo_word_count( $sentence ) > 20 ) {
			$long_sentences++;
		}
	}
	$long_ratio = $sentences ? $long_sentences / count( $sentences ) : 0;

	$longest_para = 0;
	foreach ( $paragraphs as $para ) {
		$longest_para = max( $longest_para, cseo_word_count( $para ) );
	}

	// Subtítulos: nenhum trecho entre subtítulos (h2–h4) pode passar de 300 palavras.
	$sections        = preg_split( '#<h[2-4](\s[^>]*)?>.*?</h[2-4]>#is', $html );
	$longest_section = 0;
	foreach ( (array) $sections as $section ) {
		$longest_section = max( $longest_section, cseo_word_count( wp_strip_all_tags( $section ) ) );
	}

	$has_text    = $words > 0;
	$readability = array(
		array(
			/* translators: %s: porcentagem de frases longas. */
			'label' => sprintf( __( 'No máximo 25%% das frases com mais de 20 palavras (atual: %s%%)', 'campos-seo' ), number_format_i18n( $long_ratio * 100, 0 ) ),
			'pass'  => $has_text && $long_ratio <= 0.25,
		),
		array(
			/* translators: %d: palavras do maior parágrafo. */
			'label' => sprintf( __( 'Nenhum parágrafo com mais de 150 palavras (maior: %d)', 'campos-seo' ), $longest_para ),
			'pass'  => $has_text && $longest_para <= 150,
		),
		array(
			/* translators: %d: palavras do maior trecho sem subtítulo. */
			'label' => sprintf( __( 'Pelo menos um subtítulo (h2–h4) a cada 300 palavras (maior trecho sem subtítulo: %d)', 'campos-seo' ), $longest_section ),
			'pass'  => $has_text && $longest_section <= 300,
		),
	);

	$score = static function ( $checks ) {
		$passed = count( array_filter( wp_list_pluck( $checks, 'pass' ) ) );
		return (int) round( $passed / count( $checks ) * 100 );
	};

	return array(
		'seo'               => $seo,
		'readability'       => $readability,
		'seo_score'         => $score( $seo ),
		'readability_score' => $score( $readability ),
		'words'             => $words,
		'reading_time'      => max( 1, (int) ceil( $words / 200 ) ),
	);
}
