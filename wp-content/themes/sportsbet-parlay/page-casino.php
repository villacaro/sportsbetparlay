<?php
/**
 * Template Name: Casino Online (Fase 2)
 * En Fase 1 muestra acceso a Registro (+18) / Inicio de Sesión + registro de interés VIP.
 * En Fase 2 (cuando SBP_ENABLE_CASINO_MODULE = true) renderiza el lobby de `sbp_casino_game`.
 */

declare(strict_types=1);

get_header();

$casino_enabled = defined( 'SBP_ENABLE_CASINO_MODULE' ) && SBP_ENABLE_CASINO_MODULE;
$is_logged_in   = is_user_logged_in();
$casino_reg_url = home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );
$casino_log_url = home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php if ( ! $casino_enabled ) : ?>
			<section class="sbp-casino-teaser" style="padding:40px 28px;">
				<div>
					<span class="sbp-badge sbp-badge--magenta">PRÓXIMAMENTE · FASE 2 · +18</span>
					<h1 style="margin:12px 0 10px;font-family:var(--sbp-font-display);font-size:2.35rem;text-transform:uppercase;">
						Casino Online Sportsbet Parlay
					</h1>
					<p style="font-size:1rem;max-width:600px;">
						Estamos preparando el lanzamiento oficial de nuestro lobby con <strong>Slots, Ruleta en Vivo, Blackjack y Mesas VIP</strong> integradas con tu misma <strong>Billetera Única</strong> de Sportsbet Parlay.
					</p>
					<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:18px;">
						<span class="sbp-tag">🎰 Slots HD</span>
						<span class="sbp-tag">🎡 Ruleta en Vivo</span>
						<span class="sbp-tag">🃏 Blackjack</span>
						<span class="sbp-tag">💳 Billetera Única Compartida</span>
					</div>

					<?php if ( ! $is_logged_in ) : ?>
						<div class="sbp-casino-auth-cta" style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px;">
							<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--cta-gold sbp-btn--lg">
								Crear Cuenta (+18)
							</a>
							<a href="<?php echo esc_url( $casino_log_url ); ?>" class="sbp-btn sbp-btn--outline sbp-btn--lg">
								Iniciar Sesión
							</a>
						</div>
					<?php else : ?>
						<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px;">
							<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" class="sbp-btn sbp-btn--green">
								Ir a Mi Billetera
							</a>
							<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" class="sbp-btn sbp-btn--primary">
								Jugar Loterías El Arrejuntao
							</a>
						</div>
					<?php endif; ?>
				</div>

				<div class="sbp-casino-teaser__box">
					<?php if ( ! $is_logged_in ) : ?>
						<h2 style="margin:0 0 8px;font-size:1.2rem;">Crea tu cuenta hoy y juega primero</h2>
						<p style="margin:0 0 14px;font-size:0.88rem;">
							Tu registro único (+18) activa tu billetera para <strong>Loterías El Arrejuntao</strong> y te da acceso prioritario al <strong>Casino Online</strong>.
						</p>
						<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--primary sbp-btn--block sbp-btn--lg" style="margin-bottom:14px;">
							Registrarme Gratis (+18) →
						</a>
						<hr style="border:none;border-top:1px solid rgba(148,163,184,0.22);margin:14px 0;" />
					<?php endif; ?>

					<h3 style="margin:0 0 6px;font-size:1.02rem;">Avísame cuando abra el Casino</h3>
					<p style="margin:0 0 12px;font-size:0.84rem;">
						Déjanos tu correo para recibir la invitación de apertura y bonos VIP.
					</p>
					<form class="sbp-waitlist-form" data-casino-waitlist style="flex-direction:column;">
						<input type="email" placeholder="tu-correo@ejemplo.com" required />
						<button type="submit" class="sbp-btn sbp-btn--outline sbp-btn--block">Notificarme del Lanzamiento</button>
					</form>
					<div data-waitlist-msg></div>
					<p style="margin:14px 0 0;font-size:0.8rem;">
						Mientras tanto, consulta y juega en nuestra <a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" style="color:var(--sbp-magenta);font-weight:700;text-decoration:underline;">Taquilla de Loterías</a>.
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
				<div class="sbp-taquilla__header">
					<div>
						<span class="sbp-badge sbp-badge--magenta">CASINO ONLINE · +18</span>
						<h1>Lobby Casino Online</h1>
						<p>Slots, Ruleta en Vivo y mesas exclusivas conectadas con tu Billetera Única.</p>
					</div>
					<?php if ( ! $is_logged_in ) : ?>
						<div class="sbp-taquilla__wallet-pill">
							<span>¿Listo para jugar?</span>
							<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">Crear Cuenta (+18)</a>
							<a href="<?php echo esc_url( $casino_log_url ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--ghost">Iniciar Sesión</a>
						</div>
					<?php endif; ?>
				</div>
				<div class="sbp-news-grid">
					<?php
					if ( $games->have_posts() ) :
						while ( $games->have_posts() ) :
							$games->the_post();
							?>
							<div class="sbp-mini-draw">
								<h3><?php the_title(); ?></h3>
								<?php if ( $is_logged_in ) : ?>
									<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--sm">Jugar Ahora</button>
								<?php else : ?>
									<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--primary sbp-btn--sm">Registrarse (+18)</a>
								<?php endif; ?>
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
