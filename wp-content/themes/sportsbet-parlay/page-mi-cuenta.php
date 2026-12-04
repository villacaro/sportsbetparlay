<?php
/**
 * Template Name: Mi Cuenta y Billetera
 * Plantilla dedicada para `/mi-cuenta/`.
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php echo do_shortcode( '[sbp_account_dashboard]' ); ?>
	</div>
</main>
<?php
get_footer();
