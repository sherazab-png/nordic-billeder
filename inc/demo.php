<?php
/* Gennemgang af hele bookingforløbet til ejeren: [nordic_booking_gennemgang]. Vises kun i testtilstand (dev). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Modtagere af "Anmod om tid"-formularen (Fluent Forms), læst direkte fra formularens opsætning. */
function nb_demo_ff_to() {
	global $wpdb; $f = $wpdb->prefix . 'fluentform_forms'; $m = $wpdb->prefix . 'fluentform_form_meta';
	if ( $wpdb->get_var( "SHOW TABLES LIKE '$f'" ) !== $f ) { return array(); }
	$id = (int) $wpdb->get_var( "SELECT id FROM $f WHERE title LIKE '%Anmod om tid%' ORDER BY id LIMIT 1" ); if ( ! $id ) { return array(); }
	$to = array();
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT value FROM $m WHERE form_id=%d AND meta_key='notifications'", $id ) ) as $v ) {
		$n = json_decode( $v, true ); if ( ! is_array( $n ) || ( isset( $n['enabled'] ) && ! $n['enabled'] ) ) { continue; }
		$e = $n['sendTo']['email'] ?? ( $n['sendTo']['field'] ?? '' ); if ( $e && is_email( $e ) ) { $to[] = $e; } elseif ( $e ) { $to[] = 'patientens e-mail'; }
	}
	return array_values( array_unique( $to ) );
}

add_shortcode( 'nordic_booking_gennemgang', function () {
	if ( ! nb_mock() ) { return ''; }
	$s = nb_settings(); $clinic = $s['clinic_email']; $price = number_format( $s['price_ore'] / 100, 0, ',', '.' ) . ' kr.';
	$ff = nb_demo_ff_to(); $ffto = $ff ? implode( ', ', $ff ) : 'klinikkens e-mail';
	$adm = function ( $p ) { return esc_url( admin_url( 'admin.php?page=' . $p ) ); };
	$day = wp_date( 'Y-m-d', strtotime( '+7 days' ), nb_tz() );
	ob_start(); ?>
<style>
.nbx{--n:#1C2B45;--g:#C79A5B;--l:#f4f6fa;font-size:16px;line-height:1.55;color:#1d2939;max-width:1100px;margin:0 auto;padding:24px 16px 64px}
.nbx h2{font-size:30px!important;line-height:1.2!important;margin:48px 0 8px!important;color:var(--n)}.nbx h3{font-size:18px!important;line-height:1.3!important;margin:0 0 6px!important;color:var(--n);font-weight:700}
.nbx .warn{background:#fff4e5;border:1px solid #f0c48a;border-radius:10px;padding:12px 16px}
.nbx .lead{font-size:18px;color:#475467;max-width:760px}
.nbx .flow{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:18px 0;counter-reset:s}
.nbx .st{background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:14px;position:relative}
.nbx .st:before{counter-increment:s;content:counter(s);display:inline-flex;width:28px;height:28px;border-radius:50%;background:var(--n);color:#fff;align-items:center;justify-content:center;font-weight:700;margin-bottom:6px}
.nbx .st p{margin:4px 0 0;font-size:14px;color:#475467}.nbx .mail{display:block;margin-top:8px;font-size:13px;background:var(--l);border-radius:6px;padding:6px 8px}
.nbx .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin:18px 0}
.nbx .card{background:#fff;border:1px solid #e4e7ec;border-radius:14px;padding:18px}
.nbx .btn{display:inline-block;background:var(--n);color:#fff!important;text-decoration:none;border-radius:999px;padding:10px 18px;margin:8px 8px 0 0;font-weight:600}
.nbx .btn.o{background:#fff;color:var(--n)!important;border:1px solid var(--n)}
.nbx .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(74px,1fr));gap:6px;margin:10px 0}
.nbx .grid span{border:1px solid #c3c4c7;background:#f6f7f7;color:#50575e;border-radius:6px;text-align:center;padding:6px 2px;font-size:13px;line-height:1.2}
.nbx .grid .op{background:#d1f0d8;border-color:#4ab866;color:#0a4b1e;font-weight:600}.nbx .grid .bk{background:#dbe9f9;border-color:#2271b1;color:#0a2a4a}
.nbx .grid small{display:block;font-size:11px;font-weight:400}
.nbx table{border-collapse:collapse;width:100%;font-size:14px}.nbx td,.nbx th{border-bottom:1px solid #e4e7ec;padding:8px;text-align:left;vertical-align:top}
</style>
<div class="nbx">
	<p class="warn"><b>Testside på dev.nordicdexascan.dk.</b> Her kan du se og prøve hele forløbet. Betaling simuleres, og mails sendes ikke - de gemmes i en log. Siden findes ikke på nordicdexascan.dk.</p>
	<h2>Online booking - patientens vej</h2>
	<p class="lead">Patienten vælger selv en ledig tid, betaler med MobilePay eller kort og besvarer bagefter de supplerende spørgsmål. Så er tiden bekræftet. Pris: <?php echo esc_html( $price ); ?> for <?php echo esc_html( $s['product'] ); ?>.</p>
	<div class="flow">
		<div class="st"><h3>Vælg tid</h3><p>Kun tider, I har åbnet i kalenderen, kan vælges. Tiden låses, så to ikke kan booke den samme.</p></div>
		<div class="st"><h3>Oplysninger</h3><p>Navn, e-mail, telefon og fødselsdato. Hele CPR-nummeret kan skrives med, men er ikke påkrævet. Accept af betingelser.</p></div>
		<div class="st"><h3>Betaling</h3><p>MobilePay eller betalingskort (SumUp). Tiden holdes i 30 minutter. Afbrydes betalingen, frigives tiden.</p><span class="mail">Mail til patient: kvittering<br>Mail til <?php echo esc_html( $clinic ); ?>: ny booking</span></div>
		<div class="st"><h3>Supplerende spørgsmål</h3><p>Samme spørgsmål som jeres DEXA-spørgeskema: højde, vægt, henvisning, graviditet, billeder, helbred, formål og samtykke.</p><span class="mail">Mail til <?php echo esc_html( $clinic ); ?>: svar modtaget<br>Påmindelse til patienten, hvis der ikke er svaret efter 4 timer</span></div>
		<div class="st"><h3>Bekræftelse</h3><p>Når svarene er sendt, er tiden bekræftet. Lægen gennemgår svarene internt bagefter.</p><span class="mail">Mail til patient: bekræftelse med praktiske oplysninger</span></div>
	</div>
	<a class="btn" href="<?php echo esc_url( home_url( '/book-scanning/' ) ); ?>">Prøv at booke</a>
	<a class="btn o" href="<?php echo $adm( 'nb-bookings' ); ?>">Se bookinger (lægen og sekretæren)</a>

	<h2>Kalenderen - sådan åbner I tider</h2>
	<p class="lead">I bestemmer selv, hvilke tider der kan bookes online. Alle ugens dage kan bruges, og enkelttider kan åbnes fra kl. 08.00 til og med 17.30.</p>
	<div class="cards">
		<div class="card"><h3>1. Vælg dag i månedsoversigten</h3><p>Hver dag viser antal ledige og bookede tider. Dage med ledige tider er grønne.</p></div>
		<div class="card"><h3>2. Klik på de tider, der skal være åbne</h3><p>Grå = ikke åben. Grøn = åben for booking. Blå = booket. Klik igen for at lukke. Interval kan vælges: 10, 15, 20 eller 30 min.</p></div>
		<div class="card"><h3>3. Eller åbn mange på én gang</h3><p>Fx kl. 08.00-12.00 hver 20. min. Hele ugen kan kopieres til de næste uger. "Luk alle ledige" lukker en dag med ét klik.</p></div>
	</div>
	<p><b>Eksempel</b> (sådan ser en dag ud for sekretæren):</p>
	<div class="grid">
		<?php foreach ( array( '08:00' => '', '08:20' => '', '08:40' => 'op', '09:00' => 'op', '09:20' => 'bk', '09:40' => 'op', '10:00' => '', '10:20' => '', '10:40' => 'op', '11:00' => 'bk', '11:20' => 'op', '11:40' => '' ) as $t => $c ) { echo '<span class="' . $c . '">' . $t . '<small>' . ( 'op' === $c ? 'åben' : ( 'bk' === $c ? 'booket' : 'åbn' ) ) . '</small></span>'; } ?>
		<span>...<small>til 17:30</small></span>
	</div>
	<a class="btn" href="<?php echo esc_url( admin_url( 'admin.php?page=nb-slots&day=' . $day ) ); ?>">Åbn den rigtige kalender</a>

	<h2>Sekretæren og MultiMed</h2>
	<div class="cards">
		<div class="card"><h3>Lægens interne gennemgang</h3><p>Lægen ser svarene under Bookinger og markerer dem som gennemgået. Kan scanningen ikke gennemføres, afviser lægen, og hele beløbet refunderes automatisk med besked til patienten.</p></div>
		<div class="card"><h3>Egen bruger til sekretæren</h3><p>Rollen "Sekretær (booking)" kan se alle bookinger, svar og fødselsdato/CPR og kan åbne og lukke tider. Kun lægen kan markere en booking som gennemgået eller afvise den.</p></div>
		<div class="card"><h3>Overførsel til MultiMed</h3><p>Hver booking har en MultiMed-boks med tekst klar til at kopiere. Når tiden er lagt i MultiMed, markerer man den som oprettet. Listen og en besked øverst i WordPress viser, hvad der mangler.</p></div>
		<div class="card"><h3>Afbud og ændringer</h3><p>Afvises eller afbestilles en booking, der står i MultiMed, vises den under "Skal fjernes", indtil tiden er slettet i MultiMed.</p></div>
	</div>

	<h2>Gavekort</h2>
	<div class="flow">
		<div class="st"><h3>Køb</h3><p>Køber betaler <?php echo esc_html( $price ); ?> med MobilePay eller kort.</p><span class="mail">Mail til køber: gavekort med kode<br>Mail til <?php echo esc_html( $clinic ); ?>: gavekort solgt</span></div>
		<div class="st"><h3>Indløsning</h3><p>Modtageren booker selv tid og skriver koden. Der skal ikke betales mere. Koden kan kun bruges én gang.</p></div>
		<div class="st"><h3>Gyldighed</h3><p>1 år fra købet. Kan scanningen ikke gennemføres, refunderes køberen.</p></div>
	</div>
	<a class="btn" href="<?php echo esc_url( home_url( '/gavekort/' ) ); ?>">Prøv at købe et gavekort</a>
	<a class="btn o" href="<?php echo $adm( 'nb-gifts' ); ?>">Se solgte gavekort</a>

	<h2>Hvad sker der med "Anmod om tid"?</h2>
	<p class="lead">"Anmod om tid" fortsætter uændret ved siden af online booking. Den er til patienter, der hellere vil ringes op, og til forsikringspatienter, som ikke selv skal betale online.</p>
	<table>
		<tr><th>Online booking</th><th>Anmod om tid</th></tr>
		<tr><td>Patienten vælger tid og betaler med det samme.</td><td>Patienten udfylder en kort formular. Ingen betaling online.</td></tr>
		<tr><td>Tiden er reserveret i kalenderen med det samme.</td><td>Sekretæren ringer op og aftaler tiden.</td></tr>
		<tr><td>Spørgsmålene besvares online efter betalingen.</td><td>Spørgeskemaet sendes eller udfyldes som i dag.</td></tr>
		<tr><td>Mail til <?php echo esc_html( $clinic ); ?> ved hver booking.</td><td>Mail til <?php echo esc_html( $ffto ); ?> ved hver anmodning.</td></tr>
		<tr><td>Sekretæren lægger tiden i MultiMed og markerer det.</td><td>Sekretæren lægger tiden i MultiMed. Er tiden åben online, lukkes den i kalenderen.</td></tr>
	</table>
	<a class="btn" href="<?php echo esc_url( home_url( '/anmod-om-tid/' ) ); ?>">Se Anmod om tid</a>
</div>
<?php
	return ob_get_clean();
} );
