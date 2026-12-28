<?php
/**
 * Carrocería: Sedán — vista superior y laterales piloto / copiloto.
 *
 * SVG literal por vista. Cada pieza clickable lleva data-part; AutoDyP_Quoter_Svg::prepare()
 * le añade clase, accesibilidad y zona táctil. Las llantas (#adq-wheel-*) y degradados
 * (#adq-glass, #adq-light, #adq-tail) viven en la capa global AutoDyP_Quoter_Svg::defs().
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

return array(
	'kind'  => 'car',
	'label' => __( 'Sedán', 'autodyp-quoter' ),
	'views' => array(
		'top'   => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 440">
	<rect x="34" y="18" width="152" height="404" rx="44" fill="#cbd5e1" opacity="0.45"/>
	<g class="adq-parts" stroke="#475569" stroke-width="1.5" stroke-linejoin="round">
		<path data-part="parachoques_del" d="M 48,46 C 48,22 172,22 172,46 L 178,66 L 42,66 Z"/>
		<path data-part="capo" d="M 56,66 L 164,66 L 158,142 C 130,136 90,136 62,142 Z"/>
		<path data-part="techo" d="M 64,186 C 90,182 130,182 156,186 L 152,286 C 128,290 92,290 68,286 Z"/>
		<path data-part="maleta" d="M 64,332 C 92,336 128,336 156,332 L 164,384 L 56,384 Z"/>
		<path data-part="parachoques_tras" d="M 42,384 L 178,384 L 172,404 C 172,422 48,422 48,404 Z"/>
		<path data-part="tapabarros_del_izq" d="M 42,66 L 56,66 L 62,142 L 40,152 L 38,95 Z"/>
		<path data-part="puerta_del_izq" d="M 40,152 L 62,142 L 64,235 L 38,235 Z"/>
		<path data-part="puerta_tras_izq" d="M 38,235 L 64,235 L 66,315 L 40,315 Z"/>
		<path data-part="tapabarros_tras_izq" d="M 40,315 L 66,315 L 56,384 L 42,384 L 38,350 Z"/>
		<path data-part="tapabarros_del_der" d="M 178,66 L 164,66 L 158,142 L 180,152 L 182,95 Z"/>
		<path data-part="puerta_del_der" d="M 180,152 L 158,142 L 156,235 L 182,235 Z"/>
		<path data-part="puerta_tras_der" d="M 182,235 L 156,235 L 154,315 L 180,315 Z"/>
		<path data-part="tapabarros_tras_der" d="M 180,315 L 154,315 L 164,384 L 178,384 L 182,350 Z"/>
	</g>
	<g class="adq-decor" pointer-events="none">
		<path d="M 62,144 C 90,138 130,138 158,144 L 155,184 C 130,180 90,180 65,184 Z" fill="url(#adq-glass)" stroke="#334155" stroke-width="1.2"/>
		<path d="M 68,288 C 92,292 128,292 152,288 L 155,330 C 128,334 92,334 65,330 Z" fill="url(#adq-glass)" stroke="#334155" stroke-width="1.2"/>
		<path d="M 70,150 L 92,146 L 80,178 L 70,179 Z" fill="#ffffff" opacity="0.18"/>
		<path d="M 76,86 C 96,80 124,80 144,86" fill="none" stroke="#cbd5e1" stroke-width="1.2"/>
		<path d="M 38,154 L 22,162 L 24,172 L 39,168 Z" fill="#f1f5f9" stroke="#475569" stroke-width="1.4"/>
		<path d="M 182,154 L 198,162 L 196,172 L 181,168 Z" fill="#f1f5f9" stroke="#475569" stroke-width="1.4"/>
		<path d="M 48,42 Q 62,36 74,44 L 68,54 L 46,52 Z" fill="url(#adq-light)" stroke="#64748b" stroke-width="1"/>
		<path d="M 172,42 Q 158,36 146,44 L 152,54 L 174,52 Z" fill="url(#adq-light)" stroke="#64748b" stroke-width="1"/>
		<path d="M 48,402 L 72,398 L 70,408 L 48,408 Z" fill="url(#adq-tail)" stroke="#991b1b" stroke-width="1"/>
		<path d="M 172,402 L 148,398 L 150,408 L 172,408 Z" fill="url(#adq-tail)" stroke="#991b1b" stroke-width="1"/>
	</g>
</svg>
SVG
		,
		'left'  => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 175">
	<ellipse cx="210" cy="166" rx="190" ry="6" fill="#0f172a" opacity="0.08"/>
	<path d="M 122,78 C 148,45 175,38 225,38 C 272,38 302,48 332,76 L 122,78 Z" fill="#f1f5f9" stroke="#475569" stroke-width="1.5"/>
	<path d="M 136,75 C 156,50 178,45 215,45 L 215,75 Z" fill="url(#adq-glass)"/>
	<path d="M 223,45 C 262,45 288,52 315,75 L 223,75 Z" fill="url(#adq-glass)"/>
	<path d="M 150,72 L 170,52 L 180,52 L 160,72 Z" fill="#ffffff" opacity="0.18"/>
	<g class="adq-parts" stroke="#475569" stroke-width="1.5" stroke-linejoin="round">
		<path data-part="parachoques_del" d="M 24,106 C 18,118 20,134 32,138 L 58,138 C 58,112 72,98 90,98 L 48,88 Z"/>
		<path data-part="tapabarros_del_izq" d="M 48,88 L 128,78 L 128,138 L 122,138 C 122,110 108,98 90,98 C 72,98 58,110 58,138 Z"/>
		<path data-part="puerta_del_izq" d="M 128,78 L 218,78 L 218,128 L 128,128 Z"/>
		<path data-part="puerta_tras_izq" d="M 218,78 L 298,78 L 298,108 L 284,128 L 218,128 Z"/>
		<path data-part="tapabarros_tras_izq" d="M 298,78 L 382,82 L 388,108 L 358,138 C 358,110 344,98 326,98 C 308,98 294,110 294,138 L 284,128 L 298,108 Z"/>
		<path data-part="zocalo_izq" d="M 128,128 L 284,128 L 292,139 L 124,139 Z"/>
		<path data-part="parachoques_tras" d="M 388,108 L 400,115 C 400,128 394,138 382,138 L 358,138 Z"/>
	</g>
	<g class="adq-decor" pointer-events="none">
		<path d="M 54,100 C 150,95 300,95 384,100" fill="none" stroke="#ffffff" stroke-width="1.5" opacity="0.85"/>
		<path d="M 28,98 C 34,92 44,90 56,90 L 54,98 C 44,100 36,101 28,102 Z" fill="url(#adq-light)" stroke="#64748b" stroke-width="1"/>
		<path d="M 376,84 L 383,84 L 387,102 L 378,100 Z" fill="url(#adq-tail)" stroke="#b91c1c" stroke-width="1"/>
		<use href="#adq-wheel-sedan" x="90" y="138"/>
		<use href="#adq-wheel-sedan" x="326" y="138"/>
		<ellipse cx="142" cy="76" rx="9" ry="6" fill="#f1f5f9" stroke="#475569" stroke-width="1.4"/>
		<rect x="196" y="88" width="14" height="4" rx="2" fill="#64748b"/>
		<rect x="276" y="88" width="14" height="4" rx="2" fill="#64748b"/>
		<circle cx="346" cy="88" r="5" fill="none" stroke="#94a3b8" stroke-width="1"/>
	</g>
</svg>
SVG
		,
		'right' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 175">
	<ellipse cx="210" cy="166" rx="190" ry="6" fill="#0f172a" opacity="0.08"/>
	<path d="M 298,78 C 272,45 245,38 195,38 C 148,38 118,48 88,76 L 298,78 Z" fill="#f1f5f9" stroke="#475569" stroke-width="1.5"/>
	<path d="M 284,75 C 264,50 242,45 205,45 L 205,75 Z" fill="url(#adq-glass)"/>
	<path d="M 197,45 C 158,45 132,52 105,75 L 197,75 Z" fill="url(#adq-glass)"/>
	<path d="M 270,72 L 250,52 L 240,52 L 260,72 Z" fill="#ffffff" opacity="0.18"/>
	<g class="adq-parts" stroke="#475569" stroke-width="1.5" stroke-linejoin="round">
		<path data-part="parachoques_del" d="M 396,106 C 402,118 400,134 388,138 L 362,138 C 362,112 348,98 330,98 L 372,88 Z"/>
		<path data-part="tapabarros_del_der" d="M 372,88 L 292,78 L 292,138 L 298,138 C 298,110 312,98 330,98 C 348,98 362,110 362,138 Z"/>
		<path data-part="puerta_del_der" d="M 292,78 L 202,78 L 202,128 L 292,128 Z"/>
		<path data-part="puerta_tras_der" d="M 202,78 L 122,78 L 122,108 L 136,128 L 202,128 Z"/>
		<path data-part="tapabarros_tras_der" d="M 122,78 L 38,82 L 32,108 L 62,138 C 62,110 76,98 94,98 C 112,98 126,110 126,138 L 136,128 L 122,108 Z"/>
		<path data-part="zocalo_der" d="M 292,128 L 136,128 L 128,139 L 296,139 Z"/>
		<path data-part="parachoques_tras" d="M 32,108 L 20,115 C 20,128 26,138 38,138 L 62,138 Z"/>
	</g>
	<g class="adq-decor" pointer-events="none">
		<path d="M 366,100 C 270,95 120,95 36,100" fill="none" stroke="#ffffff" stroke-width="1.5" opacity="0.85"/>
		<path d="M 392,98 C 386,92 376,90 364,90 L 366,98 C 376,100 384,101 392,102 Z" fill="url(#adq-light)" stroke="#64748b" stroke-width="1"/>
		<path d="M 44,84 L 37,84 L 33,102 L 42,100 Z" fill="url(#adq-tail)" stroke="#b91c1c" stroke-width="1"/>
		<use href="#adq-wheel-sedan" x="330" y="138"/>
		<use href="#adq-wheel-sedan" x="94" y="138"/>
		<ellipse cx="278" cy="76" rx="9" ry="6" fill="#f1f5f9" stroke="#475569" stroke-width="1.4"/>
		<rect x="210" y="88" width="14" height="4" rx="2" fill="#64748b"/>
		<rect x="130" y="88" width="14" height="4" rx="2" fill="#64748b"/>
	</g>
</svg>
SVG
		,
	),
);
