<?php
/* Header: "Book tid" er den primære knap; telefonknappen vises som sekundær (omrids), når online booking er åben.
   Element-id'erne er headerens knapper (telefon 6a7a627, Book tid e9f5609). Helkrops-DEXA-kortenes knap (forside 8c9029b, priser 1143d32) vises udfyldt. Flyttes til sitets designplugin ved go-live. */
add_action( 'wp_head', function () {
	if ( ! nb_mock() && ! nb_payments_ready() ) { return; }
	echo '<style id="nb-cta">html body .elementor .elementor-element.elementor-element-6a7a627 a.elementor-button{background:transparent!important;border:1px solid rgba(199,154,91,.85)!important;color:#fff!important}html body .elementor .elementor-element.elementor-element-6a7a627 a.elementor-button:hover{background:rgba(199,154,91,.15)!important}.elementor-element-e9f5609 .elementor-button{box-shadow:0 6px 18px rgba(199,154,91,.35)}html body .elementor .elementor-element.elementor-element-8c9029b a.elementor-button,html body .elementor .elementor-element.elementor-element-1143d32 a.elementor-button{background:#1C2B45!important;color:#fff!important;border-color:#1C2B45!important}html body .elementor .elementor-element.elementor-element-8c9029b a.elementor-button:hover,html body .elementor .elementor-element.elementor-element-1143d32 a.elementor-button:hover{background:#C79A5B!important;border-color:#C79A5B!important;color:#1C2B45!important}</style>';
}, 99 );

/* Krydshenvisning: øverst på "Anmod om tid" vises en boks med online booking af Helkrops-DEXA (kun når booking er åben eller i testtilstand). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'the_content', function ( $c ) {
	if ( is_admin() || ! is_page( 'anmod-om-tid' ) || ! in_the_loop() || ! is_main_query() ) { return $c; }
	if ( ! nb_mock() && ! nb_payments_ready() ) { return $c; }
	$s = nb_settings(); $url = $s['page_url'] ? $s['page_url'] : home_url( '/book-scanning/' );
	$price = number_format( $s['price_ore'] / 100, 0, ',', '.' ) . ' kr.';
	$api = esc_url( rest_url( 'nordic-booking/v1/slots' ) );
	ob_start(); ?>
<style>
.nbp{max-width:1140px;margin:24px auto 8px;padding:0 16px}
.nbp-in{display:grid;grid-template-columns:1fr auto;gap:18px 28px;align-items:center;background:linear-gradient(135deg,#1C2B45 0%,#24395c 100%);color:#fff;border-radius:18px;padding:22px 26px;box-shadow:0 10px 30px rgba(28,43,69,.18)}
.nbp-k{font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#E3C28F;margin:0 0 6px}
.nbp h2{color:#fff!important;font-size:24px!important;line-height:1.25!important;margin:0 0 6px!important}
.nbp p{margin:0;color:#d6dbe5;font-size:15px}
.nbp-nx{display:flex;align-items:center;gap:8px;margin-top:10px!important;color:#fff!important}
.nbp-dot{width:9px;height:9px;border-radius:50%;background:#32D583;box-shadow:0 0 0 4px rgba(50,213,131,.22)}
.nbp-r{text-align:center}
.nbp-pr{display:block;font-size:28px;font-weight:700;color:#fff;margin-bottom:8px}
.nbp a.nbp-b{display:inline-block;background:#C79A5B;color:#1C2B45!important;font-weight:700;text-decoration:none;border-radius:999px;padding:12px 24px;white-space:nowrap}
.nbp a.nbp-b:hover{background:#d8ad70}
.nbp small{display:block;margin-top:10px;color:#aab3c5;font-size:12px}
@media(max-width:700px){.nbp-in{grid-template-columns:1fr;text-align:left}.nbp-r{text-align:left}}
</style>
<div class="nbp"><div class="nbp-in">
	<div>
		<p class="nbp-k">Vil du hellere vælge tiden selv?</p>
		<h2>Book <?php echo esc_html( $s['product'] ); ?> online</h2>
		<p>Se ledige tider, vælg den der passer dig, og betal med <?php echo esc_html( nb_pay_hint() ); ?>. Det tager et par minutter.</p>
		<p class="nbp-nx" data-nbp-nx hidden><span class="nbp-dot" aria-hidden="true"></span><span>Første ledige tid: <b data-nbp-t></b></span></p>
	</div>
	<div class="nbp-r">
		<span class="nbp-pr"><?php echo esc_html( $price ); ?></span>
		<a class="nbp-b" href="<?php echo esc_url( $url ); ?>">Se ledige tider</a>
		<small>Andre pakker og forsikring: brug formularen nedenfor.</small>
	</div>
</div></div>
<script>
(function(){try{var z=function(d){return d.toISOString().slice(0,10)};var a=new Date(),b=new Date(Date.now()+60*864e5);fetch('<?php echo $api; ?>?from='+z(a)+'&to='+z(b)).then(function(r){return r.json()}).then(function(j){var s=(j&&j.slots)||[];if(!s.length)return;var d=new Date(s[0].date+'T'+s[0].time);var t=d.toLocaleDateString('da-DK',{weekday:'long',day:'numeric',month:'long'})+' kl. '+s[0].time.replace(':','.');document.querySelector('[data-nbp-t]').textContent=t;document.querySelector('[data-nbp-nx]').hidden=false;}).catch(function(){});}catch(e){}})();
</script>
<?php
	return ob_get_clean() . $c;
}, 20 );

/* Mobil: fast bjælke nederst med "Ring" og "Book tid", så booking altid er ét tryk væk (ikke på bookingsiden og gavekortsiden). */
add_action( 'wp_footer', function () {
	if ( is_admin() || ( ! nb_mock() && ! nb_payments_ready() ) || ( function_exists( 'nb_is_booking_page' ) && nb_is_booking_page() ) ) { return; }
	if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'nordic_gavekort' ) ) { return; }
	if ( is_page( 'virksomheder' ) ) { return; } // Virksomhedssiden viser ingen priser.
	$s = nb_settings(); $url = $s['page_url'] ? $s['page_url'] : home_url( '/book-scanning/' ); $tel = preg_replace( '/\s/', '', $s['phone'] );
	echo '<div class="nbm" role="region" aria-label="Book tid"><a class="nbm-t" href="tel:' . esc_attr( $tel ) . '">Ring</a><a class="nbm-b" href="' . esc_url( $url ) . '">Book tid <span>' . esc_html( number_format( $s['price_ore'] / 100, 0, ',', '.' ) ) . ' kr.</span></a></div>';
	echo '<style>.nbm{display:none}@media(max-width:767px){.nbm{display:flex;gap:10px;position:fixed;left:0;right:0;bottom:0;z-index:99000;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:rgba(28,43,69,.97);box-shadow:0 -6px 20px rgba(0,0,0,.18)}.nbm a{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;border-radius:999px;padding:13px 10px;font-weight:700;font-size:16px;text-decoration:none}.nbm-t{flex:0 0 34%!important;color:#fff!important;border:1px solid rgba(199,154,91,.85)}.nbm-b{background:#C79A5B;color:#1C2B45!important}.nbm-b span{font-weight:500;opacity:.8}body{padding-bottom:76px}}</style>';
} );
