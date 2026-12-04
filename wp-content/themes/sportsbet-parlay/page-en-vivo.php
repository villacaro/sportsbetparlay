<?php
/**
 * Template Name: Partidos en Vivo
 * Plantilla dedicada para `/en-vivo/`.
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php echo do_shortcode( '[sbp_live_scoreboard]' ); ?>
		<?php get_template_part( 'template-parts/league-results' ); ?>
	</div>
</main>
<?php
get_footer();
