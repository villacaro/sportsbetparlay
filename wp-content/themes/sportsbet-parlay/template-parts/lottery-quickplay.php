<?php
/**
 * Template Part: Módulo destacado de Lotería en portada (Fase 1).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Lottery_CPT' ) ) {
	return;
}

$open_draws    = SBP_Lottery_CPT::get_draws( 'abierto' );
$settled_draws = SBP_Lottery_CPT::get_draws( 'liquidado' );
?>
<section class="sbp-section">
	<div class="sbp-lottery-banner">
		<div class="sbp-section-head" style="margin-bottom:8px;">
			<div>
				<span class="sbp-badge sbp-badge--magenta">TAQUILLA ACTIVA · BILLETERA ÚNICA</span>
				<h2 style="margin:8px 0 4px;font-family:var(--sbp-font-display);font-size:1.65rem;text-transform:uppercase;">
					Próximos Sorteos de Lotería
				</h2>
				<p style="margin:0;color:#C4CCE2;font-size:0.92rem;">
					Juega Triples, Animalitos y Lotería Internacional con cierre automático y cobro directo en tu cuenta.
				</p>
			</div>
			<a class="sbp-btn sbp-btn--green" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
				Ir a la Taquilla →
			</a>
		</div>

		<div class="sbp-lottery-banner__grid">
			<?php foreach ( array_slice( $open_draws, 0, 3 ) as $draw ) : ?>
				<div class="sbp-mini-draw">
					<div class="sbp-mini-draw__top">
						<span class="sbp-tag"><?php echo esc_html( strtoupper( $draw['type_name'] ) ); ?></span>
						<span class="sbp-mult">Paga <?php echo esc_html( (string) $draw['multiplicador'] ); ?>x</span>
					</div>
					<h3><?php echo esc_html( $draw['title'] ); ?></h3>
					<div class="sbp-mini-draw__countdown" data-countdown="<?php echo esc_attr( (string) $draw['close_ts'] ); ?>">
						Cierra: <?php echo esc_html( $draw['hora_cierre'] ); ?>
					</div>
					<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
						Jugar este sorteo
					</a>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( ! empty( $settled_draws ) ) : ?>
			<div style="margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.1);display:flex;flex-wrap:wrap;gap:12px;align-items:center;font-size:0.84rem;">
				<strong style="color:#C4CCE2;">Últimos resultados:</strong>
				<?php foreach ( array_slice( $settled_draws, 0, 3 ) as $sd ) : ?>
					<span style="background:rgba(15,157,88,0.18);border:1px solid rgba(15,157,88,0.4);padding:4px 10px;border-radius:8px;">
						<?php echo esc_html( $sd['title'] ); ?>: <strong style="color:#2BE085;"><?php echo esc_html( $sd['resultado'] ); ?></strong>
					</span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
