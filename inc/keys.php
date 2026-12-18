<?php
/* Betalingsnøgler indtastet af ejeren i WordPress (Booking > Betalingsnøgler).
   - Kun TESTnøgler: SumUp-sandbox og MobilePay-testmiljø. Rigtige nøgler lægges i wp-config.php sammen med NORDIC_BOOKING_LIVE, først når testen er godkendt.
   - Gemmes krypteret (samme nøglefil som CPR) og vises aldrig igen, kun de sidste 4 tegn.
   - Konstanter i wp-config.php går altid forud for det, der er gemt her. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function nb_keys() {
	static $k = null; if ( null !== $k ) { return $k; }
	$blob = get_option( 'nb_keys' ); $k = $blob ? (array) nb_decrypt( $blob ) : array();
	return $k;
}
function nb_keys_get( $n ) { $k = nb_keys(); return isset( $k[ $n ] ) ? (string) $k[ $n ] : ''; }
function nb_keys_mask( $v ) { return '' === $v ? 'ikke indsat' : '•••• ' . substr( $v, -4 ); }

add_action( 'admin_menu', function () {
	add_submenu_page( 'nb-bookings', 'Betalingsnøgler', 'Betalingsnøgler', 'manage_options', 'nb-keys', 'nb_admin_keys' );
}, 20 );

function nb_admin_keys() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Ingen adgang.' ); }
	$msg = ''; $err = '';
	if ( isset( $_POST['nb_keys_save'] ) && check_admin_referer( 'nb_keys' ) ) {
		$k = nb_keys();
		foreach ( array( 'su_key', 'su_mc', 'mp_client_id', 'mp_client_secret', 'mp_sub', 'mp_msn' ) as $f ) {
			$v = trim( wp_unslash( (string) ( $_POST[ $f ] ?? '' ) ) );
			if ( '' !== $v ) { $k[ $f ] = $v; }
			if ( ! empty( $_POST[ 'del_' . $f ] ) ) { unset( $k[ $f ] ); }
		}
		$p = (string) ( $_POST['provider'] ?? '' ); $k['provider'] = in_array( $p, array( 'sumup', 'mobilepay', 'mobilepay+sumup' ), true ) ? $p : 'sumup';
		$enc = nb_encrypt( $k );
		if ( false === $enc ) { $err = 'Kunne ikke kryptere (nøglefil mangler). Intet er gemt.'; }
		else { update_option( 'nb_keys', $enc, false ); nb_log( null, 'keys', 'betalingsnøgler opdateret af ' . wp_get_current_user()->user_login ); $msg = 'Gemt.'; }
		delete_transient( 'nb_mp_token' );
		wp_safe_redirect( admin_url( 'admin.php?page=nb-keys&saved=' . ( $err ? 0 : 1 ) ) ); exit;
	}
	if ( isset( $_GET['saved'] ) ) { $msg = '1' === $_GET['saved'] ? 'Gemt.' : 'Kunne ikke gemme.'; }
	$test = '';
	if ( isset( $_POST['nb_keys_test'] ) && check_admin_referer( 'nb_keys' ) ) {
		$r = wp_remote_get( 'https://api.sumup.com/v0.1/me', array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . nb_su_key() ) ) );
		if ( is_wp_error( $r ) ) { $test = 'Forbindelsen fejlede: ' . $r->get_error_message(); }
		else {
			$c = wp_remote_retrieve_response_code( $r ); $j = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( 200 !== $c ) { $test = 'SumUp svarede ' . $c . '. Tjek API-nøglen.'; }
			else {
				$mp = $j['merchant_profile'] ?? array(); $mc = (string) ( $mp['merchant_code'] ?? '' ); $nm = (string) ( $mp['business_name'] ?? ( $mp['company_name'] ?? '' ) );
				$test = 'Forbindelse OK. Konto: ' . ( $nm ? $nm : '(uden navn)' ) . ', merchant code ' . $mc . ( $mc && nb_su_mc() && $mc !== nb_su_mc() ? '. OBS: passer ikke med den indsatte merchant code ' . nb_su_mc() . '.' : '.' ) . ( nb_su_sandbox() ? ' Tjek at det er sandbox-kontoen (SumUp viser den med en tydelig advarsel i dashboardet).' : ' Det er den rigtige konto (nøglen er sat i wp-config.php).' );
				// Hvilke onlinebetalingsmetoder har kontoen? (Kort skal være med, ellers skal SumUp aktivere onlinebetalinger.)
				$pmc = $mc ? $mc : nb_su_mc();
				$pr = wp_remote_get( 'https://api.sumup.com/v0.1/merchants/' . rawurlencode( $pmc ) . '/payment-methods?amount=999&currency=DKK', array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . nb_su_key() ) ) );
				if ( ! is_wp_error( $pr ) && 200 === wp_remote_retrieve_response_code( $pr ) ) {
					$pj = json_decode( wp_remote_retrieve_body( $pr ), true ); $ids = array();
					foreach ( (array) ( $pj['available_payment_methods'] ?? $pj ) as $m ) { if ( is_array( $m ) && ! empty( $m['id'] ) ) { $ids[] = (string) $m['id']; } }
					$test .= ' Onlinebetalingsmetoder: ' . ( $ids ? implode( ', ', $ids ) : 'ingen' ) . ( in_array( 'card', $ids, true ) ? '. Kortbetaling online er klar.' : '. OBS: kort mangler - kontakt SumUp og bed dem aktivere onlinebetalinger (kort) på kontoen.' );
				} else { $test .= ' Kunne ikke hente onlinebetalingsmetoder (SumUp svarede ' . ( is_wp_error( $pr ) ? $pr->get_error_message() : wp_remote_retrieve_response_code( $pr ) ) . ').'; }
			}
		}
	}
	$from = function ( $n, $c ) { return defined( $c ) ? 'sat i wp-config.php' : nb_keys_mask( nb_keys_get( $n ) ); };
	echo '<div class="wrap"><h1>Betalingsnøgler (kun test)</h1>';
	if ( $msg ) { echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>'; }
	if ( $test ) { echo '<div class="notice notice-info"><p>' . esc_html( $test ) . '</p></div>'; }
	echo '<p style="max-width:780px">Indsæt kun <b>testnøgler</b>: SumUp sandbox-konto og MobilePay testmiljø. Der kan ikke tages rigtige penge med nøgler fra denne side. Nøglerne gemmes krypteret og vises aldrig igen - kun de sidste 4 tegn. Del dem aldrig i mails eller chat. Et tomt felt bevarer den nøgle, der allerede er gemt.</p>';
	echo '<form method="post">'; wp_nonce_field( 'nb_keys' );
	$row = function ( $label, $name, $const, $help = '' ) use ( $from ) { echo '<tr><th><label for="' . $name . '">' . esc_html( $label ) . '</label></th><td><input type="password" autocomplete="off" id="' . $name . '" name="' . $name . '" class="regular-text" placeholder="' . esc_attr( $from( $name, $const ) ) . '"' . ( defined( $const ) ? ' disabled' : '' ) . '> <label><input type="checkbox" name="del_' . $name . '" value="1"> slet</label>' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>'; };
	echo '<h2>Betalingsmåder på bookingsiden</h2><p><select name="provider">';
	foreach ( array( 'sumup' => 'Kun betalingskort (SumUp)', 'mobilepay+sumup' => 'MobilePay og betalingskort', 'mobilepay' => 'Kun MobilePay' ) as $v => $l ) { echo '<option value="' . $v . '"' . selected( nb_provider(), $v, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select></p>';
	echo '<h2>SumUp' . ( defined( 'NORDIC_SUMUP_API_KEY' ) && ! nb_su_sandbox() ? ' (rigtig konto - sat i wp-config.php)' : ' (sandbox)' ) . '</h2><table class="form-table">';
	$row( 'API-nøgle', 'su_key', 'NORDIC_SUMUP_API_KEY', 'Begynder med sup_sk_. Lav den, mens sandbox-kontoen er valgt i SumUp-dashboardet.' );
	$row( 'Merchant code', 'su_mc', 'NORDIC_SUMUP_MERCHANT', 'Sandbox-kontoens merchant code (står under Indstillinger i dashboardet).' );
	echo '</table>';
	echo '<h2>MobilePay (testmiljø)</h2><table class="form-table">';
	$row( 'client_id', 'mp_client_id', 'NORDIC_MP_CLIENT_ID' ); $row( 'client_secret', 'mp_client_secret', 'NORDIC_MP_CLIENT_SECRET' ); $row( 'Ocp-Apim-Subscription-Key', 'mp_sub', 'NORDIC_MP_SUBSCRIPTION_KEY' ); $row( 'MSN (salgssted)', 'mp_msn', 'NORDIC_MP_MSN' );
	echo '</table><p><button class="button button-primary" name="nb_keys_save" value="1">Gem</button> ';
	if ( '' !== nb_su_key() ) { echo '<button class="button" name="nb_keys_test" value="1">Test SumUp-forbindelsen</button>'; }
	echo '</p></form>';
	echo '<h2>Status</h2><ul><li>Betaling klar: <b>' . ( nb_payments_ready() ? 'ja' : 'nej' ) . '</b></li><li>Testtilstand uden nøgler (simuleret betaling): <b>' . ( nb_mock() ? 'ja' : 'nej' ) . '</b></li><li>SumUp: ' . ( nb_su_ready() ? ( nb_su_sandbox() ? 'klar (sandbox)' : '<b>klar (rigtig konto - LIVE)</b>' ) : 'ikke klar' ) . '</li><li>MobilePay: ' . ( nb_mp_ready() ? ( nb_mp_test() ? 'klar (testmiljø)' : '<b>klar (rigtig aftale - LIVE)</b>' ) : 'ikke klar' ) . '</li></ul></div>';
}
