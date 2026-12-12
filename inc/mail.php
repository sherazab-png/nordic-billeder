<?php
/* E-mails. Ingen helbredsoplysninger i e-mails til patienten. Kun klinikmailen indeholder alle oplysninger. Fejl logges og vises i admin, og kan sendes igen. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function nb_send( $b, $kind, $to, $subject, $body, $html = false ) {
	global $wpdb;
	$ok = wp_mail( $to, $subject, $body, array( 'Content-Type: text/' . ( $html ? 'html' : 'plain' ) . '; charset=UTF-8' ) );
	if ( $b ) {
		$wpdb->update( nb_t( 'bookings' ), array( 'mail_state' => $ok ? 'ok:' . $kind : 'fejl:' . $kind ), array( 'id' => $b->id ) );
		nb_log( $b->id, $ok ? 'mail_ok' : 'mail_fejl', $kind );
	}
	return $ok;
}
function nb_visit_link( $b ) { $s = nb_settings(); return add_query_arg( array( 'nb' => 'visit', 'ref' => $b->ref ), $s['page_url'] ?: home_url( '/' ) ); }
function nb_sig( $b = null ) { $s = nb_settings(); $a = $b ? preg_replace( '/^[^\n]*/', nb_bsvc( $b )['clinic'], (string) $s['address'] ) : $s['address']; return "\n\nVenlig hilsen\n" . $a . "\nTlf. " . $s['phone']; }

function nb_mail_paid( $b ) {
	$s = nb_settings();
	return nb_send( $b, 'paid', $b->email, 'Vi har modtaget din booking - ' . nb_human( $b->starts_utc ),
		"Hej " . $b->name . "\n\nTak for din booking af " . nb_bsvc( $b )['label'] . " " . nb_human( $b->starts_utc ) . ".\n\n" . ( $b->gift_id ? 'Dit gavekort er registreret, og der skal ikke betales mere.' : 'Vi har modtaget din betaling.' ) . "\n\n" . ( $b->visit_at ? "Vi har modtaget dine svar på de supplerende spørgsmål. Du får en bekræftelse med praktiske oplysninger på e-mail." : "Besvar venligst de supplerende spørgsmål, hvis du ikke allerede har gjort det. Det tager kun et par minutter:\n" . nb_visit_link( $b ) ) . "\n\n" . ( $b->gift_id ? 'Kan scanningen ikke gennemføres, refunderer vi beløbet til den, der købte gavekortet.' : 'Kan scanningen ikke gennemføres, refunderer vi hele beløbet.' ) . ( $b->gift_id ? '' : ( 'stripe' !== nb_provider() ? "\n\nKvittering: " . number_format( $b->amount / 100, 2, ',', '.' ) . ' kr. for ' . nb_bsvc( $b )['label'] . ' er betalt med ' . nb_paid_via( $b->pi_id ) . ( $b->paid_at ? ' den ' . nb_local( $b->paid_at, 'd.m.Y' ) : '' ) . '.' : "\n\nDin kvittering kommer i en separat e-mail fra vores betalingsudbyder Stripe." ) ) . "\n\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
/* Samlet mail til klinikken med alle oplysninger, så tiden kan overføres til klinikkens kalender.
   Indeholder CPR og helbredssvar: sendes via sitets Microsoft 365-forbindelse (TLS) til klinikkens egen postkasse,
   og FluentSMTP må ikke gemme en kopi af denne mail i WordPress. */
function nb_mail_clinic_new( $b ) {
	global $wpdb;
	$s = nb_settings();
	$f = array( 'kost' => 'Kostomlægning eller vægttab', 'sport' => 'Optimering af sportspræstation', 'opf' => 'Opfølgning efter sygdom eller behandling', 'andet' => 'Andet' );
	$v = $b->visit_at ? nb_decrypt( $b->visit ) : null;
	$c = nb_decrypt( $b->cpr );
	$dur = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT dur_min FROM ' . nb_t( 'slots' ) . ' WHERE id=%d', $b->slot_id ) ) ?: 20;
	$L = array();
	$L[] = 'NY ONLINE BOOKING - ' . mb_strtoupper( nb_bsvc( $b )['label'] );
	$L[] = '';
	$L[] = 'TID';
	$L[] = ucfirst( nb_human( $b->starts_utc ) ) . ' (' . $dur . ' min.)';
	$L[] = '';
	$L[] = 'PATIENT';
	$L[] = 'Navn: ' . $b->name;
	$L[] = 'CPR-nr.: ' . ( $c['cpr'] ?? '-' );
	$L[] = 'Telefon: ' . $b->phone;
	$L[] = 'E-mail: ' . $b->email;
	$L[] = '';
	$L[] = 'BETALING';
	$gift = $b->gift_id ? nb_gift_get( 'id', $b->gift_id ) : null;
	if ( $gift ) {
		$L[] = 'Betalt med gavekort ****-' . $gift->code_last4 . ' (' . number_format( $gift->amount / 100, 2, ',', '.' ) . ' kr., købt ' . nb_local( $gift->paid_at, 'd.m.Y' ) . ' af ' . $gift->buyer_name . ', ' . $gift->buyer_email . ')';
		$L[] = 'Betalings-id for gavekortet (' . nb_pay_name() . '): ' . ( $gift->pi_id ?: '-' );
	} else {
		$L[] = 'Betalt: ' . number_format( $b->amount / 100, 2, ',', '.' ) . ' kr. ' . ( $b->paid_at ? nb_local( $b->paid_at, 'd.m.Y H:i' ) : '' );
		$L[] = 'Betalings-id (' . nb_pay_name() . '): ' . ( $b->pi_id ?: '-' );
		$L[] = 'Kvittering: ' . ( $b->receipt_url ?: ( 'stripe' !== nb_provider() ? 'se ' . ( nb_mp_is( $b->pi_id ) ? 'MobilePay-portalen' : 'SumUp-oversigten' ) : 'sendes af Stripe til patienten' ) );
	}
	$L[] = 'Bookingnummer: ' . nb_short_ref( $b->ref );
	$L[] = '';
	$L[] = 'SUPPLERENDE SPØRGSMÅL';
	if ( ! nb_bsvc( $b )['visit'] ) {
		$L[] = 'Ingen supplerende spørgsmål for denne ydelse.';
	} elseif ( $v ) {
		$L[] = nb_visit_text( $v );
	} else {
		$L[] = 'Ikke besvaret endnu. Patienten har fået link og påmindelse. Svarene sendes i en ny mail, når de kommer.';
	}
	$L[] = '';
	$L[] = 'Intern gennemgang (markér som gennemgået eller afvis):';
	$L[] = admin_url( 'admin.php?page=nb-bookings&b=' . (int) $b->id );
	$L[] = '';
	$L[] = 'Kalenderinvitation er vedhæftet (.ics).';
	$L[] = 'FORTROLIGT: indeholder CPR- og helbredsoplysninger. Må ikke videresendes uden for klinikken.';
	// Kalenderfil (uden helbredsoplysninger).
	$st = gmdate( 'Ymd\THis\Z', strtotime( $b->starts_utc . ' UTC' ) ); $en = gmdate( 'Ymd\THis\Z', strtotime( $b->starts_utc . ' UTC' ) + $dur * 60 );
	$esc = function ( $x ) { return addcslashes( str_replace( "\n", '\n', $x ), ',;' ); };
	$ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Nordic DEXA Scan//Booking//DA\r\nMETHOD:PUBLISH\r\nBEGIN:VEVENT\r\nUID:" . $b->ref . "@nordicdexascan.dk\r\nDTSTAMP:" . gmdate( 'Ymd\THis\Z' ) . "\r\nDTSTART:$st\r\nDTEND:$en\r\nSUMMARY:" . $esc( nb_bsvc( $b )['mm'] . ' - ' . $b->name ) . "\r\nLOCATION:" . $esc( str_replace( "\n", ', ', $s['address'] ) ) . "\r\nDESCRIPTION:" . $esc( 'Online booking ' . $b->ref . '. Tlf. ' . $b->phone ) . "\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
	$tmp = trailingslashit( get_temp_dir() ) . 'dexa-booking-' . $b->ref . '.ics';
	file_put_contents( $tmp, $ics );
	add_filter( 'fluentmail_will_log_email', '__return_false', 999 );
	$ok = wp_mail( $s['clinic_email'], 'Ny online booking (' . nb_bsvc( $b )['short'] . ') ' . nb_local( $b->starts_utc, 'd.m.Y H:i' ) . ' - ' . $b->name, implode( "\n", $L ), array( 'Content-Type: text/plain; charset=UTF-8' ), array( $tmp ) );
	remove_filter( 'fluentmail_will_log_email', '__return_false', 999 );
	@unlink( $tmp );
	$wpdb->update( nb_t( 'bookings' ), array( 'clinic_mail_at' => nb_now() ), array( 'id' => $b->id ) );
	nb_log( $b->id, $ok ? 'mail_ok' : 'mail_fejl', 'klinik' . ( $v ? '' : ' (uden svar)' ) );
	return $ok;
}
/* Svar modtaget efter at klinikmailen allerede er sendt uden svar. */
function nb_mail_clinic_answers( $b ) {
	$s = nb_settings();
	$f = array( 'kost' => 'Kostomlægning eller vægttab', 'sport' => 'Optimering af sportspræstation', 'opf' => 'Opfølgning efter sygdom eller behandling', 'andet' => 'Andet' );
	$v = nb_decrypt( $b->visit ); if ( ! $v ) { return false; }
	add_filter( 'fluentmail_will_log_email', '__return_false', 999 );
	$ok = wp_mail( $s['clinic_email'], 'Svar modtaget: booking ' . nb_local( $b->starts_utc, 'd.m.Y H:i' ) . ' - ' . $b->name,
		"SUPPLERENDE SPØRGSMÅL\n" . nb_visit_text( $v ) . "\n\nIntern gennemgang:\n" . admin_url( 'admin.php?page=nb-bookings&b=' . (int) $b->id ) . "\n\nFORTROLIGT: indeholder helbredsoplysninger.", array( 'Content-Type: text/plain; charset=UTF-8' ) );
	remove_filter( 'fluentmail_will_log_email', '__return_false', 999 );
	nb_log( $b->id, $ok ? 'mail_ok' : 'mail_fejl', 'klinik svar' );
	return $ok;
}
function nb_mail_approved( $b ) {
	$s = nb_settings();
	return nb_send( $b, 'approved', $b->email, 'Bekræftelse: DEXA-scanning ' . nb_human( $b->starts_utc ),
		"Hej " . $b->name . "\n\nDin scanning er godkendt, og din tid er bekræftet:\n\n" . nb_human( $b->starts_utc ) . "\n" . $s['address'] . "\n\nForberedelse: der kræves ingen særlig forberedelse. Kom gerne ca. 15 minutter før din tid i let, løstsiddende tøj uden metaldele, og medbring dit sygesikringsbevis. Selve scanningen tager ca. 10 minutter.\n\nDu får din skriftlige rapport inden for 24 timer.\n\nAfbestilling: " . $s['cancel_text'] . "\n\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
/* Bekræftelse til patienten, så snart de supplerende spørgsmål er besvaret (lægens gennemgang sker internt bagefter). */
function nb_mail_confirmed( $b ) {
	$s = nb_settings(); $sv = nb_bsvc( $b );
	// DEXA-teksten er godkendt af ejeren 29.11.2026. Reumatologi og Osteoporose bygger på samme skabelon. HTML-mail, så overskrifterne står med fed.
	$e = function ( $t ) { return esc_html( $t ); };
	$h = function ( $t ) { return '<p style="margin:18px 0 4px"><strong>' . esc_html( $t ) . '</strong></p>'; };
	$p = function ( $t ) { return '<p style="margin:0 0 10px">' . $t . '</p>'; };
	// Beklædningstekst godkendt af Sheraz 12.12.2026 (DEXA og Osteoporose).
	$li = function ( $t ) { return '<li style="margin:0 0 4px">' . $t . '</li>'; };
	$klaed = $h( 'Beklædning ved din DEXA-scanning' )
		. $p( 'For at opnå størst mulig målepræcision anbefaler vi let, tynd beklædning uden metaldele, eksempelvis leggings, tynde pyjamasbukser, shorts og T-shirt.' )
		. '<ul style="margin:0 0 10px;padding-left:20px">' . $li( 'Undgå jeans, kraftige tekstiler, kompressionstøj og metaldele.' ) . $li( 'Anvend eventuelt en BH uden metalbøjler og metalspænder.' ) . $li( 'Fjern smykker, ur, bælte og sko inden scanningen.' ) . '</ul>'
		. $p( 'Beklædningen er en anbefaling, ikke et krav. Ved gentagne scanninger anbefales samme type beklædning.' )
		. $p( 'Ønsker du at være sikker på, at scanningen udføres af en kvindelig medarbejder, bedes du kontakte os telefonisk på forhånd.' );
	$find = 'Klinikken ligger i Hvidovre Centeret, Laurits Olsens Vej 1, Hvidovre, i lægecenteret hos ’Familielægerne’ på 1. sal. Kommer du i bil, anbefaler vi tagparkeringen bag centeret. Herfra er der nem adgang til lægecenteret.';
	$mid = array(
		'dexa'  => $klaed . $h( 'Sådan finder du os' ) . $p( $find ) . $h( 'Din DEXA-rapport' ) . $p( 'Din rapport vil være klar til download senest 24 timer efter dit besøg. Bemærk, at en samtale med en speciallæge om resultaterne ikke er inkluderet i din aftale.' ),
		'reuma' => $h( 'Forberedelse' ) . $p( 'Medbring gerne en liste over den medicin, du tager, og svar fra tidligere undersøgelser, hvis du har dem.' ) . $h( 'Sådan finder du os' ) . $p( $find ),
		'osteo' => $klaed . $h( 'Sådan finder du os' ) . $p( $find ) . $h( 'Din udredning' ) . $p( 'Udredningen omfatter en DEXA-scanning af hofte og ryg, blodprøver, der kan vise en bagvedliggende årsag, og en beregning af din brudrisiko med FRAX. Speciallægen gennemgår resultaterne med dig, og du får en skriftlig rapport.' ),
	);
	$body = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d2a3a;max-width:600px">'
		. $p( 'Hej ' . $e( $b->name ) )
		. $p( $sv['visit'] ? 'Tak for dine svar. Din tid er bekræftet:' : 'Tak for din booking. Din tid er bekræftet:' )
		. $p( '<strong>' . $e( $sv['label'] ) . '</strong><br><strong>' . $e( nb_human( $b->starts_utc ) ) . '</strong><br>' . $e( $sv['clinic'] ) . ', Laurits Olsens Vej 1, 1. sal, 2650 Hvidovre' )
		. $mid[ $sv['key'] ]
		. $h( 'Afbestilling' )
		. $p( $e( $s['cancel_text'] ) )
		. '<p style="margin:18px 0 10px">Bookingnummer: <strong>' . $e( nb_short_ref( $b->ref ) ) . '</strong></p>'
		. $p( 'Vi glæder os til at byde dig velkommen.' )
		. $p( 'Med venlig hilsen' )
		. $p( 'dexa' === $sv['key'] ? 'Nordic Specialklinik &amp; Nordic DEXA Scan' : $e( $sv['clinic'] ) )
		. '</div>';
	return nb_send( $b, 'confirmed', $b->email, 'Bekræftelse: ' . $sv['subj'] . ' ' . nb_human( $b->starts_utc ), $body, true );
}
function nb_mail_reminder( $b ) {
	return nb_send( $b, 'reminder', $b->email, 'Påmindelse: besvar de supplerende spørgsmål før din ' . nb_bsvc( $b )['subj'],
		"Hej " . $b->name . "\n\nTak for din booking " . nb_human( $b->starts_utc ) . ".\n\nVi mangler stadig dine svar på de supplerende spørgsmål. Besvar dem venligst før din scanning. Det tager kun et par minutter:\n" . nb_visit_link( $b ) . "\n\nRing gerne til os, hvis du har spørgsmål.\n\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
function nb_mail_rejected( $b ) {
	return nb_send( $b, 'rejected', $b->email, 'Din booking af ' . nb_bsvc( $b )['subj'],
		"Hej " . $b->name . "\n\nEfter lægefaglig vurdering kan vi desværre ikke tilbyde dig scanningen på det foreliggende grundlag. Ring gerne til os, hvis du har spørgsmål.\n\n" . ( $b->gift_id ? 'Bookingen var betalt med et gavekort. Beløbet refunderes til den, der købte gavekortet.' : 'Hele beløbet er refunderet. Det kan tage 5-10 bankdage, før pengene står på din konto.' ) . "\n\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
function nb_mail_cancelled( $b, $amount ) {
	return nb_send( $b, 'cancelled', $b->email, 'Din booking er afbestilt',
		"Hej " . $b->name . "\n\nDin booking " . nb_human( $b->starts_utc ) . " er afbestilt.\n\n" . ( $b->gift_id ? ( $amount > 0 ? "Beløbet for gavekortet refunderes til den, der købte det.\n" : "Dit gavekort er gyldigt igen og kan bruges til en ny booking.\n" ) : ( $amount > 0 ? 'Vi har refunderet ' . number_format( $amount / 100, 2, ',', '.' ) . " kr. Det kan tage 5-10 bankdage, før pengene står på din konto.\n" : '' ) ) . "\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
function nb_mail_conflict( $b ) {
	nb_mail_admin( 'Booking-konflikt refunderet', 'En betaling kom ind, efter at tiden var givet til en anden. Betalingen er refunderet automatisk. Booking ' . $b->ref . '.' );
	return nb_send( $b, 'conflict', $b->email, 'Din booking kunne ikke gennemføres',
		"Hej " . $b->name . "\n\nDin betaling blev gennemført, efter at reservationen af tiden var udløbet, og tiden var i mellemtiden blevet booket af en anden. Vi har derfor refunderet hele beløbet.\n\nBook gerne en ny tid, eller ring til os.\n\nBookingnummer: " . $b->ref . nb_sig( $b ) );
}
function nb_mail_admin( $subject, $body ) { $s = nb_settings(); return wp_mail( $s['clinic_email'], '[Booking] ' . $subject, $body ); }

/* Gensend den sidst fejlede e-mail for en booking. */
function nb_mail_resend( $b ) {
	$kind = preg_replace( '/^(ok|fejl):/', '', (string) $b->mail_state );
	switch ( $kind ) {
		case 'paid': return nb_mail_paid( $b );
		case 'approved': return nb_mail_approved( $b );
		case 'rejected': return nb_mail_rejected( $b );
		case 'cancelled': return nb_mail_cancelled( $b, (int) $b->refunded );
		case 'conflict': return nb_mail_conflict( $b );
		case 'reminder': return nb_mail_reminder( $b );
		case 'confirmed': return nb_mail_confirmed( $b );
	}
	return false;
}
