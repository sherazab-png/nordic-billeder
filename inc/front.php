<?php
/* Bookingsiden: shortcode [nordic_booking]. Siden caches aldrig. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Hvilken ydelse en bookingside er til: [nordic_booking svc="reuma"]. Uden svc = DEXA. */
function nb_page_svc( $page_id ) {
	$c = (string) get_post_field( 'post_content', (int) $page_id );
	return preg_match( '/\[nordic_booking[^\]]*\bsvc=["\']?([a-z]+)/', $c, $m ) ? nb_svc( $m[1] )['key'] : 'dexa';
}
/* Tekster pr. ydelse på bookingsiden. Kun fakta fra klinikkernes egne sider. */
function nb_front_cfg( $svc ) {
	$c = array(
		'dexa'  => array(
			'h1' => 'Book Basis helkrops-DEXA', 'lead' => 'Præcis kortlægning af din kropssammensætning med lægefaglig vurdering. Ingen henvisning, ingen ventetid.',
			'trust' => array( 'Rapport inden for 24 timer', 'Ingen henvisning' ),
			'chk' => array( 'Helkrops DEXA-scanning', 'Fedtprocent og fedtfordeling', 'Estimat af visceralt fedt', 'Segmentanalyse (arme/ben/torso)', 'Muskelmasse og muskelbalance', 'Knoglemineralindhold', 'Skriftlig rapport inden for 24 timer' ),
			'alt' => 'Online booking gælder Basis-scanningen. Har du en sundhedsforsikring, ønsker du en anden pakke, eller vil du hellere ringes op?',
			'before' => 'Tilbuddet er for voksne. DEXA-scanning udføres ikke under graviditet, men amning er som udgangspunkt ikke en hindring. Scanneren giver de mest nøjagtige resultater op til 197 cm i højde og 159 kg i vægt. Efter betalingen oplyser du dit CPR-nr. og besvarer nogle korte supplerende spørgsmål, som en læge gennemgår. Er scanningen ikke egnet for dig, kontakter vi dig og refunderer hele beløbet.',
			'refund' => 'Kan scanningen ikke gennemføres, refunderer vi hele beløbet.',
			'dur' => 'Selve scanningen tager ca. 10 minutter',
			'prep' => 'Der kræves ingen særlig forberedelse. Kom gerne ca. 15 minutter før din tid i let, tynd beklædning uden metaldele, fx leggings, shorts og T-shirt, og medbring dit sygesikringsbevis. Du får en samlet vejledning i din bekræftelse.',
			'service' => 'DEXA-scanning (kropssammensætning)',
		),
		'reuma' => array(
			'h1' => 'Book forundersøgelse', 'lead' => 'Forundersøgelse hos speciallæge i reumatologi eller idrætsmedicin. Ingen henvisning, ingen ventetid.',
			'trust' => array( 'Speciallæge', 'Ingen henvisning' ),
			'chk' => array( 'Forundersøgelse hos speciallæge', 'Reumatologi eller idrætsmedicin', 'Tid på 40 minutter', 'Ingen henvisning og ingen ventetid' ),
			'alt' => 'Online booking gælder forundersøgelser for private patienter, der selv betaler. Har du en sundhedsforsikring, eller vil du hellere ringes op?',
			'before' => 'Online booking er for private patienter, der selv betaler. Dækker din sundhedsforsikring undersøgelsen, så anmod om tid i stedet.',
			'refund' => 'Kan forundersøgelsen ikke gennemføres af årsager hos os, refunderer vi hele beløbet.',
			'dur' => '40 minutter',
			'prep' => 'Medbring gerne en liste over den medicin, du tager, og svar fra tidligere undersøgelser, hvis du har dem.',
			'service' => 'Forundersøgelse i reumatologi eller idrætsmedicin',
		),
		'osteo' => array(
			'h1' => 'Book osteoporoseudredning', 'lead' => 'Udredning af knogleskørhed med DEXA-scanning af hofte og ryg, blodprøver og vurdering hos speciallæge. Ingen henvisning, ingen ventetid.',
			'trust' => array( 'Speciallæge', 'Skriftlig rapport' ),
			'chk' => array( 'DEXA-scanning af hofte og ryg', 'Blodprøver, der kan vise en bagvedliggende årsag', 'Beregning af brudrisiko med FRAX', 'Speciallægen gennemgår resultaterne med dig', 'Skriftlig rapport' ),
			'alt' => 'Online booking gælder osteoporoseudredning for private patienter, der selv betaler. Har du en sundhedsforsikring, eller vil du hellere ringes op?',
			'before' => 'Online booking er for private patienter, der selv betaler. DEXA-scanning udføres ikke under graviditet. Dækker din sundhedsforsikring udredningen, så anmod om tid i stedet.',
			'refund' => 'Kan udredningen ikke gennemføres af årsager hos os, refunderer vi hele beløbet.',
			'dur' => '40 minutter',
			'prep' => 'Mød gerne op i behageligt, løstsiddende tøj uden metaldele såsom lynlåse, metalknapper, spænder eller BH med metalbøjle.',
			'service' => 'Osteoporoseudredning',
		),
	);
	return $c[ nb_svc( $svc )['key'] ];
}

function nb_is_booking_page() {
	return is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'nordic_booking' );
}
add_action( 'template_redirect', function () {
	if ( ! nb_is_booking_page() ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	do_action( 'litespeed_control_set_nocache', 'nordic booking' );
	nocache_headers();
	$s = nb_settings(); $u = get_permalink( get_queried_object_id() );
	if ( $u && $s['page_url'] !== $u && 'dexa' === nb_page_svc( get_queried_object_id() ) ) { $s['page_url'] = $u; update_option( 'nb_settings', $s ); }
}, 1 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! nb_is_booking_page() ) { return; }
	wp_enqueue_style( 'nordic-booking', plugins_url( 'assets/booking.css', NB_DIR . '/nordic-booking.php' ), array(), NB_VER );
	wp_enqueue_script( 'nordic-booking', plugins_url( 'assets/booking.js', NB_DIR . '/nordic-booking.php' ), array(), NB_VER, true );
	$s = nb_settings();
	wp_localize_script( 'nordic-booking', 'NB', array( 'api' => esc_url_raw( rest_url( 'nordic-booking/v1/' ) ), 'page' => get_queried_object_id(), 't' => time(), 'svc' => nb_page_svc( get_queried_object_id() ), 'visit' => (bool) nb_svc( nb_page_svc( get_queried_object_id() ) )['visit'], 'price' => (int) nb_svc( nb_page_svc( get_queried_object_id() ) )['price_ore'], 'quick' => nb_quick_slots( nb_page_svc( get_queried_object_id() ) ) ) );
} );

add_shortcode( 'nordic_booking', function ( $atts ) {
	$s = nb_settings(); $atts = shortcode_atts( array( 'svc' => 'dexa' ), (array) $atts ); $sv = nb_svc( sanitize_key( $atts['svc'] ) ); $cf = nb_front_cfg( $sv['key'] ); $vis = (bool) $sv['visit'];
	$price = number_format( $sv['price_ore'] / 100, 0, ',', '.' ) . ' kr.';
	$addr = preg_replace( '/^[^\n]*/', $sv['clinic'], (string) $s['address'] );
	$terms = $s['terms_url'] ? '<a href="' . esc_url( $s['terms_url'] ) . '" target="_blank" rel="noopener">handelsbetingelser og afbestillingsregler</a>' : 'handelsbetingelser og afbestillingsregler';
	$priv = $s['privacy_url'] ? '<a href="' . esc_url( $s['privacy_url'] ) . '" target="_blank" rel="noopener">privatlivspolitik</a>' : 'privatlivspolitik';
	ob_start(); ?>
<div class="nbd" id="nbd">
<?php if ( ! nb_payments_ready() || ! nb_svc_on( $sv['key'] ) ) : ?><p class="nbd-demo"><b>Online booking er ikke åben endnu.</b> Ring på <?php echo esc_html( $s['phone'] ); ?>, så finder vi en tid.</p><?php endif; ?>
<?php if ( nb_mock() ) : ?><p class="nbd-demo"><b>Testtilstand:</b> betaling simuleres. Ingen rigtige penge.</p><?php endif; ?>
<p class="nbd-alt"><?php echo esc_html( $cf['alt'] ); ?> <a href="<?php echo esc_url( home_url( '/anmod-om-tid/' ) ); ?>">Anmod om tid</a> eller ring på <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', $s['phone'] ) ); ?>"><?php echo esc_html( $s['phone'] ); ?></a>.</p>
<div class="nbd-hero">
	<div>
		<h1><?php echo esc_html( $cf['h1'] ); ?></h1>
		<p class="nbd-lead"><?php echo esc_html( $cf['lead'] ); ?></p>
		<span class="nbd-price"><?php echo esc_html( $price ); ?></span>
		<?php $nx = nb_next_slot_label( $sv['key'] ); $q1 = nb_quick_slots( $sv['key'], 1 ); if ( $nx && $q1 ) : ?><p class="nbd-next"><span class="nbd-dot" aria-hidden="true"></span>Første ledige tid: <a href="#nbd-flow" class="nbd-first" data-q="<?php echo (int) $q1[0]['id']; ?>" data-qd="<?php echo esc_attr( $q1[0]['date'] ); ?>" data-qt="<?php echo esc_attr( $q1[0]['time'] ); ?>"><?php echo esc_html( $nx ); ?></a></p><?php endif; ?>
		<ul class="nbd-trust"><li>Betal med <?php echo esc_html( 'mobilepay+sumup' === nb_provider() ? 'MobilePay eller kort' : 'kort' ); ?></li><?php foreach ( $cf['trust'] as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?></ul>
	</div>
	<ul class="nbd-chk">
		<?php foreach ( $cf['chk'] as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?>
	</ul>
</div>

<div class="nbd-box" id="nbd-flow">
	<ol class="nbd-steps" aria-label="Trin">
		<li data-s="1" class="on">Vælg tid</li><li data-s="2">Dine oplysninger</li><li data-s="3">Betaling</li><?php if ( $vis ) : ?><li data-s="4">Supplerende spørgsmål</li><?php endif; ?>
	</ol>
	<div class="nbd-main">
		<div>
			<section class="nbd-pane" data-p="1">
				<h2>Vælg tid</h2>
				<div class="nbd-quick" id="nbd-quick" hidden><span class="nbd-qlab">Første ledige tid de næste dage</span><div class="nbd-qbtns" id="nbd-qbtns"></div></div>
				<div class="nbd-cal">
					<div>
						<div class="nbd-row" style="border:0;margin:0"><button type="button" class="b sec" data-m="-1" aria-label="Forrige måned">&lsaquo;</button><b id="nbd-mon" aria-live="polite"></b><button type="button" class="b sec" data-m="1" aria-label="Næste måned">&rsaquo;</button></div>
						<table><thead><tr><th>Ma</th><th>Ti</th><th>On</th><th>To</th><th>Fr</th><th>Lø</th><th>Sø</th></tr></thead><tbody id="nbd-days"></tbody></table><p class="nbd-legend" id="nbd-legend" hidden><i aria-hidden="true"></i>Fuldt booket</p>
					</div>
					<div>
						<h3 id="nbd-dlab">Vælg en dag</h3>
						<div class="nbd-times" id="nbd-times"></div>
						<p class="nbd-hint" id="nbd-none" hidden>Ingen ledige tider i denne måned. Prøv næste måned, eller ring til os.</p>
					</div>
				</div>
			</section>
			<section class="nbd-pane" data-p="2" hidden>
				<h2>Dine oplysninger</h2>
				<div class="fld"><label for="nbd-n">Navn</label><input id="nbd-n" type="text" autocomplete="name" maxlength="190"></div>
				<div class="fld"><label for="nbd-e">E-mail</label><input id="nbd-e" type="email" autocomplete="email" maxlength="190"></div>
				<div class="fld"><label for="nbd-t">Telefon</label><input id="nbd-t" type="tel" autocomplete="tel" maxlength="20"></div>
				<?php if ( ! $vis ) : ?><div class="fld"><label for="nbd-c">CPR-nr. (ddmmåå-xxxx)</label><input id="nbd-c" type="text" inputmode="numeric" autocomplete="off" maxlength="11" placeholder="ddmmåå-xxxx" pattern="[0-9]{6}-[0-9]{4}" aria-describedby="nbd-c-h nbd-c-e"><span class="nbd-hint" id="nbd-c-h">Skriv som ddmmåå-xxxx, fx 010180-1234. Bindestregen kommer af sig selv. Behandles fortroligt og sendes ikke til betalingsudbyderen.</span><span class="nbd-hint" id="nbd-c-e" role="alert" style="color:#B42318" hidden>Skriv alle 10 cifre i dit CPR-nr., fx 010180-1234.</span></div><?php endif; ?>
				<div class="nbd-hp" aria-hidden="true"><label>Lad dette felt stå tomt <input id="nbd-hp" type="text" tabindex="-1" autocomplete="off"></label></div>
				<div class="nbd-info" style="background:var(--bg2)"><b>Før du betaler:</b> <?php echo esc_html( $cf['before'] ); ?></div>
				<label class="opt" style="margin-top:12px"><input type="checkbox" id="nbd-ok"> <span>Jeg har læst <?php echo $terms; // phpcs:ignore ?> samt <?php echo $priv; // phpcs:ignore ?>.</span></label>
			</section>
			<section class="nbd-pane" data-p="3" hidden>
				<h2>Betaling</h2>
				<p><?php if ( 'mobilepay+sumup' === nb_provider() ) : ?>Vælg MobilePay eller betalingskort. Du sendes videre til en sikker betalingsside hos <?php echo esc_html( nb_pay_where() ); ?>.<?php else : ?>Du sendes videre til en sikker betalingsside hos <?php echo esc_html( nb_pay_name() ); ?>, hvor du kan betale med <?php echo esc_html( nb_pay_hint() ); ?>.<?php endif; ?></p>
				<?php echo nb_method_picker(); // phpcs:ignore ?>
				<div class="nbd-info">Beløbet trækkes nu. <?php echo $vis ? 'Bagefter oplyser du dit CPR-nr. og besvarer nogle korte supplerende spørgsmål, og du får en bekræftelse på e-mail.' : 'Bagefter får du en bekræftelse på e-mail.'; ?> <b><?php echo esc_html( $cf['refund'] ); ?></b></div>
				<p class="nbd-hint">Betalingsoplysninger indtastes kun hos <?php echo esc_html( 'mobilepay+sumup' === nb_provider() ? 'MobilePay eller SumUp' : nb_pay_name() ); ?> og gemmes aldrig hos os. Tiden holdes til dig i 30 minutter, mens du betaler.</p>
				<?php if ( 'dexa' === $sv['key'] ) : ?><details class="nbd-gift" id="nbd-gift"><summary>Har du et gavekort?</summary>
					<div class="fld" style="margin-top:10px"><label for="nbd-g">Gavekortets kode</label><div style="display:flex;gap:8px"><input id="nbd-g" type="text" autocomplete="off" maxlength="14" placeholder="DEXA-XXXX-XXXX" style="text-transform:uppercase"><button type="button" class="b sec" id="nbd-gchk">Brug</button></div><span class="nbd-hint" id="nbd-gmsg" aria-live="polite"></span></div>
				</details><?php endif; ?>
			</section>
			<?php if ( $vis ) : ?><section class="nbd-pane" data-p="4" hidden>
				<h2>Supplerende spørgsmål</h2>
				<p class="nbd-ok-pay" id="nbd-paid" hidden>Tak - din betaling er modtaget. Oplys dit CPR-nr. og besvar de supplerende spørgsmål. Det tager kun et par minutter.</p>
				<p class="nbd-hint" style="margin:0 0 14px">Det er et krav i strålebeskyttelseslovgivningen, at en DEXA-scanning skal være berettiget. Dine svar læses kun af klinikkens sundhedspersonale.</p>
				<?php echo nb_visit_form_html(); // phpcs:ignore ?>
			</section><?php endif; ?>
			<div class="nbd-err" id="nbd-err" role="alert" hidden></div>
			<div class="nbd-btns">
				<button type="button" class="b sec" id="nbd-back" hidden>Tilbage</button>
				<button type="button" class="b" id="nbd-next" disabled>Videre</button>
			</div>
		</div>
		<aside class="nbd-sum" aria-label="Din booking">
			<div class="nbd-row"><span><?php echo esc_html( $sv['label'] ); ?></span><b><?php echo esc_html( $price ); ?></b></div>
			<dl>
				<div><dt>Tid</dt><dd id="nbd-st">Ikke valgt</dd></div>
				<div><dt>Sted</dt><dd><?php echo nl2br( esc_html( $addr ) ); ?></dd></div>
				<div><dt>Varighed</dt><dd><?php echo esc_html( $cf['dur'] ); ?></dd></div>
			</dl>
			<p class="nbd-pay">Betaling med <?php echo esc_html( nb_pay_short() ); ?>.</p>
		</aside>
	</div>
</div>

<div class="nbd-box" id="nbd-result" hidden aria-live="polite"><h2 id="nbd-rh"></h2><p id="nbd-rt"></p></div>

<div class="nbd-faq">
	<div><h3>Spørg først</h3><p>Har du spørgsmål, så ring på <?php echo esc_html( $s['phone'] ); ?> eller skriv til <?php echo esc_html( $s['clinic_email'] ); ?>, før du booker.</p></div>
	<div><h3>Forberedelse</h3><p><?php echo esc_html( $cf['prep'] ); ?></p></div>
	<div><h3>Sundhedsforsikring?</h3><p>Online booking er for privatbetalende. Dækker din sundhedsforsikring undersøgelsen, så <a href="/anmod-om-tid/">anmod om tid</a> eller ring til os.</p></div>
	<div><h3>Afbestilling</h3><p><?php echo esc_html( $s['cancel_text'] ); ?></p><p><a href="<?php echo esc_url( $s['terms_url'] ); ?>" target="_blank" rel="noopener">Læs handelsbetingelserne</a></p></div>
</div>
</div>
	<?php
	return ob_get_clean();
} );

/* SEO på booking- og gavekortsiden: ingen dobbelt H1 fra temaet (Hello Elementor) og strukturerede data for tilbuddet. */
function nb_is_offer_page() {
	return is_singular() && ( has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'nordic_booking' ) || has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'nordic_gavekort' ) );
}
add_filter( 'hello_elementor_page_title', function ( $show ) { return nb_is_offer_page() ? false : $show; } );
add_action( 'wp_head', function () {
	if ( ! nb_is_offer_page() || isset( $_GET['gk'] ) || isset( $_GET['nb'] ) ) { return; }
	$s = nb_settings();
	$gift = has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'nordic_gavekort' );
	$ld = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Service',
		'name'     => $gift ? 'Gavekort: ' . $s['product'] : nb_svc( nb_page_svc( get_queried_object_id() ) )['label'],
		'serviceType' => $gift ? 'DEXA-scanning (kropssammensætning)' : nb_front_cfg( nb_page_svc( get_queried_object_id() ) )['service'],
		'provider' => array( '@id' => home_url( '/#organization' ) ),
		'areaServed' => 'København',
		'offers'   => array( '@type' => 'Offer', 'price' => number_format( ( $gift ? $s['price_ore'] : nb_svc( nb_page_svc( get_queried_object_id() ) )['price_ore'] ) / 100, 2, '.', '' ), 'priceCurrency' => 'DKK', 'url' => get_permalink( get_queried_object_id() ), 'availability' => 'https://schema.org/InStock' ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 20 );
/* Tak-sider og links fra e-mails (?nb=...) må ikke indekseres. */
add_filter( 'wp_robots', function ( $r ) {
	if ( isset( $_GET['nb'] ) && function_exists( 'nb_is_offer_page' ) && nb_is_offer_page() ) { $r['noindex'] = true; $r['nofollow'] = true; }
	return $r;
} );
