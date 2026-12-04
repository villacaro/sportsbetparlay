<?php
/**
 * Template Part: Tablero de Resultados Oficiales por Liga (Actualizado a la Fecha).
 * Incluye banners modernos estilo Broadcast para UEFA Champions League, Premier League y LaLiga EA Sports.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Live_Feed' ) ) {
	return;
}

$league_boards = SBP_Live_Feed::get_league_results();
$img_base      = get_template_directory_uri() . '/assets/images/';
$banner_map    = array(
	'champions' => $img_base . 'strip-champions-league.jpg',
	'premier'   => $img_base . 'strip-premier-league.jpg',
	'laliga'    => '',
);
?>
<section class="sbp-section sbp-league-results">
	<div class="sbp-section-head">
		<div>
			<span class="sbp-badge sbp-badge--green">ACTUALIZADO A LA FECHA · <?php echo esc_html( wp_date( 'd M Y' ) ); ?></span>
			<h2 class="sbp-section-title" style="margin-top:6px;">Resultados Oficiales por Liga</h2>
		</div>
		<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
			Ir a Cabina En Vivo →
		</a>
	</div>

	<div class="sbp-league-boards">
		<?php foreach ( $league_boards as $key => $board ) : ?>
			<div class="sbp-league-block sbp-league-block--<?php echo esc_attr( $board['theme'] ); ?>">
				<?php if ( ! empty( $banner_map[ $key ] ) ) : ?>
					<div class="sbp-league-strip sbp-league-strip--clean">
						<img src="<?php echo esc_url( $banner_map[ $key ] ); ?>" alt="Resultados <?php echo esc_attr( $board['name'] ); ?>" style="width:100%;height:96px;object-fit:cover;object-position:center;display:block;" />
						<span class="sbp-league-strip__date sbp-league-strip__date--corner">Actualizado: <?php echo esc_html( $board['updated_at'] ); ?></span>
					</div>
				<?php else : ?>
					<div class="sbp-league-strip sbp-league-strip--laliga">
						<div class="sbp-league-strip__overlay">
							<div>
								<span class="sbp-league-strip__kicker">Resultados · Temporada Actual</span>
								<h3><?php echo esc_html( $board['name'] ); ?></h3>
							</div>
							<div style="text-align:right;">
								<strong class="sbp-laliga-mark">LALIGA <small>EA SPORTS</small></strong>
								<span class="sbp-league-strip__date" style="display:block;">Actualizado: <?php echo esc_html( $board['updated_at'] ); ?></span>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<div class="sbp-league-fixtures">
					<?php foreach ( $board['events'] as $ev ) : ?>
						<div class="sbp-fixture-row <?php echo ! empty( $ev['live'] ) ? 'is-live' : ''; ?>">
							<div class="sbp-fixture-team">
								<?php if ( ! empty( $ev['home_logo'] ) ) : ?>
									<img src="<?php echo esc_url( $ev['home_logo'] ); ?>" alt="" width="20" height="20" loading="lazy" />
								<?php endif; ?>
								<span><?php echo esc_html( $ev['home'] ); ?></span>
							</div>
							<div class="sbp-fixture-center">
								<strong class="sbp-fixture-score"><?php echo esc_html( $ev['score'] ); ?></strong>
								<span class="sbp-fixture-status <?php echo ! empty( $ev['live'] ) ? 'is-live' : ''; ?>">
									<?php echo esc_html( $ev['status'] ); ?>
								</span>
							</div>
							<div class="sbp-fixture-team sbp-fixture-team--away">
								<span><?php echo esc_html( $ev['away'] ); ?></span>
								<?php if ( ! empty( $ev['away_logo'] ) ) : ?>
									<img src="<?php echo esc_url( $ev['away_logo'] ); ?>" alt="" width="20" height="20" loading="lazy" />
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
