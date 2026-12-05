<?php
/**
 * Pie de página global de Sportsbet Parlay (`sportbetparley.com`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="sbp-footer">
	<div class="sbp-container">
		<div class="sbp-footer__grid">
			<div>
				<a class="sbp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Sportsbet Parlay">
					<img
						src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg' ); ?>"
						alt="Sportsbet Parlay"
						class="sbp-brand__logo"
						width="172"
						height="52"
					/>
				</a>
				<p style="margin-top:12px;font-size:0.88rem;">
					Tu portal deportivo de noticias en tiempo real (Fútbol, Béisbol, Tenis y Fórmula 1), marcadores en vivo y taquilla oficial de loterías con billetera única.
				</p>
			</div>

			<div>
				<h4>Deportes</h4>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/noticias/futbol/' ) ); ?>">Fútbol</a></li>
					<li><a href="<?php echo esc_url( home_url( '/noticias/beisbol/' ) ); ?>">Béisbol (MLB / LVBP)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/noticias/tenis/' ) ); ?>">Tenis (ATP / WTA)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">Fórmula 1</a></li>
					<li><a href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">Marcadores en Vivo</a></li>
				</ul>
			</div>

			<div>
				<h4>Plataforma</h4>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Pronósticos para Parley</a></li>
					<li><a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Taquilla de Loterías</a></li>
					<li><a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">Mi Cuenta y Billetera</a></li>
					<li><a href="<?php echo esc_url( home_url( '/casino/' ) ); ?>">Casino Online (Fase 2)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>">Contacto y Soporte</a></li>
				</ul>
			</div>

			<div>
				<h4>Legal y Métodos</h4>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/juego-responsable/' ) ); ?>">Juego Responsable (+18)</a></li>
					<li><span>Pago Móvil · Banco de Venezuela · Bancamiga</span></li>
					<li><a href="https://x.com/SportsbetOficia" target="_blank" rel="noopener noreferrer">X Oficial: @SportsbetOficia</a></li>
					<li><span>soporte@sportsbetparlay.com</span></li>
				</ul>
			</div>
		</div>

		<div class="sbp-rg-bar">
			<div style="display:flex;align-items:center;gap:12px;">
				<span class="sbp-age-badge">+18</span>
				<span><strong>Juego Responsable:</strong> El acceso a loterías y apuestas es exclusivo para mayores de 18 años. Juega con moderación.</span>
			</div>
			<a class="sbp-btn sbp-btn--sm sbp-btn--ghost" href="<?php echo esc_url( home_url( '/juego-responsable/' ) ); ?>">Políticas y Autoexclusión</a>
		</div>

		<div class="sbp-footer__bottom">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Sportsbet Parlay (sportsbetparlay.com). Todos los derechos reservados.</span>
			<span>Arquitectura modular WordPress · Fase 1 Activa / Fase 2 Preparada</span>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
