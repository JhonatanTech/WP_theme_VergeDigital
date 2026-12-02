<?php
/**
 * Plugin Name:       Campos SEO
 * Description:       Caixa de campos de SEO no editor de posts (título, meta descrição, robots, schema, redes sociais e análise), no modelo do Yoast SEO.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Vergê Digital
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       campos-seo
 *
 * @package CamposSEO
 */

defined( 'ABSPATH' ) || exit;

define( 'CSEO_VERSION', '1.1.0' );
define( 'CSEO_FILE', __FILE__ );
define( 'CSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'CSEO_URL', plugin_dir_url( __FILE__ ) );

/*
 * Prefixo das meta keys. Para ler e gravar nas mesmas metas do Yoast SEO,
 * defina no wp-config.php: define( 'CSEO_PREFIX', '_yoast_wpseo_' );
 */
if ( ! defined( 'CSEO_PREFIX' ) ) {
	define( 'CSEO_PREFIX', '_cseo_' );
}

require_once CSEO_DIR . 'includes/fields.php';
require_once CSEO_DIR . 'includes/analysis.php';
require_once CSEO_DIR . 'includes/metabox.php';
require_once CSEO_DIR . 'includes/save.php';
require_once CSEO_DIR . 'includes/frontend.php';
