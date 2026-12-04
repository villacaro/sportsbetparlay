<?php
/**
 * Template Name: Loterías y Apuestas
 * Plantilla dedicada para `/loterias/`.
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php echo do_shortcode( '[sbp_lottery_taquilla]' ); ?>
	</div>
</main>
<?php
get_footer();
