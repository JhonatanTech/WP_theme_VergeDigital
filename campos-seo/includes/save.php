<?php
/**
 * Salvamento dos campos e cálculo da análise.
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indica se o salvamento deve ser ignorado (autosave, revisão, tipo não suportado).
 *
 * @param int     $post_id ID do post.
 * @param WP_Post $post    Post.
 * @return bool
 */
function cseo_skip_save( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return true;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return true;
	}
	return ! in_array( $post->post_type, cseo_post_types(), true );
}

/**
 * Grava ou apaga uma meta conforme o valor (vazio apaga).
 *
 * @param int    $post_id ID do post.
 * @param string $suffix  Sufixo do campo.
 * @param string $value   Valor já sanitizado.
 */
function cseo_update( $post_id, $suffix, $value ) {
	if ( '' === $value ) {
		delete_post_meta( $post_id, cseo_meta_key( $suffix ) );
	} else {
		update_post_meta( $post_id, cseo_meta_key( $suffix ), $value );
	}
}

/**
 * Salva os campos enviados pela meta box.
 *
 * @param int     $post_id ID do post.
 * @param WP_Post $post    Post.
 */
function cseo_save_fields( $post_id, $post ) {
	if ( cseo_skip_save( $post_id, $post ) ) {
		return;
	}
	if ( ! isset( $_POST['cseo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cseo_nonce'] ) ), 'cseo_save_' . $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['cseo'] ) || ! is_array( $_POST['cseo'] ) ) {
		return;
	}

	$input = wp_unslash( $_POST['cseo'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitizado campo a campo abaixo.

	foreach ( cseo_fields() as $suffix => $field ) {
		if ( 'readonly' === $field['type'] || 'media_id' === $field['type'] ) {
			continue; // Notas são calculadas; IDs de imagem são tratados junto com a URL.
		}
		if ( ! cseo_field_applies( $field, $post->post_type ) || ! array_key_exists( $suffix, $input ) ) {
			continue;
		}

		$value = cseo_sanitize_value( $field, $input[ $suffix ] );

		if ( 'media' === $field['type'] ) {
			$id_suffix = $field['id_field'];
			$image_id  = isset( $input[ $id_suffix ] ) ? cseo_sanitize_value( cseo_fields()[ $id_suffix ], $input[ $id_suffix ] ) : '';
			if ( '' === $value ) {
				$image_id = '';
			} elseif ( '' !== $image_id ) {
				$url = wp_get_attachment_url( (int) $image_id );
				// O ID só vale se a URL digitada ainda for a do anexo escolhido.
				if ( ! $url || $url !== $value ) {
					$image_id = '';
				}
			}
			cseo_update( $post_id, $id_suffix, $image_id );
		}

		cseo_update( $post_id, $suffix, $value );
	}
}
add_action( 'save_post', 'cseo_save_fields', 10, 2 );

/**
 * Calcula e grava as notas de SEO, legibilidade e tempo de leitura.
 *
 * Roda em todo salvamento (inclusive pela API REST ou WP-CLI), depois dos campos,
 * pois só grava dados derivados do próprio post.
 *
 * @param int     $post_id ID do post.
 * @param WP_Post $post    Post.
 */
function cseo_save_analysis( $post_id, $post ) {
	if ( cseo_skip_save( $post_id, $post ) || 'auto-draft' === $post->post_status ) {
		return;
	}
	$result = cseo_analyze( $post );
	update_post_meta( $post_id, cseo_meta_key( 'linkdex' ), (string) $result['seo_score'] );
	update_post_meta( $post_id, cseo_meta_key( 'content_score' ), (string) $result['readability_score'] );
	update_post_meta( $post_id, cseo_meta_key( 'estimated-reading-time-minutes' ), (string) $result['reading_time'] );
}
add_action( 'save_post', 'cseo_save_analysis', 20, 2 );
