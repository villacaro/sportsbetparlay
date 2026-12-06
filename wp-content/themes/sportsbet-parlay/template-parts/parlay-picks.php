<?php
/**
 * Template Part: Sección Editorial Interactiva de PRONÓSTICOS PARA PARLEY.
 * Incluye:
 * - Filtros por disciplina (Todos, Fútbol, Béisbol, NBA, América Latam)
 * - Tarjetas de picks diarios con cuota orientativa, nivel de confianza y análisis táctico
 * - Calculadora interactiva de Parley (cuota combinada + ganancia estimada + copiar para WhatsApp).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$today_label = strtoupper( wp_date( 'd M Y' ) );
$is_compact  = (bool) get_query_var( 'sbp_parlay_compact', false );

$picks = array(
	array(
		'id'         => 'pick-1',
		'sport'      => 'futbol',
		'league'     => 'LaLiga · 11:15 a. m. VET',
		'match'      => 'Athletic Club vs. Real Madrid',
		'pick'       => 'Ambos Equipos Anotan (Sí) + Más de 2.5 Goles',
		'odds'       => 1.88,
		'confidence' => 88,
		'tier'       => 'Alta',
		'analysis'   => 'San Mamés exige máxima intensidad: Athletic presiona alto de local y el Real Madrid promedia más de 2.1 goles por salida en LaLiga.',
	),
	array(
		'id'         => 'pick-2',
		'sport'      => 'futbol',
		'league'     => 'Premier League · 12:30 p. m. VET',
		'match'      => 'Tottenham vs. Arsenal (Derbi del Norte de Londres)',
		'pick'       => 'Arsenal Gana o Empate (X2) + Más de 1.5 Goles',
		'odds'       => 1.72,
		'confidence' => 86,
		'tier'       => 'Alta',
		'analysis'   => 'En el Derbi del Norte de Londres los últimos 6 enfrentamientos promedian 3.2 tantos, con ventaja táctica del Arsenal en balón parado.',
	),
	array(
		'id'         => 'pick-3',
		'sport'      => 'latam',
		'league'     => 'Fórmula 1 · 9:00 a. m. VET (Yas Marina)',
		'match'      => 'Gran Premio de Abu Dabi — Cierre 2026',
		'pick'       => 'Max Verstappen Podio (Top 3) + Más de 17 Clasificados',
		'odds'       => 1.78,
		'confidence' => 85,
		'tier'       => 'Alta',
		'analysis'   => 'Última carrera de la temporada 2026 en Yas Marina: ritmo de carrera sólido en tandas largas con degradación controlada de neumáticos.',
	),
	array(
		'id'         => 'pick-4',
		'sport'      => 'beisbol',
		'league'     => 'LVBP Venezuela · 5:00 p. m. VET',
		'match'      => 'Caribes de Anzoátegui vs. Leones del Caracas',
		'pick'       => 'Leones del Caracas a Ganar (ML) en el Monumental',
		'odds'       => 1.68,
		'confidence' => 84,
		'tier'       => 'Alta',
		'analysis'   => 'Cartelera completa de los 8 equipos en la LVBP; Caracas presenta ventaja en el relevo intermedio y poder ofensivo en el Monumental.',
	),
	array(
		'id'         => 'pick-5',
		'sport'      => 'futbol',
		'league'     => 'Serie A & LaLiga · 3:45 / 4:00 p. m. VET',
		'match'      => 'AC Milan vs. Parma · Atlético vs. Real Betis',
		'pick'       => 'Combinada: AC Milan Gana + Atlético 1X y Over 1.5',
		'odds'       => 1.95,
		'confidence' => 83,
		'tier'       => 'Alta',
		'analysis'   => 'Milan domina en San Siro ante Parma y el Atlético de Madrid sostiene una de las mejores defensas locales de LaLiga frente al Betis.',
	),
	array(
		'id'         => 'pick-6',
		'sport'      => 'nba',
		'league'     => 'NFL Semana 13 · 9:20 p. m. VET (SNF)',
		'match'      => 'Houston Texans vs. Pittsburgh Steelers',
		'pick'       => 'Steelers +3.5 o Baja de 45.5 Puntos (SNF)',
		'odds'       => 1.91,
		'confidence' => 81,
		'tier'       => 'Media-Alta',
		'analysis'   => 'Cierre estelar de la Semana 13 en horario nocturno con dos frontales defensivas top en presión al quarterback.',
	),
);
?>
<section class="sbp-section sbp-parlay-section <?php echo $is_compact ? 'sbp-parlay-section--compact' : ''; ?>" id="pronosticos-parley" data-sbp-parlay-hub>
	<div class="sbp-section-head">
		<div>
			<span class="sbp-badge sbp-badge--green">ANÁLISIS DIARIO · <?php echo esc_html( $today_label ); ?></span>
			<h2 class="sbp-section-title" style="margin-top:6px;">Pronósticos para Parley — Picks Recomendados</h2>
		</div>
		<div class="sbp-filter-pills" role="tablist" aria-label="Filtrar pronósticos para Parley">
			<button type="button" class="sbp-pill is-active" data-parlay-filter="all">Todos</button>
			<button type="button" class="sbp-pill" data-parlay-filter="futbol">Europa</button>
			<button type="button" class="sbp-pill" data-parlay-filter="latam">México · Arg · Brasil</button>
			<button type="button" class="sbp-pill" data-parlay-filter="beisbol">Béisbol</button>
			<button type="button" class="sbp-pill" data-parlay-filter="nba">NBA</button>
			<?php if ( ! is_page( 'pronosticos-parley' ) ) : ?>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Ver página completa &rsaquo;</a>
			<?php endif; ?>
		</div>
	</div>

	<div class="sbp-parlay-layout <?php echo $is_compact ? 'sbp-parlay-layout--compact' : ''; ?>">
		<!-- Columna Izquierda: Tarjetas de Pronósticos -->
		<div class="sbp-parlay-grid <?php echo $is_compact ? 'sbp-parlay-grid--compact' : ''; ?>">
			<?php foreach ( $picks as $idx => $pk ) :
				$preselected = ( $idx < 3 );
				?>
				<article class="sbp-pick-card <?php echo $preselected ? 'is-picked' : ''; ?>" data-pick-card data-pick-sport="<?php echo esc_attr( $pk['sport'] ); ?>">
					<div class="sbp-pick-card__top">
						<span class="sbp-pick-league"><?php echo esc_html( $pk['league'] ); ?></span>
						<span class="sbp-pick-odd-badge">Cuota <?php echo esc_html( number_format( (float) $pk['odds'], 2 ) ); ?></span>
					</div>

					<h3 class="sbp-pick-match"><?php echo esc_html( $pk['match'] ); ?></h3>

					<div class="sbp-pick-selection">
						<span class="sbp-pick-selection__label">Pronóstico:</span>
						<strong><?php echo esc_html( $pk['pick'] ); ?></strong>
					</div>

					<p class="sbp-pick-analysis"><?php echo esc_html( $pk['analysis'] ); ?></p>

					<div class="sbp-pick-conf">
						<div class="sbp-pick-conf__head">
							<span>Confianza: <strong><?php echo esc_html( $pk['tier'] ); ?></strong></span>
							<strong><?php echo esc_html( (string) $pk['confidence'] ); ?>%</strong>
						</div>
						<div class="sbp-pick-conf__bar">
							<span style="width: <?php echo esc_attr( (string) $pk['confidence'] ); ?>%;"></span>
						</div>
					</div>

					<button
						type="button"
						class="sbp-pick-toggle <?php echo $preselected ? 'is-active' : ''; ?>"
						data-parlay-toggle
						data-pick-id="<?php echo esc_attr( $pk['id'] ); ?>"
						data-pick-match="<?php echo esc_attr( $pk['match'] ); ?>"
						data-pick-label="<?php echo esc_attr( $pk['pick'] ); ?>"
						data-pick-odds="<?php echo esc_attr( number_format( (float) $pk['odds'], 2, '.', '' ) ); ?>"
					>
						<?php echo $preselected ? '✓ En tu Parley (Quitar)' : '+ Añadir a mi Parley'; ?>
					</button>
				</article>
			<?php endforeach; ?>
		</div>

		<!-- Columna Derecha: Calculadora Interactiva de Parley -->
		<aside class="sbp-parlay-calc" aria-label="Calculadora de Parley">
			<div class="sbp-parlay-calc__head">
				<div>
					<span class="sbp-badge sbp-badge--magenta">SIMULADOR DE PARLEY</span>
					<h3>Tu Combinada del Día</h3>
				</div>
				<span class="sbp-parlay-calc__count" data-parlay-count>3 logros</span>
			</div>

			<div class="sbp-parlay-calc__legs" data-parlay-legs></div>

			<div class="sbp-parlay-calc__stake">
				<label for="sbp-parlay-stake-input">Monto referencial ($ USD)</label>
				<div class="sbp-parlay-stake-row">
					<input type="number" id="sbp-parlay-stake-input" data-parlay-stake value="10" min="1" max="10000" step="1" />
					<button type="button" class="sbp-chip" data-parlay-quick="5">$5</button>
					<button type="button" class="sbp-chip" data-parlay-quick="10">$10</button>
					<button type="button" class="sbp-chip" data-parlay-quick="25">$25</button>
					<button type="button" class="sbp-chip" data-parlay-quick="50">$50</button>
				</div>
			</div>

			<div class="sbp-parlay-calc__totals">
				<div class="sbp-parlay-total-row">
					<span>Cuota combinada total:</span>
					<strong data-parlay-total-odds>4.74x</strong>
				</div>
				<div class="sbp-parlay-total-row sbp-parlay-total-row--big">
					<span>Retorno estimado:</span>
					<strong data-parlay-payout>$47.40</strong>
				</div>
			</div>

			<div class="sbp-parlay-calc__actions">
				<button type="button" class="sbp-btn sbp-btn--green sbp-btn--block" data-parlay-copy>
					Copiar Parley para Compartir
				</button>
				<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--sm sbp-btn--block" data-parlay-clear>
					Limpiar Selecciones
				</button>
			</div>

			<p class="sbp-parlay-calc__legal">
				Pronósticos informativos basados en datos y tendencias deportivas. +18 · Juega de forma responsable.
			</p>
		</aside>
	</div>
</section>
