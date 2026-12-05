<?php
/**
 * Template Part: Sección Destacada de FÓRMULA 1 — Temporada 2026 (Estilo Google Sports Dark).
 * Incluye 3 pestañas interactivas:
 *  1) Calendario + Clasificación en Vivo (GP de Abu Dabi · Bandera Verde + tiempos por vuelta)
 *  2) Tabla de posiciones de los pilotos (Mundial 2026)
 *  3) Tabla de posiciones de los equipos (Constructores 2026).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$live_timing = array(
	array( 'pos' => '1', 'driver' => 'Isack Hadjar',    'team' => 'Racing Bulls', 'color' => '#2563EB', 'lap' => '1:24.544', 'gap' => 'Líder' ),
	array( 'pos' => '2', 'driver' => 'Max Verstappen',  'team' => 'Red Bull',     'color' => '#1E40AF', 'lap' => '1:24.635', 'gap' => '+0.091s' ),
	array( 'pos' => '3', 'driver' => 'Charles Leclerc', 'team' => 'Ferrari',      'color' => '#DC2626', 'lap' => '1:24.980', 'gap' => '+0.436s' ),
	array( 'pos' => '4', 'driver' => 'Lewis Hamilton',  'team' => 'Ferrari',      'color' => '#DC2626', 'lap' => '1:25.000', 'gap' => '+0.456s' ),
	array( 'pos' => '5', 'driver' => 'Arvid Lindblad',  'team' => 'Racing Bulls', 'color' => '#2563EB', 'lap' => '1:25.171', 'gap' => '+0.627s' ),
	array( 'pos' => '6', 'driver' => 'Lando Norris',    'team' => 'McLaren',      'color' => '#F97316', 'lap' => '1:25.210', 'gap' => '+0.666s' ),
	array( 'pos' => '7', 'driver' => 'George Russell',  'team' => 'Mercedes',     'color' => '#14B8A6', 'lap' => '1:25.298', 'gap' => '+0.754s' ),
	array( 'pos' => '8', 'driver' => 'Oscar Piastri',   'team' => 'McLaren',      'color' => '#F97316', 'lap' => '1:25.344', 'gap' => '+0.800s' ),
);

$calendar_gps = array(
	array( 'round' => 'R24', 'name' => 'GP de Abu Dabi',    'circuit' => 'Yas Marina Circuit',  'date' => 'Mañana · 9:00 a.m. VET', 'status' => 'En curso' ),
	array( 'round' => 'R23', 'name' => 'GP de Catar',       'circuit' => 'Lusail International','date' => 'Finalizado · Ganador: M. Verstappen', 'status' => 'Final' ),
	array( 'round' => 'R22', 'name' => 'GP de Las Vegas',   'circuit' => 'Las Vegas Strip',     'date' => 'Finalizado · Ganador: C. Leclerc',    'status' => 'Final' ),
	array( 'round' => 'R21', 'name' => 'GP de São Paulo',   'circuit' => 'Interlagos, Brasil',  'date' => 'Finalizado · Ganador: L. Norris',     'status' => 'Final' ),
);

$drivers_standings = array(
	array( 'pos' => '1', 'driver' => 'Max Verstappen',  'team' => 'Red Bull Racing', 'color' => '#1E40AF', 'wins' => '7', 'pts' => '412' ),
	array( 'pos' => '2', 'driver' => 'Charles Leclerc', 'team' => 'Ferrari',         'color' => '#DC2626', 'wins' => '5', 'pts' => '389' ),
	array( 'pos' => '3', 'driver' => 'Lando Norris',    'team' => 'McLaren',         'color' => '#F97316', 'wins' => '5', 'pts' => '374' ),
	array( 'pos' => '4', 'driver' => 'Lewis Hamilton',  'team' => 'Ferrari',         'color' => '#DC2626', 'wins' => '3', 'pts' => '318' ),
	array( 'pos' => '5', 'driver' => 'Oscar Piastri',   'team' => 'McLaren',         'color' => '#F97316', 'wins' => '2', 'pts' => '296' ),
	array( 'pos' => '6', 'driver' => 'George Russell',  'team' => 'Mercedes',        'color' => '#14B8A6', 'wins' => '1', 'pts' => '254' ),
	array( 'pos' => '7', 'driver' => 'Isack Hadjar',    'team' => 'Racing Bulls',    'color' => '#2563EB', 'wins' => '0', 'pts' => '142' ),
	array( 'pos' => '8', 'driver' => 'Fernando Alonso', 'team' => 'Aston Martin',    'color' => '#059669', 'wins' => '0', 'pts' => '118' ),
);

$teams_standings = array(
	array( 'pos' => '1', 'team' => 'Scuderia Ferrari', 'color' => '#DC2626', 'drivers' => 'Leclerc · Hamilton',    'wins' => '8', 'pts' => '707' ),
	array( 'pos' => '2', 'team' => 'McLaren F1 Team',  'color' => '#F97316', 'drivers' => 'Norris · Piastri',      'wins' => '7', 'pts' => '670' ),
	array( 'pos' => '3', 'team' => 'Red Bull Racing',  'color' => '#1E40AF', 'drivers' => 'Verstappen · Lawson',   'wins' => '7', 'pts' => '594' ),
	array( 'pos' => '4', 'team' => 'Mercedes-AMG',     'color' => '#14B8A6', 'drivers' => 'Russell · Antonelli',   'wins' => '1', 'pts' => '432' ),
	array( 'pos' => '5', 'team' => 'Racing Bulls',     'color' => '#2563EB', 'drivers' => 'Hadjar · Lindblad',     'wins' => '0', 'pts' => '228' ),
	array( 'pos' => '6', 'team' => 'Aston Martin',     'color' => '#059669', 'drivers' => 'Alonso · Stroll',       'wins' => '0', 'pts' => '184' ),
);
?>
<section class="sbp-section sbp-f1-section" id="formula-1-2026" data-sbp-f1-hub>
	<div class="sbp-f1-card">
		<!-- Cabecera Fórmula 1 · Temporada 2026 -->
		<div class="sbp-f1-head">
			<div class="sbp-f1-brand">
				<div class="sbp-f1-logo-box" aria-hidden="true">
					<svg viewBox="0 0 64 24" width="44" height="17" fill="none">
						<path d="M5 20L17 4H46L41 10H22L14 20H5Z" fill="#E10600"/>
						<path d="M23 20L30 11H43L39 16H32L29 20H23Z" fill="#E10600"/>
						<path d="M48 4H59L47 20H37L48 4Z" fill="#FFFFFF"/>
					</svg>
				</div>
				<div>
					<h2 class="sbp-f1-title">Fórmula 1</h2>
					<span class="sbp-f1-season">Temporada 2026</span>
				</div>
			</div>
			<a class="sbp-f1-more" href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">
				Noticias Fórmula 1 &rsaquo;
			</a>
		</div>

		<!-- Pestañas: Calendario | Tabla de posiciones de los pilotos | Tabla de posiciones de los equipos -->
		<div class="sbp-f1-tabs" role="tablist" aria-label="Secciones Fórmula 1 Temporada 2026">
			<button type="button" role="tab" class="sbp-f1-tab is-active" data-f1-tab="calendario" aria-selected="true">
				Calendario
			</button>
			<button type="button" role="tab" class="sbp-f1-tab" data-f1-tab="pilotos" aria-selected="false">
				Tabla de posiciones de los pilotos
			</button>
			<button type="button" role="tab" class="sbp-f1-tab" data-f1-tab="equipos" aria-selected="false">
				Tabla de posiciones de los equipos
			</button>
		</div>

		<!-- PANEL 1: CALENDARIO + CLASIFICACIÓN EN VIVO (GP DE ABU DABI) -->
		<div class="sbp-f1-panel" data-f1-panel="calendario">
			<div class="sbp-f1-cal-grid">
				<!-- Bloque GP de Abu Dabi + Telemetría En Vivo -->
				<div class="sbp-f1-gp-box">
					<a class="sbp-f1-gp-header" href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">
						<div class="sbp-f1-gp-header__left">
							<span class="sbp-f1-flag-uae" aria-hidden="true">
								<i class="uae-red"></i>
								<span class="uae-stripes"><i class="uae-green"></i><i class="uae-white"></i><i class="uae-black"></i></span>
							</span>
							<div>
								<h3>GP de Abu Dabi</h3>
								<span>Carrera · Mañana, 9:00 a.m.</span>
							</div>
						</div>
						<span class="sbp-f1-chev" aria-hidden="true">&rsaquo;</span>
					</a>

					<div class="sbp-f1-session-bar">
						<span><strong>Clasificación nº 2</strong> · Bandera verde</span>
						<span class="sbp-f1-live-badge"><i class="sbp-f1-live-dot"></i> En vivo</span>
					</div>

					<div class="sbp-f1-timing-table">
						<?php foreach ( $live_timing as $row ) : ?>
							<div class="sbp-f1-timing-row">
								<span class="sbp-f1-pos"><?php echo esc_html( $row['pos'] ); ?></span>
								<span class="sbp-f1-driver">
									<i class="sbp-f1-team-bar" style="background: <?php echo esc_attr( $row['color'] ); ?>;"></i>
									<strong><?php echo esc_html( $row['driver'] ); ?></strong>
									<small><?php echo esc_html( $row['team'] ); ?></small>
								</span>
								<span class="sbp-f1-lap"><?php echo esc_html( $row['lap'] ); ?></span>
								<span class="sbp-f1-gap <?php echo 'Líder' === $row['gap'] ? 'is-leader' : ''; ?>">
									<?php echo esc_html( $row['gap'] ); ?>
								</span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Calendario reciente / próximos Grandes Premios -->
				<div class="sbp-f1-schedule-list">
					<div class="sbp-f1-schedule-head">Calendario Temporada 2026</div>
					<?php foreach ( $calendar_gps as $gp ) : ?>
						<div class="sbp-f1-schedule-item <?php echo 'En curso' === $gp['status'] ? 'is-live' : ''; ?>">
							<span class="sbp-f1-round"><?php echo esc_html( $gp['round'] ); ?></span>
							<div class="sbp-f1-schedule-info">
								<strong><?php echo esc_html( $gp['name'] ); ?></strong>
								<small><?php echo esc_html( $gp['circuit'] ); ?></small>
								<span><?php echo esc_html( $gp['date'] ); ?></span>
							</div>
							<span class="sbp-f1-status-pill <?php echo 'En curso' === $gp['status'] ? 'is-live' : ''; ?>">
								<?php echo esc_html( $gp['status'] ); ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- PANEL 2: TABLA DE POSICIONES DE LOS PILOTOS -->
		<div class="sbp-f1-panel" data-f1-panel="pilotos" hidden>
			<div class="sbp-f1-standings-wrap">
				<table class="sbp-f1-table">
					<thead>
						<tr>
							<th>Pos</th>
							<th>Piloto</th>
							<th>Escudería</th>
							<th style="text-align:center;">Victorias</th>
							<th style="text-align:right;">Pts</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $drivers_standings as $d ) : ?>
							<tr>
								<td class="sbp-f1-pos"><?php echo esc_html( $d['pos'] ); ?></td>
								<td>
									<span class="sbp-f1-driver">
										<i class="sbp-f1-team-bar" style="background: <?php echo esc_attr( $d['color'] ); ?>;"></i>
										<strong><?php echo esc_html( $d['driver'] ); ?></strong>
									</span>
								</td>
								<td class="sbp-f1-muted"><?php echo esc_html( $d['team'] ); ?></td>
								<td style="text-align:center;"><?php echo esc_html( $d['wins'] ); ?></td>
								<td style="text-align:right;"><strong class="sbp-f1-pts"><?php echo esc_html( $d['pts'] ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- PANEL 3: TABLA DE POSICIONES DE LOS EQUIPOS -->
		<div class="sbp-f1-panel" data-f1-panel="equipos" hidden>
			<div class="sbp-f1-standings-wrap">
				<table class="sbp-f1-table">
					<thead>
						<tr>
							<th>Pos</th>
							<th>Equipo</th>
							<th>Pilotos</th>
							<th style="text-align:center;">Victorias</th>
							<th style="text-align:right;">Pts</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $teams_standings as $t ) : ?>
							<tr>
								<td class="sbp-f1-pos"><?php echo esc_html( $t['pos'] ); ?></td>
								<td>
									<span class="sbp-f1-driver">
										<i class="sbp-f1-team-bar" style="background: <?php echo esc_attr( $t['color'] ); ?>;"></i>
										<strong><?php echo esc_html( $t['team'] ); ?></strong>
									</span>
								</td>
								<td class="sbp-f1-muted"><?php echo esc_html( $t['drivers'] ); ?></td>
								<td style="text-align:center;"><?php echo esc_html( $t['wins'] ); ?></td>
								<td style="text-align:right;"><strong class="sbp-f1-pts"><?php echo esc_html( $t['pts'] ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</section>
