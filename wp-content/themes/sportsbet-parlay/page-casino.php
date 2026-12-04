<?php
/**
 * Template Name: Casino Online (Fase 2)
 * En Fase 1 muestra la pantalla de "Próximamente" con registro de interés.
 * En Fase 2 (cuando SBP_ENABLE_CASINO_MODULE = true) renderiza el lobby de `sbp_casino_game`.
 */

declare(strict_types=1);

get_header();

$casino_enabled = defined( 'SBP_ENABLE_CASINO_MODULE' ) && SBP_ENABLE_CASINO_MODULE;
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php if ( ! $casino_enabled ) : ?>
			<section class="sbp-casino-teaser" style="padding:44px 28px;">
				<div>
					<span class="sbp-badge sbp-badge--magenta">PRÓXIMAMENTE · FASE 2</span>
					<h1 style="margin:12px 0 10px;font-family:var(--sbp-font-display);font-size:2.4rem;text-transform:uppercase;">
						Casino Online Sportsbet Parlay
					</h1>
					<p style="font-size:1rem;max-width:600px;">
						Estamos preparando el lanzamiento oficial de nuestro lobby con <strong>Slots, Ruleta en Vivo, Blackjack y Mesas VIP</strong> integradas con tu misma billetera única de Sportsbet Parlay.
					</p>
					<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;">
						<span class="sbp-tag">🎰 Slots HD</span>
						<span class="sbp-tag">🎡 Ruleta en Vivo</span>
						<span class="sbp-tag">🃏 Blackjack</span>
						<span class="sbp-tag">💳 Billetera Única Compartida</span>
					</div>
				</div>
				<div style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.12);border-radius:16px;padding:24px;">
					<h2 style="margin:0 0 8px;font-size:1.25rem;">Regístrate para acceso anticipado</h2>
					<p style="margin:0 0 14px;font-size:0.88rem;color:#B4BDD6;">
						Recibe una notificación prioritaria cuando habilitemos el lobby de Casino.
					</p>
					<form class="sbp-waitlist-form" data-casino-waitlist style="flex-direction:column;">
						<input type="email" placeholder="tu-correo@ejemplo.com" required />
						<button type="submit" class="sbp-btn sbp-btn--primary sbp-btn--lg">Notificarme del Lanzamiento</button>
					</form>
					<div data-waitlist-msg></div>
					<p style="margin:14px 0 0;font-size:0.78rem;color:#9DA6BF;">
						Mientras tanto, ya puedes jugar en nuestra <a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" style="color:#FF7AC0;text-decoration:underline;">Taquilla de Loterías</a>.
					</p>
				</div>
			</section>
		<?php else : ?>
			<?php
			$games = new WP_Query(
				array(
					'post_type'      => 'sbp_casino_game',
					'post_status'    => 'publish',
					'posts_per_page' => 24,
				)
			);
			?>
			<section class="sbp-taquilla">
				<h1 class="sbp-section-title" style="color:#fff;margin-bottom:20px;">Lobby Casino Online</h1>
				<div class="sbp-news-grid">
					<?php
					if ( $games->have_posts() ) :
						while ( $games->have_posts() ) :
							$games->the_post();
							?>
							<div class="sbp-mini-draw">
								<h3><?php the_title(); ?></h3>
								<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--sm">Jugar Ahora</button>
							</div>
							<?php
						endwhile;
						wp_reset_postdata();
					else :
						echo '<p class="sbp-muted">Agrega juegos al catálogo sbp_casino_game desde wp-admin.</p>';
					endif;
					?>
				</div>
			</section>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
