<?php
/**
 * Plantilla de página estándar (`/juego-responsable/`, `/contacto/`, etc.).
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article class="sbp-card" style="padding:28px;max-width:920px;margin:0 auto;">
				<h1 class="sbp-section-title" style="margin-bottom:18px;"><?php the_title(); ?></h1>
				<div class="sbp-article-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
