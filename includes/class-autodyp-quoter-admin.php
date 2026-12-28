<?php
/**
 * Settings screen: rates, prices and taxes, shop contact, quoter page.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen of the quoter.
 */
final class AutoDyP_Quoter_Admin {

	const PAGE        = 'autodyp-quoter';
	const PAGE_OPTION = 'autodyp_page_id';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_autodyp_quoter_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_autodyp_quoter_create_page', array( __CLASS__, 'create_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AUTODYP_QUOTER_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability needed to manage the quoter.
	 *
	 * @return string
	 */
	public static function capability() {
		return (string) apply_filters( 'autodyp_quoter_capability', 'manage_options' );
	}

	/**
	 * Settings screen URL.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_menu_page(
			__( 'AutoDyP Quoter', 'autodyp-quoter' ),
			__( 'AutoDyP Quoter', 'autodyp-quoter' ),
			self::capability(),
			self::PAGE,
			array( __CLASS__, 'page' ),
			'dashicons-car',
			56
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Ajustes', 'autodyp-quoter' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles and script of the settings screen.
	 *
	 * @param string $hook Current admin screen.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'autodyp-quoter-admin', AUTODYP_QUOTER_URL . 'assets/css/autodyp-quoter-admin.css', array(), AUTODYP_QUOTER_VERSION );
		wp_enqueue_script( 'autodyp-quoter-admin', AUTODYP_QUOTER_URL . 'assets/js/autodyp-quoter-admin.js', array(), AUTODYP_QUOTER_VERSION, true );
		wp_localize_script(
			'autodyp-quoter-admin',
			'AutoDyPQuoterAdmin',
			array(
				'defaults' => AutoDyP_Quoter_Parts::default_rates(),
				'i18n'     => array(
					'confirmDefaults' => __( '¿Reemplazar las tarifas por los valores sugeridos?', 'autodyp-quoter' ),
					'copied'          => __( 'Copiado', 'autodyp-quoter' ),
				),
			)
		);
	}

	/**
	 * Saves the settings form.
	 */
	public static function save() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'autodyp-quoter' ), 403 );
		}
		check_admin_referer( 'autodyp_quoter_save' );

		$in    = array();
		$rates = array();
		foreach ( AutoDyP_Quoter_Parts::CAR_PARTS as $part ) {
			foreach ( AutoDyP_Quoter_Parts::RATE_FIELDS as $field ) {
				$key = 'adq_rate_' . $part . '_' . $field;
				if ( isset( $_POST[ $key ] ) ) {
					$rates[ $part ][ $field ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				}
			}
		}
		$in['rates_car'] = $rates;

		$text_fields = array( 'tax_rate', 'tax_label', 'price_display', 'free_margin', 'round_to', 'currency', 'currency_symbol', 'decimals' );
		foreach ( $text_fields as $field ) {
			if ( isset( $_POST[ 'adq_' . $field ] ) ) {
				$in[ $field ] = sanitize_text_field( wp_unslash( $_POST[ 'adq_' . $field ] ) );
			}
		}
		if ( isset( $_POST['adq_base_days'] ) ) {
			$in['schedule'] = array( 'base_days' => sanitize_text_field( wp_unslash( $_POST['adq_base_days'] ) ) );
		}

		$in['shop'] = array();
		if ( isset( $_POST['adq_shop_name'] ) ) {
			$in['shop']['name'] = sanitize_text_field( wp_unslash( $_POST['adq_shop_name'] ) );
		}
		if ( isset( $_POST['adq_shop_whatsapp'] ) ) {
			$in['shop']['whatsapp'] = sanitize_text_field( wp_unslash( $_POST['adq_shop_whatsapp'] ) );
		}
		if ( isset( $_POST['adq_shop_email'] ) ) {
			$in['shop']['email'] = sanitize_email( wp_unslash( $_POST['adq_shop_email'] ) );
		}
		if ( isset( $_POST['adq_shop_legal'] ) ) {
			$in['shop']['legal'] = sanitize_textarea_field( wp_unslash( $_POST['adq_shop_legal'] ) );
		}
		$in['delete_on_uninstall'] = isset( $_POST['adq_delete_on_uninstall'] ) ? 1 : 0;

		AutoDyP_Quoter_Settings::save( $in );
		set_transient( 'autodyp_quoter_saved_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Quoter page, if it was created and still exists.
	 *
	 * @return int Page ID or 0.
	 */
	public static function page_id() {
		$id   = (int) get_option( self::PAGE_OPTION, 0 );
		$post = $id ? get_post( $id ) : null;
		return ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) ? $id : 0;
	}

	/**
	 * Creates a draft page with the shortcode when the admin asks for it.
	 */
	public static function create_page() {
		if ( ! current_user_can( self::capability() ) || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'autodyp-quoter' ), 403 );
		}
		check_admin_referer( 'autodyp_quoter_create_page' );

		$id = self::page_id();
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'draft',
					'post_title'     => __( 'Cotizador de desabolladura y pintura', 'autodyp-quoter' ),
					'post_content'   => '<!-- wp:shortcode -->[' . AutoDyP_Quoter_Frontend::TAG . ']<!-- /wp:shortcode -->',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_option( self::PAGE_OPTION, (int) $id, false );
			}
		}
		$edit = $id && ! is_wp_error( $id ) ? get_edit_post_link( (int) $id, 'url' ) : '';
		wp_safe_redirect( $edit ? $edit : self::url() );
		exit;
	}

	/**
	 * Money input.
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Value.
	 */
	private static function money_input( $name, $value ) {
		echo '<span class="adq-money"><i>$</i><input type="number" min="0" step="1" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"></span>';
	}

	/**
	 * Settings screen.
	 */
	public static function page() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		$s       = AutoDyP_Quoter_Settings::all();
		$labels  = AutoDyP_Quoter_Parts::part_labels();
		$page_id = self::page_id();
		$updated = (bool) get_transient( 'autodyp_quoter_saved_' . get_current_user_id() );
		if ( $updated ) {
			delete_transient( 'autodyp_quoter_saved_' . get_current_user_id() );
		}
		?>
		<div class="wrap adq-admin">
			<div class="adq-head">
				<span class="dashicons dashicons-car" aria-hidden="true"></span>
				<h1><?php esc_html_e( 'AutoDyP Quoter: cotizador de desabolladura y pintura', 'autodyp-quoter' ); ?></h1>
				<span class="adq-version">v<?php echo esc_html( AUTODYP_QUOTER_VERSION ); ?></span>
			</div>
			<?php if ( $updated ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Ajustes guardados.', 'autodyp-quoter' ); ?></p></div>
			<?php endif; ?>

			<div class="adq-topbar">
				<div class="adq-topbar__main">
					<strong><?php esc_html_e( 'Shortcode del cotizador:', 'autodyp-quoter' ); ?></strong>
					<code id="adq-shortcode">[<?php echo esc_html( AutoDyP_Quoter_Frontend::TAG ); ?>]</code>
					<button type="button" class="button adq-copy" data-copy="#adq-shortcode"><?php esc_html_e( 'Copiar', 'autodyp-quoter' ); ?></button>
					<p class="description"><?php esc_html_e( 'Pégalo en cualquier página, o usa el bloque "Cotizador DyP" del editor.', 'autodyp-quoter' ); ?></p>
				</div>
				<div>
					<?php if ( $page_id ) : ?>
						<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( $page_id, 'url' ) ); ?>"><?php esc_html_e( 'Editar la página del cotizador', 'autodyp-quoter' ); ?></a>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'autodyp_quoter_create_page' ); ?>
							<input type="hidden" name="action" value="autodyp_quoter_create_page">
							<button type="submit" class="button"><?php esc_html_e( 'Crear una página borrador con el cotizador', 'autodyp-quoter' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="adq-settings-form">
				<?php wp_nonce_field( 'autodyp_quoter_save' ); ?>
				<input type="hidden" name="action" value="autodyp_quoter_save">

				<div class="adq-card">
					<h2><?php esc_html_e( 'Tarifas del sedán', 'autodyp-quoter' ); ?></h2>
					<div class="adq-toolbar">
						<span class="adq-bulk">
							<input type="number" step="0.5" value="5" class="small-text" id="adq-bulk-pct" aria-label="<?php esc_attr_e( 'Porcentaje', 'autodyp-quoter' ); ?>"> %
							<button type="button" class="button" id="adq-bulk"><?php esc_html_e( 'Ajustar todas las tarifas en este %', 'autodyp-quoter' ); ?></button>
						</span>
						<button type="button" class="button" id="adq-defaults"><?php esc_html_e( 'Cargar valores sugeridos', 'autodyp-quoter' ); ?></button>
					</div>
					<table class="widefat adq-rates">
						<thead><tr>
							<th><?php esc_html_e( 'Pieza', 'autodyp-quoter' ); ?></th>
							<th><?php esc_html_e( 'Solo pintura / rayón (neto)', 'autodyp-quoter' ); ?></th>
							<th><?php esc_html_e( 'Abolladura leve (neto)', 'autodyp-quoter' ); ?></th>
							<th><?php esc_html_e( 'Golpe fuerte (neto)', 'autodyp-quoter' ); ?></th>
							<th><?php esc_html_e( 'Días estimados', 'autodyp-quoter' ); ?></th>
						</tr></thead>
						<tbody>
						<?php foreach ( AutoDyP_Quoter_Parts::CAR_PARTS as $part ) : ?>
							<?php $r = $s['rates_car'][ $part ]; ?>
							<tr>
								<td><?php echo esc_html( $labels[ $part ] ); ?></td>
								<td><?php self::money_input( 'adq_rate_' . $part . '_paint_net', $r['paint_net'] ); ?></td>
								<td><?php self::money_input( 'adq_rate_' . $part . '_dent_net', $r['dent_net'] ); ?></td>
								<td><?php self::money_input( 'adq_rate_' . $part . '_heavy_net', $r['heavy_net'] ); ?></td>
								<td><span class="adq-days-in"><input type="number" min="0" max="60" step="0.5" name="<?php echo esc_attr( 'adq_rate_' . $part . '_days' ); ?>" value="<?php echo esc_attr( (string) $r['days'] ); ?>"> <?php esc_html_e( 'días', 'autodyp-quoter' ); ?></span></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description"><?php esc_html_e( 'Valores netos (sin impuesto). Días por pieza: se multiplican por 0,6 en solo pintura, 1 en abolladura leve y 1,5 en golpe fuerte.', 'autodyp-quoter' ); ?></p>
				</div>

				<div class="adq-card">
					<h2><?php esc_html_e( 'Precios e impuestos', 'autodyp-quoter' ); ?></h2>
					<table class="form-table" role="presentation"><tbody>
						<tr>
							<th scope="row"><label for="adq_tax_rate"><?php esc_html_e( 'Impuesto', 'autodyp-quoter' ); ?></label></th>
							<td><input type="text" name="adq_tax_label" value="<?php echo esc_attr( $s['tax_label'] ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Nombre del impuesto', 'autodyp-quoter' ); ?>">
								<input type="number" step="0.1" min="0" max="50" id="adq_tax_rate" name="adq_tax_rate" value="<?php echo esc_attr( (string) $s['tax_rate'] ); ?>" class="small-text"> %</td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_price_display"><?php esc_html_e( 'Mostrar el rango', 'autodyp-quoter' ); ?></label></th>
							<td><select id="adq_price_display" name="adq_price_display">
								<option value="gross" <?php selected( $s['price_display'], 'gross' ); ?>><?php esc_html_e( 'Con impuesto incluido', 'autodyp-quoter' ); ?></option>
								<option value="net" <?php selected( $s['price_display'], 'net' ); ?>><?php esc_html_e( 'Neto', 'autodyp-quoter' ); ?></option>
							</select></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_free_margin"><?php esc_html_e( 'Margen del rango', 'autodyp-quoter' ); ?></label></th>
							<td>± <input type="number" step="1" min="0" max="80" id="adq_free_margin" name="adq_free_margin" value="<?php echo esc_attr( (string) $s['free_margin'] ); ?>" class="small-text"> %
								&nbsp; <label for="adq_round_to"><?php esc_html_e( 'redondear a', 'autodyp-quoter' ); ?></label>
								<input type="number" min="0" id="adq_round_to" name="adq_round_to" value="<?php echo esc_attr( (string) $s['round_to'] ); ?>" class="small-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_currency"><?php esc_html_e( 'Moneda', 'autodyp-quoter' ); ?></label></th>
							<td><input type="text" id="adq_currency" name="adq_currency" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text" maxlength="3">
								<input type="text" name="adq_currency_symbol" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" class="small-text" maxlength="5" aria-label="<?php esc_attr_e( 'Símbolo', 'autodyp-quoter' ); ?>">
								<label for="adq_decimals"><?php esc_html_e( 'decimales', 'autodyp-quoter' ); ?></label>
								<input type="number" min="0" max="2" id="adq_decimals" name="adq_decimals" value="<?php echo esc_attr( (string) $s['decimals'] ); ?>" class="small-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_base_days"><?php esc_html_e( 'Días base', 'autodyp-quoter' ); ?></label></th>
							<td><input type="number" min="0" max="30" id="adq_base_days" name="adq_base_days" value="<?php echo esc_attr( (string) $s['schedule']['base_days'] ); ?>" class="small-text">
								<span class="description"><?php esc_html_e( 'Se suman al plazo de toda cotización (recepción y entrega).', 'autodyp-quoter' ); ?></span></td>
						</tr>
					</tbody></table>
				</div>

				<div class="adq-card">
					<h2><?php esc_html_e( 'Datos del taller', 'autodyp-quoter' ); ?></h2>
					<table class="form-table" role="presentation"><tbody>
						<tr>
							<th scope="row"><label for="adq_shop_name"><?php esc_html_e( 'Nombre comercial', 'autodyp-quoter' ); ?></label></th>
							<td><input type="text" class="regular-text" id="adq_shop_name" name="adq_shop_name" value="<?php echo esc_attr( $s['shop']['name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_shop_whatsapp"><?php esc_html_e( 'WhatsApp del taller', 'autodyp-quoter' ); ?></label></th>
							<td><input type="tel" id="adq_shop_whatsapp" name="adq_shop_whatsapp" value="<?php echo esc_attr( $s['shop']['whatsapp'] ); ?>" placeholder="56912345678">
								<p class="description"><?php esc_html_e( 'Con código de país, solo números. Si lo dejas vacío, no se muestra el botón de WhatsApp.', 'autodyp-quoter' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_shop_email"><?php esc_html_e( 'Correo del taller', 'autodyp-quoter' ); ?></label></th>
							<td><input type="email" class="regular-text" id="adq_shop_email" name="adq_shop_email" value="<?php echo esc_attr( $s['shop']['email'] ); ?>">
								<p class="description"><?php esc_html_e( 'Si lo dejas vacío, no se muestra el botón de correo.', 'autodyp-quoter' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="adq_shop_legal"><?php esc_html_e( 'Texto bajo el rango', 'autodyp-quoter' ); ?></label></th>
							<td><textarea id="adq_shop_legal" name="adq_shop_legal" rows="3" class="large-text"><?php echo esc_textarea( $s['shop']['legal'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Al desinstalar', 'autodyp-quoter' ); ?></th>
							<td><label><input type="checkbox" name="adq_delete_on_uninstall" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Borrar los ajustes del cotizador', 'autodyp-quoter' ); ?></label></td>
						</tr>
					</tbody></table>
				</div>

				<?php submit_button( __( 'Guardar cambios', 'autodyp-quoter' ) ); ?>
			</form>

			<div class="adq-card adq-pro-box">
				<h2><?php esc_html_e( 'AutoDyP Quoter Pro', 'autodyp-quoter' ); ?></h2>
				<p><?php esc_html_e( 'Esta edición cotiza sedanes con un rango referencial. La edición Pro, vendida por INTERACTIVO, suma hatchback, SUV, camioneta y moto, precio exacto, tipo de pintura, cambio de pieza y servicios adicionales, descuento por volumen, fotos por pieza, comprobante PDF, cotizaciones guardadas en WordPress, agenda de ingresos según la capacidad del taller y evaluación de fotos con IA.', 'autodyp-quoter' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( AUTODYP_QUOTER_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Conocer AutoDyP Quoter Pro', 'autodyp-quoter' ); ?></a></p>
			</div>
		</div>
		<?php
	}
}
