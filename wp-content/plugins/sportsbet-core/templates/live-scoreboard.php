<?php
/**
 * Plantilla de Plugin: Centro de Marcadores en Vivo (`/en-vivo/`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$matches   = SBP_Live_Feed::get_matches();
$standings = SBP_Live_Feed::get_standings();
$sports    = array(
	''          => 'Todos',
	'futbol'    => 'Fútbol',
	'beisbol'   => 'Béisbol',
	'tenis'     => 'Tenis',
	'formula-1' => 'Fórmula 1',
);
?>
<section class="sbp-live-center" data-sbp-live-center>
	<div class="sbp-section-head">
		<div>
			<span class="sbp-badge sbp-badge--live">● EN VIVO</span>
			<h2 class="sbp-section-title">Centro de Marcadores y Calendario</h2>
		</div>
		<div class="sbp-filter-pills" role="tablist" aria-label="Filtrar partidos por deporte">
			<?php foreach ( $sports as $slug => $label ) : ?>
				<button type="button" class="sbp-pill <?php echo '' === $slug ? 'is-active' : ''; ?>" data-match-filter="<?php echo esc_attr( $slug ); ?>">
					<?php echo esc_html( $label ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="sbp-matches-grid" data-matches-grid>
		<?php if ( empty( $matches ) ) : ?>
			<p class="sbp-empty">No hay partidos programados por ahora.</p>
		<?php else : ?>
			<?php foreach ( $matches as $m ) : ?>
				<?php
				$status_label = 'en_vivo' === $m['estado'] ? 'EN VIVO' : ( 'finalizado' === $m['estado'] ? 'FINAL' : 'PRÓXIMO' );
				$status_class = 'en_vivo' === $m['estado'] ? 'is-live' : ( 'finalizado' === $m['estado'] ? 'is-final' : 'is-scheduled' );
				?>
				<article class="sbp-match-card <?php echo esc_attr( $status_class ); ?>" data-sport="<?php echo esc_attr( $m['sport_slug'] ); ?>">
					<div class="sbp-match-card__top">
						<span class="sbp-match-card__league"><?php echo esc_html( $m['sport'] . ' · ' . $m['liga'] ); ?></span>
						<span class="sbp-status-chip <?php echo esc_attr( $status_class ); ?>">
							<?php echo esc_html( $status_label . ( $m['minuto'] ? ' · ' . $m['minuto'] : '' ) ); ?>
						</span>
					</div>
					<div class="sbp-match-card__body">
						<div class="sbp-team"><?php echo esc_html( $m['local'] ); ?></div>
						<div class="sbp-score"><?php echo esc_html( $m['marcador'] ?: 'VS' ); ?></div>
						<div class="sbp-team sbp-team--away"><?php echo esc_html( $m['visitante'] ); ?></div>
					</div>
					<?php if ( ! empty( $m['stream_url'] ) && 'en_vivo' === $m['estado'] ) : ?>
						<div class="sbp-match-card__foot">
							<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( $m['stream_url'] ); ?>">
								▶ Seguir transmisión / minuto a minuto
							</a>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div class="sbp-standings-board">
		<h3 class="sbp-subsection-title">Tablas de Posiciones y Rankings</h3>
		<div class="sbp-standings-grid">
			<?php foreach ( $standings as $key => $table ) : ?>
				<div class="sbp-card sbp-standing-card">
					<div class="sbp-standing-card__head"><?php echo esc_html( $table['title'] ); ?></div>
					<table class="sbp-table">
						<thead>
							<tr>
								<?php foreach ( $table['columns'] as $col ) : ?>
									<th><?php echo esc_html( $col ); ?></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $table['rows'] as $row ) : ?>
								<tr>
									<?php foreach ( $row as $i => $cell ) : ?>
										<td class="<?php echo 0 === $i ? 'sbp-pos' : ''; ?>"><?php echo esc_html( $cell ); ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
