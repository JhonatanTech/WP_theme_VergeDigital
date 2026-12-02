<?php
/**
 * Definição dos campos, das opções dos dropdowns e registro das metas.
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta key completa a partir do sufixo.
 *
 * @param string $suffix Sufixo do campo (ex.: 'metadesc').
 * @return string
 */
function cseo_meta_key( $suffix ) {
	return CSEO_PREFIX . $suffix;
}

/**
 * Lê o valor de um campo do post.
 *
 * @param int    $post_id ID do post.
 * @param string $suffix  Sufixo do campo.
 * @return string
 */
function cseo_get( $post_id, $suffix ) {
	$value = get_post_meta( (int) $post_id, cseo_meta_key( $suffix ), true );
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Tipos de post em que a caixa aparece: todos os públicos, exceto anexos
 * (anexos não disparam save_post e têm tela de edição própria).
 *
 * @return string[]
 */
function cseo_post_types() {
	$types = get_post_types( array( 'public' => true ), 'names' );
	unset( $types['attachment'] );
	return array_values( (array) apply_filters( 'cseo_post_types', array_values( $types ) ) );
}

/**
 * Abas da caixa, na ordem em que aparecem.
 *
 * @return array<string,string>
 */
function cseo_tabs() {
	return array(
		'seo'      => __( 'SEO', 'campos-seo' ),
		'avancado' => __( 'Avançado', 'campos-seo' ),
		'schema'   => __( 'Schema', 'campos-seo' ),
		'social'   => __( 'Social', 'campos-seo' ),
		'analise'  => __( 'Análise', 'campos-seo' ),
	);
}

/**
 * Opções de Tipo de página (valor gravado => rótulo).
 *
 * @return array<string,string>
 */
function cseo_schema_page_types() {
	return array(
		''                  => __( 'Padrão do tipo de conteúdo', 'campos-seo' ),
		'WebPage'           => __( 'Página da web', 'campos-seo' ),
		'ItemPage'          => __( 'Página de item', 'campos-seo' ),
		'AboutPage'         => __( 'Página Sobre', 'campos-seo' ),
		'FAQPage'           => __( 'Página de FAQ', 'campos-seo' ),
		'QAPage'            => __( 'Página de perguntas e respostas', 'campos-seo' ),
		'ProfilePage'       => __( 'Página de perfil', 'campos-seo' ),
		'ContactPage'       => __( 'Página de contato', 'campos-seo' ),
		'MedicalWebPage'    => __( 'Página médica', 'campos-seo' ),
		'CollectionPage'    => __( 'Página de coleção', 'campos-seo' ),
		'CheckoutPage'      => __( 'Página de checkout', 'campos-seo' ),
		'RealEstateListing' => __( 'Anúncio de imóvel', 'campos-seo' ),
		'SearchResultsPage' => __( 'Página de resultados de busca', 'campos-seo' ),
	);
}

/**
 * Opções de Tipo de artigo (valor gravado => rótulo).
 *
 * @return array<string,string>
 */
function cseo_schema_article_types() {
	return array(
		''                         => __( 'Padrão do tipo de conteúdo', 'campos-seo' ),
		'Article'                  => __( 'Artigo', 'campos-seo' ),
		'BlogPosting'              => __( 'Post de blog', 'campos-seo' ),
		'SocialMediaPosting'       => __( 'Post de rede social', 'campos-seo' ),
		'NewsArticle'              => __( 'Notícia', 'campos-seo' ),
		'AdvertiserContentArticle' => __( 'Conteúdo de anunciante', 'campos-seo' ),
		'SatiricalArticle'         => __( 'Artigo satírico', 'campos-seo' ),
		'ScholarlyArticle'         => __( 'Artigo acadêmico', 'campos-seo' ),
		'TechArticle'              => __( 'Artigo técnico', 'campos-seo' ),
		'Report'                   => __( 'Relatório', 'campos-seo' ),
		'None'                     => __( 'Nenhum', 'campos-seo' ),
	);
}

/**
 * Opções de Categoria principal: as categorias do site (ID => nome).
 *
 * @return array<string,string>
 */
function cseo_category_options() {
	$options = array( '' => __( '— Nenhuma —', 'campos-seo' ) );
	$terms   = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$options[ (string) $term->term_id ] = $term->name;
		}
	}
	return $options;
}

/**
 * Definição de todos os campos, indexada pelo sufixo da meta key.
 *
 * Chaves de cada campo:
 * - label:    rótulo exibido
 * - tab:      aba em que aparece
 * - type:     text | textarea | url | checkbox | select | multiselect | media | readonly
 * - options:  valor => rótulo (select e multiselect), ou callable que devolve isso
 * - default:  valor tratado como "vazio" (não é gravado)
 * - ideal:    limite de caracteres mostrado no contador
 * - help:     texto de ajuda abaixo do campo
 * - id_field: (media) sufixo do campo que guarda o ID do anexo
 * - hidden:   não é renderizado sozinho (ex.: ID da imagem, renderizado junto com a URL)
 *
 * @return array<string,array>
 */
function cseo_fields() {
	$fields = array(
		// Aba SEO.
		'focuskw'                        => array(
			'label' => __( 'Frase-chave de foco', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'text',
			'help'  => __( 'A palavra ou frase principal pela qual você quer que este conteúdo seja encontrado.', 'campos-seo' ),
		),
		'title'                          => array(
			'label' => __( 'Título SEO', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'text',
			'ideal' => 60,
			'help'  => __( 'Título que aparece na aba do navegador e no Google. Se ficar vazio, usa o título do post.', 'campos-seo' ),
		),
		'metadesc'                       => array(
			'label' => __( 'Meta descrição', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'textarea',
			'ideal' => 155,
			'help'  => __( 'Resumo que aparece abaixo do título no Google.', 'campos-seo' ),
		),
		'focuskeywords'                  => array(
			'label' => __( 'Frases-chave relacionadas', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'text',
			'list'  => true,
			'help'  => __( 'Separe por vírgula.', 'campos-seo' ),
		),
		'keywordsynonyms'                => array(
			'label' => __( 'Sinônimos da frase-chave', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'text',
			'list'  => true,
			'help'  => __( 'Separe por vírgula.', 'campos-seo' ),
		),
		'is_cornerstone'                 => array(
			'label' => __( 'Conteúdo pilar (cornerstone)', 'campos-seo' ),
			'tab'   => 'seo',
			'type'  => 'checkbox',
			'help'  => __( 'Marque se este é um dos conteúdos mais importantes e completos do site.', 'campos-seo' ),
		),
		'primary_category'               => array(
			'label'    => __( 'Categoria principal', 'campos-seo' ),
			'tab'      => 'seo',
			'type'     => 'select',
			'options'  => 'cseo_category_options',
			'taxonomy' => 'category',
		),

		// Aba Avançado.
		'meta-robots-noindex'            => array(
			'label'   => __( 'Permitir que buscadores mostrem este conteúdo nos resultados?', 'campos-seo' ),
			'tab'     => 'avancado',
			'type'    => 'select',
			'options' => array(
				''  => __( 'Padrão do tipo de conteúdo', 'campos-seo' ),
				'2' => __( 'Sim (index)', 'campos-seo' ),
				'1' => __( 'Não (noindex)', 'campos-seo' ),
			),
		),
		'meta-robots-nofollow'           => array(
			'label'   => __( 'Buscadores devem seguir os links deste conteúdo?', 'campos-seo' ),
			'tab'     => 'avancado',
			'type'    => 'select',
			'default' => '0',
			'options' => array(
				'0' => __( 'Sim (follow)', 'campos-seo' ),
				'1' => __( 'Não (nofollow)', 'campos-seo' ),
			),
		),
		'meta-robots-adv'                => array(
			'label'   => __( 'Meta robots avançado', 'campos-seo' ),
			'tab'     => 'avancado',
			'type'    => 'multiselect',
			'options' => array(
				'noimageindex' => __( 'Sem índice de imagens', 'campos-seo' ),
				'noarchive'    => __( 'Sem arquivo/cache', 'campos-seo' ),
				'nosnippet'    => __( 'Sem snippet', 'campos-seo' ),
			),
			'help'    => __( 'Segure Ctrl (ou Cmd no Mac) para escolher mais de uma opção.', 'campos-seo' ),
		),
		'bctitle'                        => array(
			'label' => __( 'Título do breadcrumb', 'campos-seo' ),
			'tab'   => 'avancado',
			'type'  => 'text',
			'help'  => __( 'Se ficar vazio, o breadcrumb usa o título do post.', 'campos-seo' ),
		),
		'canonical'                      => array(
			'label' => __( 'URL canônica', 'campos-seo' ),
			'tab'   => 'avancado',
			'type'  => 'url',
			'help'  => __( 'Preencha só se este conteúdo for cópia de outra página. Se ficar vazio, usa o endereço do próprio post.', 'campos-seo' ),
		),

		// Aba Schema.
		'schema_page_type'               => array(
			'label'   => __( 'Tipo de página', 'campos-seo' ),
			'tab'     => 'schema',
			'type'    => 'select',
			'options' => 'cseo_schema_page_types',
		),
		'schema_article_type'            => array(
			'label'      => __( 'Tipo de artigo', 'campos-seo' ),
			'tab'        => 'schema',
			'type'       => 'select',
			'options'    => 'cseo_schema_article_types',
			'post_types' => array( 'post' ),
		),

		// Aba Social.
		'opengraph-image'                => array(
			'label'    => __( 'Imagem do Facebook (Open Graph)', 'campos-seo' ),
			'tab'      => 'social',
			'type'     => 'media',
			'id_field' => 'opengraph-image-id',
			'help'     => __( 'Tamanho recomendado: 1200 × 630 px. Se ficar vazio, usa a imagem destacada.', 'campos-seo' ),
		),
		'opengraph-image-id'             => array(
			'label'  => __( 'ID da imagem do Facebook', 'campos-seo' ),
			'tab'    => 'social',
			'type'   => 'media_id',
			'hidden' => true,
		),
		'opengraph-title'                => array(
			'label' => __( 'Título do Facebook', 'campos-seo' ),
			'tab'   => 'social',
			'type'  => 'text',
			'help'  => __( 'Se ficar vazio, usa o Título SEO.', 'campos-seo' ),
		),
		'opengraph-description'          => array(
			'label' => __( 'Descrição do Facebook', 'campos-seo' ),
			'tab'   => 'social',
			'type'  => 'textarea',
			'help'  => __( 'Se ficar vazio, usa a meta descrição.', 'campos-seo' ),
		),
		'twitter-image'                  => array(
			'label'    => __( 'Imagem do X/Twitter', 'campos-seo' ),
			'tab'      => 'social',
			'type'     => 'media',
			'id_field' => 'twitter-image-id',
			'help'     => __( 'Se ficar vazio, usa a imagem do Facebook.', 'campos-seo' ),
		),
		'twitter-image-id'               => array(
			'label'  => __( 'ID da imagem do X/Twitter', 'campos-seo' ),
			'tab'    => 'social',
			'type'   => 'media_id',
			'hidden' => true,
		),
		'twitter-title'                  => array(
			'label' => __( 'Título do X/Twitter', 'campos-seo' ),
			'tab'   => 'social',
			'type'  => 'text',
			'help'  => __( 'Se ficar vazio, usa o título do Facebook.', 'campos-seo' ),
		),
		'twitter-description'            => array(
			'label' => __( 'Descrição do X/Twitter', 'campos-seo' ),
			'tab'   => 'social',
			'type'  => 'textarea',
			'help'  => __( 'Se ficar vazio, usa a descrição do Facebook.', 'campos-seo' ),
		),

		// Aba Análise (calculados ao salvar).
		'linkdex'                        => array(
			'label' => __( 'Nota de SEO (0–100)', 'campos-seo' ),
			'tab'   => 'analise',
			'type'  => 'readonly',
		),
		'content_score'                  => array(
			'label' => __( 'Nota de legibilidade (0–100)', 'campos-seo' ),
			'tab'   => 'analise',
			'type'  => 'readonly',
		),
		'estimated-reading-time-minutes' => array(
			'label' => __( 'Tempo estimado de leitura (min)', 'campos-seo' ),
			'tab'   => 'analise',
			'type'  => 'readonly',
		),
	);

	return (array) apply_filters( 'cseo_fields', $fields );
}

/**
 * Opções de um campo select/multiselect, resolvendo callables.
 *
 * @param array $field Definição do campo.
 * @return array<string,string>
 */
function cseo_field_options( $field ) {
	if ( empty( $field['options'] ) ) {
		return array();
	}
	$options = is_callable( $field['options'] ) ? call_user_func( $field['options'] ) : $field['options'];
	$out     = array();
	foreach ( (array) $options as $value => $label ) {
		$out[ (string) $value ] = (string) $label;
	}
	return $out;
}

/**
 * Indica se um campo se aplica a um tipo de post.
 *
 * @param array  $field     Definição do campo.
 * @param string $post_type Tipo de post.
 * @return bool
 */
function cseo_field_applies( $field, $post_type ) {
	if ( ! empty( $field['taxonomy'] ) && ! is_object_in_taxonomy( $post_type, $field['taxonomy'] ) ) {
		return false;
	}
	if ( ! empty( $field['post_types'] ) && ! in_array( $post_type, $field['post_types'], true ) ) {
		return false;
	}
	return true;
}

/**
 * Sanitiza o valor de um campo. Devolve '' quando o valor deve ser apagado.
 *
 * @param array $field Definição do campo.
 * @param mixed $value Valor bruto (já sem slashes).
 * @return string
 */
function cseo_sanitize_value( $field, $value ) {
	switch ( $field['type'] ) {
		case 'textarea':
			$clean = is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
			break;

		case 'url':
		case 'media':
			$clean = is_scalar( $value ) ? esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) ) : '';
			break;

		case 'media_id':
			$id    = is_scalar( $value ) ? absint( $value ) : 0;
			$clean = ( $id && 'attachment' === get_post_type( $id ) ) ? (string) $id : '';
			break;

		case 'checkbox':
			$clean = ( ! empty( $value ) && '0' !== $value ) ? '1' : '';
			break;

		case 'select':
			$value = is_scalar( $value ) ? (string) $value : '';
			$clean = array_key_exists( $value, cseo_field_options( $field ) ) ? $value : '';
			break;

		case 'multiselect':
			if ( is_string( $value ) ) {
				$value = explode( ',', $value );
			}
			$allowed = array_keys( cseo_field_options( $field ) );
			$picked  = array();
			foreach ( (array) $value as $item ) {
				$item = is_scalar( $item ) ? trim( (string) $item ) : '';
				if ( in_array( $item, $allowed, true ) && ! in_array( $item, $picked, true ) ) {
					$picked[] = $item;
				}
			}
			$clean = implode( ',', $picked );
			break;

		case 'readonly':
			$clean = is_scalar( $value ) ? (string) absint( $value ) : '';
			break;

		default: // text.
			$clean = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			if ( ! empty( $field['list'] ) ) {
				$items = array_filter( array_map( 'trim', explode( ',', $clean ) ), 'strlen' );
				$clean = implode( ', ', $items );
			}
	}

	$clean = trim( $clean );
	if ( isset( $field['default'] ) && $clean === (string) $field['default'] ) {
		return '';
	}
	return $clean;
}

/**
 * Registra todas as metas em todos os tipos de post suportados.
 */
function cseo_register_meta() {
	foreach ( cseo_post_types() as $post_type ) {
		foreach ( cseo_fields() as $suffix => $field ) {
			register_post_meta(
				$post_type,
				cseo_meta_key( $suffix ),
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static function ( $value ) use ( $field ) {
						return cseo_sanitize_value( $field, $value );
					},
					'auth_callback'     => static function ( $allowed, $meta_key, $object_id ) {
						return current_user_can( 'edit_post', (int) $object_id );
					},
				)
			);
		}
	}
}
// Prioridade alta para pegar tipos de post registrados por temas e outros plugins.
add_action( 'init', 'cseo_register_meta', 99 );
