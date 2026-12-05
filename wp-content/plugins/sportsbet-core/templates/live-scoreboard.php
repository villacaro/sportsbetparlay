<?php
/**
 * Plantilla de Plugin: Centro de Marcadores en Vivo (`/en-vivo/`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$matches        = SBP_Live_Feed::get_matches();
$standings      = SBP_Live_Feed::get_standings();
$hide_live_hero = isset( $_GET['vista'] ) && 'posiciones' === sanitize_key( wp_unslash( $_GET['vista'] ) );
$sports         = array(
	''          => 'Todos',
	'futbol'    => 'Fútbol',
	'beisbol'   => 'Béisbol',
	'tenis'     => 'Tenis',
	'formula-1' => 'Fórmula 1',
);
?>
<section class="sbp-live-center <?php echo $hide_live_hero ? 'sbp-live-center--compact' : ''; ?>" data-sbp-live-center>
	<?php
	if ( ! $hide_live_hero ) :
		$stadium_bg     = get_template_directory_uri() . '/assets/images/hero-futbol-main.jpg';
		$logo_url       = get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg';
		$live_now_count = SBP_Live_Feed::count_live();
		$rosters        = class_exists( 'SBP_Commentators' ) ? SBP_Commentators::get_rosters() : array();
		$init_broadcast = class_exists( 'SBP_Commentators' ) ? SBP_Commentators::generate_broadcast( 'futbol', 'live' ) : null;
		?>
		<div class="sbp-live-hero-modern" style="background-image:url('<?php echo esc_url( $stadium_bg ); ?>');">
			<div class="sbp-live-hero-modern__overlay">
				<div class="sbp-live-hero-modern__left">
					<span class="sbp-live-pill-modern"><span class="sbp-live-dot" style="background:#fff;"></span> TRANSMISIÓN EN VIVO · <?php echo esc_html( (string) $live_now_count ); ?> EVENTOS ACTIVOS</span>
					<h1>Centro Deportivo En Vivo</h1>
					<p>Marcadores al instante, resultados oficiales por liga y cabina con 2 comentaristas especialistas narrando antes, durante y después de cada partido.</p>
				</div>
				<div class="sbp-live-hero-modern__right">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="Sportsbet Parlay" class="sbp-live-hero-modern__logo" />
					<span class="sbp-live-hero-modern__time"><?php echo esc_html( wp_date( 'd M Y · H:i' ) ); ?> (VET)</span>
				</div>
			</div>
		</div>

		<?php if ( $init_broadcast && ! empty( $rosters ) ) : ?>
			<div class="sbp-studio" data-sbp-studio>
				<div class="sbp-studio__top">
					<div>
						<span class="sbp-badge sbp-badge--live"><span class="sbp-live-dot"></span> CABINA EN VIVO · 2 AGENTES ESPECIALISTAS POR DEPORTE</span>
						<h2 class="sbp-studio__title" data-studio-title><?php echo esc_html( $init_broadcast['show_title'] ); ?></h2>
						<p class="sbp-studio__sub" data-studio-match>
							<?php echo esc_html( $init_broadcast['match']['liga'] . ' · ' . $init_broadcast['match']['title'] . ' (' . $init_broadcast['match']['marcador'] . ')' ); ?>
						</p>
					</div>
					<div class="sbp-studio__audio-controls">
						<button type="button" class="sbp-btn sbp-btn--primary" data-studio-play>Escuchar Narración en Vivo</button>
						<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--sm" data-studio-stop hidden>Detener Audio</button>
					</div>
				</div>

				<div class="sbp-studio__controls">
					<div class="sbp-studio__group">
						<span class="sbp-studio__label">Especialidad:</span>
						<div class="sbp-studio__pills">
							<?php foreach ( $rosters as $slug => $r ) : ?>
								<button type="button" class="sbp-chip <?php echo 'futbol' === $slug ? 'sbp-chip--accent' : ''; ?>" data-studio-sport="<?php echo esc_attr( $slug ); ?>">
									<?php echo esc_html( $r['sport_name'] ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="sbp-studio__group">
						<span class="sbp-studio__label">Momento de transmisión:</span>
						<div class="sbp-studio__pills">
							<button type="button" class="sbp-chip" data-studio-phase="pre">Pre-Partido</button>
							<button type="button" class="sbp-chip sbp-chip--accent" data-studio-phase="live">Narración En Vivo</button>
							<button type="button" class="sbp-chip" data-studio-phase="post">Post-Partido</button>
						</div>
					</div>
				</div>

				<div class="sbp-agents-grid" data-studio-agents>
					<?php foreach ( $init_broadcast['agents'] as $ag ) : ?>
						<div class="sbp-agent-card" data-agent-id="<?php echo esc_attr( $ag['id'] ); ?>">
							<div class="sbp-agent-card__avatar" style="background:<?php echo esc_attr( $ag['color'] ); ?>;">
								<?php echo esc_html( $ag['avatar'] ); ?>
							</div>
							<div class="sbp-agent-card__info">
								<div class="sbp-agent-card__head">
									<strong><?php echo esc_html( $ag['name'] ); ?></strong>
									<span class="sbp-onair-tag">● AL AIRE</span>
								</div>
								<span class="sbp-agent-card__role"><?php echo esc_html( $ag['role'] ); ?></span>
								<small><?php echo esc_html( $ag['specialty'] ); ?></small>
							</div>
							<div class="sbp-eq" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="sbp-studio__feed" data-studio-feed>
					<?php foreach ( $init_broadcast['dialogue'] as $turn ) : ?>
						<div class="sbp-turn" data-turn-agent="<?php echo esc_attr( $turn['agent_id'] ); ?>" data-turn-voice="<?php echo esc_attr( $turn['voice'] ); ?>" data-turn-text="<?php echo esc_attr( $turn['text'] ); ?>">
							<div class="sbp-turn__avatar" style="background:<?php echo esc_attr( $turn['color'] ); ?>;">
								<?php echo esc_html( $turn['avatar'] ); ?>
							</div>
							<div class="sbp-turn__bubble">
								<div class="sbp-turn__meta">
									<strong><?php echo esc_html( $turn['speaker'] ); ?></strong>
									<span><?php echo esc_html( $turn['role'] ); ?></span>
									<span class="sbp-turn__tag"><?php echo esc_html( $turn['tag'] ); ?></span>
								</div>
								<p><?php echo esc_html( $turn['text'] ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<form class="sbp-studio__ask" data-studio-ask>
					<input type="text" placeholder="Envía una pregunta en vivo a los dos comentaristas (ej. ¿Quién domina el segundo tiempo?)" maxlength="160" />
					<button type="submit" class="sbp-btn sbp-btn--green">Preguntar a la Cabina</button>
				</form>
			</div>
		<?php endif; ?>
	<?php endif; ?>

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
