<?php
/**
 * Plantilla dedicada para la página `/pronosticos-parley/`.
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php get_template_part( 'template-parts/parlay-picks' ); ?>
		<?php get_template_part( 'template-parts/league-results' ); ?>
	</div>
</main>
<?php
get_footer();
