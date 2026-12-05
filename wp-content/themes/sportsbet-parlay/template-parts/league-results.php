<?php
/**
 * Template Part: Tablero Moderno de Resultados Oficiales por Liga (Estilo Broadcast / Diario AS).
 * Pestañas limpias por liga + filas horizontales con escudo/monograma, hora o marcador en vivo,
 * cuotas 1X2 de referencia con barras de color del club y enlace directo a previa/directo.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Live_Feed' ) ) {
	return;
}

$league_boards = SBP_Live_Feed::get_league_results();
$first_key     = array_key_first( $league_boards );
?>
<section class="sbp-section sbp-results-pro" data-sbp-results-board id="resultados-oficiales">
	<div class="sbp-results-pro__head">
		<div>
			<span class="sbp-results-pro__kicker">
				<span class="sbp-live-dot" aria-hidden="true"></span>
				JORNADA ACTUALIZADA · <?php echo esc_html( strtoupper( wp_date( 'd M Y' ) ) ); ?>
			</span>
			<h2 class="sbp-section-title" style="margin-top:4px;">Resultados Oficiales por Liga</h2>
		</div>

		<div class="sbp-results-pro__head-right">
			<span class="sbp-results-pro__rg">+18. Juega de forma responsable.</span>
			<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
				Ir a Cabina En Vivo &rsaquo;
			</a>
		</div>
	</div>

	<div class="sbp-results-pro__card">
		<!-- Pestañas modernas por liga -->
		<div class="sbp-results-tabs" role="tablist" aria-label="Ligas deportivas">
			<?php foreach ( $league_boards as $key => $board ) : ?>
				<button
					type="button"
					role="tab"
					class="sbp-results-tab <?php echo $key === $first_key ? 'is-active' : ''; ?>"
					data-results-tab="<?php echo esc_attr( $key ); ?>"
					aria-selected="<?php echo $key === $first_key ? 'true' : 'false'; ?>"
				>
					<span><?php echo esc_html( $board['name'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<!-- Paneles de partidos por liga -->
		<?php foreach ( $league_boards as $key => $board ) : ?>
			<div
				class="sbp-results-panel"
				data-results-panel="<?php echo esc_attr( $key ); ?>"
				<?php echo $key !== $first_key ? 'hidden' : ''; ?>
			>
				<div class="sbp-results-panel__meta">
					<span><strong><?php echo esc_html( $board['name'] ); ?></strong> · <?php echo esc_html( $board['subtitle'] ); ?></span>
					<small>Actualizado: <?php echo esc_html( $board['updated_at'] ); ?></small>
				</div>

				<div class="sbp-match-list">
					<?php foreach ( $board['events'] as $ev ) :
						$is_live    = ! empty( $ev['live'] );
						$state      = (string) ( $ev['state'] ?? 'post' );
						$home_color = (string) ( $ev['home_color'] ?? '#1D4ED8' );
						$away_color = (string) ( $ev['away_color'] ?? '#DC2626' );
						$home_abbr  = (string) ( $ev['home_abbr'] ?? strtoupper( substr( (string) $ev['home'], 0, 3 ) ) );
						$away_abbr  = (string) ( $ev['away_abbr'] ?? strtoupper( substr( (string) $ev['away'], 0, 3 ) ) );
						$odds_1     = (string) ( $ev['odds_1'] ?? '2.10' );
						$odds_x     = (string) ( $ev['odds_x'] ?? '3.45' );
						$odds_2     = (string) ( $ev['odds_2'] ?? '3.20' );
						$cta_label  = (string) ( $ev['cta'] ?? ( $is_live ? 'Ver directo' : 'Ver previa' ) );
						$channel    = (string) ( $ev['channel'] ?? $board['name'] );
						?>
						<div class="sbp-match-row <?php echo $is_live ? 'is-live' : ''; ?>">
							<!-- Columna Izquierda: Canal / Liga -->
							<div class="sbp-match-row__channel">
								<span><?php echo esc_html( $channel ); ?></span>
								<?php if ( $is_live ) : ?>
									<span class="sbp-match-row__live-pill"><i class="sbp-live-dot"></i> EN VIVO</span>
								<?php endif; ?>
							</div>

							<!-- Columna Central: Equipos + Hora/Marcador + Cuotas 1X2 -->
							<div class="sbp-match-row__main">
								<div class="sbp-match-row__duel">
									<div class="sbp-match-team sbp-match-team--home">
										<span class="sbp-match-team__name"><?php echo esc_html( (string) $ev['home'] ); ?></span>
										<?php if ( ! empty( $ev['home_logo'] ) ) : ?>
											<img class="sbp-club-crest" src="<?php echo esc_url( (string) $ev['home_logo'] ); ?>" alt="" width="28" height="28" loading="lazy" />
										<?php else : ?>
											<span class="sbp-club-shield" style="--club-color: <?php echo esc_attr( $home_color ); ?>;" aria-hidden="true">
												<?php echo esc_html( $home_abbr ); ?>
											</span>
										<?php endif; ?>
									</div>

									<div class="sbp-match-center">
										<?php if ( ! empty( $ev['score'] ) ) : ?>
											<strong class="sbp-match-score <?php echo $is_live ? 'is-live' : ''; ?>">
												<?php echo esc_html( (string) $ev['score'] ); ?>
											</strong>
											<span class="sbp-match-sub <?php echo $is_live ? 'is-live' : ''; ?>">
												<?php echo esc_html( (string) ( $ev['time_label'] ?? $ev['status'] ) ); ?>
											</span>
										<?php else : ?>
											<strong class="sbp-match-time">
												<?php echo esc_html( (string) ( $ev['time_label'] ?? '20:00' ) ); ?>
												<?php if ( ! empty( $ev['tz'] ) ) : ?>
													<small><?php echo esc_html( (string) $ev['tz'] ); ?></small>
												<?php endif; ?>
											</strong>
										<?php endif; ?>
									</div>

									<div class="sbp-match-team sbp-match-team--away">
										<?php if ( ! empty( $ev['away_logo'] ) ) : ?>
											<img class="sbp-club-crest" src="<?php echo esc_url( (string) $ev['away_logo'] ); ?>" alt="" width="28" height="28" loading="lazy" />
										<?php else : ?>
											<span class="sbp-club-shield" style="--club-color: <?php echo esc_attr( $away_color ); ?>;" aria-hidden="true">
												<?php echo esc_html( $away_abbr ); ?>
											</span>
										<?php endif; ?>
										<span class="sbp-match-team__name"><?php echo esc_html( (string) $ev['away'] ); ?></span>
									</div>
								</div>

								<!-- Cuotas 1X2 de Referencia -->
								<div class="sbp-odds-bar" aria-label="Cuotas orientativas 1X2">
									<span class="sbp-odd-pill">
										<i class="sbp-odd-pill__bar" style="background: <?php echo esc_attr( $home_color ); ?>;"></i>
										<em>1</em>
										<strong><?php echo esc_html( $odds_1 ); ?></strong>
									</span>
									<?php if ( '—' !== $odds_x ) : ?>
										<span class="sbp-odd-pill">
											<i class="sbp-odd-pill__bar" style="background: #B4BCCB;"></i>
											<em>X</em>
											<strong><?php echo esc_html( $odds_x ); ?></strong>
										</span>
									<?php endif; ?>
									<span class="sbp-odd-pill">
										<i class="sbp-odd-pill__bar" style="background: <?php echo esc_attr( $away_color ); ?>;"></i>
										<em>2</em>
										<strong><?php echo esc_html( $odds_2 ); ?></strong>
									</span>
								</div>
							</div>

							<!-- Columna Derecha: Enlace Ver directo / Ver previa -->
							<div class="sbp-match-row__action">
								<a class="sbp-match-cta <?php echo $is_live ? 'is-live' : ''; ?>" href="<?php echo esc_url( home_url( '/en-vivo/?liga=' . $key ) ); ?>">
									<?php echo esc_html( $cta_label ); ?> <span aria-hidden="true">&rsaquo;</span>
								</a>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
