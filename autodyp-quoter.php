<?php
/**
 * Plugin Name:       AutoDyP Quoter
 * Plugin URI:        https://interactivo.cl/autodyp-quoter-cotizador-desabolladura-pintura/
 * Description:       Cotizador de desabolladura y pintura para talleres: el cliente marca en el dibujo del auto las piezas dañadas y ve un rango de precio referencial con IVA y el plazo estimado, con tus tarifas. Puede enviar la cotización al taller por WhatsApp o correo desde su propia aplicación. No guarda datos de clientes ni envía datos a terceros.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            INTERACTIVO Digital Advertising Solutions
 * Author URI:        https://interactivo.cl/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       autodyp-quoter
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

define( 'AUTODYP_QUOTER_VERSION', '1.0.0' );
define( 'AUTODYP_QUOTER_FILE', __FILE__ );
define( 'AUTODYP_QUOTER_DIR', plugin_dir_path( __FILE__ ) );
define( 'AUTODYP_QUOTER_URL', plugin_dir_url( __FILE__ ) );
define( 'AUTODYP_QUOTER_PRO_URL', 'https://interactivo.cl/autodyp-quoter-cotizador-desabolladura-pintura/' );

require_once AUTODYP_QUOTER_DIR . 'includes/class-autodyp-quoter-parts.php';
require_once AUTODYP_QUOTER_DIR . 'includes/class-autodyp-quoter-settings.php';
require_once AUTODYP_QUOTER_DIR . 'includes/class-autodyp-quoter-svg.php';
require_once AUTODYP_QUOTER_DIR . 'includes/class-autodyp-quoter-frontend.php';
require_once AUTODYP_QUOTER_DIR . 'includes/class-autodyp-quoter-admin.php';

/**
 * Starts the plugin. If AutoDyP Quoter Pro is active, the Pro edition handles the
 * same shortcode and block, so this edition stays idle and only shows a notice.
 */
function autodyp_quoter_boot() {
	if ( defined( 'AUTODYP_VERSION' ) ) {
		add_action( 'admin_notices', 'autodyp_quoter_pro_notice' );
		return;
	}
	AutoDyP_Quoter_Frontend::init();
	if ( is_admin() ) {
		AutoDyP_Quoter_Admin::init();
	}
}
add_action( 'plugins_loaded', 'autodyp_quoter_boot' );

/**
 * Notice shown when the Pro edition is active alongside this one.
 */
function autodyp_quoter_pro_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'AutoDyP Quoter Pro está activo, así que la edición gratuita no se usa. Puedes desactivarla en Plugins.', 'autodyp-quoter' ) . '</p></div>';
}

/**
 * On activation, saves the default settings if there are none yet.
 */
function autodyp_quoter_activate() {
	AutoDyP_Quoter_Settings::install_defaults();
}
register_activation_hook( __FILE__, 'autodyp_quoter_activate' );
