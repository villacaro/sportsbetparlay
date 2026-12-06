<?php
/**
 * Template Part: Módulo destacado de EL ARREJUNTAO en portada (Producto único autorizado).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Lottery_CPT' ) ) {
	return;
}

$open_draws       = SBP_Lottery_CPT::get_draws( 'abierto' );
$next_draw        = $open_draws[0] ?? null;
$official_results = SBP_Lottery_CPT::get_official_arrejuntao_results();
$betting_open     = function_exists( 'sbp_is_public_lottery_open' ) && sbp_is_public_lottery_open();
$latest_published = null;
foreach ( array_reverse( $official_results['slots'] ) as $s ) {
	if ( ! empty( $s['published'] ) ) {
		$latest_published = $s;
		break;
	}
}
?>
<section class="sbp-section">
	<div class="sbp-lottery-banner">
		<div class="sbp-section-head" style="margin-bottom:8px;">
			<div>
				<span class="sbp-badge sbp-badge--magenta">PRODUCTO OFICIAL AUTORIZADO · LOTERÍA DE COJEDES</span>
				<h2 style="margin:8px 0 4px;font-family:var(--sbp-font-display);font-size:1.7rem;text-transform:uppercase;">
					El Arrejuntao — 5 Sorteos Diarios
				</h2>
				<p style="margin:0;color:#C4CCE2;font-size:0.92rem;">
					Horarios oficiales (Venezuela): <strong>10:00 AM · 1:00 PM · 4:00 PM · 7:00 PM · 11:00 PM</strong>.
					<?php if ( $next_draw ) : ?>
						Próximo cierre: <strong style="color:#FFB4D9;" data-countdown="<?php echo esc_attr( (string) $next_draw['close_ts'] ); ?>"><?php echo esc_html( $next_draw['hora_label'] ); ?></strong>
					<?php endif; ?>
				</p>
			</div>
			<a class="sbp-btn sbp-btn--green" href="<?php echo esc_url( home_url( '/loterias/#resultados-arrejuntao' ) ); ?>">
				<?php echo $betting_open ? 'Jugar El Arrejuntao →' : 'Resultados y Calendario →'; ?>
			</a>
		</div>

		<?php if ( ! $betting_open ) : ?>
			<div style="margin:12px 0 6px;padding:10px 14px;border-radius:10px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);color:#FDE68A;font-size:0.84rem;font-weight:600;">
				Taquilla de apuestas online temporalmente en configuración oficial. Consulta los resultados oficiales al instante.
			</div>
		<?php endif; ?>

		<div class="sbp-lottery-banner__grid">
			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">TRIPLES</span>
					<span class="sbp-mult"><?php echo $betting_open ? 'Hasta 6.000x' : 'Próximamente'; ?></span>
				</div>
				<h3>Triples El Arrejuntao</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Triple A, Triple B, Triple C y Triple + Signo Zodiacal.</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>"><?php echo $betting_open ? 'Jugar Triples' : 'Ver Resultados'; ?></a>
			</div>

			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">77 ANIMALITOS</span>
					<span class="sbp-mult"><?php echo $betting_open ? 'Paga 60x' : 'Próximamente'; ?></span>
				</div>
				<h3>Animalitos (77 Figuras)</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Tabla completa de 77 animalitos del 0 (Delfín) y 00 (Ballena) hasta el 75 (Guácharo).</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--green" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>"><?php echo $betting_open ? 'Jugar Animalitos' : 'Ver Resultados'; ?></a>
			</div>

			<div class="sbp-mini-draw">
				<div class="sbp-mini-draw__top">
					<span class="sbp-tag">EL PEGADITO</span>
					<span class="sbp-mult"><?php echo $betting_open ? 'Paga 6.000x' : 'Próximamente'; ?></span>
				</div>
				<h3>El Pegadito</h3>
				<p style="margin:0;font-size:0.84rem;color:#B4BDD6;">Modalidad oficial El Pegadito de la Lotería de Cojedes.</p>
				<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>"><?php echo $betting_open ? 'Jugar Pegadito' : 'Ver Resultados'; ?></a>
			</div>
		</div>

		<?php if ( $latest_published ) : ?>
			<div class="sbp-home-ar-latest">
				<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
					<span class="sbp-badge sbp-badge--green">ÚLTIMO RESULTADO OFICIAL</span>
					<strong>El Arrejuntao · <?php echo esc_html( $latest_published['draw_time'] ); ?> (#<?php echo esc_html( $latest_published['draw_number'] ); ?>)</strong>
				</div>
				<div class="sbp-home-ar-pills">
					<span>Triple A: <strong><?php echo esc_html( $latest_published['triple_a'] ); ?></strong></span>
					<span>Triple B: <strong><?php echo esc_html( $latest_published['triple_b'] ); ?></strong></span>
					<span>Signo: <strong><?php echo esc_html( trim( $latest_published['triple_signo']['number'] . ' ' . $latest_published['triple_signo']['name'] ) ); ?></strong></span>
					<span>Pegadito: <strong style="color:#FFD54F;"><?php echo esc_html( $latest_published['el_pegadito'] ); ?></strong></span>
					<span style="display:inline-flex;align-items:center;gap:6px;">
						<?php if ( ! empty( $latest_published['animalito']['image'] ) ) : ?>
							<img src="<?php echo esc_url( $latest_published['animalito']['image'] ); ?>" alt="" width="24" height="24" loading="lazy" />
						<?php endif; ?>
						Animalito: <strong style="color:#2BE085;"><?php echo esc_html( $latest_published['animalito']['number'] . ' ' . $latest_published['animalito']['name'] ); ?></strong>
					</span>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
