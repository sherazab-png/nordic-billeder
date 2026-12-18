<?php
/* Tider som månedskalender (åbn enkeltdage og tidsrum, kopiér uge) og overførsel til MultiMed.
   Bookingen er stedet, hvor åbningstider styres. MultiMed holdes ajour manuelt ud fra listen "MultiMed":
   nye bookinger skal oprettes i MultiMed, afbestilte/afviste skal fjernes. Sekretærrollen kan alt dette
   og se CPR og helbredssvar, men kan ikke godkende eller afvise. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'nb_install_tables', function () {
	// Sekretæren kan se alt (også CPR og helbredssvar), men kun lægen/administrator kan godkende eller afvise (nb_decide).
	add_role( 'nb_sekretaer', 'Sekretær (booking)', array( 'read' => true, 'nb_manage' => true, 'nb_view_health' => true ) );
	if ( $r = get_role( 'nb_sekretaer' ) ) { $r->add_cap( 'nb_view_health' ); }
	foreach ( array( 'nb_laege', 'administrator' ) as $rn ) { if ( $r = get_role( $rn ) ) { $r->add_cap( 'nb_decide' ); } }
} );

/* Status, der betyder, at tiden er i brug og skal stå i MultiMed. */
function nb_mm_active() { return array( 'paid', 'approved', 'completed' ); }
function nb_mm_state( $b ) {
	$on = in_array( $b->status, nb_mm_active(), true );
	if ( $on ) { return $b->mm_at ? 'ok' : 'add'; }
	if ( $b->mm_at && ! $b->mm_del_at ) { return 'del'; }
	return $b->mm_at ? 'removed' : 'none';
}
function nb_mm_label( $s ) { return array( 'ok' => 'Overført', 'add' => 'Skal oprettes', 'del' => 'Skal fjernes', 'removed' => 'Fjernet', 'none' => '-' )[ $s ] ?? $s; }
function nb_mm_counts() {
	global $wpdb; $t = nb_t( 'bookings' ); $a = "'" . implode( "','", nb_mm_active() ) . "'";
	return array(
		'add' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status IN ($a) AND mm_at IS NULL" ),
		'del' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status NOT IN ($a) AND mm_at IS NOT NULL AND mm_del_at IS NULL" ),
	);
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { return; }
	$c = nb_mm_counts(); if ( ! $c['add'] && ! $c['del'] ) { return; }
	echo '<div class="notice notice-info"><p><a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&st=mm' ) ) . '">MultiMed: ' . (int) $c['add'] . ' bookinger skal oprettes' . ( $c['del'] ? ' og ' . (int) $c['del'] . ' skal fjernes' : '' ) . '.</a></p></div>';
} );

/* Markér overført/fjernet i MultiMed. */
add_action( 'admin_post_nb_mm', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { wp_die( 'Ingen adgang' ); }
	global $wpdb; $id = (int) ( $_POST['b'] ?? 0 ); check_admin_referer( 'nb_mm_' . $id );
	$b = nb_get( 'id', $id ); if ( ! $b ) { wp_die( 'Ukendt booking' ); }
	$what = sanitize_key( $_POST['mm'] ?? '' ); $msg = '';
	if ( 'add' === $what ) { $wpdb->update( nb_t( 'bookings' ), array( 'mm_at' => nb_now(), 'mm_del_at' => null ), array( 'id' => $id ) ); nb_log( $id, 'multimed', 'oprettet i MultiMed' ); $msg = 'Markeret som oprettet i MultiMed.'; }
	if ( 'del' === $what ) { $wpdb->update( nb_t( 'bookings' ), array( 'mm_del_at' => nb_now() ), array( 'id' => $id ) ); nb_log( $id, 'multimed', 'fjernet i MultiMed' ); $msg = 'Markeret som fjernet i MultiMed.'; }
	if ( 'undo' === $what ) { $wpdb->update( nb_t( 'bookings' ), array( 'mm_at' => null, 'mm_del_at' => null ), array( 'id' => $id ) ); nb_log( $id, 'multimed', 'markering fortrudt' ); $msg = 'Markering fortrudt.'; }
	$back = ! empty( $_POST['back'] ) ? admin_url( 'admin.php?page=nb-bookings&st=mm' ) : add_query_arg( array( 'page' => 'nb-bookings', 'b' => $id ), admin_url( 'admin.php' ) );
	wp_safe_redirect( add_query_arg( 'msg', rawurlencode( $msg ), $back ) ); exit;
} );
function nb_mm_btn( $b, $what, $label, $primary = false, $back = false ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 4px 0">';
	wp_nonce_field( 'nb_mm_' . $b->id );
	echo '<input type="hidden" name="action" value="nb_mm"><input type="hidden" name="b" value="' . (int) $b->id . '"><input type="hidden" name="mm" value="' . esc_attr( $what ) . '">' . ( $back ? '<input type="hidden" name="back" value="1">' : '' ) . '<button class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form>';
}
/* Boks på bookingens side: tekst til MultiMed og knapper. */
function nb_mm_box( $b ) {
	$s = nb_mm_state( $b );
	echo '<h2>MultiMed</h2><p>Status: <b>' . esc_html( nb_mm_label( $s ) ) . '</b>' . ( $b->mm_at ? ' (oprettet ' . esc_html( nb_local( $b->mm_at, 'd.m.Y H:i' ) ) . ( $b->mm_del_at ? ', fjernet ' . esc_html( nb_local( $b->mm_del_at, 'd.m.Y H:i' ) ) : '' ) . ')' : '' ) . '</p>';
	if ( 'add' === $s || 'ok' === $s ) {
		$cpr = ''; if ( current_user_can( 'nb_view_health' ) ) { $c = nb_decrypt( $b->cpr ); $cpr = isset( $c['cpr'] ) ? ', CPR-nr. ' . $c['cpr'] : ''; }
		$txt = nb_local( $b->starts_utc, 'd.m.Y H:i' ) . ' - ' . nb_bsvc( $b )['mm'] . ' (online booking ' . nb_no( $b ) . ")\n" . $b->name . $cpr . ', tlf. ' . $b->phone . ', ' . $b->email;
		echo '<textarea readonly rows="2" class="large-text code" onclick="this.select()" style="max-width:780px">' . esc_textarea( $txt ) . '</textarea>';
		if ( ! current_user_can( 'nb_view_health' ) ) { echo '<p class="description">CPR-nummeret kan kun ses af lægen.</p>'; }
	}
	if ( 'add' === $s ) { nb_mm_btn( $b, 'add', 'Markér som oprettet i MultiMed', true ); }
	if ( 'del' === $s ) { echo '<p style="color:#b32d2e">Bookingen er ' . esc_html( strtolower( nb_status_label( $b->status ) ) ) . '. Fjern aftalen i MultiMed.</p>'; nb_mm_btn( $b, 'del', 'Markér som fjernet i MultiMed', true ); }
	if ( 'ok' === $s || 'removed' === $s ) { nb_mm_btn( $b, 'undo', 'Fortryd markering' ); }
}
/* Listen "MultiMed": det, der skal gøres i MultiMed. */
function nb_mm_list() {
	global $wpdb; $t = nb_t( 'bookings' ); $a = "'" . implode( "','", nb_mm_active() ) . "'";
	foreach ( array( 'add' => array( 'Skal oprettes i MultiMed', "status IN ($a) AND mm_at IS NULL", 'starts_utc ASC' ), 'del' => array( 'Skal fjernes i MultiMed', "status NOT IN ($a) AND mm_at IS NOT NULL AND mm_del_at IS NULL", 'starts_utc ASC' ) ) as $k => $q ) {
		$rows = $wpdb->get_results( "SELECT * FROM $t WHERE {$q[1]} ORDER BY {$q[2]} LIMIT 200" );
		echo '<h2>' . esc_html( $q[0] ) . ' (' . count( $rows ) . ')</h2><table class="widefat striped" style="max-width:1100px"><thead><tr><th>Tid</th><th>Navn</th><th>Telefon</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( nb_local( $r->starts_utc, 'D d.m.Y H:i' ) ) . '</td><td>' . esc_html( $r->name ) . '</td><td>' . esc_html( $r->phone ) . '</td><td>' . esc_html( nb_status_label( $r->status ) ) . '</td><td>';
			nb_mm_btn( $r, $k, 'add' === $k ? 'Oprettet i MultiMed' : 'Fjernet i MultiMed', true, true );
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&b=' . (int) $r->id ) ) . '">Åbn</a></td></tr>';
		}
		if ( ! $rows ) { echo '<tr><td colspan="5">Intet at gøre.</td></tr>'; }
		echo '</tbody></table>';
	}
}

/* ---------- Tider som månedskalender ---------- */
function nb_day_bounds( $day ) { $a = new DateTime( $day . ' 00:00', nb_tz() ); $a->setTimezone( new DateTimeZone( 'UTC' ) ); $e = clone $a; $e->modify( '+1 day' ); return array( $a->format( 'Y-m-d H:i:s' ), $e->format( 'Y-m-d H:i:s' ) ); }
function nb_open_range( $day, $t1, $t2, $step, $svc = 'dexa' ) {
	global $wpdb; $n = 0; $svc = nb_svc( $svc )['key'];
	$a = new DateTime( $day . ' ' . $t1, nb_tz() ); $e = new DateTime( $day . ' ' . $t2, nb_tz() );
	for ( ; $a < $e; $a->modify( '+' . $step . ' minutes' ) ) {
		$u = clone $a; $u->setTimezone( new DateTimeZone( 'UTC' ) );
		// Spring over, hvis tiden overlapper en anden aktiv tid i samme ydelse, så der ikke kan dobbeltbookes.
		$st = $u->format( 'Y-m-d H:i:s' );
		$clash = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . nb_t( 'slots' ) . " WHERE svc=%s AND starts_utc <> %s AND starts_utc < DATE_ADD(%s, INTERVAL %d MINUTE) AND DATE_ADD(starts_utc, INTERVAL dur_min MINUTE) > %s AND (status='open' OR booking_id IS NOT NULL)", $svc, $st, $st, $step, $st ) );
		if ( $clash ) { continue; }
		$ins = (int) $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . nb_t( 'slots' ) . " (svc, starts_utc, dur_min, status) VALUES (%s, %s, %d, 'open')", $svc, $st, $step ) );
		if ( ! $ins ) { $ins = (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . " SET status='open', dur_min=%d WHERE svc=%s AND starts_utc=%s AND status='closed' AND booking_id IS NULL", $step, $svc, $st ) ); }
		$n += $ins;
	}
	return $n;
}

/* Kalenderens døgn: enkelttider kan åbnes fra 08:00 til og med 18:40 (slut 19:00). Interval vælges på siden (10, 15, 20 eller 30 min). */
define( 'NB_DAY_FIRST', '08:00' ); define( 'NB_DAY_LAST', '18:40' );
function nb_iv() { $v = (int) ( $_REQUEST['iv'] ?? get_user_meta( get_current_user_id(), 'nb_iv', true ) ); return in_array( $v, array( 10, 15, 20, 30 ), true ) ? $v : 20; }

function nb_admin_slots() {
	if ( ( $_GET['view'] ?? '' ) !== 'month' && empty( $_REQUEST['day'] ) && empty( $_GET['m'] ) ) { nb_admin_week(); return; }
	global $wpdb; $msg = ''; $T = nb_t( 'slots' );
	$day = isset( $_REQUEST['day'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_REQUEST['day'] ) ? $_REQUEST['day'] : '';
	$m = isset( $_GET['m'] ) && preg_match( '/^\d{4}-\d{2}$/', $_GET['m'] ) ? $_GET['m'] : ( $day ? substr( $day, 0, 7 ) : wp_date( 'Y-m', null, nb_tz() ) );
	$valid_t = function ( $x ) { return preg_match( '/^\d{2}:\d{2}$/', (string) $x ); };
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && check_admin_referer( 'nb_slots' ) ) {
		$step = max( 10, min( 120, (int) ( $_POST['step'] ?? nb_iv() ) ) );
		if ( isset( $_POST['open'] ) && $day && $valid_t( $_POST['t1'] ) && $valid_t( $_POST['t2'] ) ) {
			$n = nb_open_range( $day, $_POST['t1'], $_POST['t2'], $step ); nb_log( null, 'slots_add', $n . ' tider ' . $day . ' ' . $_POST['t1'] . '-' . $_POST['t2'] ); $msg = $n . ' tider åbnet.';
		}
		if ( isset( $_POST['single'] ) && $day && $valid_t( $_POST['single'] ) ) {
			$iv = nb_iv(); $e = ( new DateTime( $day . ' ' . $_POST['single'], nb_tz() ) )->modify( '+' . $iv . ' minutes' )->format( 'H:i' );
			$n = nb_open_range( $day, $_POST['single'], $e, $iv ); nb_log( null, 'slots_add', $n . ' tid ' . $day . ' ' . $_POST['single'] );
			$msg = $n ? 'Tiden kl. ' . $_POST['single'] . ' er åbnet.' : 'Tiden kl. ' . $_POST['single'] . ' kunne ikke åbnes, fordi den overlapper en anden tid.';
		}
		if ( isset( $_POST['toggle'] ) ) { $wpdb->query( $wpdb->prepare( "UPDATE $T SET status=IF(status='open','closed','open') WHERE svc='dexa' AND id=%d AND booking_id IS NULL", (int) $_POST['toggle'] ) ); $msg = 'Tid ændret.'; }
		if ( isset( $_POST['closeday'] ) && $day ) { list( $a, $e ) = nb_day_bounds( $day ); $n = $wpdb->query( $wpdb->prepare( "UPDATE $T SET status='closed' WHERE svc='dexa' AND booking_id IS NULL AND status='open' AND starts_utc >= %s AND starts_utc < %s", $a, $e ) ); nb_log( null, 'slots_close', $day . ': ' . (int) $n ); $msg = (int) $n . ' ledige tider lukket.'; }
		if ( isset( $_POST['delday'] ) && $day ) { list( $a, $e ) = nb_day_bounds( $day ); $n = $wpdb->query( $wpdb->prepare( "DELETE FROM $T WHERE svc='dexa' AND booking_id IS NULL AND starts_utc >= %s AND starts_utc < %s AND id NOT IN (SELECT slot_id FROM " . nb_t( 'bookings' ) . ')', $a, $e ) ); nb_log( null, 'slots_del', $day . ': ' . (int) $n ); $msg = (int) $n . ' ledige tider slettet.'; }
		if ( isset( $_POST['copyweek'] ) && $day ) {
			// Kopiér åbne og bookede tider fra ugen med den valgte dag til de næste N uger (samme ugedag og klokkeslæt).
			$w = max( 1, min( 12, (int) $_POST['weeks'] ) ); $mon = new DateTime( $day, nb_tz() ); $mon->modify( 'monday this week' );
			$sun = clone $mon; $sun->modify( '+7 days' ); $n = 0;
			list( $a ) = nb_day_bounds( $mon->format( 'Y-m-d' ) ); list( $e ) = nb_day_bounds( $sun->format( 'Y-m-d' ) );
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT starts_utc, dur_min FROM $T WHERE svc='dexa' AND starts_utc >= %s AND starts_utc < %s AND (status='open' OR booking_id IS NOT NULL)", $a, $e ) ) as $r ) {
				for ( $i = 1; $i <= $w; $i++ ) {
					$l = new DateTime( $r->starts_utc, new DateTimeZone( 'UTC' ) ); $l->setTimezone( nb_tz() ); $l->modify( '+' . ( 7 * $i ) . ' days' ); $l->setTimezone( new DateTimeZone( 'UTC' ) );
					$n += (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $T (svc, starts_utc, dur_min, status) VALUES ('dexa', %s, %d, 'open')", $l->format( 'Y-m-d H:i:s' ), (int) $r->dur_min ) );
				}
			}
			nb_log( null, 'slots_copy', 'uge ' . $mon->format( 'd.m.Y' ) . ' x' . $w . ': ' . $n ); $msg = $n . ' tider kopieret til de næste ' . $w . ' uger.';
		}
	}
	if ( isset( $_REQUEST['iv'] ) ) { update_user_meta( get_current_user_id(), 'nb_iv', nb_iv() ); }
	$base = admin_url( 'admin.php?page=nb-slots' );
	echo '<div class="wrap"><h1>Tider</h1>' . ( $msg ? '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>' : '' );
	echo '<p class="description">Klik på en dag for at åbne tider. Kun åbne tider kan bookes online. Husk også MultiMed.</p>';
	echo '<style>.nbc{border-collapse:collapse;max-width:980px;width:100%}.nbc th{padding:6px;text-align:left}.nbc td{border:1px solid #dcdcde;vertical-align:top;height:72px;width:14.2%;padding:0}.nbc a{display:block;height:100%;padding:6px;text-decoration:none;color:#1d2327}.nbc a:hover{background:#f0f6fc}.nbc .o{background:#edfaef}.nbc .b{font-size:12px;color:#50575e}.nbc .sel{outline:2px solid #2271b1;outline-offset:-2px}.nbc .past{opacity:.45}.nbc .x{background:#f6f7f7}</style>';
	// Månedsoversigt.
	$first = new DateTime( $m . '-01', nb_tz() ); $prev = ( clone $first )->modify( '-1 month' )->format( 'Y-m' ); $next = ( clone $first )->modify( '+1 month' )->format( 'Y-m' );
	$mn = array( '', 'januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december' );
	echo '<h2><a class="button" href="' . esc_url( $base . '&m=' . $prev ) . '">&lsaquo;</a> ' . esc_html( ucfirst( $mn[ (int) $first->format( 'n' ) ] ) . ' ' . $first->format( 'Y' ) ) . ' <a class="button" href="' . esc_url( $base . '&m=' . $next ) . '">&rsaquo;</a></h2>';
	list( $ma ) = nb_day_bounds( $first->format( 'Y-m-d' ) ); list( $me ) = nb_day_bounds( ( clone $first )->modify( '+1 month' )->format( 'Y-m-d' ) );
	$cnt = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT starts_utc, status, booking_id FROM $T WHERE svc='dexa' AND starts_utc >= %s AND starts_utc < %s", $ma, $me ) ) as $r ) {
		$d = nb_local( $r->starts_utc, 'Y-m-d' ); $cnt[ $d ] = $cnt[ $d ] ?? array( 0, 0, 0 );
		if ( $r->booking_id ) { $cnt[ $d ][1]++; } elseif ( 'open' === $r->status ) { $cnt[ $d ][0]++; } else { $cnt[ $d ][2]++; }
	}
	$today = wp_date( 'Y-m-d', null, nb_tz() );
	echo '<table class="nbc"><thead><tr><th>Man</th><th>Tir</th><th>Ons</th><th>Tor</th><th>Fre</th><th>Lør</th><th>Søn</th></tr></thead><tbody><tr>';
	$pad = (int) $first->format( 'N' ) - 1; for ( $i = 0; $i < $pad; $i++ ) { echo '<td class="x"></td>'; }
	for ( $d = clone $first; $d->format( 'Y-m' ) === $m; $d->modify( '+1 day' ) ) {
		$k = $d->format( 'Y-m-d' ); $c = $cnt[ $k ] ?? array( 0, 0, 0 );
		$info = $c[0] || $c[1] ? $c[0] . ' ledige' . ( $c[1] ? '<br>' . $c[1] . ' booket' : '' ) : ( $c[2] ? 'lukket' : '' );
		echo '<td class="' . ( $c[0] ? 'o ' : '' ) . ( $k === $day ? 'sel ' : '' ) . ( $k < $today ? 'past' : '' ) . '"><a href="' . esc_url( $base . '&day=' . $k ) . '"><b>' . (int) $d->format( 'j' ) . '</b><div class="b">' . $info . '</div></a></td>';
		if ( 7 === (int) $d->format( 'N' ) ) { echo '</tr><tr>'; }
	}
	echo '</tr></tbody></table>';
	// Valgt dag.
	if ( $day ) {
		$dd = new DateTime( $day, nb_tz() ); $wd = array( '', 'mandag', 'tirsdag', 'onsdag', 'torsdag', 'fredag', 'lørdag', 'søndag' );
		echo '<h2 style="margin-top:24px">' . esc_html( ucfirst( $wd[ (int) $dd->format( 'N' ) ] ) . ' ' . $dd->format( 'j' ) . '. ' . $mn[ (int) $dd->format( 'n' ) ] . ' ' . $dd->format( 'Y' ) ) . '</h2>';
		$act = esc_url( $base . '&day=' . $day );
		echo '<form method="post" action="' . $act . '" style="margin-bottom:10px">'; wp_nonce_field( 'nb_slots' );
		echo '<b>Åbn mange tider på én gang:</b> kl. <input type="time" name="t1" value="' . NB_DAY_FIRST . '" min="06:00" max="20:00" required> - <input type="time" name="t2" value="' . NB_DAY_LAST . '" min="06:00" max="21:00" required> hvert <input type="number" name="step" value="' . nb_iv() . '" min="10" max="120" style="width:60px"> min. <button class="button button-primary" name="open" value="1">Åbn</button> <span class="description">Sidste tid starter før sluttidspunktet. Enkelttider åbnes nedenfor.</span></form>';
		list( $a, $e ) = nb_day_bounds( $day );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT s.*, b.status AS bst, b.name FROM $T s LEFT JOIN " . nb_t( 'bookings' ) . ' b ON b.id=s.booking_id WHERE s.svc=\'dexa\' AND s.starts_utc >= %s AND s.starts_utc < %s ORDER BY s.starts_utc', $a, $e ) );
		// Enkelttider: hele døgnet fra 08:00 til 17:30 i det valgte interval. Klik åbner eller lukker én tid.
		$iv = nb_iv(); $by = array(); foreach ( $rows as $r ) { $by[ nb_local( $r->starts_utc, 'H:i' ) ] = $r; }
		echo '<h3 style="margin-bottom:4px">Enkelttider kl. ' . NB_DAY_FIRST . ' - ' . NB_DAY_LAST . '</h3><p class="description" style="margin-top:0">Grå = ikke åben. Grøn = åben for online booking. Blå = booket. Klik på en tid for at åbne eller lukke den. Interval: ';
		foreach ( array( 10, 15, 20, 30 ) as $o ) { echo $o === $iv ? '<b>' . $o . ' min</b> ' : '<a href="' . esc_url( $base . '&day=' . $day . '&iv=' . $o ) . '">' . $o . ' min</a> '; }
		echo '</p><style>.nbg{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:6px;max-width:980px;margin:8px 0}.nbg button,.nbg span{font:inherit;padding:8px 4px;border-radius:6px;border:1px solid #c3c4c7;background:#f6f7f7;color:#50575e;cursor:pointer;text-align:center;line-height:1.25}.nbg .op{background:#d1f0d8;border-color:#4ab866;color:#0a4b1e;font-weight:600}.nbg .bk{background:#dbe9f9;border-color:#2271b1;color:#0a2a4a;cursor:default}.nbg .cv{opacity:.35;cursor:default}.nbg small{display:block;font-size:11px;font-weight:400}.nbg button:hover{outline:2px solid #2271b1}</style>';
		echo '<form method="post" action="' . $act . '"><input type="hidden" name="iv" value="' . $iv . '">'; wp_nonce_field( 'nb_slots' ); echo '<div class="nbg">';
		// Gitteret = alle tider i intervallet fra 08:00 til 17:30 + de tider, der allerede findes (også fra andre intervaller), i tidsorden.
		$times = array(); $t = new DateTime( $day . ' ' . NB_DAY_FIRST, nb_tz() ); $last = new DateTime( $day . ' ' . NB_DAY_LAST, nb_tz() );
		for ( ; $t <= $last; $t->modify( '+' . $iv . ' minutes' ) ) { $times[ $t->format( 'H:i' ) ] = 1; }
		$times[ NB_DAY_LAST ] = 1; foreach ( $by as $h => $r ) { $times[ $h ] = 1; } ksort( $times );
		foreach ( array_keys( $times ) as $h ) {
			if ( isset( $by[ $h ] ) ) {
				$r = $by[ $h ];
				if ( $r->booking_id ) { echo '<span class="bk" title="' . esc_attr( nb_status_label( $r->bst ) ) . '">' . esc_html( $h ) . '<small>' . esc_html( wp_trim_words( (string) $r->name, 2, '' ) ) . '</small></span>'; }
				else { echo '<button class="' . ( 'open' === $r->status ? 'op' : '' ) . '" name="toggle" value="' . (int) $r->id . '" title="' . ( 'open' === $r->status ? 'Åben - klik for at lukke' : 'Lukket - klik for at åbne' ) . '">' . esc_html( $h ) . '<small>' . ( 'open' === $r->status ? 'åben' : 'lukket' ) . '</small></button>'; }
				continue;
			}
			$tt = new DateTime( $day . ' ' . $h, nb_tz() ); $te = ( clone $tt )->modify( '+' . $iv . ' minutes' ); $cov = '';
			foreach ( $rows as $r ) { $s0 = new DateTime( $day . ' ' . nb_local( $r->starts_utc, 'H:i' ), nb_tz() ); $e0 = ( clone $s0 )->modify( '+' . (int) $r->dur_min . ' minutes' ); if ( $s0 < $te && $e0 > $tt ) { $cov = $s0->format( 'H:i' ); break; } }
			if ( $cov ) { echo '<span class="cv" title="Overlapper tiden kl. ' . esc_attr( $cov ) . '">' . esc_html( $h ) . '<small>-</small></span>'; continue; }
			echo '<button name="single" value="' . esc_attr( $h ) . '" title="Klik for at åbne">' . esc_html( $h ) . '<small>åbn</small></button>';
		}
		echo '</div>';
		if ( $rows ) { echo '<p><button class="button" name="closeday" value="1" onclick="return confirm(\'Luk alle ledige tider denne dag?\')">Luk alle ledige</button> <button class="button-link" name="delday" value="1" onclick="return confirm(\'Slet alle ledige tider denne dag?\')">Slet ledige</button></p>'; }
		echo '</form><form method="post" action="' . $act . '">'; wp_nonce_field( 'nb_slots' );
		echo '<p><b>Kopiér ugen</b> (mandag-søndag med denne dag) til de næste <input type="number" name="weeks" value="4" min="1" max="12" style="width:55px"> uger <button class="button" name="copyweek" value="1">Kopiér</button> <span class="description">Eksisterende tider beholdes.</span></p></form>';
	}
	echo '</div>';
}
