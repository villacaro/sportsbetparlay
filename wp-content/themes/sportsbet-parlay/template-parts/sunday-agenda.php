<?php
/**
 * Template Part: Agenda Destacada del Domingo 6 de Diciembre 2026 (Horarios VET).
 * Se muestra al inicio de la portada junto a Fórmula 1 para acceso inmediato a los eventos del día.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$events = array(
	array(
		'tag'   => 'FÓRMULA 1 · 9:00 AM',
		'color' => '#E11D48',
		'title' => 'GP de Abu Dabi — Cierre Temporada 2026',
		'desc'  => 'Última carrera del año en Yas Marina con definición de pilotos y constructores.',
		'url'   => home_url( '/cierre-formula-1-2026-gran-premio-abu-dabi-horario-venezuela/' ),
	),
	array(
		'tag'   => 'FÚTBOL EUROPA · 10:00 AM – 4:00 PM',
		'color' => '#0F9D58',
		'title' => 'Athletic vs. Real Madrid · Tottenham vs. Arsenal',
		'desc'  => 'También Newcastle-Sunderland (10:00 a. m.), Lazio-Atalanta, Juve, AC Milan y Atlético-Betis.',
		'url'   => home_url( '/agenda-futbol-europeo-domingo-6-diciembre-2026-horarios-venezuela/' ),
	),
	array(
		'tag'   => 'LVBP VENEZUELA · 1:00 PM – 7:00 PM',
		'color' => '#2563EB',
		'title' => 'Jornada Completa LVBP: 8 Equipos en Acción',
		'desc'  => 'Bravos-Tiburones (1 PM), Cardenales-Águilas (5 PM), Caribes-Leones (5 PM) y Magallanes-Tigres (7 PM).',
		'url'   => home_url( '/jornada-completa-lvbp-beisbol-venezolano-domingo-6-diciembre-2026/' ),
	),
	array(
		'tag'   => 'NFL SEMANA 13 · 2:00 PM – 9:20 PM',
		'color' => '#D97706',
		'title' => 'Bills vs. Patriots · SNF: Texans vs. Steelers',
		'desc'  => '49ers, Lions, Bengals (2 PM), Eagles, Dolphins, Bills (5 PM) y Sunday Night Football (9:20 PM).',
		'url'   => home_url( '/nfl-semana-13-domingo-6-diciembre-2026-partidos-horarios-venezuela/' ),
	),
	array(
		'tag'   => 'POLIDEPORTIVO INTERNACIONAL',
		'color' => '#7C3AED',
		'title' => 'Maratón de Valencia y Mundial de Natación Pekín',
		'desc'  => '42K de élite en España y jornada final del Mundial de Piscina Corta (25 m) en Pekín.',
		'url'   => home_url( '/maraton-de-valencia-y-final-mundial-natacion-pekin-domingo-6-diciembre-2026/' ),
	),
);
?>
<section class="sbp-section sbp-agenda-section" id="eventos-domingo" aria-label="Eventos destacados del domingo">
	<div class="sbp-agenda-card">
		<div class="sbp-agenda-head">
			<div>
				<span class="sbp-badge sbp-badge--magenta">AGENDA ESTELAR · DOMINGO 6 DE DICIEMBRE 2026</span>
				<h2 class="sbp-agenda-title">Los Eventos Más Destacados de Hoy (Hora Venezuela · VET)</h2>
			</div>
			<div class="sbp-agenda-links">
				<a class="sbp-btn sbp-btn--sm sbp-btn--green" href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Ver Pronósticos Parley &rsaquo;</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">Todo Motor &amp; F1 &rsaquo;</a>
			</div>
		</div>

		<div class="sbp-agenda-grid">
			<?php foreach ( $events as $ev ) : ?>
				<a class="sbp-agenda-item" href="<?php echo esc_url( $ev['url'] ); ?>">
					<span class="sbp-agenda-item__tag">
						<i class="sbp-agenda-item__dot" style="background: <?php echo esc_attr( $ev['color'] ); ?>;" aria-hidden="true"></i>
						<?php echo esc_html( $ev['tag'] ); ?>
					</span>
					<h3 class="sbp-agenda-item__title"><?php echo esc_html( $ev['title'] ); ?></h3>
					<p class="sbp-agenda-item__desc"><?php echo esc_html( $ev['desc'] ); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
