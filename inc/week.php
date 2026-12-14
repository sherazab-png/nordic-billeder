<?php
/* Ugeplan: én række pr. 20 minutter fra 08:00 til 19:00. Tre spor med hver sin farve: DEXA (20 min), Reumatologi (40 min) og Osteoporose (40 min).
   Kun tider, der er slået til, kan ses og bookes af patienter. */
defined( 'ABSPATH' ) || exit;

define( 'NB_WK_FIRST', '08:00' ); define( 'NB_WK_END', '19:00' ); define( 'NB_WK_STEP', 20 );

function nb_wk_monday( $d ) { $m = new DateTime( $d, nb_tz() ); $m->modify( 'monday this week' ); return $m->format( 'Y-m-d' ); }
function nb_wk_times() { $o = array(); $t = new DateTime( '2000-01-01 ' . NB_WK_FIRST ); $e = new DateTime( '2000-01-01 ' . NB_WK_END ); for ( ; $t < $e; $t->modify( '+' . NB_WK_STEP . ' minutes' ) ) { $o[] = $t->format( 'H:i' ); } return $o; }
function nb_wk_utc( $day, $h ) { $u = new DateTime( $day . ' ' . $h, nb_tz() ); $u->setTimezone( new DateTimeZone( 'UTC' ) ); return $u->format( 'Y-m-d H:i:s' ); }
function nb_wk_past( $day, $h ) { return nb_wk_utc( $day, $h ) <= gmdate( 'Y-m-d H:i:s' ); }
function nb_wk_add( $h, $min ) { return ( new DateTime( '2000-01-01 ' . $h ) )->modify( '+' . (int) $min . ' minutes' )->format( 'H:i' ); }

/* Alle aktive tider (åbne eller bookede) en dag, evt. kun for én ydelse. */
function nb_wk_rows( $day, $svc = null ) {
	global $wpdb; list( $a, $e ) = nb_day_bounds( $day );
	$q = 'SELECT s.*, b.name, b.status AS bst FROM ' . nb_t( 'slots' ) . ' s LEFT JOIN ' . nb_t( 'bookings' ) . " b ON b.id=s.booking_id WHERE s.starts_utc >= %s AND s.starts_utc < %s AND (s.status='open' OR s.booking_id IS NOT NULL)";
	return $svc ? $wpdb->get_results( $wpdb->prepare( $q . ' AND s.svc=%s', $a, $e, $svc ) ) : $wpdb->get_results( $wpdb->prepare( $q, $a, $e ) );
}

/* Status for hver række en dag i én ydelse: h => [type, label, title]. type: open, booked, cont-open, cont-booked, cover, end, none. */
function nb_wk_day( $day, $svc ) {
	$sv = nb_svc( $svc ); $dur = (int) $sv['dur']; $out = array(); $busy = array();
	foreach ( nb_wk_rows( $day, $sv['key'] ) as $r ) {
		$h = nb_local( $r->starts_utc, 'H:i' ); $bk = (bool) $r->booking_id;
		$out[ $h ] = $bk ? array( 'booked', wp_trim_words( (string) $r->name, 1, '' ), 'Booket: ' . $r->name . ' (' . nb_status_label( $r->bst ) . ')' ) : array( 'open', 'åben', 'Åben (' . (int) $r->dur_min . ' min) - klik for at slå fra' );
		for ( $m = NB_WK_STEP; $m < (int) $r->dur_min; $m += NB_WK_STEP ) { $busy[ nb_wk_add( $h, $m ) ] = $bk ? 'cont-booked' : 'cont-open'; }
		// Tider uden for 20-minutters rytmen dækker de rækker, de overlapper.
		// Tider uden for 20-minutters rytmen (fx 08:30 fra den gamle dagvisning) vises i rækken, de starter i, med deres eget klokkeslæt.
		$mm = (int) substr( $h, 3, 2 ); if ( $mm % NB_WK_STEP ) { $base = sprintf( '%s:%02d', substr( $h, 0, 2 ), $mm - $mm % NB_WK_STEP ); if ( ! isset( $out[ $base ] ) ) { $out[ $base ] = $out[ $h ]; $out[ $base ][1] = $bk ? $out[ $h ][1] : $h; $out[ $base ][2] = 'Kl. ' . $h . ': ' . $out[ $h ][2]; $out[ $base ][3] = $h; } else { $busy[ $base ] = $busy[ $base ] ?? 'cover'; } for ( $m = NB_WK_STEP; $m < (int) $r->dur_min + $mm % NB_WK_STEP; $m += NB_WK_STEP ) { $busy[ nb_wk_add( $base, $m ) ] = $busy[ nb_wk_add( $base, $m ) ] ?? 'cover'; } }
	}
	foreach ( nb_wk_times() as $h ) {
		if ( isset( $out[ $h ] ) && in_array( $h, nb_wk_times(), true ) ) { continue; }
		if ( isset( $busy[ $h ] ) ) { $t = $busy[ $h ]; $out[ $h ] = array( $t, 'cover' === $t ? '-' : '', 'cover' === $t ? 'Overlapper en anden tid' : 'Del af tiden ovenfor' ); continue; }
		if ( nb_wk_add( $h, $dur ) > NB_WK_END ) { $out[ $h ] = array( 'end', '', 'For sent at starte en tid på ' . $dur . ' min' ); continue; }
		// En 40-minutters tid kræver, at næste række også er fri.
		$free = true; for ( $m = NB_WK_STEP; $m < $dur; $m += NB_WK_STEP ) { $n = nb_wk_add( $h, $m ); if ( isset( $out[ $n ] ) || isset( $busy[ $n ] ) ) { $free = false; } }
		$out[ $h ] = $free ? array( 'none', '', 'Klik for at slå til (' . $dur . ' min)' ) : array( 'end', '', 'Der er ikke plads til ' . $dur . ' min før næste tid' );
	}
	$r = array(); foreach ( nb_wk_times() as $h ) { $x = $out[ $h ]; if ( nb_wk_past( $day, $h ) ) { $x[0] .= ' past'; } $r[ $h ] = $x; }
	return $r;
}

/* Slå én tid til eller fra i en ydelse. */
function nb_wk_set( $day, $h, $on, $svc ) {
	global $wpdb; $sv = nb_svc( $svc );
	if ( nb_wk_past( $day, $h ) || ! in_array( $h, nb_wk_times(), true ) ) { return; }
	if ( $on ) { if ( nb_wk_add( $h, $sv['dur'] ) <= NB_WK_END ) { nb_open_range( $day, $h, nb_wk_add( $h, $sv['dur'] ), (int) $sv['dur'], $sv['key'] ); } }
	else { $wpdb->query( $wpdb->prepare( 'UPDATE ' . nb_t( 'slots' ) . " SET status='closed' WHERE svc=%s AND starts_utc=%s AND booking_id IS NULL", $sv['key'], nb_wk_utc( $day, $h ) ) ); }
}

add_action( 'wp_ajax_nb_wk', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { wp_send_json_error( 'adgang' ); }
	check_ajax_referer( 'nb_wk', 'n' );
	$day = (string) ( $_POST['d'] ?? '' ); $svc = nb_svc( sanitize_key( $_POST['sv'] ?? 'dexa' ) )['key']; $mode = sanitize_key( $_POST['m'] ?? '' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) { wp_send_json_error( 'dato' ); }
	$sv = nb_svc( $svc );
	if ( 'allon' === $mode ) {
		// Hele dagen: tider i ydelsens længde fra 08:00, så den sidste slutter senest 19:00. Fortiden springes over.
		foreach ( nb_wk_times() as $h ) { if ( ! nb_wk_past( $day, $h ) && nb_wk_add( $h, $sv['dur'] ) <= NB_WK_END && 'none' === nb_wk_day( $day, $svc )[ $h ][0] ) { nb_wk_set( $day, $h, true, $svc ); } }
	} elseif ( 'full' === $mode || 'unfull' === $mode ) {
		// Markér dagen som fuldt booket (tiderne er booket uden for systemet). Ledige tider kan ikke bookes online den dag.
		if ( $day >= wp_date( 'Y-m-d', null, nb_tz() ) ) { nb_set_full( $day, 'full' === $mode, $svc ); }
	} elseif ( 'alloff' === $mode ) {
		foreach ( nb_wk_rows( $day, $svc ) as $r ) { if ( ! $r->booking_id && $r->starts_utc > gmdate( 'Y-m-d H:i:s' ) ) { $GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'UPDATE ' . nb_t( 'slots' ) . " SET status='closed' WHERE id=%d AND booking_id IS NULL", $r->id ) ); } }
	} else {
		$h = (string) ( $_POST['h'] ?? '' ); $at = (string) ( $_POST['at'] ?? '' );
		if ( $at && empty( $_POST['on'] ) && preg_match( '/^\d{2}:\d{2}$/', $at ) && ! nb_wk_past( $day, $at ) ) { $GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'UPDATE ' . nb_t( 'slots' ) . " SET status='closed' WHERE svc=%s AND starts_utc=%s AND booking_id IS NULL", $svc, nb_wk_utc( $day, $at ) ) ); }
		else { nb_wk_set( $day, $h, ! empty( $_POST['on'] ), $svc ); }
	}
	nb_log( null, 'slots_week', $sv['short'] . ' ' . $day . ' ' . ( $mode ?: ( ( $_POST['h'] ?? '' ) . ( empty( $_POST['on'] ) ? ' fra' : ' til' ) ) ) );
	wp_send_json_success( nb_wk_day( $day, $svc ) );
} );

function nb_wk_css() {
	$c = '';
	foreach ( nb_services() as $k => $v ) {
		list( $bg, $bd, $fg, $dk ) = $v['color'];
		$c .= ".nbw.$k button.open{background:$bg;border-color:$bd;color:$fg;font-weight:600}.nbw.$k button.cont-open{background:$bg;border-color:$bd;border-top-style:dashed;opacity:.7}.nbw.$k button.booked{background:$dk;border-color:$dk;color:#fff}.nbw.$k button.cont-booked{background:$dk;border-color:$dk;opacity:.6}.nbtab.$k{border-color:$bd;color:$fg}.nbtab.$k.on{background:$bg}.chip.$k{background:$bg;border:1px solid $bd;color:$fg}.chip.$k.bk{background:$dk;border-color:$dk;color:#fff}";
	}
	return $c;
}

function nb_admin_week() {
	global $wpdb; $msg = '';
	$sv = sanitize_key( $_REQUEST['sv'] ?? get_user_meta( get_current_user_id(), 'nb_wk_sv', true ) ); $sv = ( ( 'all' === $sv && count( nb_svc_on() ) > 1 ) || ( isset( nb_services()[ $sv ] ) && nb_svc_on( $sv ) ) ) ? $sv : 'dexa';
	update_user_meta( get_current_user_id(), 'nb_wk_sv', $sv );
	$mon = nb_wk_monday( isset( $_REQUEST['w'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_REQUEST['w'] ) ? $_REQUEST['w'] : wp_date( 'Y-m-d', null, nb_tz() ) );
	$days = array(); for ( $i = 0; $i < 7; $i++ ) { $days[] = ( new DateTime( $mon, nb_tz() ) )->modify( "+$i days" )->format( 'Y-m-d' ); }
	if ( 'all' !== $sv && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['nb_wk_copy'] ) && check_admin_referer( 'nb_wk_copy' ) ) {
		// Kopiér ugens åbne og bookede tider i denne ydelse til de næste N uger som åbne tider. Eksisterende tider røres ikke.
		$n = 0; $w = max( 1, min( 12, (int) $_POST['weeks'] ) ); $s = nb_svc( $sv );
		foreach ( $days as $d ) { foreach ( nb_wk_rows( $d, $sv ) as $r ) {
			$h = nb_local( $r->starts_utc, 'H:i' );
			for ( $i = 1; $i <= $w; $i++ ) { $d2 = ( new DateTime( $d, nb_tz() ) )->modify( '+' . ( 7 * $i ) . ' days' )->format( 'Y-m-d' ); if ( ! nb_wk_past( $d2, $h ) ) { $n += nb_open_range( $d2, $h, nb_wk_add( $h, $r->dur_min ), (int) $r->dur_min, $sv ); } }
		} }
		nb_log( null, 'slots_copy', $s['short'] . ' uge ' . $mon . ' x' . $w . ': ' . $n ); $msg = $n . ' ' . $s['short'] . '-tider kopieret til de næste ' . $w . ' uger.';
	}
	$base = admin_url( 'admin.php?page=nb-slots' ); $wn = (int) ( new DateTime( $mon ) )->format( 'W' );
	$mn = array( '', 'jan.', 'feb.', 'mar.', 'apr.', 'maj', 'jun.', 'jul.', 'aug.', 'sep.', 'okt.', 'nov.', 'dec.' ); $wd = array( 'Man', 'Tir', 'Ons', 'Tor', 'Fre', 'Lør', 'Søn' );
	$prev = ( new DateTime( $mon ) )->modify( '-7 days' )->format( 'Y-m-d' ); $next = ( new DateTime( $mon ) )->modify( '+7 days' )->format( 'Y-m-d' );
	$today = wp_date( 'Y-m-d', null, nb_tz() );
	echo '<div class="wrap"><h1>Ugeplan</h1>' . ( $msg ? '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>' : '' );
	echo '<style>' . nb_wk_css() . '.nbtabs{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 4px}.nbtab{display:inline-block;padding:7px 14px;border:2px solid #c3c4c7;border-radius:20px;text-decoration:none;font-weight:600;color:#1d2327}.nbtab.on{box-shadow:0 0 0 2px #fff inset}.nbtab small{font-weight:400}.nbw{border-collapse:separate;border-spacing:3px;width:100%;max-width:1100px}.nbw th{font-weight:600;padding:4px;text-align:center}.nbw th small{display:block;font-weight:400;color:#50575e}.nbw td.t{width:52px;text-align:right;padding-right:6px;color:#50575e;font-size:12px}.nbw button.c{width:100%;height:26px;border:1px solid #dcdcde;border-radius:4px;background:#f6f7f7;cursor:pointer;font-size:11px;color:#8c8f94;padding:0;overflow:hidden;white-space:nowrap}.nbw button.c:hover:not([disabled]){outline:2px solid #2271b1}.nbw button[disabled]{cursor:default}.nbw button.cover,.nbw button.end{background:repeating-linear-gradient(45deg,#f6f7f7,#f6f7f7 4px,#ececec 4px,#ececec 8px)}.nbw .past{opacity:.4}.nbw .busy{opacity:.5}.nbw .dayb{font-size:11px;margin-top:3px}.fullb{margin:3px auto 0;display:inline-block;background:#fde2e1;color:#8a1c1c;border-radius:4px;padding:1px 6px;font-size:11px;font-weight:600}.nbw .dayb a{cursor:pointer;margin:0 3px}.nbw td.today button.c{box-shadow:inset 0 0 0 1px #2271b1}.nbw td.ov{height:26px;vertical-align:middle}.chip{display:inline-block;font-size:10px;line-height:16px;padding:0 4px;border-radius:3px;margin:0 1px}</style>';
	echo '<div class="nbtabs">';
	foreach ( nb_services() as $k => $v ) {
		if ( ! nb_svc_on( $k ) ) { continue; }
		list( $a ) = nb_day_bounds( $days[0] ); list( $e ) = nb_day_bounds( ( new DateTime( $days[6], nb_tz() ) )->modify( '+1 day' )->format( 'Y-m-d' ) );
		$cnt = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . nb_t( 'slots' ) . " WHERE svc=%s AND status='open' AND booking_id IS NULL AND starts_utc >= %s AND starts_utc < %s", $k, $a, $e ) );
		echo '<a class="nbtab ' . $k . ( $sv === $k ? ' on' : '' ) . '" href="' . esc_url( $base . '&sv=' . $k . '&w=' . $mon ) . '">' . esc_html( $v['short'] ) . ' <small>' . (int) $v['dur'] . ' min - ' . $cnt . ' ledige</small></a>';
	}
	if ( count( nb_svc_on() ) > 1 ) { echo '<a class="nbtab' . ( 'all' === $sv ? ' on' : '' ) . '" href="' . esc_url( $base . '&sv=all&w=' . $mon ) . '">Alle <small>oversigt</small></a>'; } echo '</div>';
	echo '<p class="description">' . ( 'all' === $sv ? 'Oversigt over alle tre spor. Vælg et spor ovenfor for at slå tider til eller fra.' : 'Klik på en tid for at slå den til eller fra. Kun farvede tider kan ses og bookes af patienter. En ' . esc_html( nb_svc( $sv )['short'] ) . '-tid varer ' . (int) nb_svc( $sv )['dur'] . ' minutter' . ( nb_svc( $sv )['dur'] > NB_WK_STEP ? ' og fylder to rækker' : '' ) . '. Husk også MultiMed.' ) . '</p>';
	echo '<h2 style="display:flex;gap:8px;align-items:center"><a class="button" href="' . esc_url( $base . '&sv=' . $sv . '&w=' . $prev ) . '">&lsaquo; Forrige uge</a> Uge ' . $wn . ': ' . (int) substr( $days[0], 8 ) . '. ' . $mn[ (int) substr( $days[0], 5, 2 ) ] . ' - ' . (int) substr( $days[6], 8 ) . '. ' . $mn[ (int) substr( $days[6], 5, 2 ) ] . ' ' . substr( $days[6], 0, 4 ) . ' <a class="button" href="' . esc_url( $base . '&sv=' . $sv . '&w=' . $next ) . '">Næste uge &rsaquo;</a> <a class="button-link" href="' . esc_url( $base . '&sv=' . $sv ) . '">I dag</a></h2>';
	echo '<table class="nbw ' . esc_attr( $sv ) . '"><thead><tr><th></th>';
	foreach ( $days as $i => $d ) { echo '<th>' . $wd[ $i ] . '<small>' . (int) substr( $d, 8 ) . '. ' . $mn[ (int) substr( $d, 5, 2 ) ] . '</small>' . ( 'all' !== $sv && $d >= $today ? '<div class="dayb"><a data-d="' . $d . '" data-m="allon">alle til</a>|<a data-d="' . $d . '" data-m="alloff">alle fra</a></div>' . ( nb_is_full_marked( $d, $sv ) ? '<div class="fullb">Fuldt booket</div><div class="dayb"><a data-d="' . $d . '" data-m="unfull">fjern fuldt booket</a></div>' : '<div class="dayb"><a data-d="' . $d . '" data-m="full">fuldt booket</a></div>' ) : '' ) . '</th>'; }
	echo '</tr></thead><tbody>';
	if ( 'all' === $sv ) {
		$grid = array();
		foreach ( $days as $d ) { foreach ( nb_services() as $k => $v ) { if ( ! nb_svc_on( $k ) ) { continue; } foreach ( nb_wk_day( $d, $k ) as $h => $x ) { $t = strtok( $x[0], ' ' ); if ( in_array( $t, array( 'open', 'booked', 'cont-open', 'cont-booked' ), true ) ) { $grid[ $d ][ $h ][] = '<span class="chip ' . $k . ( false !== strpos( $t, 'booked' ) ? ' bk' : '' ) . '" title="' . esc_attr( $v['short'] . ': ' . $x[2] ) . '">' . esc_html( substr( $v['short'], 0, 1 ) ) . ( 0 === strpos( $t, 'cont' ) ? '&darr;' : '' ) . '</span>'; } } } }
		foreach ( nb_wk_times() as $h ) { echo '<tr><td class="t">' . $h . '</td>'; foreach ( $days as $d ) { echo '<td class="ov' . ( $d === $today ? ' today' : '' ) . '">' . implode( '', $grid[ $d ][ $h ] ?? array() ) . '</td>'; } echo '</tr>'; }
		echo '</tbody></table><p class="description">D = DEXA, R = Reumatologi, O = Osteoporose. Lys = ledig, mørk = booket, pil = fortsættelse af en 40-minutters tid.</p></div>';
		return;
	}
	$st = array(); foreach ( $days as $d ) { $st[ $d ] = nb_wk_day( $d, $sv ); }
	foreach ( nb_wk_times() as $h ) {
		echo '<tr><td class="t">' . $h . '</td>';
		foreach ( $days as $d ) { list( $t, $lab, $tt ) = $st[ $d ][ $h ]; $at = $st[ $d ][ $h ][3] ?? ''; $dis = ! in_array( $t, array( 'open', 'none' ), true ); echo '<td' . ( $d === $today ? ' class="today"' : '' ) . '><button type="button" class="c ' . esc_attr( $t ) . '" data-d="' . $d . '" data-h="' . $h . '"' . ( $at ? ' data-at="' . esc_attr( $at ) . '"' : '' ) . ' title="' . esc_attr( $tt ) . '"' . ( $dis ? ' disabled' : '' ) . '>' . esc_html( $lab ) . '</button></td>'; }
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( $base . '&sv=' . $sv . '&w=' . $mon ) . '" style="margin-top:14px">'; wp_nonce_field( 'nb_wk_copy' );
	echo '<b>Kopiér ugens ' . esc_html( nb_svc( $sv )['short'] ) . '-tider</b> til de næste <input type="number" name="weeks" value="1" min="1" max="12" style="width:55px"> uger <button class="button" name="nb_wk_copy" value="1">Kopiér</button> <span class="description">Tider, der allerede findes i de uger, røres ikke.</span></form>';
	echo '<p style="margin-top:18px"><a href="' . esc_url( admin_url( 'admin.php?page=nb-slots&view=month' ) ) . '">Månedsoversigt og dagvisning (kun DEXA)</a></p>';
	?>
<script>
(function(){
 var N=<?php echo wp_json_encode( wp_create_nonce( 'nb_wk' ) ); ?>,U=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,SV=<?php echo wp_json_encode( $sv ); ?>;
 function paint(d,map){document.querySelectorAll('.nbw button.c[data-d="'+d+'"]').forEach(function(b){var x=map[b.dataset.h];if(!x)return;b.className='c '+x[0];b.textContent=x[1];b.title=x[2];if(x[3]){b.dataset.at=x[3];}else{delete b.dataset.at;}var t=x[0].split(' ')[0];b.disabled=!((t==='open'||t==='none')&&x[0].indexOf('past')<0);});}
 function send(data,d){var bs=document.querySelectorAll('.nbw button.c[data-d="'+d+'"]');bs.forEach(function(b){b.classList.add('busy')});var f=new FormData();f.append('action','nb_wk');f.append('n',N);f.append('sv',SV);f.append('d',d);Object.keys(data).forEach(function(k){f.append(k,data[k])});
  fetch(U,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){bs.forEach(function(b){b.classList.remove('busy')});if(!j.success){alert('Kunne ikke gemme. Genindlæs siden.');return;}paint(d,j.data);}).catch(function(){alert('Kunne ikke gemme. Genindlæs siden.')});}
 document.querySelectorAll('.nbw button.c').forEach(function(b){b.addEventListener('click',function(){if(b.disabled)return;send({h:b.dataset.h,at:b.dataset.at||'',on:b.classList.contains('open')?'':'1'},b.dataset.d);});});
 document.querySelectorAll('.nbw .dayb a').forEach(function(a){a.addEventListener('click',function(){if(a.dataset.m==='alloff'&&!confirm('Slå alle ledige tider fra denne dag?'))return;if(a.dataset.m==='full'||a.dataset.m==='unfull'){var f=new FormData();f.append('action','nb_wk');f.append('n',N);f.append('sv',SV);f.append('d',a.dataset.d);f.append('m',a.dataset.m);fetch(U,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(!j.success){alert('Kunne ikke gemme. Genindlæs siden.');return;}location.reload();});return;}send({m:a.dataset.m},a.dataset.d);});});
})();
</script>
	<?php
	echo '</div>';
}
