<?php
/**
 * Template Part: Módulo destacado de EL ARREJUNTAO en portada (Producto único autorizado).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Lottery_CPT' ) ) {
	return;
}

$open_draws = SBP_Lottery_CPT::get_draws( 'abierto' );
$next_draw  = $open_draws[0] ?? null;
?>
<section class="sbp-section">
	<div class="sbp-lottery-banner">
		<div class="sbp-section-head" style="margin-bottom:8px;">
			<div>
				<span class="sbp-badge sbp-badge--magenta">PRODUCTO OFICIAL AUTORIZADO · LOTERÍA DE COJEDES</span>
				<h2 style="margin:8px 0 4px;font-family:var(--sbp-font-display);font-size:1.7rem;text-transform:uppercase;">
					🍀 El Arrejuntao — 5 Sorteos Diarios
				</h2>
				<p style="margin:0;color:#C4CCE2;font-size:0.92rem;">
					Horarios oficiales (Venezuela): <strong>10:00 AM · 1:00 PM · 4:00 PM · 7:00 PM · 11:00 PM</strong>.
					<?php if ( $next_draw ) : ?>
						Próximo cierre: <strong style="color:#FFB4D9;" data-countdown="<?php echo esc_attr( (string) $next_draw['close_ts'] ); ?>"><?php echo esc_html( $next_draw['hora_label'] ); ?></strong>
					<?php endif; ?>
				</p>
			</div>
			<a class="sbp-btn sbp-btn--green" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
				Jugar El Arrejuntao →
			</a>
		</div>

		<div class="sbp-lottery-banner__grid">
			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">TRIPLES</span>
					<span class="sbp-mult">Hasta 6.000x</span>
				</div>
				<h3>🎯 Triples El Arrejuntao</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Triple A, Triple B (600x) y Triple + Signo Zodiacal (6.000x).</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Jugar Triples</a>
			</div>

			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">77 ANIMALITOS</span>
					<span class="sbp-mult">Paga 60x</span>
				</div>
				<h3>🐾 Animalitos (77 Figuras)</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Tabla completa de 77 animalitos del 0 (Delfín) y 00 (Ballena) hasta el 75 (Guácharo).</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--green" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Jugar Animalitos</a>
			</div>

			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">EL PEGADITO</span>
					<span class="sbp-mult">Paga 6.000x</span>
				</div>
				<h3>📌 El Pegadito</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Modalidad especial El Pegadito con pago directo a tu billetera única.</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Jugar Pegadito</a>
			</div>
		</div>
	</div>
</section>
