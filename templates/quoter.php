<?php
/**
 * Quoter layout: drawing on the left, summary on the right (one column on phones).
 *
 * The data-adq-* attributes are the contract with assets/js/autodyp-quoter.js.
 *
 * Variables from AutoDyP_Quoter_Frontend::render():
 *
 * @var array  $atts     Title and subtitle.
 * @var array  $settings Current settings.
 * @var array  $body     Prepared drawing: label and views.
 * @var string $uid      Element id.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

$autodyp_svg_allowed = AutoDyP_Quoter_Frontend::allowed_svg();
$autodyp_line        = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
$autodyp_view_icons  = array(
	'left'  => '<svg viewBox="0 0 24 24" ' . $autodyp_line . '><path d="M3 15v-3l3-4h9l4 4h2v3"/><circle cx="7" cy="16" r="2"/><circle cx="17" cy="16" r="2"/></svg>',
	'right' => '<svg viewBox="0 0 24 24" ' . $autodyp_line . '><path d="M21 15v-3l-3-4H9l-4 4H3v3"/><circle cx="17" cy="16" r="2"/><circle cx="7" cy="16" r="2"/></svg>',
);
$autodyp_view_labels = array(
	'left'  => __( 'Vista lateral piloto', 'autodyp-quoter' ),
	'right' => __( 'Vista lateral copiloto', 'autodyp-quoter' ),
);
$autodyp_has_contact = '' !== $settings['shop']['whatsapp'] || '' !== $settings['shop']['email'];
?>
<div class="adq-app is-free" id="<?php echo esc_attr( $uid ); ?>" data-adq-app>
	<?php echo wp_kses( AutoDyP_Quoter_Svg::defs(), $autodyp_svg_allowed ); ?>

	<header class="adq-header">
		<h2 class="adq-title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php if ( '' !== $atts['subtitle'] ) : ?>
			<p class="adq-subtitle"><?php echo esc_html( $atts['subtitle'] ); ?></p>
		<?php endif; ?>
	</header>

	<div class="adq-grid">
		<section class="adq-col adq-col--left adq-card adq-card--main">
			<div class="adq-stephead">
				<h3 class="adq-step"><?php esc_html_e( 'Marca las zonas dañadas', 'autodyp-quoter' ); ?></h3>
				<p class="adq-hint"><?php esc_html_e( 'Toca una pieza para elegir el tipo de daño.', 'autodyp-quoter' ); ?></p>
			</div>

			<div class="adq-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Vistas', 'autodyp-quoter' ); ?>">
				<?php foreach ( $autodyp_view_labels as $autodyp_view => $autodyp_label ) : ?>
					<button type="button" class="adq-tabs__btn" role="tab" data-adq-view-tab="<?php echo esc_attr( $autodyp_view ); ?>" aria-selected="false">
						<?php echo wp_kses( $autodyp_view_icons[ $autodyp_view ], $autodyp_svg_allowed ); ?>
						<span><?php echo esc_html( $autodyp_label ); ?></span>
						<span class="adq-badge" data-adq-badge hidden>0</span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="adq-stage" data-adq-stage>
				<div class="adq-body is-stacked" data-adq-body>
					<?php foreach ( $body['views'] as $autodyp_view => $autodyp_svg ) : ?>
						<div class="adq-view adq-view--<?php echo esc_attr( $autodyp_view ); ?>" data-adq-view="<?php echo esc_attr( $autodyp_view ); ?>"<?php echo 'top' === $autodyp_view ? '' : ' hidden'; ?>>
							<?php echo wp_kses( $autodyp_svg, $autodyp_svg_allowed ); ?>
						</div>
					<?php endforeach; ?>
				</div>

				<svg class="adq-leaders" data-adq-leaders aria-hidden="true" focusable="false"></svg>
				<div class="adq-tags" data-adq-tags aria-live="polite"></div>

				<div class="adq-popover" data-adq-popover role="dialog" aria-modal="false" hidden>
					<div class="adq-popover__head">
						<div class="adq-popover__title" data-adq-pop-title></div>
						<button type="button" class="adq-popover__close" data-adq-pop-close aria-label="<?php esc_attr_e( 'Cerrar', 'autodyp-quoter' ); ?>">&times;</button>
					</div>
					<div class="adq-popover__sev">
						<?php foreach ( AutoDyP_Quoter_Parts::severity_labels() as $autodyp_sev => $autodyp_label ) : ?>
							<button type="button" data-adq-sev="<?php echo esc_attr( $autodyp_sev ); ?>">
								<i class="adq-dot adq-dot--<?php echo esc_attr( $autodyp_sev ); ?>"></i><?php echo esc_html( $autodyp_label ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<ul class="adq-legend">
				<?php foreach ( AutoDyP_Quoter_Parts::severity_labels() as $autodyp_sev => $autodyp_label ) : ?>
					<?php if ( 'none' !== $autodyp_sev ) : ?>
						<li><i class="adq-dot adq-dot--<?php echo esc_attr( $autodyp_sev ); ?>"></i><?php echo esc_html( $autodyp_label ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</section>

		<aside class="adq-col adq-col--right">
			<div class="adq-card adq-summary" data-adq-summary>
				<h3 class="adq-summary__title"><?php esc_html_e( 'Resumen del presupuesto', 'autodyp-quoter' ); ?></h3>
				<span class="adq-pill"><?php echo esc_html( $body['label'] ); ?></span>
				<ul class="adq-lines" data-adq-lines></ul>
				<div class="adq-total">
					<span class="adq-total__label"><?php esc_html_e( 'Rango referencial', 'autodyp-quoter' ); ?></span>
					<div class="adq-total__value">
						<strong data-adq-total>&mdash;</strong>
						<small data-adq-total-note></small>
					</div>
				</div>
				<p class="adq-days" data-adq-days hidden></p>
				<p class="adq-disclaimer">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: margin in percent. */
							__( 'Valor referencial (±%s%%). El precio final lo confirma el taller al revisar el vehículo.', 'autodyp-quoter' ),
							number_format_i18n( (float) $settings['free_margin'] )
						)
					);
					?>
				</p>
				<?php if ( '' !== $settings['shop']['legal'] ) : ?>
					<p class="adq-disclaimer"><?php echo esc_html( $settings['shop']['legal'] ); ?></p>
				<?php endif; ?>

				<?php if ( $autodyp_has_contact ) : ?>
					<div class="adq-send" data-adq-send>
						<h4 class="adq-step"><?php esc_html_e( 'Envía tu cotización al taller', 'autodyp-quoter' ); ?></h4>
						<p class="adq-error" data-adq-error role="alert" hidden></p>
						<?php if ( '' !== $settings['shop']['whatsapp'] ) : ?>
							<a class="adq-cta adq-cta--wa" href="#" data-adq-wa target="_blank" rel="noopener"><?php esc_html_e( 'Enviar por WhatsApp', 'autodyp-quoter' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $settings['shop']['email'] ) : ?>
							<a class="adq-cta adq-cta--mail" href="#" data-adq-mail><?php esc_html_e( 'Enviar por correo', 'autodyp-quoter' ); ?></a>
						<?php endif; ?>
						<p class="adq-foot"><?php esc_html_e( 'Se abre tu WhatsApp o tu correo con el mensaje listo. Nada se envía hasta que tú lo envíes.', 'autodyp-quoter' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</aside>
	</div>
</div>
