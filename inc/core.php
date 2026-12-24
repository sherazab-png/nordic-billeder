<?php
/* Kerne: indstillinger, tabeller, kryptering, roller, log, tider og bookingstatus. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Ydelsens navn. Det eneste sted, navnet står i bookingen: side, betaling, mails, kvittering, gavekort og MultiMed henter det herfra. */
function nb_product_name() { return 'Helkrops-DEXA'; }

function nb_settings() {
	$d = array(
		'price_ore'    => 99900,
		'currency'     => 'dkk',
		'product'      => nb_product_name(),
		'hold_min'     => 30,      // Stripe kræver mindst 30 minutter for en Checkout-session.
		'grace_min'    => 10,      // Ekstra ventetid før en udløbet reservation frigives (forsinkede webhooks).
		'lead_hours'   => 2,       // Tidligste booking i forhold til nu.
		'purge_days'   => 30,      // Visitation slettes dette antal dage efter scanningstidspunktet (afventer ejerens beslutning).
		'clinic_email' => 'info@nordicspecialhospital.dk',
		'address'      => "Nordic DEXA Scan\nLaurits Olsens Vej 1, 1. sal\n2650 Hvidovre",
		'phone'        => '77 34 00 36',
		'cancel_text'  => 'Afbestil eller flyt senest 48 timer før din tid på tlf. 77 34 00 36 (hverdage kl. 12-13) eller info@nordicspecialhospital.dk. Ved senere afbestilling eller udeblivelse opkræves et gebyr på 500 kr.',
		'terms_url'    => 'https://nordicdexascan.dk/handelsbetingelser/',
		'privacy_url'  => 'https://nordicspecialhospital.dk/privatlivspolitik/',
		'page_url'     => '',
		'gift_page_url' => '',
	);
	$s = wp_parse_args( (array) get_option( 'nb_settings', array() ), $d );
	$s['price_ore'] = $d['price_ore']; $s['product'] = $d['product']; $s['cancel_text'] = $d['cancel_text']; if ( ! $s['terms_url'] ) { $s['terms_url'] = $d['terms_url']; } if ( ! $s['privacy_url'] ) { $s['privacy_url'] = $d['privacy_url']; } $s['address'] = str_replace( 'Olsens vej', 'Olsens Vej', (string) $s['address'] ); // Pris og navn styres kun her i koden, så en gammel gemt indstilling ikke kan overskrive den.
	return $s;
}

/* Ydelser, der kan bookes online. Pris i øre, varighed i minutter. Farven bruges i ugeplanen. */
function nb_services() {
	return array(
		'dexa'  => array( 'label' => nb_product_name(), 'short' => 'DEXA', 'price_ore' => 99900, 'dur' => 20, 'color' => array( '#d1f0d8', '#4ab866', '#0a4b1e', '#2e8b4a' ), 'clinic' => 'Nordic DEXA Scan', 'visit' => true, 'subj' => 'DEXA-scanning', 'mm' => nb_product_name() ),
		'reuma' => array( 'label' => 'Forundersøgelse (reumatologi eller idrætsmedicin)', 'short' => 'Reumatologi', 'price_ore' => 300000, 'dur' => 40, 'color' => array( '#e6defd', '#7a5af5', '#2d1a7a', '#6247d6' ), 'clinic' => 'Nordic Reumatologi', 'visit' => false, 'subj' => 'forundersøgelse hos Nordic Reumatologi', 'mm' => 'Forundersøgelse reumatologi' ),
		'osteo' => array( 'label' => 'Osteoporoseudredning', 'short' => 'Osteoporose', 'price_ore' => 399900, 'dur' => 40, 'color' => array( '#ffe6c7', '#e08a1e', '#6b3a00', '#c46f0a' ), 'clinic' => 'Nordic Osteoporose', 'visit' => false, 'subj' => 'osteoporoseudredning hos Nordic Osteoporose', 'mm' => 'Osteoporoseudredning' ),
	);
}
function nb_svc( $k = 'dexa' ) { $a = nb_services(); return ( $a[ $k ] ?? $a['dexa'] ) + array( 'key' => isset( $a[ $k ] ) ? $k : 'dexa' ); }
/* Ydelser, der er slået til. I første omgang kun DEXA; Reumatologi og Osteoporose slås til senere (option nb_svc_on). */
function nb_svc_on( $k = null ) { $on = (array) get_option( 'nb_svc_on', array( 'dexa' ) ); if ( ! in_array( 'dexa', $on, true ) ) { $on[] = 'dexa'; } return null === $k ? $on : in_array( $k, $on, true ); }
function nb_bsvc( $b ) { return nb_svc( ( is_object( $b ) && ! empty( $b->svc ) ) ? $b->svc : 'dexa' ); }

function nb_t( $name ) { global $wpdb; return $wpdb->prefix . 'nb_' . $name; }

function nb_activate() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . nb_t( 'slots' ) . " (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		svc VARCHAR(10) NOT NULL DEFAULT 'dexa',
		starts_utc DATETIME NOT NULL,
		dur_min SMALLINT UNSIGNED NOT NULL DEFAULT 20,
		status VARCHAR(10) NOT NULL DEFAULT 'open',
		booking_id BIGINT UNSIGNED NULL,
		held_until DATETIME NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY svc_start (svc,starts_utc),
		KEY st_utc (starts_utc),
		KEY booking_id (booking_id)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . nb_t( 'bookings' ) . " (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		ref CHAR(24) NOT NULL,
		order_no VARCHAR(12) NULL,
		slot_id BIGINT UNSIGNED NOT NULL,
		svc VARCHAR(10) NOT NULL DEFAULT 'dexa',
		starts_utc DATETIME NOT NULL,
		status VARCHAR(20) NOT NULL DEFAULT 'hold',
		name VARCHAR(190) NOT NULL,
		email VARCHAR(190) NOT NULL,
		phone VARCHAR(40) NOT NULL,
		visit MEDIUMTEXT NULL,
		visit_at DATETIME NULL,
		cpr TEXT NULL,
		gift_id BIGINT UNSIGNED NULL,
		receipt_url VARCHAR(500) NULL,
		clinic_mail_at DATETIME NULL,
		reminded_at DATETIME NULL,
		amount INT UNSIGNED NOT NULL,
		currency CHAR(3) NOT NULL,
		session_id VARCHAR(255) NULL,
		pi_id VARCHAR(255) NULL,
		refunded INT UNSIGNED NOT NULL DEFAULT 0,
		mail_state VARCHAR(20) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		paid_at DATETIME NULL,
		decided_at DATETIME NULL,
		decided_by BIGINT UNSIGNED NULL,
		purge_after DATETIME NULL,
		mm_at DATETIME NULL,
		mm_del_at DATETIME NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY ref (ref),
		UNIQUE KEY order_no (order_no),
		KEY status (status),
		KEY slot_id (slot_id),
		KEY pi_id (pi_id(64)),
		KEY session_id (session_id(64))
	) $c;" );
	dbDelta( 'CREATE TABLE ' . nb_t( 'events' ) . " (
		id VARCHAR(255) NOT NULL,
		type VARCHAR(100) NOT NULL,
		received DATETIME NOT NULL,
		PRIMARY KEY  (id(191))
	) $c;" );
	dbDelta( 'CREATE TABLE ' . nb_t( 'log' ) . " (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		at DATETIME NOT NULL,
		booking_id BIGINT UNSIGNED NULL,
		user_id BIGINT UNSIGNED NULL,
		action VARCHAR(40) NOT NULL,
		detail VARCHAR(255) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY booking_id (booking_id)
	) $c;" );
	// Tidligere var starts_utc unik for alle tider. Nu er den kun unik pr. ydelse, så tre spor kan ligge samtidig.
	$ix = $wpdb->get_row( 'SHOW INDEX FROM ' . nb_t( 'slots' ) . " WHERE Key_name='starts_utc'" );
	if ( $ix && 0 === (int) $ix->Non_unique ) { $wpdb->query( 'ALTER TABLE ' . nb_t( 'slots' ) . ' DROP INDEX starts_utc' ); }
	if ( ! $wpdb->get_row( 'SHOW INDEX FROM ' . nb_t( 'slots' ) . " WHERE Key_name='svc_start'" ) ) { $wpdb->query( 'ALTER TABLE ' . nb_t( 'slots' ) . ' ADD UNIQUE KEY svc_start (svc,starts_utc)' ); }
	do_action( 'nb_install_tables', $c );
	nb_order_no_backfill(); // Engangs: ordrenumre til betalte bookinger og gavekort fra før 0.15.0.
	add_role( 'nb_laege', 'Læge (booking)', array( 'read' => true, 'nb_manage' => true, 'nb_view_health' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) { $admin->add_cap( 'nb_manage' ); $admin->add_cap( 'nb_view_health' ); }
	nb_key(); // Opret nøglefil hvis den mangler.
	if ( ! wp_next_scheduled( 'nb_cron_5' ) ) { wp_schedule_event( time() + 60, 'nb_5min', 'nb_cron_5' ); }
	if ( ! wp_next_scheduled( 'nb_cron_daily' ) ) { wp_schedule_event( time() + 300, 'daily', 'nb_cron_daily' ); }
	update_option( 'nb_db_ver', NB_VER );
}

/* Opret bookingsiden på et nyt site (sættes med option nb_make_pages). Siden får noindex, indtil den lanceres.
   Personaleroller (option nb_staff_roles) får adgang til bookinger og helbredsoplysninger. */
add_action( 'init', function () {
	$mk = get_option( 'nb_make_pages' );
	if ( is_array( $mk ) && $mk ) {
		foreach ( $mk as $slug => $x ) {
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9-]+$/', $slug ) || get_page_by_path( $slug ) ) { continue; }
			$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => (string) ( $x['title'] ?? $slug ), 'post_content' => (string) ( $x['content'] ?? '[nordic_booking]' ) ) );
			if ( $pid && ! is_wp_error( $pid ) && ! empty( $x['noindex'] ) ) { update_post_meta( $pid, 'rank_math_robots', array( 'noindex', 'nofollow' ) ); }
			nb_log( null, 'page_created', $slug . ' ' . (int) $pid );
		}
		delete_option( 'nb_make_pages' );
	}
	$roles = get_option( 'nb_staff_roles' );
	if ( is_array( $roles ) && $roles ) {
		foreach ( $roles as $rn ) { $r = get_role( (string) $rn ); if ( $r ) { $r->add_cap( 'nb_manage' ); $r->add_cap( 'nb_view_health' ); } }
		nb_log( null, 'roles', implode( ', ', $roles ) );
		delete_option( 'nb_staff_roles' );
	}
	// Engangsåbning af tider (option nb_open_ranges): liste af [ydelse, dato, fra, til]. 'til' er eksklusiv starttid.
	$or = get_option( 'nb_open_ranges' );
	if ( is_array( $or ) && $or && function_exists( 'nb_open_range' ) ) {
		delete_option( 'nb_open_ranges' ); $res = array();
		foreach ( $or as $x ) {
			if ( ! is_array( $x ) || 4 !== count( $x ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $x[1] ) || ! preg_match( '/^\d{2}:\d{2}$/', (string) $x[2] ) || ! preg_match( '/^\d{2}:\d{2}$/', (string) $x[3] ) ) { continue; }
			$sv = nb_svc( (string) $x[0] ); $n = nb_open_range( $x[1], $x[2], $x[3], (int) $sv['dur'], $sv['key'] );
			$res[] = $x[1] . ' ' . $x[2] . '-' . $x[3] . ': ' . $n;
		}
		nb_log( null, 'slots_opened', implode( '; ', $res ) );
		update_option( 'nb_open_result', $res, false );
	}
}, 21 );

/* Kun på dev: testsider til de nye ydelser. Oprettes på init, når WordPress er klar. */
add_action( 'init', function () {
	if ( false === strpos( home_url(), '//dev.' ) || get_option( 'nb_dev_pages' ) ) { return; }
	foreach ( array( 'book-reumatologi' => array( 'Book forundersøgelse (test)', 'reuma' ), 'book-osteoporose' => array( 'Book osteoporoseudredning (test)', 'osteo' ) ) as $slug => $x ) {
		if ( ! get_page_by_path( $slug ) ) { wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $x[0], 'post_content' => '[nordic_booking svc="' . $x[1] . '"]' ) ); }
	}
	update_option( 'nb_dev_pages', 1 );
}, 20 );

add_filter( 'cron_schedules', function ( $s ) { $s['nb_5min'] = array( 'interval' => 300, 'display' => 'Hvert 5. minut' ); return $s; } );

function nb_now() { return gmdate( 'Y-m-d H:i:s' ); }

function nb_log( $booking_id, $action, $detail = '' ) {
	global $wpdb;
	$wpdb->insert( nb_t( 'log' ), array( 'at' => nb_now(), 'booking_id' => $booking_id ?: null, 'user_id' => get_current_user_id() ?: null, 'action' => substr( $action, 0, 40 ), 'detail' => substr( (string) $detail, 0, 255 ) ) );
}

/* ---------- Kryptering af visitationen (libsodium). Nøglen ligger uden for webroden. ---------- */
function nb_key_path() { return defined( 'NB_KEY_FILE' ) ? NB_KEY_FILE : dirname( untrailingslashit( ABSPATH ) ) . '/nordic-booking.key'; }
function nb_key() {
	static $k = null;
	if ( null !== $k ) { return $k; }
	$p = nb_key_path();
	if ( ! file_exists( $p ) ) {
		$dir = dirname( $p );
		if ( is_writable( $dir ) ) { file_put_contents( $p, base64_encode( random_bytes( SODIUM_CRYPTO_SECRETBOX_KEYBYTES ) ) ); @chmod( $p, 0600 ); }
	}
	$raw = file_exists( $p ) ? base64_decode( trim( (string) file_get_contents( $p ) ), true ) : false;
	$k = ( $raw && strlen( $raw ) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES ) ? $raw : false;
	return $k;
}
function nb_encrypt( array $data ) {
	$k = nb_key(); if ( ! $k ) { return false; }
	$n = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return 'v1:' . base64_encode( $n . sodium_crypto_secretbox( wp_json_encode( $data ), $n, $k ) );
}
function nb_decrypt( $blob ) {
	$k = nb_key(); if ( ! $k || ! is_string( $blob ) || 0 !== strpos( $blob, 'v1:' ) ) { return null; }
	$raw = base64_decode( substr( $blob, 3 ), true ); if ( ! $raw ) { return null; }
	$p = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $k );
	return false === $p ? null : json_decode( $p, true );
}

/* ---------- Tider ---------- */
function nb_tz() { return new DateTimeZone( 'Europe/Copenhagen' ); }
function nb_local( $utc, $fmt = 'Y-m-d H:i' ) { $d = new DateTime( $utc, new DateTimeZone( 'UTC' ) ); $d->setTimezone( nb_tz() ); return $d->format( $fmt ); }
function nb_human( $utc ) {
	$d = new DateTime( $utc, new DateTimeZone( 'UTC' ) ); $d->setTimezone( nb_tz() );
	$days = array( 'søndag', 'mandag', 'tirsdag', 'onsdag', 'torsdag', 'fredag', 'lørdag' );
	$mon = array( '', 'januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december' );
	return $days[ (int) $d->format( 'w' ) ] . ' ' . (int) $d->format( 'j' ) . '. ' . $mon[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' ) . ' kl. ' . $d->format( 'H:i' );
}

/* Ledige tider i et datointerval (lokal dato). */
function nb_free_slots( $from, $to, $svc = 'dexa' ) {
	global $wpdb; $s = nb_settings();
	$a = new DateTime( $from . ' 00:00', nb_tz() ); $a->setTimezone( new DateTimeZone( 'UTC' ) );
	$b = new DateTime( $to . ' 23:59:59', nb_tz() ); $b->setTimezone( new DateTimeZone( 'UTC' ) );
	$min = gmdate( 'Y-m-d H:i:s', time() + (int) $s['lead_hours'] * 3600 );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, starts_utc FROM ' . nb_t( 'slots' ) .  " WHERE svc=%s AND status='open' AND booking_id IS NULL AND starts_utc BETWEEN %s AND %s AND starts_utc > %s ORDER BY starts_utc", nb_svc( $svc )['key'], $a->format( 'Y-m-d H:i:s' ), $b->format( 'Y-m-d H:i:s' ), $min ), ARRAY_A );
	$full = nb_full_marked( $svc );
	$out = array_map( function ( $r ) { return array( 'id' => (int) $r['id'], 'date' => nb_local( $r['starts_utc'], 'Y-m-d' ), 'time' => nb_local( $r['starts_utc'], 'H:i' ) ); }, $rows );
	return array_values( array_filter( $out, function ( $x ) use ( $full ) { return ! in_array( $x['date'], $full, true ); } ) );
}

/* Dage der vises som "Fuldt booket" for patienterne: dage klinikken selv har markeret i ugeplanen (tiderne er booket
   uden for systemet, fx pr. telefon), og dage hvor alle åbnede tider er booket online. Kun fra i dag og frem. */
function nb_full_marked( $svc = 'dexa' ) {
	$m = get_option( 'nb_full_days', array() );
	return array_values( array_filter( (array) ( $m[ nb_svc( $svc )['key'] ] ?? array() ), function ( $d ) { return is_string( $d ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ); } ) );
}
function nb_is_full_marked( $day, $svc = 'dexa' ) { return in_array( $day, nb_full_marked( $svc ), true ); }
function nb_set_full( $day, $on, $svc = 'dexa' ) {
	$m = get_option( 'nb_full_days', array() ); if ( ! is_array( $m ) ) { $m = array(); }
	$k = nb_svc( $svc )['key']; $l = array_diff( (array) ( $m[ $k ] ?? array() ), array( $day ) );
	$today = wp_date( 'Y-m-d', null, nb_tz() );
	$l = array_values( array_filter( $l, function ( $d ) use ( $today ) { return $d >= $today; } ) ); // gamle dage ryddes væk
	if ( $on ) { $l[] = $day; }
	sort( $l ); $m[ $k ] = $l; update_option( 'nb_full_days', $m, false );
}
function nb_full_days( $from, $to, $svc = 'dexa' ) {
	global $wpdb;
	$today = wp_date( 'Y-m-d', null, nb_tz() ); if ( $from < $today ) { $from = $today; }
	$out = array_filter( nb_full_marked( $svc ), function ( $d ) use ( $from, $to ) { return $d >= $from && $d <= $to; } );
	if ( $from <= $to ) {
		$a = new DateTime( $from . ' 00:00', nb_tz() ); $a->setTimezone( new DateTimeZone( 'UTC' ) );
		$b = new DateTime( $to . ' 23:59:59', nb_tz() ); $b->setTimezone( new DateTimeZone( 'UTC' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT starts_utc, booking_id FROM ' . nb_t( 'slots' ) . " WHERE svc=%s AND status='open' AND starts_utc BETWEEN %s AND %s", nb_svc( $svc )['key'], $a->format( 'Y-m-d H:i:s' ), $b->format( 'Y-m-d H:i:s' ) ) );
		$day = array();
		foreach ( (array) $rows as $r ) { $d = nb_local( $r->starts_utc, 'Y-m-d' ); $day[ $d ] = ( $day[ $d ] ?? true ) && ! empty( $r->booking_id ); }
		foreach ( $day as $d => $all ) { if ( $all ) { $out[] = $d; } }
	}
	$out = array_values( array_unique( $out ) ); sort( $out );
	return $out;
}

/* CPR-nr. som ddmmåå-xxxx, eller '' hvis ugyldigt (datoen skal findes). */
function nb_cpr_norm( $v ) {
	$v = preg_replace( '/\s/', '', (string) $v );
	if ( ! preg_match( '/^(\d{2})(\d{2})(\d{2})-?(\d{4})$/', $v, $m ) || ! checkdate( (int) $m[2], (int) $m[1], 2000 ) ) { return ''; }
	return $m[1] . $m[2] . $m[3] . '-' . $m[4];
}
/* Fødselsdato som dd-mm-åååå, eller '' hvis ugyldig (datoen skal findes og ligge i fortiden). Bruges, når patienten ikke har et dansk CPR-nr. */
function nb_dob_norm( $v ) {
	if ( ! preg_match( '/^\s*(\d{2})[-.\/ ]?(\d{2})[-.\/ ]?(\d{4})\s*$/', (string) $v, $m ) || ! checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ) { return ''; }
	if ( (int) $m[3] < 1900 || $m[3] . '-' . $m[2] . '-' . $m[1] >= wp_date( 'Y-m-d', null, nb_tz() ) ) { return ''; }
	return $m[1] . '-' . $m[2] . '-' . $m[3];
}
/* CPR-nr. eller (med kryds i "Jeg har ikke et dansk CPR-nr.") fødselsdato og køn fra formularen (køn fremgår ellers af CPR-nr. og bruges i DEXA-beregningen). Returnerer array til kryptering eller WP_Error. */
function nb_id_parse( array $p ) {
	if ( ! empty( $p['nocpr'] ) ) {
		$dob = nb_dob_norm( $p['dob'] ?? '' );
		if ( ! $dob ) { return new WP_Error( 'nb_val', 'Skriv din fødselsdato som dd-mm-åååå, fx 01-01-1980.' ); }
		$sex = (string) ( $p['koen'] ?? '' );
		return in_array( $sex, array( 'kvinde', 'mand' ), true ) ? array( 'dob' => $dob, 'koen' => $sex ) : new WP_Error( 'nb_val', 'Vælg køn.' );
	}
	$cpr = nb_cpr_norm( $p['cpr'] ?? '' );
	return $cpr ? array( 'cpr' => $cpr ) : new WP_Error( 'nb_val', 'Skriv dit CPR-nr. som ddmmåå-xxxx, fx 010180-1234. Har du ikke et dansk CPR-nr., så sæt kryds og skriv din fødselsdato.' );
}
/* Til klinikken: "CPR-nr.: 010180-1234" eller "Fødselsdato: 01-01-1980, kvinde (intet dansk CPR-nr.)". '' hvis intet er oplyst. */
function nb_id_line( $b ) {
	$c = nb_decrypt( $b->cpr );
	if ( ! empty( $c['cpr'] ) ) { return 'CPR-nr.: ' . $c['cpr']; }
	return ! empty( $c['dob'] ) ? 'Fødselsdato: ' . $c['dob'] . ( empty( $c['koen'] ) ? '' : ', ' . $c['koen'] ) . ' (intet dansk CPR-nr.)' : '';
}
/* Felterne CPR-nr., afkrydsning, fødselsdato og køn. Bruges i trin 4 (DEXA) og trin 2 (øvrige ydelser). */
function nb_id_fields_html( $hint ) {
	return '<div class="fld" id="nbd-c-w"><label for="nbd-c">CPR-nr. (ddmmåå-xxxx)</label><input id="nbd-c" type="text" inputmode="numeric" autocomplete="off" maxlength="11" placeholder="ddmmåå-xxxx" pattern="[0-9]{6}-[0-9]{4}" aria-describedby="nbd-c-h nbd-c-e"><span class="nbd-hint" id="nbd-c-h">Skriv som ddmmåå-xxxx, fx 010180-1234. Bindestregen kommer af sig selv. ' . esc_html( $hint ) . '</span><span class="nbd-hint" id="nbd-c-e" role="alert" style="color:#B42318" hidden>Skriv alle 10 cifre i dit CPR-nr., fx 010180-1234.</span></div>'
		. '<label class="opt" style="margin:0 0 14px"><input type="checkbox" id="nbd-nocpr" aria-controls="nbd-dob-w"> <span>Jeg har ikke et dansk CPR-nr.</span></label>'
		. '<div id="nbd-dob-w" hidden><div class="fld"><label for="nbd-dob">Fødselsdato (dd-mm-åååå)</label><input id="nbd-dob" type="text" inputmode="numeric" autocomplete="bday" maxlength="10" placeholder="dd-mm-åååå" aria-describedby="nbd-dob-h nbd-dob-e"><span class="nbd-hint" id="nbd-dob-h">Skriv som dd-mm-åååå, fx 01-01-1980. Bindestregerne kommer af sig selv. ' . esc_html( $hint ) . '</span><span class="nbd-hint" id="nbd-dob-e" role="alert" style="color:#B42318" hidden>Skriv en gyldig fødselsdato, fx 01-01-1980.</span></div>'
		. '<fieldset><legend>Køn</legend><label class="opt"><input type="radio" name="nbd_koen" value="kvinde"> <span>Kvinde</span></label><label class="opt"><input type="radio" name="nbd_koen" value="mand"> <span>Mand</span></label><span class="nbd-hint">Køn fremgår normalt af CPR-nr. og bruges, når dit resultat beregnes og vurderes.</span></fieldset></div>';
}
/* Hurtigvalg: den første ledige tid på hver af de næste dage med ledige tider (det første element er "Første ledige tid"). */
function nb_quick_slots( $svc = 'dexa', $n = 4 ) {
	if ( ! nb_svc_on( $svc ) ) { return array(); }
	$out = array();
	foreach ( nb_free_slots( wp_date( 'Y-m-d', null, nb_tz() ), wp_date( 'Y-m-d', time() + 120 * DAY_IN_SECONDS, nb_tz() ), $svc ) as $x ) {
		if ( ! isset( $out[ $x['date'] ] ) ) { $out[ $x['date'] ] = $x; if ( count( $out ) >= $n ) { break; } }
	}
	return array_values( $out );
}

/* Første ledige tid de næste 60 dage, som tekst ("søndag 6. december kl. 08.00"), eller '' hvis ingen. */
function nb_next_slot_label( $svc = 'dexa' ) {
	$f = nb_free_slots( wp_date( 'Y-m-d', null, nb_tz() ), wp_date( 'Y-m-d', time() + 60 * DAY_IN_SECONDS, nb_tz() ), $svc );
	if ( ! $f ) { return ''; }
	$d = new DateTime( $f[0]['date'] . ' ' . $f[0]['time'], nb_tz() );
	return wp_date( 'l j. F', $d->getTimestamp(), nb_tz() ) . ' kl. ' . str_replace( ':', '.', $f[0]['time'] );
}

/* Kort bookingnummer (de første 8 tegn) til bookinger uden ordrenummer. Det fulde nummer bruges kun i patientens link. */
function nb_short_ref( $ref ) { return substr( (string) $ref, 0, 8 ); }

/* ---------- Ordrenumre ----------
   B (booking) eller G (gavekort), år og løbenummer, fx B26-0001. Samme nummer står i mails, kvittering, admin,
   MultiMed-teksten og som reference hos MobilePay og SumUp. Den lange tilfældige reference bruges kun i patientens link.
   Tælleren er atomisk (LAST_INSERT_ID), så to samtidige ordrer aldrig får samme nummer, og et nummer bruges aldrig igen.
   Hvert nummer logges, når det gives, så et spring i rækken (fx en betaling, der blev opgivet) altid kan forklares. */
function nb_order_re() { return '/^[BG]\d{2}-\d{4,}$/'; }
function nb_order_no( $type, $utc = null ) {
	global $wpdb;
	$type = 'G' === $type ? 'G' : 'B';
	$yy = $utc ? nb_local( $utc, 'y' ) : wp_date( 'y', null, nb_tz() );
	$key = 'nb_ono_' . $type . $yy;
	$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')", $key ) );
	if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=LAST_INSERT_ID(CAST(option_value AS UNSIGNED)+1) WHERE option_name=%s", $key ) ) ) { return ''; }
	$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
	return $n > 0 ? sprintf( '%s%s-%04d', $type, $yy, $n ) : '';
}
/* Nummeret, der vises: ordrenummeret, ellers det korte bookingnummer (ældre ordrer). */
function nb_no( $o ) { return ( is_object( $o ) && ! empty( $o->order_no ) ) ? (string) $o->order_no : nb_short_ref( is_object( $o ) ? $o->ref : '' ); }
/* Giv en booking et ordrenummer, hvis den mangler et (fx en betaling, der var i gang under opdateringen). */
function nb_ensure_no( $b ) {
	if ( ! $b || ! empty( $b->order_no ) ) { return $b; }
	$no = nb_order_no( 'B', $b->created_at );
	if ( $no && $GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'UPDATE ' . nb_t( 'bookings' ) . ' SET order_no=%s WHERE id=%d AND order_no IS NULL', $no, $b->id ) ) ) { nb_log( $b->id, 'order_no', $no ); }
	return nb_get( 'id', $b->id );
}
/* Reference til MobilePay og SumUp: ordrenummeret, eller (uden ordrenummer) den hidtidige reference. */
function nb_pay_ref( array $p, $fallback ) { $no = (string) ( $p['metadata']['nb_no'] ?? '' ); return preg_match( nb_order_re(), $no ) ? $no : (string) $fallback; }
/* Fra betalingsreference (ordrenummer) tilbage til den interne reference: bookingens, eller 'g_' + gavekortets. */
function nb_payref_to_ref( $x ) {
	$x = (string) $x;
	if ( ! preg_match( nb_order_re(), $x ) ) { return $x; }
	if ( 'G' === $x[0] ) { $g = function_exists( 'nb_gift_get' ) ? nb_gift_get( 'order_no', $x ) : null; return $g ? 'g_' . $g->ref : ''; }
	$b = nb_get( 'order_no', $x ); return $b ? $b->ref : '';
}
/* Engangs: ordrenumre til betalte bookinger og gavekort fra før 0.15.0, i den rækkefølge de blev betalt. */
function nb_order_no_backfill() {
	global $wpdb;
	// Lås: kun den første forespørgsel efter opdateringen nummererer (INSERT IGNORE er atomisk).
	if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", 'nb_ono_backfill', gmdate( 'c' ) ) ) ) { return; }
	foreach ( array( 'B' => nb_t( 'bookings' ), 'G' => nb_t( 'gifts' ) ) as $type => $t ) {
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) ) { continue; }
		$rows = (array) $wpdb->get_results( "SELECT id, paid_at FROM $t WHERE order_no IS NULL AND paid_at IS NOT NULL ORDER BY paid_at, id" );
		$done = array();
		foreach ( $rows as $r ) {
			$no = nb_order_no( $type, $r->paid_at );
			if ( $no && $wpdb->query( $wpdb->prepare( "UPDATE $t SET order_no=%s WHERE id=%d AND order_no IS NULL", $no, $r->id ) ) ) { $done[] = $no; }
		}
		nb_log( null, 'order_no_backfill', $type . ': ' . count( $done ) . ( $done ? ' (' . $done[0] . ' - ' . end( $done ) . ')' : '' ) );
	}
}

/* Atomisk reservation af en tid: kun én forespørgsel kan få rækken. Det forhindrer dobbeltbooking. */
function nb_claim_slot( $slot_id, $booking_id, $held_until ) {
	global $wpdb; $s = nb_settings();
	$sl = $wpdb->get_row( $wpdb->prepare( 'SELECT svc, starts_utc FROM ' . nb_t( 'slots' ) . ' WHERE id=%d', $slot_id ) );
	if ( $sl && nb_is_full_marked( nb_local( $sl->starts_utc, 'Y-m-d' ), $sl->svc ) ) { return false; } // dagen er markeret som fuldt booket
	$min = gmdate( 'Y-m-d H:i:s', time() + (int) $s['lead_hours'] * 3600 );
	return 1 === (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . " SET booking_id=%d, held_until=%s WHERE id=%d AND status='open' AND booking_id IS NULL AND starts_utc > %s", $booking_id, $held_until, $slot_id, $min ) );
}
function nb_release_slot( $booking ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . ' SET booking_id=NULL, held_until=NULL WHERE id=%d AND booking_id=%d', $booking->slot_id, $booking->id ) );
}
function nb_fix_slot( $booking ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . ' SET held_until=NULL WHERE id=%d AND booking_id=%d', $booking->slot_id, $booking->id ) );
}

/* ---------- Bookinger ---------- */
function nb_get( $field, $val ) {
	global $wpdb;
	if ( ! in_array( $field, array( 'id', 'ref', 'session_id', 'pi_id', 'order_no' ), true ) || '' === (string) $val ) { return null; }
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nb_t( 'bookings' ) . " WHERE $field=%s", $val ) );
}
/* Statusskift kun fra tilladte statusser (optimistisk lås mod samtidige webhooks og klik). */
function nb_transition( $b, array $from, $to, array $extra = array() ) {
	global $wpdb;
	$set = array_merge( $extra, array( 'status' => $to, 'updated_at' => nb_now() ) );
	$cols = array(); $vals = array();
	foreach ( $set as $k => $v ) { $cols[] = null === $v ? "`$k`=NULL" : "`$k`=%s"; if ( null !== $v ) { $vals[] = $v; } }
	$in = implode( ',', array_fill( 0, count( $from ), '%s' ) );
	$vals = array_merge( $vals, array( $b->id ), $from );
	$n = $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'bookings' ) . ' SET ' . implode( ',', $cols ) . " WHERE id=%d AND status IN ($in)", $vals ) );
	if ( 1 === (int) $n ) { nb_log( $b->id, 'status', $b->status . ' -> ' . $to ); return nb_get( 'id', $b->id ); }
	return false;
}

function nb_status_label( $st ) {
	$l = array( 'hold' => 'Reserveret (betaling i gang)', 'paid' => 'Booket - til intern gennemgang', 'approved' => 'Gennemgået', 'rejected' => 'Afvist og refunderet', 'cancelled' => 'Afbestilt', 'refunded' => 'Refunderet', 'expired' => 'Udløbet (ikke betalt)', 'completed' => 'Gennemført', 'conflict' => 'Konflikt - refunderet', 'refund_failed' => 'Refusion fejlede' );
	return $l[ $st ] ?? $st;
}

/* Betaling modtaget (fra webhook eller oprydning). Idempotent. */
function nb_mark_paid( $b, $session ) {
	if ( in_array( $b->status, array( 'paid', 'approved', 'completed', 'rejected', 'cancelled', 'refunded', 'conflict' ), true ) ) { return $b; }
	// Det betalte beløb skal svare til bookingen (og valutaen, hvis udbyderen oplyser den). Gælder alle veje hertil.
	if ( isset( $session['amount_total'] ) && (int) $session['amount_total'] !== (int) $b->amount ) { nb_log( $b->id, 'amount_mismatch', 'betalt ' . (int) $session['amount_total'] . ', booking ' . (int) $b->amount ); return $b; }
	if ( ! empty( $session['currency'] ) && strtolower( (string) $session['currency'] ) !== strtolower( (string) $b->currency ) ) { nb_log( $b->id, 'amount_mismatch', 'valuta ' . $session['currency'] ); return $b; }
	$pi = is_array( $session['payment_intent'] ?? null ) ? ( $session['payment_intent']['id'] ?? '' ) : (string) ( $session['payment_intent'] ?? '' );
	$s = nb_settings();
	$purge = gmdate( 'Y-m-d H:i:s', strtotime( $b->starts_utc . ' UTC' ) + (int) $s['purge_days'] * DAY_IN_SECONDS );
	if ( 'expired' === $b->status ) {
		// Betalt efter frigivelse: tag tiden igen hvis den er ledig, ellers refunder.
		global $wpdb;
		$ok = 1 === (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . ' SET booking_id=%d, held_until=NULL WHERE id=%d AND booking_id IS NULL', $b->id, $b->slot_id ) );
		if ( ! $ok ) {
			$nb = nb_transition( $b, array( 'expired' ), 'conflict', array( 'pi_id' => $pi, 'paid_at' => nb_now(), 'purge_after' => $purge ) );
			if ( $nb ) { nb_refund( $nb, null, 'conflict' ); nb_mail_conflict( $nb ); }
			return $nb ?: nb_get( 'id', $b->id );
		}
	}
	$nb = nb_transition( $b, array( 'hold', 'expired' ), 'paid', array( 'pi_id' => $pi, 'paid_at' => nb_now(), 'purge_after' => $purge ) );
	if ( $nb ) {
		nb_fix_slot( $nb );
		$nb = nb_ensure_no( $nb );
		// Kvitteringslink fra Stripe til klinikmailen.
		$pi_obj = $pi ? nb_stripe( 'GET', 'payment_intents/' . rawurlencode( $pi ), array( 'expand' => array( 'latest_charge' ) ) ) : null;
		if ( is_array( $pi_obj ) && ! empty( $pi_obj['latest_charge']['receipt_url'] ) ) { $GLOBALS['wpdb']->update( nb_t( 'bookings' ), array( 'receipt_url' => substr( $pi_obj['latest_charge']['receipt_url'], 0, 500 ) ), array( 'id' => $nb->id ) ); $nb = nb_get( 'id', $nb->id ); }
		// Ydelser uden supplerende spørgsmål (Reumatologi, Osteoporose) får bekræftelsen med det samme.
		if ( nb_bsvc( $nb )['visit'] ) {
			nb_mail_paid( $nb );
			// Svarene kom før betalingen blev registreret: send bekræftelsen nu, hvis svarene ikke kræver opfølgning.
			if ( $nb->visit_at && ! nb_visit_flag( nb_decrypt( $nb->visit ), true ) ) { nb_mail_confirmed( $nb ); }
		} else { nb_mail_confirmed( $nb ); }
		// Klinikken får altid en mail ved hver ny betalt booking. Svarene på de supplerende spørgsmål sendes bagefter i en særskilt mail.
		nb_mail_clinic_new( $nb );
	}
	return $nb ?: nb_get( 'id', $b->id );
}

function nb_expire( $b, $why ) {
	$nb = nb_transition( $b, array( 'hold' ), 'expired' );
	if ( $nb ) { nb_release_slot( $nb ); nb_log( $nb->id, 'expired', $why . ( empty( $nb->order_no ) ? '' : ' ' . $nb->order_no ) ); }
	return $nb;
}

/* Refusion (fuld når $amount er null). Returnerer true/false. */
function nb_refund( $b, $amount, $reason ) {
	if ( ! $b->pi_id ) { nb_log( $b->id, 'refund_error', 'mangler betalings-id' ); return false; }
	$left = (int) $b->amount - (int) $b->refunded;
	$amt = null === $amount ? $left : min( (int) $amount, $left );
	if ( $amt <= 0 ) { return true; }
	$n = (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='refund'", $b->id ) );
	// full = hele det betalte beløb refunderes på én gang (SumUp: uden beløb i kaldet, som SumUp anbefaler).
	$r = nb_stripe( 'POST', 'refunds', array( 'payment_intent' => $b->pi_id, 'amount' => $amt, 'full' => ( 0 === (int) $b->refunded && $amt === (int) $b->amount ), 'metadata' => array( 'nb_ref' => $b->ref ) ), 'nb-rf-' . $b->ref . '-' . $n . '-' . $amt );
	if ( is_wp_error( $r ) ) { nb_log( $b->id, 'refund_error', $r->get_error_message() ); return false; }
	// Kumulativt beløb (samme tal som Stripes amount_refunded), så en webhook, der når frem først, ikke giver dobbelttælling.
	$GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'UPDATE ' . nb_t( 'bookings' ) . ' SET refunded=LEAST(amount, GREATEST(refunded, %d)), updated_at=%s WHERE id=%d', (int) $b->refunded + $amt, nb_now(), $b->id ) );
	nb_log( $b->id, 'refund', $amt . ' (' . $reason . ') ' . ( $r['id'] ?? '' ) );
	// SumUp sender ingen refusions-webhook: marker gavekortet her, når hele beløbet er refunderet.
	if ( 'stripe' !== nb_provider() && ! nb_mock() && $b->gift_id && (int) $b->refunded + $amt >= (int) $b->amount ) { nb_gift_mark_refunded( $b->gift_id, 'booking' ); }
	return true;
}

/* ---------- Cron ---------- */
add_action( 'nb_cron_5', 'nb_cleanup_holds' );
add_action( 'nb_cron_5', 'nb_remind' );
/* Påmindelse: betalt, men de supplerende spørgsmål er ikke besvaret efter 4 timer (eller tidligere, hvis scanningen er inden for 24 timer). Sendes én gang. */
function nb_remind() {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nb_t( 'bookings' ) . " WHERE status='paid' AND visit_at IS NULL AND reminded_at IS NULL AND starts_utc > %s AND ( paid_at < %s OR ( starts_utc < %s AND paid_at < %s ) ) LIMIT 20", nb_now(), gmdate( 'Y-m-d H:i:s', time() - 4 * HOUR_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ) );
	foreach ( $rows as $b ) {
		if ( ! nb_bsvc( $b )['visit'] ) { continue; }
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'bookings' ) . ' SET reminded_at=%s WHERE id=%d AND reminded_at IS NULL', nb_now(), $b->id ) ) ) { continue; }
		nb_mail_reminder( $b );
		// Klinikken får bookingen nu, så tiden kan sættes i kalenderen, selv om svarene mangler.
		if ( ! $b->clinic_mail_at ) { nb_mail_clinic_new( nb_get( 'id', $b->id ) ); }
	}
}
function nb_cleanup_holds() {
	global $wpdb; $s = nb_settings();
	$cut = gmdate( 'Y-m-d H:i:s', time() - (int) $s['grace_min'] * 60 );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT b.* FROM ' . nb_t( 'bookings' ) . ' b JOIN ' . nb_t( 'slots' ) . " s ON s.id=b.slot_id AND s.booking_id=b.id WHERE b.status='hold' AND s.held_until < %s LIMIT 50", $cut ) );
	foreach ( $rows as $b ) {
		// Spørg Stripe, før tiden frigives: en betaling kan være gennemført, selv om webhooken ikke er kommet.
		if ( $b->session_id ) {
			$cs = nb_stripe( 'GET', 'checkout/sessions/' . rawurlencode( $b->session_id ) );
			if ( is_wp_error( $cs ) ) { nb_log( $b->id, 'cleanup_error', $cs->get_error_message() ); continue; }
			if ( 'complete' === ( $cs['status'] ?? '' ) && 'paid' === ( $cs['payment_status'] ?? '' ) ) { nb_mark_paid( $b, $cs ); continue; }
			if ( 'open' === ( $cs['status'] ?? '' ) ) { nb_stripe( 'POST', 'checkout/sessions/' . rawurlencode( $b->session_id ) . '/expire', array(), 'nb-exp-' . $b->ref ); }
		}
		nb_expire( $b, 'reservation udløbet' );
	}
}
add_action( 'nb_cron_daily', 'nb_purge' );
function nb_purge() {
	global $wpdb;
	$n = $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'bookings' ) . ' SET visit=NULL, cpr=NULL WHERE ( visit IS NOT NULL OR cpr IS NOT NULL ) AND purge_after IS NOT NULL AND purge_after < %s', nb_now() ) );
	if ( $n ) { nb_log( null, 'purge_visit', (string) $n ); }
	// Ikke-betalte reservationer slettes helt efter 7 dage (dataminimering).
	$old = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
	$m = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . nb_t( 'bookings' ) . " WHERE status='expired' AND updated_at < %s", $old ) );
	if ( $m ) { nb_log( null, 'purge_expired', (string) $m ); }
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . nb_t( 'events' ) . ' WHERE received < %s', gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS ) ) );
}
