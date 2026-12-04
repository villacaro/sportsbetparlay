<?php
/**
 * Template Part: Cinta superior de resultados en vivo (Live Ticker).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Live_Feed' ) ) {
	return;
}

$ticker_matches = SBP_Live_Feed::get_matches();
if ( empty( $ticker_matches ) ) {
	return;
}
?>
<div class="sbp-ticker" role="region" aria-label="Marcadores en vivo">
	<div class="sbp-container sbp-ticker__inner">
		<a class="sbp-ticker__label" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
			<span class="sbp-live-dot" style="background:#fff;"></span> En Vivo
		</a>
		<div class="sbp-ticker__track">
			<?php foreach ( array_slice( $ticker_matches, 0, 8 ) as $m ) : ?>
				<a class="sbp-ticker-item" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
					<span><?php echo esc_html( $m['local'] ); ?></span>
					<span class="sbp-ticker-item__score"><?php echo esc_html( $m['marcador'] ?: 'VS' ); ?></span>
					<span><?php echo esc_html( $m['visitante'] ); ?></span>
					<?php if ( ! empty( $m['minuto'] ) ) : ?>
						<span class="sbp-ticker-item__min"><?php echo esc_html( $m['minuto'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</div>
