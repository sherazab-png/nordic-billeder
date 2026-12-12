<?php
/* Ugeplan: 20-minutters tider fra 08:00 til 19:00 (sidste tid starter 18:40). Kun tider, der er slået til, kan ses og bookes af patienter. */
defined( 'ABSPATH' ) || exit;

define( 'NB_WK_FIRST', '08:00' ); define( 'NB_WK_END', '19:00' ); define( 'NB_WK_STEP', 20 );

function nb_wk_monday( $d ) { $m = new DateTime( $d, nb_tz() ); $m->modify( 'monday this week' ); return $m->format( 'Y-m-d' ); }
function nb_wk_times() { $o = array(); $t = new DateTime( '2000-01-01 ' . NB_WK_FIRST ); $e = new DateTime( '2000-01-01 ' . NB_WK_END ); for ( ; $t < $e; $t->modify( '+' . NB_WK_STEP . ' minutes' ) ) { $o[] = $t->format( 'H:i' ); } return $o; }
function nb_wk_utc( $day, $h ) { $u = new DateTime( $day . ' ' . $h, nb_tz() ); $u->setTimezone( new DateTimeZone( 'UTC' ) ); return $u->format( 'Y-m-d H:i:s' ); }
function nb_wk_past( $day, $h ) { return nb_wk_utc( $day, $h ) <= gmdate( 'Y-m-d H:i:s' ); }

/* Status for én celle: open | closed | booked | cover (overlappes af en anden tid) | none. */
function nb_wk_cell( $day, $h ) {
	global $wpdb; $T = nb_t( 'slots' ); $st = nb_wk_utc( $day, $h );
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT id, status, booking_id FROM $T WHERE starts_utc=%s", $st ) );
	if ( $r ) { return $r->booking_id ? 'booked' : ( 'open' === $r->status ? 'open' : 'closed' ); }
	$c = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $T WHERE starts_utc < DATE_ADD(%s, INTERVAL %d MINUTE) AND DATE_ADD(starts_utc, INTERVAL dur_min MINUTE) > %s AND (status='open' OR booking_id IS NOT NULL)", $st, NB_WK_STEP, $st ) );
	return $c ? 'cover' : 'none';
}

/* Slå én tid til eller fra. Returnerer ny status. */
function nb_wk_set( $day, $h, $on ) {
	global $wpdb; $T = nb_t( 'slots' );
	if ( nb_wk_past( $day, $h ) ) { return nb_wk_cell( $day, $h ); }
	$st = nb_wk_utc( $day, $h );
	if ( $on ) { nb_open_range( $day, $h, ( new DateTime( $day . ' ' . $h, nb_tz() ) )->modify( '+' . NB_WK_STEP . ' minutes' )->format( 'H:i' ), NB_WK_STEP ); }
	else { $wpdb->query( $wpdb->prepare( "UPDATE $T SET status='closed' WHERE starts_utc=%s AND booking_id IS NULL", $st ) ); }
	return nb_wk_cell( $day, $h );
}

add_action( 'wp_ajax_nb_wk', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { wp_send_json_error( 'adgang' ); }
	check_ajax_referer( 'nb_wk', 'n' );
	$day = (string) ( $_POST['d'] ?? '' ); $on = ! empty( $_POST['on'] ); $hs = array_filter( (array) ( $_POST['h'] ?? array() ) );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) { wp_send_json_error( 'dato' ); }
	$valid = nb_wk_times(); $out = array();
	foreach ( $hs as $h ) { if ( in_array( $h, $valid, true ) ) { $out[ $h ] = nb_wk_set( $day, $h, $on ); } }
	nb_log( null, $on ? 'slots_add' : 'slots_close', 'ugeplan ' . $day . ': ' . implode( ',', array_keys( $out ) ) );
	wp_send_json_success( $out );
} );

function nb_admin_week() {
	global $wpdb; $T = nb_t( 'slots' ); $msg = '';
	$mon = nb_wk_monday( isset( $_REQUEST['w'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_REQUEST['w'] ) ? $_REQUEST['w'] : wp_date( 'Y-m-d', null, nb_tz() ) );
	$days = array(); for ( $i = 0; $i < 7; $i++ ) { $days[] = ( new DateTime( $mon, nb_tz() ) )->modify( "+$i days" )->format( 'Y-m-d' ); }
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['nb_wk_copy'] ) && check_admin_referer( 'nb_wk_copy' ) ) {
		// Kopiér ugens åbne tider til de næste N uger. Eksisterende tider og bookinger røres ikke.
		$n = 0; $w = max( 1, min( 12, (int) $_POST['weeks'] ) );
		foreach ( $days as $d ) { foreach ( nb_wk_times() as $h ) {
			if ( 'open' !== nb_wk_cell( $d, $h ) && 'booked' !== nb_wk_cell( $d, $h ) ) { continue; }
			for ( $i = 1; $i <= $w; $i++ ) { $d2 = ( new DateTime( $d, nb_tz() ) )->modify( '+' . ( 7 * $i ) . ' days' )->format( 'Y-m-d' ); if ( 'none' === nb_wk_cell( $d2, $h ) ) { $n += 'open' === nb_wk_set( $d2, $h, true ) ? 1 : 0; } }
		} }
		nb_log( null, 'slots_copy', 'ugeplan ' . $mon . ' x' . $w . ': ' . $n ); $msg = $n . ' tider kopieret til de næste ' . $w . ' uger.';
	}
	list( $a ) = nb_day_bounds( $days[0] ); list( $e ) = nb_day_bounds( ( new DateTime( $days[6], nb_tz() ) )->modify( '+1 day' )->format( 'Y-m-d' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT s.*, b.name, b.status AS bst FROM $T s LEFT JOIN " . nb_t( 'bookings' ) . ' b ON b.id=s.booking_id WHERE s.starts_utc >= %s AND s.starts_utc < %s', $a, $e ) );
	$by = array(); $off = array();
	foreach ( $rows as $r ) { $k = nb_local( $r->starts_utc, 'Y-m-d' ) . ' ' . nb_local( $r->starts_utc, 'H:i' ); $by[ $k ] = $r; if ( ! in_array( nb_local( $r->starts_utc, 'H:i' ), nb_wk_times(), true ) && ( 'open' === $r->status || $r->booking_id ) ) { $off[] = $r; } }
	$base = admin_url( 'admin.php?page=nb-slots' ); $wn = (int) ( new DateTime( $mon ) )->format( 'W' );
	$mn = array( '', 'jan.', 'feb.', 'mar.', 'apr.', 'maj', 'jun.', 'jul.', 'aug.', 'sep.', 'okt.', 'nov.', 'dec.' ); $wd = array( 'Man', 'Tir', 'Ons', 'Tor', 'Fre', 'Lør', 'Søn' );
	$prev = ( new DateTime( $mon ) )->modify( '-7 days' )->format( 'Y-m-d' ); $next = ( new DateTime( $mon ) )->modify( '+7 days' )->format( 'Y-m-d' );
	$open_n = 0; foreach ( $rows as $r ) { if ( 'open' === $r->status && ! $r->booking_id ) { $open_n++; } }
	echo '<div class="wrap"><h1>Ugeplan</h1>' . ( $msg ? '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>' : '' );
	echo '<p class="description">Klik på en tid for at slå den til eller fra. Kun grønne tider kan ses og bookes af patienter. Hver tid er 20 minutter. Husk også MultiMed.</p>';
	echo '<h2 style="display:flex;gap:8px;align-items:center"><a class="button" href="' . esc_url( $base . '&w=' . $prev ) . '">&lsaquo; Forrige uge</a> Uge ' . $wn . ': ' . (int) substr( $days[0], 8 ) . '. ' . $mn[ (int) substr( $days[0], 5, 2 ) ] . ' - ' . (int) substr( $days[6], 8 ) . '. ' . $mn[ (int) substr( $days[6], 5, 2 ) ] . ' ' . substr( $days[6], 0, 4 ) . ' <a class="button" href="' . esc_url( $base . '&w=' . $next ) . '">Næste uge &rsaquo;</a> <a class="button-link" href="' . esc_url( $base ) . '">I dag</a> <span id="nbw-n" style="font-weight:400;font-size:13px;color:#50575e;margin-left:8px">' . $open_n . ' ledige tider åbne</span></h2>';
	echo '<style>.nbw{border-collapse:separate;border-spacing:3px;width:100%;max-width:1100px}.nbw th{font-weight:600;padding:4px;text-align:center}.nbw th small{display:block;font-weight:400;color:#50575e}.nbw td.t{width:52px;text-align:right;padding-right:6px;color:#50575e;font-size:12px}.nbw button.c{width:100%;height:26px;border:1px solid #dcdcde;border-radius:4px;background:#f6f7f7;cursor:pointer;font-size:11px;color:#8c8f94;padding:0}.nbw button.c:hover{outline:2px solid #2271b1}.nbw .open{background:#d1f0d8;border-color:#4ab866;color:#0a4b1e;font-weight:600}.nbw .booked{background:#dbe9f9;border-color:#2271b1;color:#0a2a4a;cursor:default}.nbw .cover{opacity:.35;cursor:default}.nbw .past{opacity:.45;cursor:default}.nbw .busy{opacity:.5}.nbw .dayb{font-size:11px;margin-top:3px}.nbw .dayb a{cursor:pointer;margin:0 3px}.nbw td.today button.c{box-shadow:inset 0 0 0 1px #2271b1}</style>';
	$today = wp_date( 'Y-m-d', null, nb_tz() );
	echo '<table class="nbw"><thead><tr><th></th>';
	foreach ( $days as $i => $d ) { echo '<th>' . $wd[ $i ] . '<small>' . (int) substr( $d, 8 ) . '. ' . $mn[ (int) substr( $d, 5, 2 ) ] . '</small>' . ( $d >= $today ? '<div class="dayb"><a data-d="' . $d . '" data-on="1">alle til</a>|<a data-d="' . $d . '" data-on="0">alle fra</a></div>' : '' ) . '</th>'; }
	echo '</tr></thead><tbody>';
	foreach ( nb_wk_times() as $h ) {
		echo '<tr><td class="t">' . $h . '</td>';
		foreach ( $days as $d ) {
			$r = $by[ $d . ' ' . $h ] ?? null; $past = nb_wk_past( $d, $h );
			if ( $r && $r->booking_id ) { $cls = 'booked'; $lab = esc_html( wp_trim_words( (string) $r->name, 1, '' ) ); $tt = 'Booket: ' . $r->name . ' (' . nb_status_label( $r->bst ) . ')'; }
			elseif ( $r && 'open' === $r->status ) { $cls = 'open'; $lab = 'åben'; $tt = 'Åben - klik for at slå fra'; }
			else { $cls = ( ! $r && 'cover' === nb_wk_cell( $d, $h ) ) ? 'cover' : ''; $lab = $cls ? '-' : ''; $tt = $cls ? 'Overlapper en anden tid' : 'Klik for at slå til'; }
			if ( $past ) { $cls .= ' past'; }
			echo '<td' . ( $d === $today ? ' class="today"' : '' ) . '><button type="button" class="c ' . trim( $cls ) . '" data-d="' . $d . '" data-h="' . $h . '" title="' . esc_attr( $tt ) . '"' . ( $past || false !== strpos( $cls, 'booked' ) || false !== strpos( $cls, 'cover' ) ? ' disabled' : '' ) . '>' . $lab . '</button></td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
	if ( $off ) { echo '<p class="description">Tider uden for 20-minutters rytmen denne uge: '; foreach ( $off as $r ) { echo esc_html( nb_local( $r->starts_utc, 'd.m H:i' ) ) . ( $r->booking_id ? ' (booket)' : '' ) . ' '; } echo '</p>'; }
	echo '<form method="post" action="' . esc_url( $base . '&w=' . $mon ) . '" style="margin-top:14px">'; wp_nonce_field( 'nb_wk_copy' );
	echo '<b>Kopiér ugens åbne tider</b> til de næste <input type="number" name="weeks" value="1" min="1" max="12" style="width:55px"> uger <button class="button" name="nb_wk_copy" value="1">Kopiér</button> <span class="description">Tider, der allerede findes i de uger, røres ikke.</span></form>';
	echo '<p style="margin-top:18px"><a href="' . esc_url( admin_url( 'admin.php?page=nb-slots&view=month' ) ) . '">Månedsoversigt og dagvisning</a></p>';
	?>
<script>
(function(){
 var N=<?php echo wp_json_encode( wp_create_nonce( 'nb_wk' ) ); ?>,U=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
 function paint(b,s){b.classList.remove('open','booked','cover');b.disabled=false;b.textContent='';if(s==='open'){b.classList.add('open');b.textContent='åben';b.title='Åben - klik for at slå fra';}else if(s==='booked'){b.classList.add('booked');b.disabled=true;}else if(s==='cover'){b.classList.add('cover');b.textContent='-';b.disabled=true;}else{b.title='Klik for at slå til';}}
 function count(){document.getElementById('nbw-n').textContent=document.querySelectorAll('.nbw button.open').length+' ledige tider åbne';}
 function send(d,hs,on,btns){btns.forEach(function(b){b.classList.add('busy')});var f=new FormData();f.append('action','nb_wk');f.append('n',N);f.append('d',d);f.append('on',on?'1':'');hs.forEach(function(h){f.append('h[]',h)});
  fetch(U,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){btns.forEach(function(b){b.classList.remove('busy')});if(!j.success){alert('Kunne ikke gemme. Genindlæs siden.');return;}btns.forEach(function(b){if(j.data[b.dataset.h])paint(b,j.data[b.dataset.h]);});count();}).catch(function(){alert('Kunne ikke gemme. Genindlæs siden.')});}
 document.querySelectorAll('.nbw button.c').forEach(function(b){b.addEventListener('click',function(){if(b.disabled)return;send(b.dataset.d,[b.dataset.h],!b.classList.contains('open'),[b]);});});
 document.querySelectorAll('.nbw .dayb a').forEach(function(a){a.addEventListener('click',function(){var on=a.dataset.on==='1';var bs=[].slice.call(document.querySelectorAll('.nbw button.c[data-d="'+a.dataset.d+'"]')).filter(function(b){return !b.disabled&&(on?!b.classList.contains('open'):b.classList.contains('open'));});if(!bs.length)return;if(!on&&!confirm('Slå alle ledige tider fra denne dag?'))return;send(a.dataset.d,bs.map(function(b){return b.dataset.h}),on,bs);});});
})();
</script>
	<?php
	echo '</div>';
}
