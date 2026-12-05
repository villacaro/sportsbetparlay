<?php
/**
 * Template Part: Widget lateral con Tabla de Posiciones (Fútbol, MLB, F1, ATP) + Próximo Sorteo.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

$standings  = class_exists( 'SBP_Live_Feed' ) ? SBP_Live_Feed::get_standings() : array();
$open_draws = class_exists( 'SBP_Lottery_CPT' ) ? SBP_Lottery_CPT::get_draws( 'abierto' ) : array();
$next_draw  = $open_draws[0] ?? null;
?>
<div class="sbp-card" data-standings-widget>
	<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
		<strong style="font-size:0.95rem;">Posiciones</strong>
		<a href="<?php echo esc_url( home_url( '/en-vivo/?vista=posiciones' ) ); ?>" style="font-size:0.78rem;font-weight:700;color:#C81D77;">Ver todo</a>
	</div>

	<div class="sbp-widget-tabs" role="tablist">
		<?php $i = 0; foreach ( $standings as $key => $tbl ) : ?>
			<button type="button" class="sbp-tab-btn <?php echo 0 === $i ? 'is-active' : ''; ?>" data-standing-tab="<?php echo esc_attr( $key ); ?>">
				<?php echo esc_html( ucfirst( str_replace( '-', ' ', $key ) ) ); ?>
			</button>
			<?php ++$i; endforeach; ?>
	</div>

	<?php $j = 0; foreach ( $standings as $key => $tbl ) : ?>
		<div data-standing-panel="<?php echo esc_attr( $key ); ?>" <?php echo 0 !== $j ? 'hidden' : ''; ?>>
			<table class="sbp-table">
				<thead>
					<tr>
						<?php foreach ( $tbl['columns'] as $col ) : ?>
							<th><?php echo esc_html( $col ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $tbl['rows'] as $row ) : ?>
						<tr>
							<?php foreach ( $row as $idx => $cell ) : ?>
								<td class="<?php echo 0 === $idx ? 'sbp-pos' : ''; ?>"><?php echo esc_html( $cell ); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php ++$j; endforeach; ?>
</div>

<?php
$lottery_public_open = function_exists( 'sbp_is_public_lottery_open' ) && sbp_is_public_lottery_open();
if ( $next_draw ) :
	?>
	<div class="sbp-card" style="background:#12151E;color:#fff;border-color:#2B334B;">
		<span class="sbp-badge sbp-badge--magenta">
			<?php echo $lottery_public_open ? 'EL ARREJUNTAO · PRÓXIMO SORTEO' : 'EL ARREJUNTAO · RESULTADOS OFICIALES'; ?>
		</span>
		<h3 style="margin:10px 0 4px;font-size:1.05rem;"><?php echo esc_html( $next_draw['title'] ); ?></h3>
		<p style="margin:0 0 10px;font-size:0.84rem;color:#B4BDD6;">
			<?php echo $lottery_public_open ? 'Triples · 77 Animalitos · El Pegadito (Lotería de Cojedes).' : 'Resultados en vivo de los 5 sorteos diarios. Taquilla de apuestas en configuración.'; ?>
		</p>
		<?php if ( $lottery_public_open ) : ?>
			<div class="sbp-mini-draw__countdown" style="margin-bottom:12px;" data-countdown="<?php echo esc_attr( (string) $next_draw['close_ts'] ); ?>">
				Cierra: <?php echo esc_html( $next_draw['hora_cierre'] ); ?>
			</div>
		<?php endif; ?>
		<a class="sbp-btn sbp-btn--primary sbp-btn--block" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
			<?php echo $lottery_public_open ? 'Jugar El Arrejuntao' : 'Ver Resultados Oficiales'; ?>
		</a>
	</div>
<?php endif; ?>
