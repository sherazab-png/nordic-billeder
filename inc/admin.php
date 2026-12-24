<?php
/* Administration: bookinger, godkendelse/afvisning, refusion, tider, indstillinger og log. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_menu_page( 'Booking', 'Booking', 'nb_manage', 'nb-bookings', 'nb_admin_bookings', 'dashicons-calendar-alt', 26 );
	add_submenu_page( 'nb-bookings', 'Bookinger', 'Bookinger', 'nb_manage', 'nb-bookings', 'nb_admin_bookings' );
	add_submenu_page( 'nb-bookings', 'Ugeplan', 'Ugeplan', 'nb_manage', 'nb-slots', 'nb_admin_slots' );
	add_submenu_page( 'nb-bookings', 'Indstillinger', 'Indstillinger', 'manage_options', 'nb-settings', 'nb_admin_settings' );
	add_submenu_page( 'nb-bookings', 'Log', 'Log', 'nb_manage', 'nb-log', 'nb_admin_log' );
	if ( nb_mock() ) { add_submenu_page( 'nb-bookings', 'Test', 'Test', 'manage_options', 'nb-test', 'nb_admin_test' ); }
} );

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { return; }
	global $wpdb;
	$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . nb_t( 'bookings' ) . " WHERE status='paid'" );
	$f = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . nb_t( 'bookings' ) . " WHERE mail_state LIKE 'fejl:%' OR status='refund_failed'" );
	if ( $n ) { echo '<div class="notice notice-warning"><p><a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&st=paid' ) ) . '">' . (int) $n . ' betalte bookinger afventer lægefaglig vurdering.</a></p></div>'; }
	if ( $f ) { echo '<div class="notice notice-error"><p><a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&st=problem' ) ) . '">' . (int) $f . ' bookinger har en fejlet e-mail eller refusion.</a></p></div>'; }
	if ( ! nb_key() ) { echo '<div class="notice notice-error"><p>Booking: krypteringsnøglen mangler. Online booking er lukket.</p></div>'; }
	if ( nb_live_key() && ! ( defined( 'NORDIC_BOOKING_LIVE' ) && NORDIC_BOOKING_LIVE ) ) { echo '<div class="notice notice-error"><p>Booking: der er indsat en livenøgle, men livebetaling er ikke slået til. Online booking er lukket.</p></div>'; }
} );

/* Handlinger (POST med nonce). */
add_action( 'admin_post_nb_act', function () {
	if ( ! current_user_can( 'nb_manage' ) ) { wp_die( 'Ingen adgang' ); }
	$id = (int) ( $_POST['b'] ?? 0 );
	check_admin_referer( 'nb_act_' . $id );
	$b = nb_get( 'id', $id ); if ( ! $b ) { wp_die( 'Ukendt booking' ); }
	$act = sanitize_key( $_POST['act'] ?? '' );
	if ( in_array( $act, array( 'approve', 'reject' ), true ) && ! current_user_can( 'nb_decide' ) ) { wp_die( 'Kun lægen kan godkende eller afvise.' ); }
	$amt = isset( $_POST['amount'] ) && '' !== $_POST['amount'] ? (int) round( (float) str_replace( ',', '.', (string) $_POST['amount'] ) * 100 ) : null;
	$msg = nb_do_action( $b, $act, $amt );
	wp_safe_redirect( add_query_arg( array( 'page' => 'nb-bookings', 'b' => $id, 'msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) ); exit;
} );


/* Fælles handlinger (bruges af admin og af testværktøjet). */
function nb_do_action( $b, $act, $amt = null ) {
	$msg = ''; $id = (int) $b->id;
	if ( 'approve' === $act && ! $b->visit_at ) { return 'Kan ikke markeres: de supplerende spørgsmål er ikke besvaret endnu.'; }
	if ( 'approve' === $act ) {
		$nb = nb_transition( $b, array( 'paid' ), 'approved', array( 'decided_at' => nb_now(), 'decided_by' => get_current_user_id() ) );
		if ( $nb ) {
			// Har patienten ikke fået bekræftelsen (fx fordi svarene krævede opfølgning), sendes den nu.
			global $wpdb;
			$sent = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='mail_ok' AND detail='confirmed'", $id ) );
			$msg = $sent ? 'Markeret som gennemgået. Patienten har allerede fået sin bekræftelse.' : ( nb_mail_confirmed( $nb ) ? 'Markeret som gennemgået. Bekræftelsen er sendt til patienten.' : 'Markeret som gennemgået, men bekræftelsen kunne ikke sendes. Prøv "Send e-mail igen".' );
		} else { $msg = 'Kunne ikke markere (status er ændret).'; }
	} elseif ( 'reject' === $act ) {
		$nb = nb_transition( $b, array( 'paid' ), 'rejected', array( 'decided_at' => nb_now(), 'decided_by' => get_current_user_id() ) );
		if ( $nb ) {
			$ok = nb_refund( $nb, null, 'afvist' );
			if ( $ok && $nb->gift_id ) { nb_gift_mark_refunded( $nb->gift_id, 'afvist' ); }
			if ( ! $ok ) { nb_transition( $nb, array( 'rejected' ), 'refund_failed' ); }
			nb_release_slot( $nb );
			$msg = $ok ? ( nb_mail_rejected( nb_get( 'id', $id ) ) ? 'Afvist, refunderet og patienten informeret.' : 'Afvist og refunderet, men e-mailen fejlede.' ) : 'Afvist, men refusionen fejlede.' . nb_refund_hint( $id );
		} else { $msg = 'Kunne ikke afvise (status er ændret).'; }
	} elseif ( 'cancel' === $act ) {
		$nb = nb_transition( $b, array( 'paid', 'approved' ), 'cancelled', array( 'decided_at' => nb_now(), 'decided_by' => get_current_user_id() ) );
		if ( $nb ) {
			$ok = 0 === $amt ? true : nb_refund( $nb, $amt, 'afbestilt' );
			if ( $nb->gift_id ) { if ( 0 === $amt ) { nb_gift_reactivate( $nb ); } elseif ( $ok && null === $amt ) { nb_gift_mark_refunded( $nb->gift_id, 'afbestilt' ); } }
			if ( ! $ok ) { nb_transition( $nb, array( 'cancelled' ), 'refund_failed' ); nb_log( $id, 'refund_pending', null === $amt ? 'fuld' : (string) (int) $amt ); }
			nb_release_slot( $nb );
			$nb = nb_get( 'id', $id );
			if ( $ok ) { nb_mail_cancelled( $nb, (int) $nb->refunded ); } // Ved fejl sendes mailen, når refusionen lykkes.
			$msg = $ok ? 'Afbestilt. Refunderet: ' . number_format( $nb->refunded / 100, 2, ',', '.' ) . ' kr.' : 'Afbestilt, men refusionen fejlede.' . nb_refund_hint( $id );
		} else { $msg = 'Kunne ikke afbestille (status er ændret).'; }
	} elseif ( 'retry_refund' === $act && 'refund_failed' === $b->status ) {
		// Samme beløb som det oprindelige forsøg (fx 499 kr. ved afbestilling med gebyr), ellers hele beløbet.
		global $wpdb;
		$pend = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT detail FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='refund_pending' ORDER BY id DESC LIMIT 1", (int) $b->id ) );
		$ok = nb_refund( $b, ctype_digit( $pend ) ? (int) $pend : null, 'nyt forsøg' );
		$rej = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='status' AND detail LIKE %s LIMIT 1", (int) $b->id, '%-> rejected' ) );
		$msg = $ok ? 'Refusion gennemført.' : 'Refusionen fejlede igen.' . nb_refund_hint( $b->id );
		if ( $ok ) {
			$to = '' !== $pend ? 'cancelled' : ( $rej ? 'rejected' : 'refunded' );
			nb_transition( $b, array( 'refund_failed' ), $to );
			// Patienten får nu den besked, der ikke blev sendt, da refusionen fejlede.
			$nb = nb_get( 'id', $b->id );
			$sent = 'rejected' === $to ? nb_mail_rejected( $nb ) : ( 'cancelled' === $to ? nb_mail_cancelled( $nb, (int) $nb->refunded ) : true );
			$msg .= $sent ? ' Patienten er informeret.' : ' Men e-mailen til patienten fejlede.';
		}
	} elseif ( 'manual_refund' === $act && 'refund_failed' === $b->status ) {
		// Refusionen er lavet direkte i SumUp-dashboardet. Registrér den her uden at kalde SumUp igen.
		global $wpdb;
		$pend = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT detail FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='refund_pending' ORDER BY id DESC LIMIT 1", (int) $b->id ) );
		$rej = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='status' AND detail LIKE %s LIMIT 1", (int) $b->id, '%-> rejected' ) );
		$amt = ctype_digit( $pend ) ? (int) $pend : max( 0, (int) $b->amount - (int) $b->refunded );
		$to = '' !== $pend ? 'cancelled' : ( $rej ? 'rejected' : 'refunded' );
		$nb = nb_transition( $b, array( 'refund_failed' ), $to, array( 'refunded' => (int) $b->refunded + $amt ) );
		if ( $nb ) {
			nb_log( $b->id, 'refund_manual', $amt . ' (lavet uden for systemet)' );
			$sent = 'rejected' === $to ? nb_mail_rejected( $nb ) : ( 'cancelled' === $to ? nb_mail_cancelled( $nb, (int) $nb->refunded ) : true );
			$msg = 'Registreret som refunderet: ' . number_format( $amt / 100, 2, ',', '.' ) . ' kr.' . ( $sent ? ' Patienten er informeret.' : ' Men e-mailen til patienten fejlede.' );
		} else { $msg = 'Kunne ikke registrere (status er ændret).'; }
	} elseif ( 'complete' === $act ) {
		$msg = nb_transition( $b, array( 'approved' ), 'completed' ) ? 'Markeret som gennemført.' : 'Kunne ikke ændre status.';
	} elseif ( 'resend' === $act ) {
		$msg = nb_mail_resend( $b ) ? 'E-mail sendt igen.' : 'E-mailen fejlede igen.';
	}
	return $msg ?: 'Ukendt handling.';
}

function nb_btn( $b, $act, $label, $cls = 'button', $extra = '', $confirm = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 6px 0"' . ( $confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ')"' : '' ) . '>';
	wp_nonce_field( 'nb_act_' . $b->id );
	echo '<input type="hidden" name="action" value="nb_act"><input type="hidden" name="b" value="' . (int) $b->id . '"><input type="hidden" name="act" value="' . esc_attr( $act ) . '">' . $extra . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
}

function nb_admin_bookings() {
	global $wpdb;
	if ( ! empty( $_GET['b'] ) ) { nb_admin_detail( (int) $_GET['b'] ); return; }
	$st = sanitize_key( $_GET['st'] ?? '' );
	$where = "status<>'expired'";
	if ( 'paid' === $st ) { $where = "status='paid'"; }
	elseif ( 'problem' === $st ) { $where = "(mail_state LIKE 'fejl:%' OR status='refund_failed')"; }
	elseif ( 'all' === $st ) { $where = '1=1'; }
	$q = trim( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) );
	if ( '' !== $q ) { $where = $wpdb->prepare( '(ref LIKE %s OR order_no LIKE %s OR name LIKE %s OR email LIKE %s)', $wpdb->esc_like( $q ) . '%', $wpdb->esc_like( $q ) . '%', '%' . $wpdb->esc_like( $q ) . '%', '%' . $wpdb->esc_like( $q ) . '%' ); }
	elseif ( 'mm' === $st ) { echo '<div class="wrap"><h1>Bookinger</h1><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=nb-bookings' ) ) . '">Tilbage</a></p>' . ( ! empty( $_GET['msg'] ) ? '<div class="notice notice-success"><p>' . esc_html( wp_unslash( $_GET['msg'] ) ) . '</p></div>' : '' ); nb_mm_list(); echo '</div>'; return; }
	$rows = $wpdb->get_results( 'SELECT id, ref, order_no, starts_utc, status, name, mail_state, refunded, amount, visit_at, mm_at, mm_del_at FROM ' . nb_t( 'bookings' ) . " WHERE $where ORDER BY starts_utc DESC LIMIT 300" );
	echo '<div class="wrap"><h1>Bookinger</h1><p>';
	foreach ( array( '' => 'Aktuelle', 'paid' => 'Afventer læge', 'mm' => 'MultiMed', 'problem' => 'Fejl', 'all' => 'Alle' ) as $k => $l ) { echo '<a class="button' . ( $st === $k ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=nb-bookings' . ( $k ? '&st=' . $k : '' ) ) ) . '">' . esc_html( $l ) . '</a> '; }
	echo '</p><form method="get" style="margin:0 0 10px"><input type="hidden" name="page" value="nb-bookings"><input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Ordrenummer, navn eller e-mail" style="width:280px"> <button class="button">Søg</button></form>';
	echo '<table class="widefat striped"><thead><tr><th>Ordre</th><th>Tid</th><th>Ydelse</th><th>Navn</th><th>Status</th><th>Betaling</th><th>E-mail</th><th>MultiMed</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( nb_no( $r ) ) . '</td><td>' . esc_html( nb_local( $r->starts_utc, 'd.m.Y H:i' ) ) . '</td><td>' . esc_html( nb_bsvc( $r )['short'] ) . '</td><td>' . esc_html( $r->name ) . '</td><td>' . esc_html( nb_status_label( $r->status ) ) . ( 'paid' === $r->status && ! $r->visit_at ? ' <i>(svar mangler)</i>' : '' ) . '</td><td>' . esc_html( number_format( $r->amount / 100, 0, ',', '.' ) ) . ' kr.' . ( $r->refunded ? ' (refunderet ' . esc_html( number_format( $r->refunded / 100, 2, ',', '.' ) ) . ')' : '' ) . '</td><td>' . ( 0 === strpos( (string) $r->mail_state, 'fejl' ) ? '<b style="color:#b32d2e">Fejlet</b>' : 'OK' ) . '</td><td>' . esc_html( nb_mm_label( nb_mm_state( $r ) ) ) . '</td><td><a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&b=' . (int) $r->id ) ) . '">Åbn</a></td></tr>';
	}
	if ( ! $rows ) { echo '<tr><td colspan="9">Ingen bookinger.</td></tr>'; }
	echo '</tbody></table></div>';
}

function nb_admin_detail( $id ) {
	global $wpdb;
	$b = nb_get( 'id', $id ); if ( ! $b ) { echo '<div class="wrap"><p>Ukendt booking.</p></div>'; return; }
	echo '<div class="wrap"><h1>Booking ' . esc_html( nb_local( $b->starts_utc, 'd.m.Y H:i' ) ) . '</h1><p><a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings' ) ) . '">&larr; Alle bookinger</a></p>';
	if ( ! empty( $_GET['msg'] ) ) { echo '<div class="notice notice-info"><p>' . esc_html( wp_unslash( rawurldecode( $_GET['msg'] ) ) ) . '</p></div>'; }
	echo '<table class="form-table"><tr><th>Status</th><td><b>' . esc_html( nb_status_label( $b->status ) ) . '</b></td></tr>';
	echo '<tr><th>Ydelse</th><td>' . esc_html( nb_bsvc( $b )['label'] ) . ' (' . esc_html( number_format( $b->amount / 100, 0, ',', '.' ) ) . ' kr.)</td></tr><tr><th>Tid</th><td>' . esc_html( nb_human( $b->starts_utc ) ) . '</td></tr>';
	echo '<tr><th>Navn</th><td>' . esc_html( $b->name ) . '</td></tr><tr><th>E-mail</th><td>' . esc_html( $b->email ) . '</td></tr><tr><th>Telefon</th><td>' . esc_html( $b->phone ) . '</td></tr>';
	if ( current_user_can( 'nb_view_health' ) ) { $idl = nb_id_line( $b ); echo '<tr><th>CPR-nr. / fødselsdato</th><td>' . esc_html( $idl ?: ( $b->cpr ? 'kan ikke dekrypteres' : ( $b->visit_at || $b->purge_after && $b->purge_after < nb_now() ? 'slettet' : 'ikke oplyst endnu (oplyses sammen med de supplerende spørgsmål)' ) ) ) . '</td></tr>'; }
	echo ( $b->receipt_url ? '<tr><th>Kvittering</th><td><a href="' . esc_url( $b->receipt_url ) . '" target="_blank" rel="noopener">Kvittering</a></td></tr>' : '' ) . '<tr><th>Klinikmail</th><td>' . esc_html( $b->clinic_mail_at ? nb_local( $b->clinic_mail_at, 'd.m.Y H:i' ) : 'ikke sendt' ) . '</td></tr>';
	echo '<tr><th>Betaling</th><td>' . esc_html( number_format( $b->amount / 100, 2, ',', '.' ) ) . ' kr.' . ( $b->refunded ? ', refunderet ' . esc_html( number_format( $b->refunded / 100, 2, ',', '.' ) ) . ' kr.' : '' ) . ( $b->pi_id ? '<br><code>' . esc_html( $b->pi_id ) . '</code>' : '' ) . ( $b->gift_id && ( $gk = nb_gift_get( 'id', $b->gift_id ) ) ? '<br>Betalt med gavekort <b>' . esc_html( nb_no( $gk ) ) . '</b> (kode ****-' . esc_html( $gk->code_last4 ) . ')' : '' ) . '</td></tr>';
	echo '<tr><th>Ordrenummer</th><td><code>' . esc_html( nb_no( $b ) ) . '</code> <span class="description">(det patienten ser)</span></td></tr>';
	echo '<tr><th>E-mail-status</th><td>' . esc_html( $b->mail_state ?: '-' ) . '</td></tr>';
	echo '<tr><th>Supplerende spørgsmål<br><span class="description">(visitation)</span></th><td>';
	if ( ! current_user_can( 'nb_view_health' ) ) { echo 'Kun synlig for lægerollen.'; }
	elseif ( ! $b->visit_at ) { echo '<b>Ikke besvaret endnu.</b> Patienten har fået et link i betalingsmailen' . ( $b->reminded_at ? ' og en påmindelse ' . esc_html( nb_local( $b->reminded_at, 'd.m H:i' ) ) : '' ) . '.'; }
	elseif ( null === $b->visit ) { echo 'Slettet efter udløb af opbevaringsfristen.'; }
	else {
		$v = nb_decrypt( $b->visit );
		nb_log( $b->id, 'view_health', '' );
		if ( ! $v ) { echo '<b style="color:#b32d2e">Kan ikke dekrypteres (nøglen mangler eller er ændret).</b>'; }
		else {
			echo ( nb_visit_flag( $v ) ? '<p style="color:#b32d2e"><b>OBS: Svarene kræver lægefaglig opfølgning før scanningen.</b></p>' : '' ) . '<table class="widefat striped" style="max-width:780px">';
			foreach ( nb_visit_lines( $v ) as $l ) { echo '<tr><th style="width:230px">' . esc_html( $l[0] ) . '</th><td>' . nl2br( esc_html( $l[1] ) ) . '</td></tr>'; }
			echo '</table>';
			echo '<p class="description">Opbevares krypteret og slettes ' . esc_html( $b->purge_after ? nb_local( $b->purge_after, 'd.m.Y' ) : '-' ) . '. Overfør berettigelsen til journalen inden da.</p>';
		}
	}
	echo '</td></tr></table>';
	nb_mm_box( $b );
	echo '<h2>Handlinger</h2>';
	if ( 'paid' === $b->status && ! current_user_can( 'nb_decide' ) ) { echo '<p><i>Afventer lægens interne gennemgang.</i></p>'; }
	if ( 'paid' === $b->status && current_user_can( 'nb_decide' ) ) {
		if ( $b->visit_at ) { nb_btn( $b, 'approve', 'Markér som gennemgået', 'button button-primary' ); } else { echo '<p><i>Kan markeres som gennemgået, når patienten har besvaret de supplerende spørgsmål.</i></p>'; }
		nb_btn( $b, 'reject', 'Afvis og refunder hele beløbet', 'button', '', 'Afvis og refunder hele beløbet? Patienten får besked.' );
	}
	if ( in_array( $b->status, array( 'paid', 'approved' ), true ) ) {
		nb_btn( $b, 'cancel', 'Afbestil og refunder', 'button', '<input type="text" name="amount" placeholder="' . ( $b->gift_id ? 'Tom = refunder køber, 0 = gavekort gyldigt igen' : 'Beløb i kr. (tom = alt)' ) . '" style="width:' . ( $b->gift_id ? '300' : '170' ) . 'px;margin-right:4px">', 'Afbestil bookingen og refunder det angivne beløb?' );
	}
	if ( 'approved' === $b->status ) { nb_btn( $b, 'complete', 'Marker som gennemført' ); }
	if ( 'refund_failed' === $b->status ) {
		nb_btn( $b, 'retry_refund', 'Prøv refusion igen', 'button button-primary' );
		nb_btn( $b, 'manual_refund', 'Refunderet manuelt', 'button', '', 'Har du allerede refunderet beløbet uden for systemet (i ' . nb_pay_name() . ' eller ved bankoverførsel)? Bookingen registreres som refunderet, og patienten får besked. Der sendes ingen ny refusion.' );
		echo '<p class="description">Har du refunderet selv (i ' . esc_html( nb_pay_name() ) . ' eller ved bankoverførsel), så brug kun "Refunderet manuelt" - ikke "Prøv refusion igen".</p>';
	}
	if ( 0 === strpos( (string) $b->mail_state, 'fejl' ) ) { nb_btn( $b, 'resend', 'Send e-mail igen' ); }
	echo '<h2>Historik</h2><table class="widefat striped"><tbody>';
	foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nb_t( 'log' ) . ' WHERE booking_id=%d ORDER BY id DESC LIMIT 100', $b->id ) ) as $l ) {
		$u = $l->user_id ? get_userdata( $l->user_id ) : null;
		echo '<tr><td>' . esc_html( nb_local( $l->at, 'd.m.Y H:i:s' ) ) . '</td><td>' . esc_html( $l->action ) . '</td><td>' . esc_html( $l->detail ) . '</td><td>' . esc_html( $u ? $u->user_login : 'system' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}


function nb_admin_settings() {
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && check_admin_referer( 'nb_settings' ) ) {
		$s = nb_settings();
		$s['purge_days'] = max( 1, (int) $_POST['purge_days'] );
		$s['clinic_email'] = sanitize_email( $_POST['clinic_email'] ) ?: $s['clinic_email'];
		$s['cancel_text'] = sanitize_textarea_field( wp_unslash( $_POST['cancel_text'] ) );
		$s['terms_url'] = esc_url_raw( $_POST['terms_url'] );
		$s['privacy_url'] = esc_url_raw( $_POST['privacy_url'] );
		$s['lead_hours'] = max( 0, (int) $_POST['lead_hours'] );
		update_option( 'nb_settings', $s ); nb_log( null, 'settings', '' );
		echo '<div class="notice notice-success"><p>Gemt.</p></div>';
	}
	$s = nb_settings();
	echo '<div class="wrap"><h1>Booking - indstillinger</h1><form method="post">'; wp_nonce_field( 'nb_settings' );
	echo '<table class="form-table">';
	echo '<tr><th>Pris</th><td>' . esc_html( number_format( $s['price_ore'] / 100, 2, ',', '.' ) ) . ' kr. (' . esc_html( $s['product'] ) . ') <span class="description">Ændres i koden for at undgå fejl.</span></td></tr>';
	echo '<tr><th>Slet visitation efter</th><td><input type="number" name="purge_days" value="' . (int) $s['purge_days'] . '" min="1"> dage efter scanningen</td></tr>';
	echo '<tr><th>Tidligste booking</th><td><input type="number" name="lead_hours" value="' . (int) $s['lead_hours'] . '" min="0"> timer før</td></tr>';
	echo '<tr><th>Klinikkens e-mail</th><td><input type="email" name="clinic_email" value="' . esc_attr( $s['clinic_email'] ) . '" class="regular-text"></td></tr>';
	echo '<tr><th>Afbestillingsregler</th><td><textarea name="cancel_text" rows="4" class="large-text">' . esc_textarea( $s['cancel_text'] ) . '</textarea></td></tr>';
	echo '<tr><th>Handelsbetingelser (URL)</th><td><input type="url" name="terms_url" value="' . esc_attr( $s['terms_url'] ) . '" class="regular-text"></td></tr>';
	echo '<tr><th>Privatlivspolitik (URL)</th><td><input type="url" name="privacy_url" value="' . esc_attr( $s['privacy_url'] ) . '" class="regular-text"></td></tr>';
	echo '</table><p><button class="button button-primary">Gem</button></p></form>';
	echo '<h2>Status</h2><ul>';
	echo '<li>Betaling: ' . ( nb_mock() ? 'testtilstand uden betalingsudbyder' : ( nb_payments_ready() ? ( nb_live_key() ? '<b>LIVE</b> (' . nb_pay_name() . ')' : nb_pay_name() . ' testkonto' ) : '<b>lukket</b> (' . nb_pay_name() . '-nøgler mangler)' ) ) . '</li>';
	echo '<li>Krypteringsnøgle: ' . ( nb_key() ? 'ok (uden for webroden)' : '<b>mangler</b>' ) . '</li>';
	echo '<li>Betalingsudbyder: ' . esc_html( nb_pay_name() ) . '</li>';
	echo 'stripe' !== nb_provider() ? '<li>Webhook: sættes automatisk (' . esc_html( nb_pay_name() ) . ')</li>' : '<li>Webhook-adresse: <code>' . esc_html( rest_url( 'nordic-booking/v1/stripe' ) ) . '</code></li>';
	echo '<li>Næste oprydning: ' . esc_html( wp_next_scheduled( 'nb_cron_5' ) ? nb_local( gmdate( 'Y-m-d H:i:s', wp_next_scheduled( 'nb_cron_5' ) ), 'd.m H:i' ) : 'ikke planlagt' ) . '</li></ul></div>';
}

function nb_admin_log() {
	global $wpdb;
	echo '<div class="wrap"><h1>Booking - log</h1><table class="widefat striped"><thead><tr><th>Tid</th><th>Booking</th><th>Handling</th><th>Detalje</th><th>Bruger</th></tr></thead><tbody>';
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . nb_t( 'log' ) . ' ORDER BY id DESC LIMIT 300' ) as $l ) {
		$u = $l->user_id ? get_userdata( $l->user_id ) : null;
		echo '<tr><td>' . esc_html( nb_local( $l->at, 'd.m.Y H:i:s' ) ) . '</td><td>' . ( $l->booking_id ? '<a href="' . esc_url( admin_url( 'admin.php?page=nb-bookings&b=' . (int) $l->booking_id ) ) . '">#' . (int) $l->booking_id . '</a>' : '' ) . '</td><td>' . esc_html( $l->action ) . '</td><td>' . esc_html( $l->detail ) . '</td><td>' . esc_html( $u ? $u->user_login : 'system' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/* Testværktøjer (kun testtilstand). */
function nb_admin_test() {
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && check_admin_referer( 'nb_test' ) ) {
		if ( isset( $_POST['replay'] ) ) { $l = get_option( 'nb_mock_last' ); if ( $l ) { $r = nb_webhook_process( $l['payload'], $l['sig'] ); echo '<div class="notice notice-info"><p>Gensendt: ' . esc_html( $r[0] . ' ' . $r[1] ) . '</p></div>'; } }
		if ( isset( $_POST['badsig'] ) ) { $l = get_option( 'nb_mock_last' ); if ( $l ) { $r = nb_webhook_process( $l['payload'], 't=' . time() . ',v1=' . str_repeat( 'a', 64 ) ); echo '<div class="notice notice-info"><p>Ugyldig signatur: ' . esc_html( $r[0] . ' ' . $r[1] ) . '</p></div>'; } }
		if ( isset( $_POST['mailfail'] ) ) { update_option( 'nordic_dev_mail_fail', get_option( 'nordic_dev_mail_fail' ) ? 0 : 1 ); }
		if ( isset( $_POST['cron'] ) ) { nb_cleanup_holds(); nb_purge(); echo '<div class="notice notice-info"><p>Oprydning kørt.</p></div>'; }
		if ( isset( $_POST['age'] ) ) { global $wpdb; $wpdb->query( 'UPDATE ' . nb_t( 'slots' ) . " SET held_until=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR) WHERE held_until IS NOT NULL" ); echo '<div class="notice notice-info"><p>Alle reservationer gjort udløbne.</p></div>'; }
	}
	echo '<div class="wrap"><h1>Booking - test</h1><form method="post">'; wp_nonce_field( 'nb_test' );
	echo '<p><button class="button" name="replay" value="1">Gensend sidste webhook</button> <button class="button" name="badsig" value="1">Send sidste webhook med forkert signatur</button> <button class="button" name="age" value="1">Gør reservationer udløbne</button> <button class="button" name="cron" value="1">Kør oprydning nu</button> <button class="button" name="mailfail" value="1">E-mailfejl: ' . ( get_option( 'nordic_dev_mail_fail' ) ? 'TIL' : 'fra' ) . '</button></p></form>';
	echo '<h2>Sendte e-mails (testmiljøet sender ikke)</h2><table class="widefat striped"><tbody>';
	foreach ( array_slice( (array) get_option( 'nordic_dev_mail', array() ), 0, 30 ) as $m ) {
		echo '<tr><td>' . esc_html( $m['at'] ) . '</td><td>' . esc_html( is_array( $m['to'] ) ? implode( ',', $m['to'] ) : $m['to'] ) . '</td><td><b>' . esc_html( $m['subject'] ) . '</b>' . ( $m['fail'] ? ' <b style="color:#b32d2e">(fejlet)</b>' : '' ) . '<pre style="white-space:pre-wrap;font-size:12px">' . esc_html( $m['body'] ) . '</pre></td></tr>';
	}
	echo '</tbody></table></div>';
}

/* Forklaring på en fejlet refusion ud fra udbyderens svar. */
function nb_refund_hint( $id ) {
	global $wpdb;
	$e = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT detail FROM ' . nb_t( 'log' ) . " WHERE booking_id=%d AND action='refund_error' ORDER BY id DESC LIMIT 1", (int) $id ) );
	if ( false !== stripos( $e, 'balance' ) ) { return ' SumUp har ikke nok saldo: saldoen til udbetaling skal dække hele refusionen, men SumUps gebyr er trukket fra betalingen, og tidligere salg kan være udbetalt. Tryk "Prøv refusion igen", når der er kommet flere salg på saldoen (fx kortbetalinger i klinikken), og før næste udbetaling. Patienten får besked, når refusionen er gennemført.'; }
	return ' Se historikken nederst. Fejl: ' . ( '' !== $e ? $e : 'ukendt' ) . '.';
}
