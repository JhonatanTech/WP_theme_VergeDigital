<?php
/**
 * Meta box com abas no editor de posts (blocos e clássico).
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registra a meta box em todos os tipos de post suportados.
 */
function cseo_add_meta_box() {
	foreach ( cseo_post_types() as $post_type ) {
		add_meta_box(
			'cseo-metabox',
			__( 'Campos SEO', 'campos-seo' ),
			'cseo_render_meta_box',
			$post_type,
			'normal',
			'high',
			array( '__back_compat_meta_box' => false )
		);
	}
}
add_action( 'add_meta_boxes', 'cseo_add_meta_box' );

/**
 * Enfileira JS, CSS e a biblioteca de mídia na tela de edição.
 *
 * @param string $hook_suffix Tela atual.
 */
function cseo_admin_assets( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, cseo_post_types(), true ) ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'cseo-admin', CSEO_URL . 'assets/admin.css', array(), CSEO_VERSION );
	wp_enqueue_script( 'cseo-admin', CSEO_URL . 'assets/admin.js', array(), CSEO_VERSION, true );
	wp_localize_script(
		'cseo-admin',
		'cseoData',
		array(
			'siteName' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'homeUrl'  => home_url( '/' ),
			'i18n'     => array(
				'chooseImage' => __( 'Escolher imagem', 'campos-seo' ),
				'useImage'    => __( 'Usar esta imagem', 'campos-seo' ),
				'chars'       => __( 'caracteres', 'campos-seo' ),
				'ideal'       => __( 'ideal até', 'campos-seo' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cseo_admin_assets' );

/**
 * Nome do campo no formulário.
 *
 * @param string $suffix Sufixo do campo.
 * @return string
 */
function cseo_input_name( $suffix ) {
	return 'cseo[' . $suffix . ']';
}

/**
 * Renderiza a meta box.
 *
 * @param WP_Post $post Post em edição.
 */
function cseo_render_meta_box( $post ) {
	wp_nonce_field( 'cseo_save_' . $post->ID, 'cseo_nonce' );

	$fields = cseo_fields();
	$tabs   = cseo_tabs();
	?>
	<div class="cseo" data-cseo>
		<div class="cseo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Seções de SEO', 'campos-seo' ); ?>">
			<?php $first = true; ?>
			<?php foreach ( $tabs as $tab => $tab_label ) : ?>
				<button type="button" role="tab" class="cseo-tab" id="cseo-tab-<?php echo esc_attr( $tab ); ?>"
					aria-controls="cseo-panel-<?php echo esc_attr( $tab ); ?>"
					aria-selected="<?php echo $first ? 'true' : 'false'; ?>"
					tabindex="<?php echo $first ? '0' : '-1'; ?>"
					data-cseo-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $tab_label ); ?></button>
				<?php $first = false; ?>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $tabs as $tab => $tab_label ) : ?>
			<div class="cseo-panel" role="tabpanel" id="cseo-panel-<?php echo esc_attr( $tab ); ?>"
				aria-labelledby="cseo-tab-<?php echo esc_attr( $tab ); ?>" data-cseo-panel="<?php echo esc_attr( $tab ); ?>">
				<h3 class="cseo-panel-title"><?php echo esc_html( $tab_label ); ?></h3>
				<?php
				if ( 'seo' === $tab ) {
					cseo_render_snippet_preview( $post );
				}

				if ( 'analise' === $tab ) {
					cseo_render_analysis( $post );
				} else {
					foreach ( $fields as $suffix => $field ) {
						if ( $field['tab'] !== $tab || ! empty( $field['hidden'] ) || ! cseo_field_applies( $field, $post->post_type ) ) {
							continue;
						}
						cseo_render_field( $post, $suffix, $field );
					}
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Prévia do resultado no Google, atualizada pelo JS.
 *
 * @param WP_Post $post Post em edição.
 */
function cseo_render_snippet_preview( $post ) {
	$permalink = get_permalink( $post );
	?>
	<div class="cseo-snippet" aria-live="polite">
		<p class="cseo-snippet-label"><?php esc_html_e( 'Prévia no Google', 'campos-seo' ); ?></p>
		<div class="cseo-snippet-box">
			<div class="cseo-snippet-url" data-cseo-preview="url"><?php echo esc_html( $permalink ? $permalink : home_url( '/' ) ); ?></div>
			<div class="cseo-snippet-title" data-cseo-preview="title"></div>
			<div class="cseo-snippet-desc" data-cseo-preview="desc"></div>
		</div>
	</div>
	<?php
}

/**
 * Renderiza um campo editável.
 *
 * @param WP_Post $post   Post em edição.
 * @param string  $suffix Sufixo do campo.
 * @param array   $field  Definição do campo.
 */
function cseo_render_field( $post, $suffix, $field ) {
	$value = cseo_get( $post->ID, $suffix );
	if ( '' === $value && isset( $field['default'] ) ) {
		$value = (string) $field['default'];
	}
	$id      = 'cseo-' . $suffix;
	$name    = cseo_input_name( $suffix );
	$help_id = $id . '-help';
	$help    = isset( $field['help'] ) ? $field['help'] : '';
	$ideal   = isset( $field['ideal'] ) ? (int) $field['ideal'] : 0;
	$extra   = $help ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';
	?>
	<div class="cseo-field cseo-field--<?php echo esc_attr( $field['type'] ); ?>">
		<?php if ( 'checkbox' === $field['type'] ) : ?>
			<label for="<?php echo esc_attr( $id ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?><?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado acima. ?>>
				<?php echo esc_html( $field['label'] ); ?>
			</label>
		<?php else : ?>
			<label class="cseo-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php
			switch ( $field['type'] ) {
				case 'textarea':
					printf(
						'<textarea id="%1$s" name="%2$s" rows="3" class="large-text" data-cseo-field="%3$s"%4$s%5$s>%6$s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $suffix ),
						$ideal ? ' data-cseo-ideal="' . esc_attr( $ideal ) . '"' : '',
						$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						esc_textarea( $value )
					);
					break;

				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-cseo-field="' . esc_attr( $suffix ) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					foreach ( cseo_field_options( $field ) as $opt_value => $opt_label ) {
						printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $opt_value ), selected( $value, (string) $opt_value, false ), esc_html( $opt_label ) );
					}
					echo '</select>';
					break;

				case 'multiselect':
					$current = array_filter( array_map( 'trim', explode( ',', $value ) ) );
					$options = cseo_field_options( $field );
					// Campo vazio garante que desmarcar tudo apague a meta.
					echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
					echo '<select multiple size="' . esc_attr( count( $options ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					foreach ( $options as $opt_value => $opt_label ) {
						printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $opt_value ), selected( in_array( (string) $opt_value, $current, true ), true, false ), esc_html( $opt_label ) );
					}
					echo '</select>';
					break;

				case 'media':
					cseo_render_media_field( $post, $suffix, $field, $value, $extra );
					break;

				default: // text, url.
					printf(
						'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="large-text" data-cseo-field="%5$s"%6$s%7$s>',
						'url' === $field['type'] ? 'url' : 'text',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						esc_attr( $suffix ),
						$ideal ? ' data-cseo-ideal="' . esc_attr( $ideal ) . '"' : '',
						$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
			}

			if ( $ideal ) {
				printf(
					'<p class="cseo-counter" data-cseo-counter="%1$s" aria-live="polite"></p>',
					esc_attr( $suffix )
				);
			}
			?>
		<?php endif; ?>
		<?php if ( $help ) : ?>
			<p class="description" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Seletor de imagem da biblioteca de mídia (URL visível + ID oculto).
 *
 * @param WP_Post $post   Post em edição.
 * @param string  $suffix Sufixo do campo de URL.
 * @param array   $field  Definição do campo.
 * @param string  $value  URL atual.
 * @param string  $extra  Atributos extras já escapados.
 */
function cseo_render_media_field( $post, $suffix, $field, $value, $extra ) {
	$id_suffix = $field['id_field'];
	$image_id  = cseo_get( $post->ID, $id_suffix );
	$input_id  = 'cseo-' . $suffix;
	?>
	<div class="cseo-media" data-cseo-media>
		<div class="cseo-media-preview" data-cseo-media-preview>
			<?php if ( $value ) : ?>
				<img src="<?php echo esc_url( $value ); ?>" alt="">
			<?php endif; ?>
		</div>
		<input type="url" id="<?php echo esc_attr( $input_id ); ?>" class="large-text" name="<?php echo esc_attr( cseo_input_name( $suffix ) ); ?>" value="<?php echo esc_attr( $value ); ?>" data-cseo-media-url<?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<input type="hidden" name="<?php echo esc_attr( cseo_input_name( $id_suffix ) ); ?>" value="<?php echo esc_attr( $image_id ); ?>" data-cseo-media-id>
		<p>
			<button type="button" class="button" data-cseo-media-select><?php esc_html_e( 'Escolher imagem', 'campos-seo' ); ?></button>
			<button type="button" class="button-link button-link-delete" data-cseo-media-remove<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Remover imagem', 'campos-seo' ); ?></button>
		</p>
	</div>
	<?php
}

/**
 * Aba Análise: notas gravadas e a lista de verificações.
 *
 * @param WP_Post $post Post em edição.
 */
function cseo_render_analysis( $post ) {
	$seo_score = cseo_get( $post->ID, 'linkdex' );

	if ( '' === $seo_score || 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Salve o post para calcular as notas.', 'campos-seo' ) . '</p>';
		return;
	}

	$result = cseo_analyze( $post );
	$fields = cseo_fields();
	?>
	<p class="description"><?php esc_html_e( 'As notas são calculadas ao salvar o post. No editor de blocos, recarregue a página depois de salvar para ver a análise atualizada.', 'campos-seo' ); ?></p>
	<dl class="cseo-scores">
		<?php foreach ( array( 'linkdex', 'content_score', 'estimated-reading-time-minutes' ) as $suffix ) : ?>
			<div>
				<dt><?php echo esc_html( $fields[ $suffix ]['label'] ); ?></dt>
				<dd><?php echo esc_html( cseo_get( $post->ID, $suffix ) ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>

	<?php
	$groups = array(
		'seo'         => __( 'Verificações de SEO', 'campos-seo' ),
		'readability' => __( 'Verificações de legibilidade', 'campos-seo' ),
	);
	foreach ( $groups as $key => $heading ) :
		?>
		<h4><?php echo esc_html( $heading ); ?></h4>
		<ul class="cseo-checks">
			<?php foreach ( $result[ $key ] as $check ) : ?>
				<li class="<?php echo $check['pass'] ? 'is-pass' : 'is-fail'; ?>">
					<span class="cseo-check-icon" aria-hidden="true"><?php echo $check['pass'] ? '✓' : '✗'; ?></span>
					<span class="screen-reader-text"><?php echo $check['pass'] ? esc_html__( 'Aprovado:', 'campos-seo' ) : esc_html__( 'Não aprovado:', 'campos-seo' ); ?></span>
					<?php echo esc_html( $check['label'] ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	endforeach;
}
