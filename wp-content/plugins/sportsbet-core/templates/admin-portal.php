<?php
/**
 * Portal Administrativo Independiente (`/administrativo/`).
 * Acceso fuera de WordPress (wp-admin) con inicio de sesión propio.
 * Estilo limpio tipo Monitor / Estado de Cuenta:
 * - Estado de Cuenta por Cliente + Frecuencia de Apuesta (con Descargar PDF y CSV)
 * - Monitor de Ventas (Venta, Premios, Tickets, Apuestas agrupable por Cliente / Modalidad / Banco)
 * - Directorio y Expediente Individual de Clientes (+18)
 * - Movimientos Bancarios (Ingresos, Egresos, Conciliación y Comisiones Pago Móvil BDV 0102 / Bancamiga 0172)
 * - Registro de Procedimientos Bancarios con calculadora en vivo + Configuración de Bancos y Comisiones
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nocache_headers();

$portal_url  = home_url( '/administrativo/' );
$logo_url    = get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg';
$favicon_url = get_template_directory_uri() . '/assets/images/favicon-192x192.png?v=20261206';
$is_allowed  = is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'sbp_manage_payments' ) || current_user_can( 'sbp_manage_lottery' ) );
$msg_ok      = isset( $_GET['sbp_ok'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$msg_err     = isset( $_GET['sbp_err'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ( ! $is_allowed ) :
	$wrong_role = is_user_logged_in();
	?>
<!doctype html>
<html lang="es">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="robots" content="noindex, nofollow" />
	<title>Acceso Administrativo — Sportsbet Parlay</title>
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( $favicon_url ); ?>" />
	<style>
		* { box-sizing: border-box; }
		body {
			margin: 0;
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 20px;
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			background: linear-gradient(135deg, #F8F7FC 0%, #FFFFFF 55%, #FDF2F8 100%);
			color: #111827;
		}
		.login-card {
			width: 100%;
			max-width: 430px;
			background: #FFFFFF;
			border: 1px solid #E5E7EB;
			border-radius: 20px;
			padding: 32px 28px;
			box-shadow: 0 22px 55px rgba(15, 23, 42, 0.08);
		}
		.login-logo {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			margin-bottom: 22px;
		}
		.login-logo img { height: 42px; width: auto; border-radius: 9px; }
		.badge {
			display: inline-block;
			padding: 4px 10px;
			border-radius: 999px;
			background: #F3E8FF;
			color: #7C3AED;
			font-size: 11px;
			font-weight: 800;
			letter-spacing: 0.04em;
			text-transform: uppercase;
		}
		h1 { margin: 0 0 6px; font-size: 1.42rem; font-weight: 800; color: #111827; }
		.sub { margin: 0 0 22px; font-size: 0.88rem; color: #6B7280; line-height: 1.45; }
		.alert { padding: 11px 14px; border-radius: 10px; font-size: 0.84rem; font-weight: 600; margin-bottom: 16px; }
		.alert--err { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
		.alert--ok { background: #F0FDF4; border: 1px solid #BBF7D0; color: #15803D; }
		.field { margin-bottom: 14px; }
		.field label { display: block; font-size: 0.8rem; font-weight: 700; color: #374151; margin-bottom: 6px; }
		.input-wrap { position: relative; }
		.field input[type="text"],
		.field input[type="password"] {
			width: 100%;
			padding: 11px 13px;
			border-radius: 10px;
			border: 1px solid #D1D5DB;
			background: #FAFAFB;
			color: #111827;
			font-size: 0.94rem;
			outline: none;
		}
		.field input:focus { border-color: #7C3AED; background: #FFFFFF; box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14); }
		.eye-btn {
			position: absolute;
			right: 10px;
			top: 50%;
			transform: translateY(-50%);
			background: transparent;
			border: 0;
			color: #6B7280;
			cursor: pointer;
			font-size: 1rem;
		}
		.remember { display: flex; align-items: center; gap: 8px; font-size: 0.83rem; color: #4B5563; margin: 12px 0 18px; cursor: pointer; }
		.btn-submit {
			width: 100%;
			padding: 12px 22px;
			border-radius: 999px;
			border: 0;
			background: linear-gradient(135deg, #7C3AED 0%, #C81D77 100%);
			color: #FFFFFF;
			font-size: 0.95rem;
			font-weight: 800;
			cursor: pointer;
			box-shadow: 0 10px 22px rgba(124, 58, 237, 0.24);
		}
		.btn-submit:hover { filter: brightness(1.05); }
		.foot { margin-top: 18px; text-align: center; font-size: 0.8rem; color: #6B7280; }
		.foot a { color: #7C3AED; text-decoration: none; font-weight: 700; }
	</style>
</head>
<body>
	<div class="login-card">
		<div class="login-logo">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="Sportsbet Parlay" />
			<span class="badge">Administrativo</span>
		</div>
		<h1>Acceso al Monitor y Tesorería</h1>
		<p class="sub">Inicia sesión con tu cuenta administrativa para consultar el Estado de Cuenta de clientes, frecuencia de apuesta, ingresos, egresos y comisiones Pago Móvil.</p>

		<?php if ( $msg_ok ) : ?><div class="alert alert--ok"><?php echo esc_html( $msg_ok ); ?></div><?php endif; ?>
		<?php if ( $msg_err ) : ?><div class="alert alert--err"><?php echo esc_html( $msg_err ); ?></div><?php endif; ?>
		<?php if ( $wrong_role && ! $msg_err ) : ?>
			<div class="alert alert--err">
				Estás conectado como jugador estándar sin permisos administrativos.
				<a href="<?php echo esc_url( wp_logout_url( $portal_url ) ); ?>" style="color:#7C3AED;text-decoration:underline;">Cerrar sesión y entrar como Administrador</a>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="on">
			<input type="hidden" name="action" value="sbp_portal_login" />
			<?php wp_nonce_field( 'sbp_portal_login_action', 'sbp_portal_login_nonce' ); ?>
			<div class="field">
				<label for="sbp-adm-user">Usuario o Correo Administrativo</label>
				<input type="text" id="sbp-adm-user" name="log" placeholder="usuario@sportsbetparlay.com" required autofocus autocomplete="username" />
			</div>
			<div class="field">
				<label for="sbp-adm-pass">Contraseña</label>
				<div class="input-wrap">
					<input type="password" id="sbp-adm-pass" name="pwd" placeholder="••••••••" required autocomplete="current-password" />
					<button type="button" class="eye-btn" id="sbp-adm-eye" aria-label="Mostrar contraseña">👁</button>
				</div>
			</div>
			<label class="remember">
				<input type="checkbox" name="rememberme" value="1" checked />
				<span>Mantener mi sesión abierta</span>
			</label>
			<button type="submit" class="btn-submit">Entrar al Portal Administrativo →</button>
		</form>
		<div class="foot"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">← Volver a sportsbetparlay.com</a></div>
	</div>
	<script>
	(function(){
		var b=document.getElementById('sbp-adm-eye'),i=document.getElementById('sbp-adm-pass');
		if(b&&i){b.addEventListener('click',function(){var p=i.type==='password';i.type=p?'text':'password';b.textContent=p?'🙈':'👁';});}
	})();
	</script>
</body>
</html>
	<?php
	return;
endif;

// ---------------- DATOS DEL PORTAL ADMINISTRATIVO ----------------
global $wpdb;
SBP_Treasury_Admin::maybe_create_table();

$admin_user  = wp_get_current_user();
$admin_name  = trim( (string) ( $admin_user->display_name ?: $admin_user->user_login ) );
$name_parts  = preg_split( '/\s+/', $admin_name );
$initials    = strtoupper( mb_substr( (string) ( $name_parts[0] ?? 'A' ), 0, 1 ) . mb_substr( (string) ( $name_parts[1] ?? '' ), 0, 1 ) );

$sec         = isset( $_GET['sec'] ) ? sanitize_key( wp_unslash( $_GET['sec'] ) ) : 'estado-cuenta'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$group_by    = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : 'cliente'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$currency_v  = isset( $_GET['cur'] ) && 'USD' === strtoupper( sanitize_key( wp_unslash( $_GET['cur'] ) ) ) ? 'USD' : 'BS'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$view_client = isset( $_GET['client_id'] ) ? absint( $_GET['client_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$search_q    = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_dir       = isset( $_GET['dir'] ) ? sanitize_key( wp_unslash( $_GET['dir'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_bank      = isset( $_GET['bank'] ) ? sanitize_text_field( wp_unslash( $_GET['bank'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_freq      = isset( $_GET['freq'] ) ? sanitize_key( wp_unslash( $_GET['freq'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$tz          = new DateTimeZone( 'America/Caracas' );
$now_dt      = new DateTimeImmutable( 'now', $tz );
$def_from    = $now_dt->modify( '-6 days' )->format( 'Y-m-d' );
$def_to      = $now_dt->format( 'Y-m-d' );
$f_from      = isset( $_GET['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['from'] ) ? (string) $_GET['from'] : $def_from; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_to        = isset( $_GET['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['to'] ) ? (string) $_GET['to'] : $def_to; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( $f_from > $f_to ) {
	$tmp    = $f_from;
	$f_from = $f_to;
	$f_to   = $tmp;
}

$period_days = max( 1, (int) ( new DateTimeImmutable( $f_from, $tz ) )->diff( new DateTimeImmutable( $f_to, $tz ) )->days + 1 );
$months_es   = array( 1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic' );
$fmt_short_d = static function ( string $iso ) use ( $tz, $months_es ): string {
	$d = new DateTimeImmutable( $iso, $tz );
	return sprintf( '%d %s %s', (int) $d->format( 'j' ), $months_es[ (int) $d->format( 'n' ) ], $d->format( 'Y' ) );
};
$period_lbl  = $fmt_short_d( $f_from ) . ' — ' . $fmt_short_d( $f_to );

$cfg         = SBP_Treasury_Admin::get_bank_config();
$rate        = SBP_Treasury_Admin::get_exchange_rate();
$issuer_cfg  = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_issuer_config() : array();
$issuer_name = (string) ( $issuer_cfg['company_name'] ?? 'Servicios Integrados Triple 7, C.A.' );

$bank_tbl    = SBP_Treasury_Admin::table();
$wallets_tbl = SBP_Wallet::wallets_table();
$tx_tbl      = SBP_Wallet::transactions_table();
$tickets_tbl = SBP_Lottery_Tickets::table();

$fmt_money   = static function ( float $usd, bool $with_sign = false ) use ( $currency_v, $rate ): string {
	$val  = ( 'BS' === $currency_v ) ? ( $usd * $rate ) : $usd;
	$sign = '';
	if ( $with_sign && $val < -0.004 ) {
		$sign = '-';
		$val  = abs( $val );
	}
	return $sign . number_format( $val, 2, ',', '.' );
};
$cur_sym     = ( 'BS' === $currency_v ) ? 'Bs' : '$';

$from_sql    = $f_from . ' 00:00:00';
$to_sql      = $f_to . ' 23:59:59';

// Usuarios registrados.
$all_users   = get_users( array( 'orderby' => 'ID', 'order' => 'DESC', 'number' => 500 ) );
$total_users = count( $all_users );

// Tickets dentro del período seleccionado (para Monitor y Frecuencia de Apuesta).
$period_tickets = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM {$tickets_tbl} WHERE created_at >= %s AND created_at <= %s ORDER BY id DESC",
		$from_sql,
		$to_sql
	),
	ARRAY_A
);

// Movimientos bancarios conciliados en el período seleccionado.
$period_bank = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM {$bank_tbl} WHERE status = 'conciliado' AND created_at >= %s AND created_at <= %s ORDER BY id DESC",
		$from_sql,
		$to_sql
	),
	ARRAY_A
);

$pending_txs = $wpdb->get_results( "SELECT * FROM {$tx_tbl} WHERE status = 'pending' AND type IN ('deposit','withdrawal') ORDER BY id DESC", ARRAY_A );

// Construir analítica por Cliente (Estado de Cuenta + Frecuencia de Apuesta).
$client_rows      = array();
$modal_groups     = array();
$bank_groups      = array(
	'BDV_0102'       => array( 'name' => 'Banco de Venezuela (0102)', 'ops' => 0, 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'net_usd' => 0.0 ),
	'BANCAMIGA_0172' => array( 'name' => 'Bancamiga (0172)', 'ops' => 0, 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'net_usd' => 0.0 ),
	'PAGO_MOVIL'     => array( 'name' => 'Pago Móvil Interbancario', 'ops' => 0, 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'net_usd' => 0.0 ),
);

foreach ( $all_users as $u ) {
	$uid  = (int) $u->ID;
	$prof = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( $uid ) : array();
	$w    = SBP_Wallet::get_wallet( $uid );
	$client_rows[ $uid ] = array(
		'user_id'          => $uid,
		'user_code'        => (string) ( $prof['user_code'] ?? ( 'USR-' . str_pad( (string) $uid, 5, '0', STR_PAD_LEFT ) ) ),
		'name'             => (string) ( $prof['full_name'] ?? $u->display_name ),
		'email'            => (string) $u->user_email,
		'cedula'           => (string) ( $prof['cedula_rif'] ?? '' ),
		'phone'            => (string) ( $prof['phone'] ?? '' ),
		'delivery'         => (string) ( $prof['invoice_delivery'] ?? 'both' ),
		'registered'       => (string) $u->user_registered,
		'balance_avail'    => (float) ( $w['balance_available'] ?? 0 ),
		'balance_locked'   => (float) ( $w['balance_locked'] ?? 0 ),
		'tickets'          => 0,
		'apuestas'         => 0,
		'active_days_map'  => array(),
		'last_bet_at'      => '',
		'venta_usd'        => 0.0,
		'premios_usd'      => 0.0,
		'ingresos_usd'     => 0.0,
		'egresos_usd'      => 0.0,
		'comision_usd'     => 0.0,
	);
}

$tot_venta_usd   = 0.0;
$tot_premios_usd = 0.0;
$tot_tickets     = 0;
$tot_apuestas    = 0;
$tot_in_usd      = 0.0;
$tot_out_usd     = 0.0;
$tot_comm_usd    = 0.0;
$tot_bal_usd     = 0.0;

foreach ( (array) $period_tickets as $tk ) {
	$uid   = (int) ( $tk['user_id'] ?? 0 );
	$stake = round( (float) ( $tk['stake'] ?? 0 ), 2 );
	$won   = ( 'won' === (string) ( $tk['status'] ?? '' ) ) ? round( (float) ( $tk['potential_payout'] ?? 0 ), 2 ) : 0.0;
	$day   = substr( (string) ( $tk['created_at'] ?? '' ), 0, 10 );
	$btype = (string) ( $tk['bet_type'] ?? 'loteria' );

	++$tot_tickets;
	++$tot_apuestas;
	$tot_venta_usd   += $stake;
	$tot_premios_usd += $won;

	if ( isset( $client_rows[ $uid ] ) ) {
		++$client_rows[ $uid ]['tickets'];
		++$client_rows[ $uid ]['apuestas'];
		$client_rows[ $uid ]['venta_usd']   += $stake;
		$client_rows[ $uid ]['premios_usd'] += $won;
		if ( '' !== $day ) {
			$client_rows[ $uid ]['active_days_map'][ $day ] = true;
		}
		if ( '' === $client_rows[ $uid ]['last_bet_at'] || (string) $tk['created_at'] > $client_rows[ $uid ]['last_bet_at'] ) {
			$client_rows[ $uid ]['last_bet_at'] = (string) $tk['created_at'];
		}
	}

	if ( ! isset( $modal_groups[ $btype ] ) ) {
		$modal_groups[ $btype ] = array(
			'name'        => ucwords( str_replace( '_', ' ', $btype ) ),
			'tickets'     => 0,
			'apuestas'    => 0,
			'venta_usd'   => 0.0,
			'premios_usd' => 0.0,
		);
	}
	++$modal_groups[ $btype ]['tickets'];
	++$modal_groups[ $btype ]['apuestas'];
	$modal_groups[ $btype ]['venta_usd']   += $stake;
	$modal_groups[ $btype ]['premios_usd'] += $won;
}

foreach ( (array) $period_bank as $mv ) {
	$uid  = (int) ( $mv['user_id'] ?? 0 );
	$bc   = (string) ( $mv['bank_code'] ?? 'PAGO_MOVIL' );
	$dir  = (string) ( $mv['direction'] ?? 'ingreso' );
	$gr   = (float) ( $mv['gross_amount_usd'] ?? 0 );
	$cm   = (float) ( $mv['commission_usd'] ?? 0 );
	$net  = (float) ( $mv['net_amount_usd'] ?? 0 );

	$tot_comm_usd += $cm;
	if ( ! isset( $bank_groups[ $bc ] ) ) {
		$bank_groups[ $bc ] = array( 'name' => (string) $mv['bank_name'], 'ops' => 0, 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'net_usd' => 0.0 );
	}
	++$bank_groups[ $bc ]['ops'];
	$bank_groups[ $bc ]['comm_usd'] += $cm;

	if ( 'ingreso' === $dir ) {
		$tot_in_usd                   += $gr;
		$bank_groups[ $bc ]['in_usd'] += $gr;
		$bank_groups[ $bc ]['net_usd'] += $net;
		if ( isset( $client_rows[ $uid ] ) ) {
			$client_rows[ $uid ]['ingresos_usd'] += $gr;
			$client_rows[ $uid ]['comision_usd'] += $cm;
		}
	} else {
		$tot_out_usd                   += $gr;
		$bank_groups[ $bc ]['out_usd'] += $gr;
		$bank_groups[ $bc ]['net_usd'] -= $net;
		if ( isset( $client_rows[ $uid ] ) ) {
			$client_rows[ $uid ]['egresos_usd']  += $gr;
			$client_rows[ $uid ]['comision_usd'] += $cm;
		}
	}
}

// Calcular Frecuencia de Apuesta y Saldo Operador por Cliente.
$active_clients_count = 0;
foreach ( $client_rows as $uid => &$cr ) {
	$active_days = count( $cr['active_days_map'] );
	$bets_day    = $cr['apuestas'] / max( 1, $period_days );
	$bets_week   = $bets_day * 7.0;
	$cr['active_days'] = $active_days;
	$cr['bets_per_day'] = round( $bets_day, 2 );
	$cr['bets_per_week'] = round( $bets_week, 1 );

	if ( $cr['apuestas'] >= 15 || ( $active_days >= 5 && $bets_day >= 1.5 ) ) {
		$cr['freq_key']   = 'muy_alta';
		$cr['freq_label'] = 'Muy frecuente';
		$cr['freq_cls']   = 'freq--hot';
	} elseif ( $cr['apuestas'] >= 5 || $active_days >= 3 ) {
		$cr['freq_key']   = 'frecuente';
		$cr['freq_label'] = 'Frecuente';
		$cr['freq_cls']   = 'freq--high';
	} elseif ( $cr['apuestas'] >= 1 ) {
		$cr['freq_key']   = 'ocasional';
		$cr['freq_label'] = 'Ocasional';
		$cr['freq_cls']   = 'freq--mid';
	} else {
		$cr['freq_key']   = 'sin_actividad';
		$cr['freq_label'] = 'Sin jugadas';
		$cr['freq_cls']   = 'freq--none';
	}

	// Resultado neto para la operadora por este cliente = Venta - Premios - Comisión bancaria Pago Móvil.
	$cr['saldo_operador_usd'] = round( $cr['venta_usd'] - $cr['premios_usd'] - $cr['comision_usd'], 2 );
	$tot_bal_usd             += $cr['balance_avail'];

	if ( $cr['apuestas'] > 0 || $cr['ingresos_usd'] > 0 || $cr['egresos_usd'] > 0 ) {
		++$active_clients_count;
	}
}
unset( $cr );

// Ordenar clientes por mayor Venta / Frecuencia de Apuesta primero.
uasort(
	$client_rows,
	static function ( array $a, array $b ): int {
		if ( $b['venta_usd'] !== $a['venta_usd'] ) {
			return $b['venta_usd'] <=> $a['venta_usd'];
		}
		if ( $b['apuestas'] !== $a['apuestas'] ) {
			return $b['apuestas'] <=> $a['apuestas'];
		}
		return $b['ingresos_usd'] <=> $a['ingresos_usd'];
	}
);

$tot_operador_usd = round( $tot_venta_usd - $tot_premios_usd - $tot_comm_usd, 2 );

$proc_labels = array(
	'recarga_cliente'     => 'Ingreso · Recarga Cliente',
	'retiro_premio'       => 'Egreso · Pago Retiro / Premio',
	'ingreso_operativo'   => 'Ingreso · Operativo / Caja',
	'egreso_operativo'    => 'Egreso · Gasto / Proveedor',
	'comision_bancaria'   => 'Egreso · Comisión Bancaria',
	'ajuste_conciliacion' => 'Ajuste de Conciliación',
);
?>
<!doctype html>
<html lang="es">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="robots" content="noindex, nofollow" />
	<title>Administrativo — Sportsbet Parlay · El Arrejuntao</title>
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( $favicon_url ); ?>" />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" />
	<style>
		:root {
			--bg: #FFFFFF;
			--sidebar-bg: #FAFAFB;
			--surface: #FFFFFF;
			--border: #E8EBF0;
			--ink: #111827;
			--muted: #6B7280;
			--violet: #6D28D9;
			--magenta: #C81D77;
			--green: #15803D;
			--red: #B91C1C;
			--amber: #B45309;
		}
		* { box-sizing: border-box; }
		body {
			margin: 0;
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			background: var(--bg);
			color: var(--ink);
			font-size: 14px;
		}
		.app {
			min-height: 100vh;
			display: grid;
			grid-template-columns: 232px minmax(0, 1fr);
		}
		/* Sidebar limpio estilo SaaS */
		.side {
			background: var(--sidebar-bg);
			border-right: 1px solid var(--border);
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			padding: 16px 12px;
			position: sticky;
			top: 0;
			height: 100vh;
			overflow-y: auto;
		}
		.side__brand {
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 4px 8px 16px;
			text-decoration: none;
		}
		.side__brand img { height: 32px; width: auto; border-radius: 7px; }
		.side__brand span { font-size: 11px; font-weight: 800; color: var(--violet); background: #F3E8FF; padding: 3px 7px; border-radius: 999px; }
		.side__group { margin-top: 14px; }
		.side__group-title {
			font-size: 11px;
			font-weight: 700;
			color: #9CA3AF;
			padding: 0 10px 6px;
			letter-spacing: 0.02em;
		}
		.side__link {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
			padding: 8px 10px;
			border-radius: 9px;
			text-decoration: none;
			color: #374151;
			font-size: 13.5px;
			font-weight: 600;
			margin-bottom: 2px;
		}
		.side__link:hover { background: #F1F2F6; color: #111827; }
		.side__link.is-active {
			background: #FFFFFF;
			color: #111827;
			font-weight: 700;
			box-shadow: 0 1px 4px rgba(15, 23, 42, 0.07);
			border: 1px solid var(--border);
		}
		.side__count {
			font-size: 11px;
			font-weight: 800;
			padding: 1px 7px;
			border-radius: 999px;
			background: #F3E8FF;
			color: var(--violet);
		}
		.side__user {
			margin-top: 18px;
			padding-top: 14px;
			border-top: 1px solid var(--border);
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
		}
		.side__avatar {
			width: 32px;
			height: 32px;
			border-radius: 999px;
			background: var(--violet);
			color: #fff;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 12px;
			font-weight: 800;
			flex-shrink: 0;
		}
		.side__user-meta { min-width: 0; flex: 1; }
		.side__user-meta strong { display: block; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.side__user-meta a { font-size: 11.5px; color: var(--red); text-decoration: none; font-weight: 700; }

		/* Main content */
		.main { padding: 22px 28px 40px; min-width: 0; }
		.page-head {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			flex-wrap: wrap;
			gap: 14px;
			margin-bottom: 16px;
		}
		.page-kicker { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
		.page-title { margin: 2px 0 4px; font-size: 1.45rem; font-weight: 800; color: var(--ink); }
		.page-sub-row { display: flex; flex-wrap: wrap; gap: 22px; margin-top: 10px; font-size: 12.5px; }
		.page-sub-row span { display: block; font-size: 10.5px; text-transform: uppercase; color: #9CA3AF; font-weight: 700; }
		.page-sub-row strong { color: var(--ink); font-weight: 700; }
		.page-head__right { text-align: right; }
		.page-head__right .period-val { font-weight: 800; font-size: 0.95rem; margin-top: 2px; }
		.page-head__right small { display: block; color: var(--muted); font-size: 12px; margin: 2px 0 10px; }

		/* Filter strip estilo pill (como Imagen 1) */
		.filter-strip {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
			margin-bottom: 18px;
		}
		.fpill {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 6px 12px;
			border-radius: 999px;
			border: 1px solid var(--border);
			background: #FFFFFF;
			color: #374151;
			font-size: 12.5px;
			font-weight: 600;
		}
		.fpill--accent {
			border-color: var(--violet);
			color: var(--violet);
			background: #FAF5FF;
			font-weight: 700;
		}
		.fpill input, .fpill select {
			border: 0;
			background: transparent;
			font: inherit;
			color: inherit;
			outline: none;
			cursor: pointer;
		}
		.fpill-clear {
			font-size: 12.5px;
			font-weight: 700;
			color: var(--violet);
			text-decoration: none;
			padding: 6px 8px;
		}

		/* 4 KPI Cards (exacto Imagen 1) */
		.kpi-grid {
			display: grid;
			grid-template-columns: repeat(4, minmax(0, 1fr));
			gap: 12px;
			margin-bottom: 18px;
		}
		.kpi-card {
			background: #FFFFFF;
			border: 1px solid var(--border);
			border-radius: 14px;
			padding: 16px 18px;
		}
		.kpi-card__lbl { font-size: 12.5px; color: var(--muted); font-weight: 600; margin-bottom: 8px; }
		.kpi-card__val { font-size: 1.55rem; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
		.kpi-card__val small { font-size: 0.9rem; font-weight: 600; color: var(--muted); margin-right: 4px; }
		.kpi-card__sub { margin-top: 4px; font-size: 11.5px; color: var(--muted); }

		/* Group tabs */
		.group-bar { display: flex; align-items: center; gap: 6px; margin-bottom: 12px; font-size: 12.5px; color: var(--muted); }
		.group-tab {
			padding: 5px 11px;
			border-radius: 8px;
			text-decoration: none;
			color: #4B5563;
			font-weight: 600;
		}
		.group-tab.is-active { background: #F3F4F6; color: #111827; font-weight: 700; }

		/* Tabla contable limpia (exacto Imagen 2) */
		.sheet {
			background: #FFFFFF;
			border: 1px solid var(--border);
			border-radius: 14px;
			overflow: hidden;
			margin-bottom: 20px;
		}
		.sheet__head {
			padding: 14px 18px;
			border-bottom: 1px solid var(--border);
			display: flex;
			justify-content: space-between;
			align-items: center;
			flex-wrap: wrap;
			gap: 10px;
		}
		.sheet__head h2 { margin: 0; font-size: 1rem; font-weight: 800; }
		.table-scroll { overflow-x: auto; }
		table.ledger {
			width: 100%;
			border-collapse: collapse;
			font-size: 13px;
		}
		table.ledger th {
			text-align: left;
			padding: 11px 14px;
			font-size: 12px;
			font-weight: 600;
			color: var(--muted);
			background: #FAFAFB;
			border-bottom: 1px solid var(--border);
			white-space: nowrap;
		}
		table.ledger td {
			padding: 11px 14px;
			border-bottom: 1px solid #F1F5F9;
			vertical-align: middle;
		}
		table.ledger tr:hover td { background: #FAF9FE; }
		table.ledger .num {
			text-align: right;
			font-variant-numeric: tabular-nums;
			white-space: nowrap;
		}
		table.ledger .cur {
			color: #9CA3AF;
			font-size: 11.5px;
			margin-right: 10px;
			font-weight: 600;
		}
		table.ledger tfoot td {
			background: #FAFAFB;
			font-weight: 800;
			border-top: 1.5px solid var(--border);
			border-bottom: 0;
		}
		.client-link {
			color: var(--violet);
			font-weight: 700;
			text-decoration: none;
		}
		.client-link:hover { text-decoration: underline; }
		.client-sub { display: block; font-size: 11.5px; color: var(--muted); margin-top: 2px; }

		/* Badges de Frecuencia de Apuesta */
		.freq-badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 3px 9px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 800;
			white-space: nowrap;
		}
		.freq--hot { background: #FCE7F3; color: #BE185D; }
		.freq--high { background: #EDE9FE; color: #6D28D9; }
		.freq--mid { background: #DCFCE7; color: #15803D; }
		.freq--none { background: #F3F4F6; color: #6B7280; }
		.freq-meta { display: block; font-size: 11px; color: var(--muted); margin-top: 3px; white-space: nowrap; }

		/* Botones & Formularios */
		.btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 7px;
			padding: 8px 18px;
			border-radius: 999px;
			border: 1px solid var(--border);
			background: #FFFFFF;
			color: #111827;
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			font-size: 13px;
			font-weight: 600;
			text-decoration: none;
			cursor: pointer;
			transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
		}
		.btn:hover { background: #F9FAFB; transform: translateY(-1px); }
		.btn--primary { background: linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%); border-color: transparent; color: #FFFFFF; box-shadow: 0 4px 12px rgba(109, 40, 217, 0.28); }
		.btn--primary:hover { background: linear-gradient(135deg, #6D28D9 0%, #5B21B6 100%); box-shadow: 0 6px 16px rgba(109, 40, 217, 0.36); }
		.btn--green { background: #16A34A; border-color: #15803D; color: #FFFFFF; }
		.btn--sm { padding: 6px 14px; font-size: 12px; }
		.alert { padding: 11px 14px; border-radius: 10px; font-weight: 700; font-size: 13px; margin-bottom: 14px; }
		.alert--ok { background: #F0FDF4; border: 1px solid #BBF7D0; color: #15803D; }
		.alert--err { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
		.pill { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
		.pill--in { background: #DCFCE7; color: #15803D; }
		.pill--out { background: #FEE2E2; color: #B91C1C; }
		.pill--ok { background: #E0F2FE; color: #0369A1; }
		.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; padding: 18px; }
		.form-grid label { display: flex; flex-direction: column; gap: 5px; font-size: 12.5px; font-weight: 700; color: #374151; }
		.form-grid input, .form-grid select { padding: 9px 11px; border-radius: 9px; border: 1px solid #D1D5DB; font-size: 13.5px; }
		.calc-box { margin: 0 18px 18px; padding: 14px 16px; border-radius: 12px; background: #FAF5FF; border: 1px dashed #C4B5FD; display: flex; flex-wrap: wrap; gap: 24px; }
		.calc-box span { display: block; font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--muted); }
		.calc-box strong { font-size: 15px; }

		@media (max-width: 1020px) {
			.app { grid-template-columns: minmax(0, 1fr); }
			.side { position: static; height: auto; border-right: 0; border-bottom: 1px solid var(--border); padding: 12px; }
			.side__nav-wrap { display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 6px; }
			.side__group { margin-top: 0; display: flex; gap: 6px; }
			.side__group-title { display: none; }
			.side__link { white-space: nowrap; }
			.main { padding: 16px; }
			.kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
		}
		@media (max-width: 540px) {
			.kpi-grid { grid-template-columns: minmax(0, 1fr); }
		}
		@media print {
			.side, .filter-strip, .no-print { display: none !important; }
			.app { display: block; }
			.main { padding: 0; }
			.sheet { border: 1px solid #CBD5E1; }
		}
	</style>
</head>
<body>
<div class="app">
	<!-- BARRA LATERAL MINIMALISTA -->
	<aside class="side">
		<div>
			<a class="side__brand" href="<?php echo esc_url( $portal_url ); ?>">
				<img src="<?php echo esc_url( $logo_url ); ?>" alt="Sportsbet Parlay" />
				<span>Admin</span>
			</a>

			<div class="side__nav-wrap">
				<div class="side__group">
					<div class="side__group-title">Reportes y Ventas</div>
					<a class="side__link <?php echo 'estado-cuenta' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'estado-cuenta', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">
						<span>📄 Estado de cuenta</span>
					</a>
					<a class="side__link <?php echo 'monitor' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'monitor', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">
						<span>📈 Monitor</span>
					</a>
				</div>

				<div class="side__group">
					<div class="side__group-title">Clientes y Tesorería</div>
					<a class="side__link <?php echo 'clientes' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'clientes', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">
						<span>👥 Clientes (+18)</span>
						<span class="side__count"><?php echo esc_html( (string) $total_users ); ?></span>
					</a>
					<a class="side__link <?php echo 'movimientos' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'movimientos', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">
						<span>🏦 Banco y Comisiones</span>
						<?php if ( count( $pending_txs ) > 0 ) : ?><span class="side__count"><?php echo esc_html( (string) count( $pending_txs ) ); ?></span><?php endif; ?>
					</a>
					<a class="side__link <?php echo 'registrar' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'sec', 'registrar', $portal_url ) ); ?>">
						<span>➕ Ingreso / Egreso</span>
					</a>
				</div>

				<div class="side__group">
					<div class="side__group-title">Configuración</div>
					<a class="side__link <?php echo 'config' === $sec ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'sec', 'config', $portal_url ) ); ?>">
						<span>⚙️ Bancos y Pago Móvil</span>
					</a>
					<a class="side__link" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
						<span>🎟️ Ver Taquilla</span>
					</a>
					<a class="side__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<span>🌐 Portal Web</span>
					</a>
				</div>
			</div>
		</div>

		<div class="side__user">
			<span class="side__avatar" aria-hidden="true"><?php echo esc_html( $initials ?: 'AD' ); ?></span>
			<div class="side__user-meta">
				<strong><?php echo esc_html( $admin_name ); ?></strong>
				<a href="<?php echo esc_url( wp_logout_url( $portal_url ) ); ?>">Cerrar sesión</a>
			</div>
		</div>
	</aside>

	<!-- CONTENIDO PRINCIPAL -->
	<main class="main">
		<?php if ( $msg_ok ) : ?><div class="alert alert--ok">✓ <?php echo esc_html( $msg_ok ); ?></div><?php endif; ?>
		<?php if ( $msg_err ) : ?><div class="alert alert--err">⚠ <?php echo esc_html( $msg_err ); ?></div><?php endif; ?>

		<?php if ( in_array( $sec, array( 'estado-cuenta', 'monitor', 'clientes', 'movimientos' ), true ) ) : ?>
			<!-- BARRA DE FILTROS TIPO PILL (IMAGEN 1) -->
			<form method="get" action="<?php echo esc_url( $portal_url ); ?>" class="filter-strip no-print">
				<input type="hidden" name="sec" value="<?php echo esc_attr( $sec ); ?>" />
				<?php if ( 'monitor' === $sec ) : ?><input type="hidden" name="group" value="<?php echo esc_attr( $group_by ); ?>" /><?php endif; ?>

				<span class="fpill">
					📅 <input type="date" name="from" value="<?php echo esc_attr( $f_from ); ?>" aria-label="Desde" /> —
					<input type="date" name="to" value="<?php echo esc_attr( $f_to ); ?>" aria-label="Hasta" />
				</span>
				<span class="fpill fpill--accent">🟣 El Arrejuntao</span>
				<span class="fpill">
					💱
					<select name="cur" onchange="this.form.submit()">
						<option value="BS" <?php selected( $currency_v, 'BS' ); ?>>VEF · Bolívar (Bs)</option>
						<option value="USD" <?php selected( $currency_v, 'USD' ); ?>>USD · Dólar ($)</option>
					</select>
				</span>
				<?php if ( 'estado-cuenta' === $sec || 'clientes' === $sec ) : ?>
					<span class="fpill">
						⚡
						<select name="freq" onchange="this.form.submit()">
							<option value="">Todas las frecuencias</option>
							<option value="muy_alta" <?php selected( $f_freq, 'muy_alta' ); ?>>🔥 Muy frecuente</option>
							<option value="frecuente" <?php selected( $f_freq, 'frecuente' ); ?>>⚡ Frecuente</option>
							<option value="ocasional" <?php selected( $f_freq, 'ocasional' ); ?>>🟢 Ocasional</option>
							<option value="sin_actividad" <?php selected( $f_freq, 'sin_actividad' ); ?>>🕒 Sin jugadas</option>
						</select>
					</span>
				<?php endif; ?>
				<span class="fpill">
					🔍 <input type="search" name="q" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Cliente, C.I. o ref..." style="width:145px;" />
				</span>
				<button type="submit" class="btn btn--primary btn--sm">Aplicar</button>
				<a class="fpill-clear" href="<?php echo esc_url( add_query_arg( 'sec', $sec, $portal_url ) ); ?>">Limpiar filtros</a>
			</form>
		<?php endif; ?>

		<?php if ( $view_client > 0 && isset( $client_rows[ $view_client ] ) ) : ?>
			<?php
			$c_det = $client_rows[ $view_client ];
			$c_txs = SBP_Wallet::get_transactions( $view_client, 25 );
			$c_tks = SBP_Lottery_Tickets::get_user_tickets( $view_client, 20 );
			$wa_c  = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::normalize_ve_whatsapp_phone( $c_det['phone'] ) : '';
			?>
			<section class="sheet" style="border:2px solid var(--violet);">
				<div class="sheet__head">
					<div>
						<h2>👤 Ficha del Cliente: <?php echo esc_html( $c_det['name'] ); ?> (<code><?php echo esc_html( $c_det['user_code'] ); ?></code>)</h2>
						<small style="color:var(--muted);">
							C.I./RIF: <strong><?php echo esc_html( $c_det['cedula'] ?: 'Pendiente' ); ?></strong> ·
							Correo: <?php echo esc_html( $c_det['email'] ); ?> ·
							WhatsApp: <strong><?php echo esc_html( $c_det['phone'] ?: '—' ); ?></strong>
							<?php if ( '' !== $wa_c ) : ?> · <a href="<?php echo esc_url( 'https://wa.me/' . $wa_c ); ?>" target="_blank" rel="noopener" style="color:var(--green);font-weight:700;">💬 Abrir WhatsApp</a><?php endif; ?>
						</small>
					</div>
					<div style="display:flex;gap:8px;flex-wrap:wrap;" class="no-print">
						<a class="btn btn--primary btn--sm" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'registrar', 'client_id' => $view_client ), $portal_url ) ); ?>">➕ Ingreso / Egreso</a>
						<a class="btn btn--sm" href="<?php echo esc_url( add_query_arg( array( 'sec' => $sec, 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">Cerrar</a>
					</div>
				</div>
				<div class="kpi-grid" style="padding:14px 18px 0;">
					<div class="kpi-card">
						<div class="kpi-card__lbl">Frecuencia de Apuesta</div>
						<div class="kpi-card__val"><span class="freq-badge <?php echo esc_attr( $c_det['freq_cls'] ); ?>"><?php echo esc_html( $c_det['freq_label'] ); ?></span></div>
						<div class="kpi-card__sub"><?php echo esc_html( (string) $c_det['apuestas'] ); ?> jugadas · <?php echo esc_html( (string) $c_det['active_days'] ); ?> días activos (<?php echo esc_html( (string) $c_det['bets_per_week'] ); ?>/sem)</div>
					</div>
					<div class="kpi-card">
						<div class="kpi-card__lbl">Venta / Apostado</div>
						<div class="kpi-card__val"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $c_det['venta_usd'] ) ); ?></div>
						<div class="kpi-card__sub">Última jugada: <?php echo esc_html( $c_det['last_bet_at'] ?: 'Sin jugadas' ); ?></div>
					</div>
					<div class="kpi-card">
						<div class="kpi-card__lbl">Saldo Billetera</div>
						<div class="kpi-card__val" style="color:var(--green);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $c_det['balance_avail'] ) ); ?></div>
						<div class="kpi-card__sub">Bloqueado retiros: <?php echo esc_html( $cur_sym . ' ' . $fmt_money( $c_det['balance_locked'] ) ); ?></div>
					</div>
					<div class="kpi-card">
						<div class="kpi-card__lbl">Comisión Pago Móvil</div>
						<div class="kpi-card__val" style="color:var(--amber);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $c_det['comision_usd'] ) ); ?></div>
						<div class="kpi-card__sub">Ingresos: <?php echo esc_html( $cur_sym . ' ' . $fmt_money( $c_det['ingresos_usd'] ) ); ?> · Egresos: <?php echo esc_html( $cur_sym . ' ' . $fmt_money( $c_det['egresos_usd'] ) ); ?></div>
					</div>
				</div>
				<div class="table-scroll" style="padding:14px 18px 18px;">
					<table class="ledger">
						<thead><tr><th>Fecha</th><th>Movimiento</th><th>Referencia</th><th class="num">Monto</th><th class="num">Saldo Post.</th><th>Estado</th><th>Detalle</th></tr></thead>
						<tbody>
							<?php if ( empty( $c_txs ) ) : ?>
								<tr><td colspan="7" style="color:var(--muted);">Sin movimientos en billetera todavía.</td></tr>
							<?php else : ?>
								<?php foreach ( $c_txs as $ctx ) : ?>
									<tr>
										<td><small><?php echo esc_html( $ctx['created_at'] ); ?></small></td>
										<td><strong><?php echo esc_html( strtoupper( str_replace( '_', ' ', (string) $ctx['type'] ) ) ); ?></strong></td>
										<td><code><?php echo esc_html( $ctx['reference_id'] ); ?></code></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( (float) $ctx['amount'], true ) ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( (float) $ctx['balance_after'] ) ); ?></td>
										<td><span class="pill pill--ok"><?php echo esc_html( strtoupper( $ctx['status'] ) ); ?></span></td>
										<td><small><?php echo esc_html( (string) $ctx['notes'] ); ?></small></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( 'estado-cuenta' === $sec ) : ?>
			<!-- VISTA PRINCIPAL ESTILO IMAGEN 2: ESTADO DE CUENTA POR CLIENTE + FRECUENCIA DE APUESTA -->
			<div class="page-head">
				<div>
					<div class="page-kicker">ESTADO DE CUENTA · CLIENTES Y FRECUENCIA DE APUESTA</div>
					<h1 class="page-title">Todos los clientes</h1>
					<div class="page-sub-row">
						<div><span>Producto</span><strong>El Arrejuntao</strong></div>
						<div><span>Con actividad</span><strong><?php echo esc_html( (string) $active_clients_count ); ?> de <?php echo esc_html( (string) $total_users ); ?> clientes</strong></div>
						<div><span>Tasa Referencial</span><strong>Bs. <?php echo esc_html( number_format( $rate, 2, ',', '.' ) ); ?> / USD</strong></div>
					</div>
				</div>
				<div class="page-head__right">
					<div class="page-kicker">PERÍODO</div>
					<div class="period-val"><?php echo esc_html( $period_lbl ); ?></div>
					<small>Emitido por <?php echo esc_html( $issuer_name ); ?></small>
					<div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;" class="no-print">
						<button type="button" class="btn" onclick="window.print()">⬇ Descargar PDF</button>
						<a class="btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sbp_treasury_export_csv&kind=clients' ), 'sbp_treasury_export_action', 'sbp_export_nonce' ) ); ?>">📥 Exportar CSV</a>
					</div>
				</div>
			</div>

			<section class="sheet">
				<div class="table-scroll">
					<table class="ledger">
						<thead>
							<tr>
								<th>Cliente</th>
								<th>Frecuencia de Apuesta</th>
								<th class="num">Ingresos (Recargas)</th>
								<th class="num">Venta (Apostado)</th>
								<th class="num">Premios</th>
								<th class="num">Comisión Pago Móvil</th>
								<th class="num">Egresos (Retiros)</th>
								<th class="num">Saldo Cliente</th>
								<th class="num">Saldo Operador</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$sum_in = 0.0; $sum_v = 0.0; $sum_p = 0.0; $sum_c = 0.0; $sum_out = 0.0; $sum_bal = 0.0; $sum_op = 0.0; $shown_ec = 0;
							foreach ( $client_rows as $cr ) :
								if ( '' !== $f_freq && $cr['freq_key'] !== $f_freq ) {
									continue;
								}
								if ( '' !== $search_q ) {
									$hay = strtolower( $cr['user_code'] . ' ' . $cr['name'] . ' ' . $cr['email'] . ' ' . $cr['cedula'] . ' ' . $cr['phone'] );
									if ( ! str_contains( $hay, strtolower( $search_q ) ) ) {
										continue;
									}
								}
								++$shown_ec;
								$sum_in  += $cr['ingresos_usd'];
								$sum_v   += $cr['venta_usd'];
								$sum_p   += $cr['premios_usd'];
								$sum_c   += $cr['comision_usd'];
								$sum_out += $cr['egresos_usd'];
								$sum_bal += $cr['balance_avail'];
								$sum_op  += $cr['saldo_operador_usd'];
								$op_neg   = ( $cr['saldo_operador_usd'] < -0.004 );
								?>
								<tr>
									<td>
										<a class="client-link" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'estado-cuenta', 'client_id' => $cr['user_id'], 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">
											<?php echo esc_html( strtoupper( $cr['name'] ) ); ?>
										</a>
										<span class="client-sub"><?php echo esc_html( $cr['cedula'] ?: $cr['user_code'] ); ?><?php echo $cr['phone'] ? ' · ' . esc_html( $cr['phone'] ) : ''; ?></span>
									</td>
									<td>
										<span class="freq-badge <?php echo esc_attr( $cr['freq_cls'] ); ?>"><?php echo esc_html( $cr['freq_label'] ); ?></span>
										<span class="freq-meta">
											<?php echo esc_html( sprintf( '%d jug. · %d días · %s/sem', $cr['apuestas'], $cr['active_days'], number_format( (float) $cr['bets_per_week'], 1, ',', '.' ) ) ); ?>
										</span>
									</td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['ingresos_usd'] ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['venta_usd'] ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['premios_usd'] ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['comision_usd'] ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['egresos_usd'] ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['balance_avail'] ) ); ?></td>
									<td class="num" style="font-weight:700;color:<?php echo $op_neg ? 'var(--red)' : 'var(--ink)'; ?>;">
										<span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['saldo_operador_usd'], true ) ); ?>
									</td>
								</tr>
							<?php endforeach; ?>
							<?php if ( 0 === $shown_ec ) : ?>
								<tr><td colspan="9" style="color:var(--muted);">No hay clientes con ese filtro en el período seleccionado.</td></tr>
							<?php endif; ?>
						</tbody>
						<tfoot>
							<tr>
								<td colspan="2">Total (<?php echo esc_html( (string) $shown_ec ); ?> clientes)</td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_in ) ); ?></td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_v ) ); ?></td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_p ) ); ?></td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_c ) ); ?></td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_out ) ); ?></td>
								<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_bal ) ); ?></td>
								<td class="num" style="color:<?php echo $sum_op < 0 ? 'var(--red)' : 'var(--ink)'; ?>;"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $sum_op, true ) ); ?></td>
							</tr>
						</tfoot>
					</table>
				</div>
			</section>

		<?php elseif ( 'monitor' === $sec ) : ?>
			<!-- VISTA MONITOR ESTILO IMAGEN 1 -->
			<div class="page-head">
				<div>
					<h1 class="page-title" style="margin:0;">Monitor</h1>
					<small style="color:var(--muted);">Detalle de ventas y frecuencia · <?php echo esc_html( $period_lbl ); ?></small>
				</div>
				<div class="no-print"><button type="button" class="btn" onclick="window.print()">⬇ Descargar PDF</button></div>
			</div>

			<section class="kpi-grid">
				<div class="kpi-card">
					<div class="kpi-card__lbl">Venta</div>
					<div class="kpi-card__val"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_venta_usd ) ); ?></div>
					<div class="kpi-card__sub">Ingresos bancarios: <?php echo esc_html( $cur_sym . ' ' . $fmt_money( $tot_in_usd ) ); ?></div>
				</div>
				<div class="kpi-card">
					<div class="kpi-card__lbl">Premios</div>
					<div class="kpi-card__val"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_premios_usd ) ); ?></div>
					<div class="kpi-card__sub">Comisiones Pago Móvil: <?php echo esc_html( $cur_sym . ' ' . $fmt_money( $tot_comm_usd ) ); ?></div>
				</div>
				<div class="kpi-card">
					<div class="kpi-card__lbl">Tickets</div>
					<div class="kpi-card__val"><?php echo esc_html( (string) $tot_tickets ); ?></div>
					<div class="kpi-card__sub">Clientes activos: <?php echo esc_html( (string) $active_clients_count ); ?></div>
				</div>
				<div class="kpi-card">
					<div class="kpi-card__lbl">Apuestas</div>
					<div class="kpi-card__val"><?php echo esc_html( (string) $tot_apuestas ); ?></div>
					<div class="kpi-card__sub">Promedio: <?php echo esc_html( number_format( $tot_apuestas / max( 1, $period_days ), 1, ',', '.' ) ); ?> jugadas/día</div>
				</div>
			</section>

			<div class="group-bar no-print">
				<span>Agrupar por</span>
				<a class="group-tab <?php echo 'cliente' === $group_by ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'monitor', 'group' => 'cliente', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">Cliente</a>
				<a class="group-tab <?php echo 'juego' === $group_by ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'monitor', 'group' => 'juego', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">Juego / Modalidad</a>
				<a class="group-tab <?php echo 'banco' === $group_by ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'monitor', 'group' => 'banco', 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>">Banco</a>
			</div>

			<section class="sheet">
				<div class="table-scroll">
					<?php if ( 'juego' === $group_by ) : ?>
						<table class="ledger">
							<thead><tr><th>Modalidad / Juego</th><th class="num">Tickets</th><th class="num">Apuestas</th><th class="num">Venta</th><th class="num">Premios</th></tr></thead>
							<tbody>
								<?php if ( empty( $modal_groups ) ) : ?>
									<tr><td colspan="5" style="color:var(--muted);">Aún no hay tickets en este rango de fechas.</td></tr>
								<?php else : ?>
									<?php foreach ( $modal_groups as $mg ) : ?>
										<tr>
											<td><strong style="color:var(--violet);"><?php echo esc_html( $mg['name'] ); ?></strong></td>
											<td class="num"><?php echo esc_html( (string) $mg['tickets'] ); ?></td>
											<td class="num"><?php echo esc_html( (string) $mg['apuestas'] ); ?></td>
											<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $mg['venta_usd'] ) ); ?></td>
											<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $mg['premios_usd'] ) ); ?></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
							<tfoot>
								<tr>
									<td>Total</td>
									<td class="num"><?php echo esc_html( (string) $tot_tickets ); ?></td>
									<td class="num"><?php echo esc_html( (string) $tot_apuestas ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $tot_venta_usd ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $tot_premios_usd ) ); ?></td>
								</tr>
							</tfoot>
						</table>
					<?php elseif ( 'banco' === $group_by ) : ?>
						<table class="ledger">
							<thead><tr><th>Banco / Canal</th><th class="num">Operaciones</th><th class="num">Ingresos</th><th class="num">Egresos</th><th class="num">Comisión Pago Móvil</th><th class="num">Flujo Neto</th></tr></thead>
							<tbody>
								<?php foreach ( $bank_groups as $bg ) : ?>
									<tr>
										<td><strong style="color:var(--violet);"><?php echo esc_html( $bg['name'] ); ?></strong></td>
										<td class="num"><?php echo esc_html( (string) $bg['ops'] ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $bg['in_usd'] ) ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $bg['out_usd'] ) ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $bg['comm_usd'] ) ); ?></td>
										<td class="num"><strong><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $bg['net_usd'], true ) ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php else : ?>
						<table class="ledger">
							<thead><tr><th>Cliente</th><th>Frecuencia</th><th class="num">Tickets</th><th class="num">Apuestas</th><th class="num">Venta</th><th class="num">Premios</th></tr></thead>
							<tbody>
								<?php foreach ( $client_rows as $cr ) : ?>
									<tr>
										<td><a class="client-link" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'monitor', 'client_id' => $cr['user_id'], 'from' => $f_from, 'to' => $f_to, 'cur' => $currency_v ), $portal_url ) ); ?>"><?php echo esc_html( $cr['name'] ); ?></a></td>
										<td><span class="freq-badge <?php echo esc_attr( $cr['freq_cls'] ); ?>"><?php echo esc_html( $cr['freq_label'] ); ?></span> <small style="color:var(--muted);">(<?php echo esc_html( (string) $cr['bets_per_week'] ); ?>/sem)</small></td>
										<td class="num"><?php echo esc_html( (string) $cr['tickets'] ); ?></td>
										<td class="num"><?php echo esc_html( (string) $cr['apuestas'] ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['venta_usd'] ) ); ?></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $cr['premios_usd'] ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr>
									<td colspan="2">Total</td>
									<td class="num"><?php echo esc_html( (string) $tot_tickets ); ?></td>
									<td class="num"><?php echo esc_html( (string) $tot_apuestas ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $tot_venta_usd ) ); ?></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( $tot_premios_usd ) ); ?></td>
								</tr>
							</tfoot>
						</table>
					<?php endif; ?>
				</div>
			</section>

		<?php elseif ( 'clientes' === $sec ) : ?>
			<!-- DIRECTORIO COMPLETO DE CLIENTES REGISTRADOS -->
			<div class="page-head">
				<div>
					<div class="page-kicker">DIRECTORIO DE CLIENTES (+18)</div>
					<h1 class="page-title">Clientes Registrados (<?php echo esc_html( (string) $total_users ); ?>)</h1>
				</div>
				<div class="no-print">
					<a class="btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sbp_treasury_export_csv&kind=clients' ), 'sbp_treasury_export_action', 'sbp_export_nonce' ) ); ?>">📥 Exportar Clientes CSV</a>
				</div>
			</div>
			<section class="sheet">
				<div class="table-scroll">
					<table class="ledger">
						<thead><tr><th>Cliente</th><th>C.I. / RIF</th><th>WhatsApp / Teléfono</th><th>Factura Digital</th><th>Frecuencia</th><th class="num">Saldo Disp.</th><th>Acción</th></tr></thead>
						<tbody>
							<?php foreach ( $client_rows as $cr ) : ?>
								<?php
								if ( '' !== $f_freq && $cr['freq_key'] !== $f_freq ) {
									continue;
								}
								if ( '' !== $search_q && ! str_contains( strtolower( $cr['user_code'] . ' ' . $cr['name'] . ' ' . $cr['email'] . ' ' . $cr['cedula'] . ' ' . $cr['phone'] ), strtolower( $search_q ) ) ) {
									continue;
								}
								$wa_num = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::normalize_ve_whatsapp_phone( $cr['phone'] ) : '';
								?>
								<tr>
									<td>
										<a class="client-link" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'clientes', 'client_id' => $cr['user_id'] ), $portal_url ) ); ?>"><?php echo esc_html( $cr['name'] ); ?></a>
										<span class="client-sub"><code><?php echo esc_html( $cr['user_code'] ); ?></code> · <?php echo esc_html( $cr['email'] ); ?></span>
									</td>
									<td><?php echo esc_html( $cr['cedula'] ?: 'Pendiente' ); ?></td>
									<td>
										<?php echo esc_html( $cr['phone'] ?: '—' ); ?>
										<?php if ( '' !== $wa_num ) : ?><br /><a href="<?php echo esc_url( 'https://wa.me/' . $wa_num ); ?>" target="_blank" rel="noopener" style="font-size:11px;color:var(--green);font-weight:700;text-decoration:none;">💬 WhatsApp</a><?php endif; ?>
									</td>
									<td><?php echo esc_html( class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::delivery_label( $cr['delivery'] ) : $cr['delivery'] ); ?></td>
									<td><span class="freq-badge <?php echo esc_attr( $cr['freq_cls'] ); ?>"><?php echo esc_html( $cr['freq_label'] ); ?></span><span class="freq-meta"><?php echo esc_html( (string) $cr['apuestas'] ); ?> jug.</span></td>
									<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><strong><?php echo esc_html( $fmt_money( $cr['balance_avail'] ) ); ?></strong></td>
									<td><a class="btn btn--sm" href="<?php echo esc_url( add_query_arg( array( 'sec' => 'clientes', 'client_id' => $cr['user_id'] ), $portal_url ) ); ?>">Ver ficha</a></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>

		<?php elseif ( 'movimientos' === $sec ) : ?>
			<!-- MOVIMIENTOS BANCARIOS (INGRESOS, EGRESOS, PENDIENTES Y COMISIONES PAGO MÓVIL) -->
			<div class="page-head">
				<div>
					<div class="page-kicker">TESORERÍA BANCARIA · BDV 0102 / BANCAMIGA 0172</div>
					<h1 class="page-title">Movimientos Bancarios y Comisiones Pago Móvil</h1>
				</div>
				<div style="display:flex;gap:8px;" class="no-print">
					<a class="btn btn--primary" href="<?php echo esc_url( add_query_arg( 'sec', 'registrar', $portal_url ) ); ?>">➕ Nuevo Ingreso / Egreso</a>
					<a class="btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sbp_treasury_export_csv&kind=movements' ), 'sbp_treasury_export_action', 'sbp_export_nonce' ) ); ?>">📥 Exportar CSV</a>
				</div>
			</div>

			<section class="kpi-grid">
				<div class="kpi-card"><div class="kpi-card__lbl">🟢 Ingresos Bancarios</div><div class="kpi-card__val" style="color:var(--green);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_in_usd ) ); ?></div></div>
				<div class="kpi-card"><div class="kpi-card__lbl">🔴 Egresos Bancarios</div><div class="kpi-card__val" style="color:var(--red);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_out_usd ) ); ?></div></div>
				<div class="kpi-card"><div class="kpi-card__lbl">🧾 Comisiones Pago Móvil</div><div class="kpi-card__val" style="color:var(--amber);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_comm_usd ) ); ?></div></div>
				<div class="kpi-card"><div class="kpi-card__lbl">💼 Flujo Neto Banco</div><div class="kpi-card__val" style="color:var(--violet);"><small><?php echo esc_html( $cur_sym ); ?></small><?php echo esc_html( $fmt_money( $tot_in_usd - $tot_out_usd - $tot_comm_usd, true ) ); ?></div></div>
			</section>

			<?php if ( ! empty( $pending_txs ) ) : ?>
				<section class="sheet" style="border-left:4px solid #D97706;">
					<div class="sheet__head"><h2>⏳ Solicitudes Pendientes por Conciliar (<?php echo esc_html( (string) count( $pending_txs ) ); ?>)</h2></div>
					<div class="table-scroll">
						<table class="ledger">
							<thead><tr><th>#TX</th><th>Cliente</th><th>Procedimiento</th><th class="num">Monto</th><th>Referencia</th><th>Conciliar (Ref. + Comisión %)</th></tr></thead>
							<tbody>
								<?php foreach ( $pending_txs as $ptx ) : ?>
									<?php
									$pu     = get_userdata( (int) $ptx['user_id'] );
									$is_dep = ( 'deposit' === $ptx['type'] );
									$pmeth  = 'Pago Móvil';
									if ( preg_match( '/M[eé]todo:\s*([^|]+)/u', (string) $ptx['notes'], $pm ) ) {
										$pmeth = trim( $pm[1] );
									}
									$b_def  = SBP_Treasury_Admin::resolve_bank_and_commission( $pmeth, $is_dep ? 'ingreso' : 'egreso' );
									?>
									<tr>
										<td>#<?php echo esc_html( (string) $ptx['id'] ); ?></td>
										<td><strong><?php echo esc_html( $pu ? $pu->display_name : 'Usuario #' . $ptx['user_id'] ); ?></strong><span class="client-sub"><?php echo esc_html( $ptx['created_at'] ); ?></span></td>
										<td><span class="pill <?php echo $is_dep ? 'pill--in' : 'pill--out'; ?>"><?php echo $is_dep ? 'INGRESO · RECARGA' : 'EGRESO · RETIRO'; ?></span></td>
										<td class="num"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><strong><?php echo esc_html( $fmt_money( abs( (float) $ptx['amount'] ) ) ); ?></strong></td>
										<td><code><?php echo esc_html( (string) $ptx['reference_id'] ); ?></code><span class="client-sub"><?php echo esc_html( (string) $ptx['notes'] ); ?></span></td>
										<td>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
												<input type="hidden" name="action" value="sbp_treasury_resolve_tx" />
												<input type="hidden" name="sbp_portal_return" value="1" />
												<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $ptx['id'] ); ?>" />
												<?php wp_nonce_field( 'sbp_treasury_resolve_action', 'sbp_treasury_tx_nonce' ); ?>
												<input type="text" name="bank_ref" value="<?php echo esc_attr( (string) $ptx['reference_id'] ); ?>" style="width:110px;padding:5px 8px;border:1px solid #D1D5DB;border-radius:7px;" />
												<input type="number" name="commission_pct" value="<?php echo esc_attr( (string) $b_def['commission_pct'] ); ?>" step="0.01" min="0" max="25" style="width:66px;padding:5px 6px;border:1px solid #D1D5DB;border-radius:7px;" />%
												<button type="submit" name="decision" value="approve" class="btn btn--green btn--sm">✓ Aprobar</button>
												<button type="submit" name="decision" value="reject" class="btn btn--sm">✕</button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>
			<?php endif; ?>

			<section class="sheet">
				<div class="sheet__head"><h2>📒 Libro Bancario del Período (<?php echo esc_html( $period_lbl ); ?>)</h2></div>
				<div class="table-scroll">
					<table class="ledger">
						<thead><tr><th>Fecha / ID</th><th>Procedimiento</th><th>Banco / Canal</th><th>Titular / Ref.</th><th class="num">Bruto</th><th class="num">Comisión Pago Móvil</th><th class="num">Neto Banco</th></tr></thead>
						<tbody>
							<?php if ( empty( $period_bank ) ) : ?>
								<tr><td colspan="7" style="color:var(--muted);">No hay movimientos bancarios conciliados en este período.</td></tr>
							<?php else : ?>
								<?php foreach ( $period_bank as $mv ) : ?>
									<?php $is_in = ( 'ingreso' === $mv['direction'] ); ?>
									<tr>
										<td><strong>#<?php echo esc_html( (string) $mv['id'] ); ?></strong><span class="client-sub"><?php echo esc_html( $mv['created_at'] ); ?></span></td>
										<td><span class="pill <?php echo $is_in ? 'pill--in' : 'pill--out'; ?>"><?php echo esc_html( $proc_labels[ (string) $mv['procedure_type'] ] ?? (string) $mv['procedure_type'] ); ?></span><span class="client-sub"><?php echo esc_html( (string) $mv['notes'] ); ?></span></td>
										<td><strong><?php echo esc_html( $mv['bank_name'] ); ?></strong><span class="client-sub"><?php echo esc_html( $mv['channel'] ); ?></span></td>
										<td><?php echo esc_html( $mv['counterparty_name'] ?: 'Operación Interna' ); ?><span class="client-sub"><code><?php echo esc_html( $mv['reference_no'] ?: 'S/R' ); ?></code></span></td>
										<td class="num" style="color:<?php echo $is_in ? 'var(--green)' : 'var(--red)'; ?>;font-weight:700;"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( (float) $mv['gross_amount_usd'] ) ); ?></td>
										<td class="num" style="color:var(--amber);"><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( (float) $mv['commission_usd'] ) ); ?> <small>(<?php echo esc_html( number_format( (float) $mv['commission_pct'], 2 ) ); ?>%)</small></td>
										<td class="num"><strong><span class="cur"><?php echo esc_html( $cur_sym ); ?></span><?php echo esc_html( $fmt_money( (float) $mv['net_amount_usd'] ) ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</section>

		<?php elseif ( 'registrar' === $sec ) : ?>
			<!-- REGISTRAR PROCEDIMIENTO BANCARIO -->
			<div class="page-head">
				<div>
					<div class="page-kicker">PROCEDIMIENTOS BANCARIOS</div>
					<h1 class="page-title">Registrar Ingreso / Egreso y Comisión Pago Móvil</h1>
				</div>
			</div>
			<section class="sheet">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_treasury_add_movement" />
					<input type="hidden" name="sbp_portal_return" value="1" />
					<?php wp_nonce_field( 'sbp_treasury_add_action', 'sbp_treasury_add_nonce' ); ?>
					<div class="form-grid">
						<label>
							Procedimiento Bancario *
							<select name="procedure_type" id="sbp-tr-proc" required>
								<option value="recarga_cliente">🟢 INGRESO · Acreditar Recarga Bancaria a Cliente</option>
								<option value="retiro_premio">🔴 EGRESO · Pagar Retiro / Premio a Cliente</option>
								<option value="ingreso_operativo">🟢 INGRESO · Aporte / Transferencia Operativa</option>
								<option value="egreso_operativo">🔴 EGRESO · Gasto Operativo / Proveedor</option>
								<option value="comision_bancaria">🧾 EGRESO · Cargo Directo por Comisión Bancaria</option>
							</select>
						</label>
						<label>
							Cliente Registrado
							<select name="user_id">
								<option value="0">— Operación interna / sin cliente —</option>
								<?php foreach ( $client_rows as $cr ) : ?>
									<option value="<?php echo esc_attr( (string) $cr['user_id'] ); ?>" <?php selected( $view_client, (int) $cr['user_id'] ); ?>>
										<?php echo esc_html( sprintf( '%s (%s) — Saldo: $%0.2f', $cr['name'], $cr['cedula'] ?: $cr['email'], $cr['balance_avail'] ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							Banco *
							<select name="bank_code" id="sbp-tr-bank" required>
								<option value="BDV_0102" data-in="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['bdv_comm_out_pct'] ); ?>">Banco de Venezuela (0102)</option>
								<option value="BANCAMIGA_0172" data-in="<?php echo esc_attr( (string) $cfg['bm_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['bm_comm_out_pct'] ); ?>">Bancamiga (0172)</option>
								<option value="PAGO_MOVIL" data-in="<?php echo esc_attr( (string) $cfg['pm_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['pm_comm_out_pct'] ); ?>">Pago Móvil Interbancario</option>
							</select>
						</label>
						<label>
							Canal Bancario *
							<select name="channel" id="sbp-tr-channel">
								<option value="Pago Móvil">Pago Móvil (Con comisión)</option>
								<option value="Transferencia Interbancaria">Transferencia Interbancaria</option>
								<option value="Transferencia Mismo Banco">Transferencia Mismo Banco (0%)</option>
							</select>
						</label>
						<label>Monto Bruto ($ USD) * <input type="number" name="amount_usd" id="sbp-tr-amt" min="0.10" max="500000" step="0.01" value="20.00" required /></label>
						<label>Comisión Pago Móvil (%) <input type="number" name="commission_pct" id="sbp-tr-comm" min="0" max="100" step="0.01" value="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" /></label>
						<label>Número de Referencia * <input type="text" name="reference_no" placeholder="Ej. 004892104" required /></label>
						<label>Titular / Beneficiario <input type="text" name="counterparty_name" placeholder="Opcional si elige cliente" /></label>
						<label>C.I. / RIF <input type="text" name="counterparty_doc" placeholder="Ej. V-18456789" /></label>
						<label>Teléfono / Cuenta <input type="text" name="counterparty_account" placeholder="Ej. 0414-1234567" /></label>
						<label style="grid-column:1 / -1;">Concepto / Observaciones <input type="text" name="notes" placeholder="Ej. Pago Móvil BDV conciliado" /></label>
					</div>
					<div class="calc-box" data-rate="<?php echo esc_attr( (string) $rate ); ?>">
						<div><span>Bruto</span><strong id="sbp-calc-gross">$20.00 · Bs <?php echo esc_html( number_format( 20 * $rate, 2, ',', '.' ) ); ?></strong></div>
						<div><span>Comisión Pago Móvil</span><strong id="sbp-calc-comm" style="color:var(--amber);">$0.30 · Bs <?php echo esc_html( number_format( 0.30 * $rate, 2, ',', '.' ) ); ?></strong></div>
						<div><span>Neto Real en Banco</span><strong id="sbp-calc-net" style="color:var(--green);">$19.70 · Bs <?php echo esc_html( number_format( 19.70 * $rate, 2, ',', '.' ) ); ?></strong></div>
					</div>
					<div style="padding:0 18px 20px;">
						<button type="submit" class="btn btn--primary" style="padding:11px 22px;font-size:14px;">✓ Registrar y Conciliar Movimiento</button>
					</div>
				</form>
				<script>
				(function(){
					var proc=document.getElementById('sbp-tr-proc'),bank=document.getElementById('sbp-tr-bank'),chan=document.getElementById('sbp-tr-channel'),amt=document.getElementById('sbp-tr-amt'),comm=document.getElementById('sbp-tr-comm');
					var rate=parseFloat(document.querySelector('.calc-box')?.getAttribute('data-rate')||'50')||50;
					function sync(){
						if(proc.value==='comision_bancaria'){comm.value='100.00';calc();return;}
						if(chan.value==='Transferencia Mismo Banco'){comm.value='0.00';calc();return;}
						var o=bank.options[bank.selectedIndex],isIn=(proc.value==='recarga_cliente'||proc.value==='ingreso_operativo');
						comm.value=o?(isIn?o.getAttribute('data-in'):o.getAttribute('data-out')):'0.30';calc();
					}
					function calc(){
						var a=Math.max(0,parseFloat(amt.value||'0')||0),p=Math.max(0,parseFloat(comm.value||'0')||0);
						var isIn=(proc.value==='recarga_cliente'||proc.value==='ingreso_operativo');
						var c=a*(p/100),n=isIn?Math.max(0,a-c):(a+c);
						var f=function(v){return (v*rate).toLocaleString('es-VE',{minimumFractionDigits:2,maximumFractionDigits:2});};
						document.getElementById('sbp-calc-gross').textContent='$'+a.toFixed(2)+' · Bs '+f(a);
						document.getElementById('sbp-calc-comm').textContent='$'+c.toFixed(2)+' ('+p.toFixed(2)+'%) · Bs '+f(c);
						document.getElementById('sbp-calc-net').textContent='$'+n.toFixed(2)+' · Bs '+f(n);
					}
					[proc,bank,chan].forEach(function(e){e.addEventListener('change',sync);});
					[amt,comm].forEach(function(e){e.addEventListener('input',calc);});
					calc();
				})();
				</script>
			</section>

		<?php elseif ( 'config' === $sec ) : ?>
			<!-- CONFIGURACIÓN DE BANCOS Y COMISIONES -->
			<div class="page-head">
				<div>
					<div class="page-kicker">CONFIGURACIÓN DE TESORERÍA</div>
					<h1 class="page-title">Bancos Oficiales y Comisiones Pago Móvil</h1>
				</div>
			</div>
			<section class="sheet">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_treasury_save_config" />
					<input type="hidden" name="sbp_portal_return" value="1" />
					<?php wp_nonce_field( 'sbp_treasury_config_action', 'sbp_treasury_cfg_nonce' ); ?>
					<div class="form-grid">
						<label>Descripción BDV (0102) <input type="text" name="bdv_label" value="<?php echo esc_attr( (string) $cfg['bdv_label'] ); ?>" /></label>
						<label>Teléfono Pago Móvil BDV <input type="text" name="bdv_phone" value="<?php echo esc_attr( (string) $cfg['bdv_phone'] ); ?>" /></label>
						<label>RIF / Cédula BDV <input type="text" name="bdv_rif" value="<?php echo esc_attr( (string) $cfg['bdv_rif'] ); ?>" /></label>
						<label>Comisión BDV Ingreso P2C (%) <input type="number" name="bdv_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						<label>Comisión BDV Egreso (%) <input type="number" name="bdv_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['bdv_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>

						<label>Descripción Bancamiga (0172) <input type="text" name="bm_label" value="<?php echo esc_attr( (string) $cfg['bm_label'] ); ?>" /></label>
						<label>Teléfono Pago Móvil Bancamiga <input type="text" name="bm_phone" value="<?php echo esc_attr( (string) $cfg['bm_phone'] ); ?>" /></label>
						<label>RIF / Cédula Bancamiga <input type="text" name="bm_rif" value="<?php echo esc_attr( (string) $cfg['bm_rif'] ); ?>" /></label>
						<label>Comisión Bancamiga Ingreso P2C (%) <input type="number" name="bm_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['bm_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						<label>Comisión Bancamiga Egreso (%) <input type="number" name="bm_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['bm_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>

						<label>Comisión Pago Móvil Interbancario Ingreso (%) <input type="number" name="pm_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['pm_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						<label>Comisión Pago Móvil Interbancario Egreso (%) <input type="number" name="pm_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['pm_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						<label>Comisión Fija por Operación (Bs.) <input type="number" name="pm_fixed_fee_bs" value="<?php echo esc_attr( (string) $cfg['pm_fixed_fee_bs'] ); ?>" step="0.01" min="0" /></label>
					</div>
					<div style="padding:0 18px 20px;">
						<button type="submit" class="btn btn--primary" style="padding:11px 22px;">💾 Guardar Configuración</button>
					</div>
				</form>
			</section>
		<?php endif; ?>
	</main>
</div>
</body>
</html>
