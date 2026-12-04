<?php
/**
 * Template Part: Barra Superior de Marcadores estilo ESPN (Cabezote interactivo con selector de ligas).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'SBP_Live_Feed' ) ) {
	return;
}

$leagues    = SBP_Live_Feed::get_scoreboard_leagues();
$scoreboard = SBP_Live_Feed::get_top_scoreboard( 'top' );
?>
<div class="sbp-espn-bar" data-sbp-scoreboard-bar role="region" aria-label="Marcadores rápidos por liga">
	<div class="sbp-espn-bar__inner">
		<div class="sbp-espn-selector" data-sb-dropdown>
			<button type="button" class="sbp-espn-selector__btn" data-sb-toggle aria-expanded="false">
				<span data-sb-current-label><?php echo esc_html( $scoreboard['label'] ); ?></span>
				<span class="sbp-espn-caret" aria-hidden="true">▾</span>
			</button>
			<div class="sbp-espn-dropdown" data-sb-menu hidden role="listbox">
				<?php foreach ( $leagues as $slug => $meta ) : ?>
					<button
						type="button"
						class="sbp-espn-dropdown__item <?php echo 'top' === $slug ? 'is-active' : ''; ?>"
						data-sb-league="<?php echo esc_attr( $slug ); ?>"
						data-sb-label="<?php echo esc_attr( $meta['label'] ); ?>"
						data-sb-short="<?php echo esc_attr( $meta['short'] ); ?>"
					>
						<?php echo esc_html( $meta['label'] ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="sbp-espn-league-badge" data-sb-league-badge>
			<?php echo esc_html( $scoreboard['short'] ); ?>
		</div>

		<button type="button" class="sbp-espn-arrow sbp-espn-arrow--left" data-sb-scroll="-320" aria-label="Desplazar marcadores a la izquierda">‹</button>

		<div class="sbp-espn-track" data-sb-track>
			<?php foreach ( $scoreboard['games'] as $g ) : ?>
				<a class="sbp-espn-game <?php echo ! empty( $g['is_live'] ) ? 'is-live' : ''; ?>" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
					<div class="sbp-espn-game__status <?php echo ! empty( $g['is_live'] ) ? 'is-live' : ''; ?>">
						<span><?php echo esc_html( $g['status'] ); ?></span>
						<span class="sbp-espn-game__tag"><?php echo esc_html( $g['league'] ); ?></span>
					</div>
					<div class="sbp-espn-row <?php echo ! empty( $g['away_win'] ) ? 'is-winner' : ''; ?>">
						<span class="sbp-espn-team">
							<?php if ( ! empty( $g['away_logo'] ) ) : ?>
								<img src="<?php echo esc_url( $g['away_logo'] ); ?>" alt="" width="15" height="15" loading="lazy" />
							<?php else : ?>
								<span class="sbp-espn-dot"></span>
							<?php endif; ?>
							<?php echo esc_html( $g['away_abbr'] ); ?>
						</span>
						<span class="sbp-espn-score">
							<?php echo esc_html( $g['away_score'] ); ?>
							<?php if ( ! empty( $g['away_win'] ) ) : ?><i class="sbp-win-tri">◂</i><?php endif; ?>
						</span>
					</div>
					<div class="sbp-espn-row <?php echo ! empty( $g['home_win'] ) ? 'is-winner' : ''; ?>">
						<span class="sbp-espn-team">
							<?php if ( ! empty( $g['home_logo'] ) ) : ?>
								<img src="<?php echo esc_url( $g['home_logo'] ); ?>" alt="" width="15" height="15" loading="lazy" />
							<?php else : ?>
								<span class="sbp-espn-dot"></span>
							<?php endif; ?>
							<?php echo esc_html( $g['home_abbr'] ); ?>
						</span>
						<span class="sbp-espn-score">
							<?php echo esc_html( $g['home_score'] ); ?>
							<?php if ( ! empty( $g['home_win'] ) ) : ?><i class="sbp-win-tri">◂</i><?php endif; ?>
						</span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>

		<button type="button" class="sbp-espn-arrow sbp-espn-arrow--right" data-sb-scroll="320" aria-label="Desplazar marcadores a la derecha">›</button>
	</div>
</div>
