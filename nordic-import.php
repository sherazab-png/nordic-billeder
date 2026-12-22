<?php
/**
 * Plugin Name: Nordic site
 * Description: Små tillæg til Nordic-sitet: sidetitel og metabeskrivelse fra udkastet, dansk skiplink og CSS, som Elementors stil-editor ikke kan gemme. Indeholder også en midlertidig importfunktion, som kun er aktiv, mens filen plan.enc findes.
 * Version: 1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Sikkerhed: ingen kode-redigering i WordPress, ingen XML-RPC */
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) { define( 'DISALLOW_FILE_EDIT', true ); }
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', function () { return array(); } );
add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );
add_filter( 'pings_open', '__return_false' );

/* Sidetitel og metabeskrivelse (gemt pr. side i _nordic_seo) */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( is_singular() ) { $s = get_post_meta( get_queried_object_id(), '_nordic_seo', true ); if ( ! empty( $s['title'] ) ) { return $s['title']; } }
	return $t;
}, 20 );
add_action( 'wp_head', function () {
	if ( is_singular() ) { $s = get_post_meta( get_queried_object_id(), '_nordic_seo', true ); if ( ! empty( $s['meta'] ) ) { echo '<meta name="description" content="' . esc_attr( $s['meta'] ) . '">' . "\n"; } }
}, 1 );

/* Alt-tekster til billeder, der står med tom alt (option nordic_alt_map: filnavn => tekst) */
add_action( 'template_redirect', function () {
	$m = get_option( 'nordic_alt_map' ); if ( ! is_array( $m ) || ! $m || is_admin() || wp_doing_ajax() ) { return; }
	ob_start( function ( $h ) use ( $m ) {
		return preg_replace_callback( '/<img\b[^>]*>/i', function ( $x ) use ( $m ) {
			$t = $x[0];
			foreach ( $m as $f => $a ) {
				if ( false === strpos( $t, $f ) ) { continue; }
				if ( preg_match( '/\salt="[^"]+"/', $t ) ) { break; }
				$t = preg_match( '/\salt=""/', $t ) ? preg_replace( '/\salt=""/', ' alt="' . esc_attr( $a ) . '"', $t, 1 ) : preg_replace( '/^<img\b/i', '<img alt="' . esc_attr( $a ) . '"', $t, 1 );
				break;
			}
			return $t;
		}, $h );
	} );
}, 0 );

/* Dansk skiplink og mål for skiplinket */
add_filter( 'gettext', function ( $tr, $text ) { return ( 'Skip to main content' === $text || 'Skip to content' === $text ) ? 'Spring til indhold' : $tr; }, 20, 2 );
add_action( 'wp_footer', function () {
	echo "<script>(function(){var m=document.getElementById('hovedindhold');if(m){m.setAttribute('tabindex','-1');document.querySelectorAll('a.skip-link,a[href=\"#content\"]').forEach(function(a){a.setAttribute('href','#hovedindhold')});}})();</script>\n";
}, 99 );

/* CSS, som Elementors stil-editor ikke kan gemme (nummererede lister, finderens pil, formularens udseende) */
add_action( 'wp_head', function () {
	$f = '.frm-fluent-form';
	$css = '.nx-list-decimal{list-style-type:decimal}'
		. '.ns-fd-opt-h>:first-child{flex:1 1 auto;min-width:0}.ns-fd-opt-h>:last-child{flex:0 0 auto;width:auto;min-width:0}'
		. "$f{font-family:Manrope;color:#1C2B45}"
		. "$f fieldset{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));column-gap:14px}"
		. "$f fieldset>*{grid-column:1/-1}$f fieldset>.ff-el-group:has(input[name=navn]),$f fieldset>.ff-el-group:has(input[name=telefon]){grid-column:auto}"
		. "$f .ff-el-group{margin-bottom:26px}"
		. "$f .ff-el-input--label{padding:0;margin:0 0 12px}$f .ff-el-input--label label{margin:0}"
		. "$f .ff-el-input--label label,$f .nsh-ff-legend{font-size:16px;font-weight:700;color:#102A4C;line-height:1.6}"
		. "$f .nsh-ff-legend{margin:0}$f .ff-custom_html:has(.nsh-ff-legend){margin-bottom:12px}"
		. "$f .ff-el-group:has(.ff-el-form-control){margin-bottom:14px}$f .ff-el-group:has(input[type=email]){margin-bottom:26px}"
		. "$f .ff-el-group:has(.ff-el-form-control) .ff-el-input--label{margin-bottom:6px}$f .ff-el-group:has(.ff-el-form-control) .ff-el-input--label label{font-size:14px;font-weight:600;color:#1C2B45}"
		. "$f .ff_list_inline .ff-el-input--content{display:flex;flex-wrap:wrap;gap:10px}"
		. "$f .ff_list_inline .ff-el-form-check{margin:0;display:block}"
		. "$f .ff_list_inline .ff-el-form-check-label{position:relative;display:inline-flex;align-items:center;min-height:44px;padding:11px 16px;border:1px solid #CBD6E4;border-radius:100px;background:#FFFFFF;color:#1C2B45;font-size:14.5px;font-weight:600;cursor:pointer;line-height:1.4}"
		. "$f .ff_list_inline .ff-el-form-check-label input{position:absolute;opacity:0;width:1px;height:1px;margin:0}"
		. "$f .ff_list_inline .ff-el-form-check-label:has(input:checked){background:#183A70;border-color:#183A70;color:#FFFFFF}"
		. "$f .ff_list_inline .ff-el-form-check-label:has(input:focus-visible){outline:2px solid #183A70;outline-offset:2px}"
		. "$f .ff-el-form-control{width:100%;box-sizing:border-box;border:1px solid #CBD6E4;border-radius:12px;padding:14px 16px;font:inherit;font-size:15.5px;color:#1C2B45;background:#FFFFFF}"
		. "$f .ff-el-form-control:focus{outline:2px solid #183A70;outline-offset:1px;border-color:#183A70}"
		. "$f .nsh-ff-note{margin:0;font-size:14px;line-height:1.6;color:#8A4B2A;background:#FBF4EC;border:1px solid #EAD7C0;border-radius:12px;padding:12px 14px}"
		. "$f .ff-el-tc{font-size:14px;color:#3A4A63}$f .ff-el-tc a{color:#183A70}"
		. "$f .ff-btn-submit{background:#183A70!important;color:#FFFFFF!important;border:0;padding:17px 30px;border-radius:100px;font-family:Manrope;font-weight:700;font-size:15px}"
		. "$f .ff-btn-submit:focus-visible{outline:2px solid #183A70;outline-offset:2px}"
		. "$f .ff_submit_btn_wrapper{margin-bottom:0}"
		. "$f .nsh-ff-info{margin:0;font-size:14.5px;line-height:1.65;color:#102A4C;background:#EEF3FA;border:1px solid #C9D7EA;border-radius:12px;padding:14px 16px}"
		. "$f .nsh-ff-stop{margin:0;font-size:15px;line-height:1.65;color:#7A3B12;background:#FBF1E6;border:1px solid #E9C9A6;border-radius:12px;padding:14px 16px}$f .nsh-ff-stop a{color:inherit;font-weight:700}"
		. "$f .ff-el-group:has(input[name=patienttype]) .ff-el-input--content{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:10px}"
		. "$f .ff-el-group:has(input[name=patienttype]) .ff-el-form-check-label{border-radius:14px;flex-direction:column;align-items:flex-start;gap:3px;height:100%;box-sizing:border-box;padding:13px 16px;width:100%}"
		. "$f .nsh-sub{display:block;font-size:13px;font-weight:500;line-height:1.45;opacity:.85}"
		. "$f:has(input[name=patienttype][value=Henvist]:checked) .ff_submit_btn_wrapper,$f:has(input[name=patienttype]):not(:has(input[name=patienttype]:checked)) .ff_submit_btn_wrapper{display:none}"
		. ".nsh-henv{margin:10px 0 0;font-size:13px;line-height:1.5;opacity:.85;flex-basis:100%;width:100%}.nsh-henv a{color:inherit;text-decoration:underline}";
	$css .= (string) get_option( 'nordic_css', '' );
	echo '<style id="nordic-tillaeg">' . $css . "</style>\n";
}, 99 );

/* Kort linje under knapper til en bestemt side (fx "Henvist af egen læge? Ring ..."). Option nordic_btn_note = [href-del, html]. Ikke i sidehovedet. */
add_action( 'wp_footer', function () {
	$n = get_option( 'nordic_btn_note' ); if ( ! is_array( $n ) || empty( $n[0] ) ) { return; }
	echo '<script>(function(){var h=' . wp_json_encode( (string) $n[0] ) . ',t=' . wp_json_encode( wp_kses_post( (string) $n[1] ) ) . ',seen=[];document.querySelectorAll("a[href*=\'"+h+"\']").forEach(function(a){if(!a.matches(".e-button,.e-button-base,.elementor-button,.ns-btn")||a.matches(".ns-link")||a.closest("header,.elementor-location-header,[data-elementor-type=header]"))return;var p=a.parentElement;if(!p||seen.indexOf(p)>-1)return;seen.push(p);var e=document.createElement("p");e.className="nsh-henv";e.innerHTML=t;if(getComputedStyle(p).display.indexOf("flex")>-1&&p.children.length>1&&!p.matches(".elementor-widget-container")){p.style.flexWrap="wrap";p.appendChild(e);}else{a.insertAdjacentElement("afterend",e);}});})();</script>' . "\n";
}, 98 );

/* Fluent Forms: afvis afsendelse, når et bestemt svar er valgt (fx henviste patienter, der skal ringe). Option nordic_ff_block = [[form_id, felt, værdi, besked], ...] */
add_filter( 'fluentform/validation_errors', function ( $errors, $data, $form, $fields ) {
	foreach ( (array) get_option( 'nordic_ff_block', array() ) as $b ) {
		if ( (int) $b[0] === (int) $form->id && isset( $data[ $b[1] ] ) && (string) $data[ $b[1] ] === (string) $b[2] ) { $errors[ $b[1] ] = array( (string) $b[3] ); }
	}
	return $errors;
}, 10, 4 );

/* Interaktive dele (risikotest og T-score), kun på sites, der har filen */
if ( is_readable( __DIR__ . '/interaktiv.php' ) ) { require_once __DIR__ . '/interaktiv.php'; }

if ( ! is_readable( __DIR__ . '/plan.enc' ) ) { return; }

/* Midlertidig forhåndsvisning bag vedligeholdelsestilstand: kun med cookien nordic_preview = nøglen (kun mens plan.enc findes). */
add_action( 'plugins_loaded', function () {
	if ( empty( $_COOKIE['nordic_preview'] ) ) { return; }
	$enc = json_decode( (string) file_get_contents( __DIR__ . '/plan.enc' ), true );
	if ( ! is_array( $enc ) || ! hash_equals( (string) $enc['check'], hash( 'sha256', (string) $_COOKIE['nordic_preview'] ) ) ) { return; }
	add_action( 'init', function () {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
		if ( $admins ) { wp_set_current_user( $admins[0]->ID ); }
	}, 0 );
	add_filter( 'show_admin_bar', '__return_false', 99 );
}, 1 );

/*
 * Kaldes med POST til /?nordic_import=1. Brødteksten er nøglen (hex). Planen (plan.enc) er krypteret med AES-256-CBC.
 * Hvert kald udfører trin, til der er gået ca. 20 sekunder, og svarer med status som JSON.
 * Tilstand gemmes i optionen nordic_import_state. POST /?nordic_import=reset nulstiller tilstanden.
 */
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_GET['nordic_import'] ) ) { return; }
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	$key_hex = trim( (string) file_get_contents( 'php://input' ) );
	$file = __DIR__ . '/plan.enc';
	if ( ! is_readable( $file ) ) { echo wp_json_encode( array( 'error' => 'ingen plan' ) ); exit; }
	$enc = json_decode( file_get_contents( $file ), true );
	if ( ! is_array( $enc ) || ! hash_equals( (string) $enc['check'], hash( 'sha256', $key_hex ) ) ) { status_header( 403 ); echo '{"error":"forkert noegle"}'; exit; }
	$plain = openssl_decrypt( base64_decode( $enc['ct'] ), 'aes-256-cbc', hex2bin( $key_hex ), OPENSSL_RAW_DATA, base64_decode( $enc['iv'] ) );
	$plan = json_decode( (string) $plain, true );
	if ( ! is_array( $plan ) ) { echo '{"error":"plan kan ikke laeses"}'; exit; }
	if ( 'reset' === $_GET['nordic_import'] ) { delete_option( 'nordic_import_state' ); echo '{"reset":true}'; exit; }
	if ( 'export' === $_GET['nordic_import'] ) {
		// Header/footer med klasser og variabler, til kopiering til et andet Nordic-site (samme format som Specialklinikkens eksport).
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
		wp_set_current_user( $admins[0]->ID );
		$st0 = get_option( 'nordic_import_state', array() );
		$o = array( 'classes' => nordic_imp_ability( 'elementor/read-resource', array( 'uri' => 'elementor://global-classes' ) ),
			'vars' => nordic_imp_ability( 'elementor/read-resource', array( 'uri' => 'elementor://global-variables' ) ), 'posts' => array() );
		foreach ( array( 'hf:type_header', 'hf:type_footer' ) as $k ) {
			if ( empty( $st0['vars'][ $k ] ) ) { continue; }
			$pid = (int) $st0['vars'][ $k ]; $m = array();
			foreach ( array( '_elementor_data', '_elementor_page_settings', '_elementor_template_type', '_elementor_edit_mode', '_elementor_version', '_wp_page_template', 'ehf_target_include_locations', 'ehf_target_exclude_locations', 'ehf_target_user_roles', 'ehf_template_type' ) as $mk ) { $m[ $mk ] = get_post_meta( $pid, $mk, true ); }
			$o['posts'][ $pid ] = array( 'post_title' => get_the_title( $pid ), 'meta' => $m );
		}
		echo wp_json_encode( $o ); exit;
	}
	if ( 'dump' === $_GET['nordic_import'] ) {
		// Viser header/footer-data, så rettelser kan beregnes præcist.
		$st0 = get_option( 'nordic_import_state', array() );
		$o = array();
		foreach ( (array) ( $st0['vars'] ?? array() ) as $k => $v ) { if ( 0 === strpos( $k, 'hf:' ) ) { $o[ $k ] = get_post_meta( (int) $v, '_elementor_data', true ); } }
		echo wp_json_encode( $o ); exit;
	}

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
	if ( ! $admins ) { echo '{"error":"ingen administrator"}'; exit; }
	wp_set_current_user( $admins[0]->ID );
	@set_time_limit( 120 );

	$st = get_option( 'nordic_import_state', array( 'done' => array(), 'vars' => array(), 'log' => array() ) );
	$start = microtime( true );
	$ran = array();
	foreach ( $plan['ops'] as $op ) {
		if ( isset( $st['done'][ $op['id'] ] ) ) { continue; }
		if ( microtime( true ) - $start > 20 ) { break; }
		try {
			$res = nordic_imp_run( $op, $st );
		} catch ( Throwable $e ) {
			$res = array( 'error' => $e->getMessage() );
		}
		if ( isset( $res['error'] ) ) {
			$st['log'][] = $op['id'] . ': ' . ( is_string( $res['error'] ) ? $res['error'] : wp_json_encode( $res['error'] ) );
			update_option( 'nordic_import_state', $st, false );
			echo wp_json_encode( array( 'stopped' => $op['id'], 'error' => $res['error'], 'done' => count( $st['done'] ), 'total' => count( $plan['ops'] ), 'ran' => $ran ) );
			exit;
		}
		$st['done'][ $op['id'] ] = $res['summary'] ?? true;
		$ran[] = $op['id'];
		update_option( 'nordic_import_state', $st, false );
	}
	echo wp_json_encode( array( 'done' => count( $st['done'] ), 'total' => count( $plan['ops'] ), 'ran' => $ran, 'res' => array_intersect_key( $st['done'], array_flip( $ran ) ), 'vars' => $st['vars'], 'log' => array_slice( $st['log'], -10 ) ) );
	exit;
}, 1 );

function nordic_imp_ability( $name, $input ) {
	$a = wp_get_ability( $name );
	if ( ! $a ) { return new WP_Error( 'noability', 'mangler ability ' . $name ); }
	return $a->execute( $input );
}

/* Erstatter {{navn}} i strenge med værdier fra tilstanden (fx side-id'er). */
function nordic_imp_subst( $v, $vars ) {
	if ( is_string( $v ) ) {
		if ( preg_match( '/^\{\{([\w.:-]+)\}\}$/', $v, $m ) && isset( $vars[ $m[1] ] ) ) { return $vars[ $m[1] ]; }
		return preg_replace_callback( '/\{\{([\w.:-]+)\}\}/', function ( $m ) use ( $vars ) { return isset( $vars[ $m[1] ] ) ? $vars[ $m[1] ] : $m[0]; }, $v );
	}
	if ( is_array( $v ) ) { foreach ( $v as $k => $x ) { $v[ $k ] = nordic_imp_subst( $x, $vars ); } }
	return $v;
}

function nordic_imp_ids( $resolved ) {
	preg_match_all( '/configuration-id="([^"]+)" id="([^"]+)"/', (string) $resolved, $m, PREG_SET_ORDER );
	$o = array();
	foreach ( $m as $x ) { $o[ $x[1] ] = $x[2]; }
	return $o;
}

function nordic_imp_build( $post_id, $parent, $part, $mode = 'append' ) {
	$in = array( 'post_id' => (int) $post_id, 'xml_structure' => $part['xml_structure'], 'parent_id' => (string) $parent, 'mode' => $mode );
	foreach ( array( 'element_config', 'style', 'classes' ) as $k ) { if ( ! empty( $part[ $k ] ) ) { $in[ $k ] = $part[ $k ]; } }
	$r = nordic_imp_ability( 'elementor/build-composition', $in );
	if ( is_wp_error( $r ) ) { return $r; }
	if ( empty( $r['success'] ) ) { return new WP_Error( 'build', wp_json_encode( $r ) ); }
	// En udgivet side gemmer ændringer som autosave; udgiv straks, så næste kald ser dem.
	if ( 'publish' === get_post_status( $post_id ) ) { nordic_imp_ability( 'elementor/publish-document', array( 'post_id' => (int) $post_id ) ); }
	return nordic_imp_ids( $r['resolved_xml'] ?? '' );
}

/* Ny kopi af et element med nye id'er (id + endelse), også for lokale stil-id'er. */
function nordic_imp_clone( $e, $suf ) {
	$e['id'] = substr( $e['id'] . $suf, 0, 12 );
	if ( ! empty( $e['styles'] ) ) {
		$ns = array();
		foreach ( $e['styles'] as $sid => $sv ) {
			$nid = $sid . $suf; $sv['id'] = $nid; $ns[ $nid ] = $sv;
			if ( isset( $e['settings']['classes']['value'] ) ) {
				foreach ( $e['settings']['classes']['value'] as $i => $c ) { if ( $c === $sid ) { $e['settings']['classes']['value'][ $i ] = $nid; } }
			}
		}
		$e['styles'] = $ns;
	}
	foreach ( (array) ( $e['elements'] ?? array() ) as $i => $c ) { $e['elements'][ $i ] = nordic_imp_clone( $c, $suf ); }
	return $e;
}

function nordic_imp_walk( &$list, $o, &$hit ) {
	foreach ( $list as $i => &$e ) {
		if ( $e['id'] === $o[1] ) {
			$hit = true;
			switch ( $o[0] ) {
				case 'text': $e['settings'][ $o[2] ] = array( '$$type' => 'escaped-html', 'value' => $o[3] ); break;
				case 'set': $e['settings'][ $o[2] ] = $o[3]; break;
				case 'url': $e['settings']['link']['value']['destination'] = array( '$$type' => 'url', 'value' => $o[2] ); break;
				case 'img':
					$src = array( 'url' => array( '$$type' => 'url', 'value' => $o[2] ) );
					if ( isset( $e['settings']['image']['value']['src']['value']['alt'] ) ) { $src['alt'] = $e['settings']['image']['value']['src']['value']['alt']; }
					$e['settings']['image']['value']['src'] = array( '$$type' => 'image-src', 'value' => $src ); break;
				case 'unclass':
					$e['settings']['classes']['value'] = array_values( array_diff( $e['settings']['classes']['value'], array( $o[2] ) ) );
					unset( $e['styles'][ $o[2] ] ); break;
				case 'style': // [style, id, stil-id, stilobjekt]
					$e['styles'][ $o[2] ] = $o[3];
					$e['settings']['classes']['value'][] = $o[2]; break;
				case 'dup': array_splice( $list, $i + 1, 0, array( nordic_imp_clone( $e, $o[2] ) ) ); return;
			}
			return;
		}
		if ( ! empty( $e['elements'] ) ) { nordic_imp_walk( $e['elements'], $o, $hit ); if ( $hit ) { return; } }
	}
}

/* ---- Lancering: dev-site -> live-domæne ----
 * sr       : søg/erstat i databasen (dry=true tæller kun). Serialiserede værdier håndteres korrekt.
 * golive   : backup af alle tabeller (prefix bk_), søg/erstat, Elementor-CSS ryddes, synlig for søgemaskiner,
 *            og til sidst byttes mapperne: live public_html -> public_html_gammel_<tid>, dev public_html -> live public_html.
 * rollback : bytter mapperne tilbage og gendanner tabellerne fra bk_ (køres fra live-domænet efter golive).
 */
function nordic_imp_sr_val( $v, $from, $to ) {
	if ( is_string( $v ) ) {
		if ( is_serialized( $v ) && false !== ( $u = @unserialize( $v, array( 'allowed_classes' => false ) ) ) ) {
			return serialize( nordic_imp_sr_val( $u, $from, $to ) );
		}
		return str_replace( $from, $to, $v );
	}
	if ( is_array( $v ) ) { foreach ( $v as $k => $x ) { $v[ $k ] = nordic_imp_sr_val( $x, $from, $to ); } return $v; }
	return $v;
}
function nordic_imp_sr( $from, $to, $dry ) {
	global $wpdb;
	$n = array();
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	foreach ( $tables as $t ) {
		$cols = $wpdb->get_results( "SHOW COLUMNS FROM `$t`", ARRAY_A );
		$pk = null; $txt = array();
		foreach ( $cols as $c ) {
			if ( 'PRI' === $c['Key'] && ! $pk ) { $pk = $c['Field']; }
			if ( preg_match( '/char|text|blob/i', $c['Type'] ) ) { $txt[] = $c['Field']; }
		}
		if ( ! $pk || ! $txt ) { continue; }
		foreach ( $txt as $col ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT `$pk` AS k, `$col` AS v FROM `$t` WHERE `$col` LIKE %s", '%' . $wpdb->esc_like( $from ) . '%' ), ARRAY_A );
			if ( ! $rows ) { continue; }
			$n[ "$t.$col" ] = count( $rows );
			if ( $dry ) { continue; }
			foreach ( $rows as $r ) {
				$nv = nordic_imp_sr_val( $r['v'], $from, $to );
				if ( $nv !== $r['v'] ) { $wpdb->update( $t, array( $col => $nv ), array( $pk => $r['k'] ) ); }
			}
		}
	}
	return $n;
}
function nordic_imp_golive( $fn, $op ) {
	global $wpdb;
	@set_time_limit( 300 );
	$from = $op['from']; $to = $op['to'];
	if ( 'sr' === $fn ) { return array( 'summary' => nordic_imp_sr( $from, $to, ! empty( $op['dry'] ) ) ); }
	$base = '/home/' . $op['user'] . '/domains/';
	$src = $base . $op['src_domain'] . '/public_html';
	$dst = $base . $op['dst_domain'] . '/public_html';
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	if ( 'rollback' === $fn ) {
		$old = $op['old_dir'];
		if ( ! is_dir( $old ) ) { return array( 'error' => 'gammel mappe findes ikke: ' . $old ); }
		foreach ( $tables as $t ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', 'bk_' . $t ) ) ) {
				$wpdb->query( "DELETE FROM `$t`" ); $wpdb->query( "INSERT INTO `$t` SELECT * FROM `bk_$t`" );
			}
		}
		if ( ! rename( $dst, $src ) ) { return array( 'error' => 'kunne ikke flytte live tilbage til dev' ); }
		if ( ! rename( $old, $dst ) ) { return array( 'error' => 'kunne ikke gendanne gammel live-mappe' ); }
		return array( 'summary' => 'rullet tilbage' );
	}
	// golive
	if ( ! is_dir( $src ) || ! is_dir( $dst ) ) { return array( 'error' => 'mapper mangler' ); }
	if ( realpath( ABSPATH ) !== realpath( $src ) ) { return array( 'error' => 'skal køres fra dev-sitet' ); }
	foreach ( $tables as $t ) {
		$wpdb->query( "DROP TABLE IF EXISTS `bk_$t`" );
		$wpdb->query( "CREATE TABLE `bk_$t` LIKE `$t`" );
		$wpdb->query( "INSERT INTO `bk_$t` SELECT * FROM `$t`" );
	}
	$n = nordic_imp_sr( $from, $to, false );
	update_option( 'blog_public', '1' );
	if ( class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
	foreach ( array( 'wp-config.php', '.htaccess' ) as $f ) {
		$p = $src . '/' . $f;
		if ( is_writable( $p ) ) { $c = file_get_contents( $p ); if ( false !== strpos( $c, $from ) ) { file_put_contents( $p, str_replace( $from, $to, $c ) ); } }
	}
	wp_cache_flush();
	$old = $dst . '_gammel_' . gmdate( 'Ymd_His' );
	if ( ! rename( $dst, $old ) ) { return array( 'error' => 'kunne ikke flytte gammel live-mappe' ); }
	if ( ! rename( $src, $dst ) ) { rename( $old, $dst ); return array( 'error' => 'kunne ikke flytte dev til live (gammel live gendannet)' ); }
	@mkdir( $src );
	@file_put_contents( $src . '/index.php', '<?php header("Location: https://' . $to . '/", true, 301); exit;' );
	return array( 'summary' => array( 'replaced' => $n, 'old_dir' => $old, 'tables' => count( $tables ) ) );
}

function nordic_imp_run( $op, &$st ) {
	$fn = $op['fn'] ?? 'ability';
	if ( ! empty( $op['host'] ) && false === strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), $op['host'] ) ) { return array( 'summary' => 'sprunget over (andet site)' ); }
	if ( 'proscan' === $fn ) {
		// Kun læsning: Pro-afhængige indstillinger i alle udgivne Elementor-indlæg, sidernes indstillinger og kittet.
		global $wpdb; $o = array(); $rx = '/^(custom_css|sticky|sticky_offset|sticky_on|sticky_parent|motion_fx_.+|_attributes|e_display_conditions|_element_custom_breakpoints)$/';
		$rows = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_title FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" );
		foreach ( $rows as $r ) {
			$t = json_decode( (string) get_post_meta( $r->ID, '_elementor_data', true ), true );
			$walk = function ( $els ) use ( &$walk, &$o, $r, $rx ) { foreach ( (array) $els as $e ) { foreach ( (array) ( $e['settings'] ?? array() ) as $k => $v ) { if ( preg_match( $rx, (string) $k ) && '' !== $v && array() !== $v && null !== $v && 'no' !== $v ) { $o['el'][] = $r->ID . ' ' . $e['id'] . ' ' . ( $e['widgetType'] ?? $e['elType'] ) . ' ' . $k . '=' . mb_substr( is_string( $v ) ? $v : wp_json_encode( $v ), 0, 40 ); } } if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); } } };
			$walk( $t );
			$ps = get_post_meta( $r->ID, '_elementor_page_settings', true );
			if ( is_array( $ps ) && ! empty( $ps['custom_css'] ) ) { $o['page'][] = $r->ID . ' ' . $r->post_title . ' ' . strlen( $ps['custom_css'] ); }
		}
		$kit = (int) get_option( 'elementor_active_kit' ); $ks = get_post_meta( $kit, '_elementor_page_settings', true );
		$o['kit'] = array( 'id' => $kit, 'custom_css_len' => is_array( $ks ) ? strlen( (string) ( $ks['custom_css'] ?? '' ) ) : 0 );
		return array( 'summary' => $o );
	}
	if ( 'depro' === $fn ) {
		// Gør sider uafhængige af Elementor Pro: galleri -> billedgitter, indlejret karrusel -> gitter, Pro-CSS og sticky -> option nordic_free_css.
		global $wpdb; $res = array(); $all = (array) get_option( 'nordic_free_css', array() );
		$ids = 'all' === ( $op['posts'] ?? 'all' ) ? $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" ) : (array) $op['posts'];
		$nid = function () { return substr( md5( wp_generate_password( 12, false ) . microtime() ), 0, 7 ); };
		foreach ( $ids as $pid ) {
			$pid = (int) $pid; $raw = (string) get_post_meta( $pid, '_elementor_data', true ); $tree = json_decode( $raw, true );
			if ( ! is_array( $tree ) ) { continue; }
			$css = ''; $n = array( 'gal' => 0, 'car' => 0, 'css' => 0, 'sticky' => 0 );
			$walk = function ( &$els ) use ( &$walk, &$css, &$n, $pid, $nid ) {
				foreach ( $els as &$e ) {
					$st = is_array( $e['settings'] ?? null ) ? $e['settings'] : array();
					$sel = '.elementor-' . $pid . ' .elementor-element.elementor-element-' . $e['id'];
					if ( ! empty( $st['custom_css'] ) && is_string( $st['custom_css'] ) ) { $css .= str_replace( 'selector', $sel, $st['custom_css'] ) . "\n"; $n['css']++; }
					if ( ! empty( $st['sticky'] ) && in_array( $st['sticky'], array( 'top', 'bottom' ), true ) ) {
						$off = (int) ( $st['sticky_offset'] ?? 0 ); $on = (array) ( $st['sticky_on'] ?? array( 'desktop', 'tablet' ) );
						$css .= '@media(min-width:' . ( in_array( 'tablet', $on, true ) ? '768' : '1025' ) . 'px){' . $sel . '{position:sticky;' . $st['sticky'] . ':' . $off . 'px;align-self:flex-start;z-index:2}}' . "\n"; $n['sticky']++;
					}
					$w = $e['widgetType'] ?? '';
					if ( 'gallery' === $w ) {
						$c = (int) ( $st['columns'] ?? 4 ); $ct = (int) ( $st['columns_tablet'] ?? 2 ); $cm = (int) ( $st['columns_mobile'] ?? 1 ); $ar = str_replace( ':', '-', (string) ( $st['aspect_ratio'] ?? '3:2' ) );
						$kids = array();
						foreach ( (array) ( $st['gallery'] ?? array() ) as $im ) {
							$is = array( 'image' => array( 'id' => (int) ( $im['id'] ?? 0 ), 'url' => (string) ( $im['url'] ?? '' ), 'alt' => '', 'source' => 'library' ), 'image_size' => (string) ( $st['thumbnail_image_size'] ?? 'full' ), 'link_to' => 'file', 'open_lightbox' => 'yes' );
							if ( ! empty( $st['image_border_radius'] ) ) { $is['image_border_radius'] = $st['image_border_radius']; }
							$kids[] = array( 'id' => $nid(), 'elType' => 'widget', 'widgetType' => 'image', 'settings' => $is, 'elements' => array(), 'isInner' => false );
						}
						$cs = array( 'content_width' => 'full', 'css_classes' => 'nd-gal nd-c' . $c . ' nd-ct' . $ct . ' nd-cm' . $cm . ' nd-ar-' . $ar );
						foreach ( array( '_margin' => 'margin', '_margin_tablet' => 'margin_tablet', '_margin_mobile' => 'margin_mobile' ) as $a => $b ) { if ( ! empty( $st[ $a ] ) ) { $cs[ $b ] = $st[ $a ]; } }
						$e = array( 'id' => $e['id'], 'elType' => 'container', 'settings' => $cs, 'elements' => $kids, 'isInner' => true );
						$n['gal']++; continue;
					}
					if ( 'nested-carousel' === $w ) {
						$bg = (string) ( $st['content_background_color'] ?? '' ); $kids = (array) ( $e['elements'] ?? array() );
						foreach ( $kids as &$k ) { if ( $bg && empty( $k['settings']['background_background'] ) ) { $k['settings'] = (array) ( $k['settings'] ?? array() ); $k['settings']['background_background'] = 'classic'; $k['settings']['background_color'] = $bg; } } unset( $k );
						$cs = array( 'content_width' => 'full', 'css_classes' => 'nd-tgrid' );
						foreach ( array( '_margin' => 'margin', '_padding' => 'padding' ) as $a => $b ) { if ( ! empty( $st[ $a ] ) ) { $cs[ $b ] = $st[ $a ]; } }
						$e = array( 'id' => $e['id'], 'elType' => 'container', 'settings' => $cs, 'elements' => $kids, 'isInner' => true );
						$n['car']++; continue;
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
				unset( $e );
			};
			$walk( $tree );
			$css = str_ireplace( '</style', '', $css );
			if ( $css ) { $all[ $pid ] = $css; } else { unset( $all[ $pid ] ); }
			if ( $n['gal'] || $n['car'] ) {
				if ( empty( $op['dry'] ) ) { update_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) ); foreach ( array( '_elementor_css', '_elementor_element_cache', '_elementor_page_assets' ) as $mk ) { delete_post_meta( $pid, $mk ); } }
			}
			if ( array_sum( $n ) ) { $res[ $pid ] = $n; }
		}
		if ( empty( $op['dry'] ) ) { update_option( 'nordic_free_css', $all, false ); }
		return array( 'summary' => $res );
	}
	if ( 'depro_hf' === $fn ) {
		// Kopiér Pro-header/-footer til gratis Elementor-skabeloner. Pro-menu -> [nordic_menu].
		$out = array(); $map = array( 'h' => (int) $op['h'], 'f' => (int) $op['f'] ); $opt = (array) get_option( 'nordic_free_hf', array() );
		foreach ( $map as $k => $src ) {
			$tree = json_decode( (string) get_post_meta( $src, '_elementor_data', true ), true ); if ( ! is_array( $tree ) ) { return array( 'error' => 'ingen data i ' . $src ); }
			$walk = function ( &$els ) use ( &$walk ) { foreach ( $els as &$e ) { if ( 'nav-menu' === ( $e['widgetType'] ?? '' ) ) { $st = (array) $e['settings']; $keep = array(); foreach ( $st as $a => $b ) { if ( 0 === strpos( $a, '_' ) && '__globals__' !== $a ) { $keep[ $a ] = $b; } } $keep['shortcode'] = '[nordic_menu menu="' . esc_attr( $st['menu'] ?? 'main-menu' ) . '"]'; $e = array( 'id' => $e['id'], 'elType' => 'widget', 'widgetType' => 'shortcode', 'settings' => $keep, 'elements' => array() ); continue; } if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); } } unset( $e ); };
			$walk( $tree );
			if ( ! empty( $op['dry'] ) ) { $out[ $k ] = 'ok'; continue; }
			$key = 'nd_free_' . $k;
			$ex = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'any', 'meta_key' => '_nordic_key', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids' ) );
			$pid = $ex ? (int) $ex[0] : wp_insert_post( array( 'post_type' => 'elementor_library', 'post_title' => 'h' === $k ? 'Header (uden Pro)' : 'Footer (uden Pro)', 'post_status' => 'publish' ) );
			update_post_meta( $pid, '_nordic_key', $key ); update_post_meta( $pid, '_elementor_template_type', 'section' ); update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
			wp_set_object_terms( $pid, 'section', 'elementor_library_type' );
			$ps = get_post_meta( $src, '_elementor_page_settings', true ); if ( $ps ) { update_post_meta( $pid, '_elementor_page_settings', $ps ); }
			update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) ); update_post_meta( $pid, '_elementor_version', get_post_meta( $src, '_elementor_version', true ) );
			foreach ( array( '_elementor_css', '_elementor_element_cache', '_elementor_page_assets' ) as $mk ) { delete_post_meta( $pid, $mk ); }
			$opt[ $k ] = $pid; $out[ $k ] = $pid;
		}
		if ( empty( $op['dry'] ) ) { update_option( 'nordic_free_hf', $opt, false ); }
		return array( 'summary' => $out );
	}
	if ( 'psscan' === $fn ) {
		global $wpdb; $o = array();
		$ids = $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" );
		foreach ( $ids as $pid ) { $ps = get_post_meta( $pid, '_elementor_page_settings', true ); $ps = is_array( $ps ) ? $ps : array();
			$o[ $pid ] = array( 't' => get_post_type( $pid ) . ':' . get_the_title( $pid ), 'hide' => $ps['hide_title'] ?? '', 'css' => strlen( (string) ( $ps['custom_css'] ?? '' ) ), 'tpl' => get_post_meta( $pid, '_wp_page_template', true ) ); }
		return array( 'summary' => $o );
	}
	if ( 'psset' === $fn ) {
		$o = array();
		foreach ( (array) $op['posts'] as $pid ) { $pid = (int) $pid; $ps = get_post_meta( $pid, '_elementor_page_settings', true ); $ps = is_array( $ps ) ? $ps : array();
			foreach ( (array) $op['set'] as $k => $v ) { $ps[ $k ] = $v; }
			update_post_meta( $pid, '_elementor_page_settings', wp_slash( $ps ) ); delete_post_meta( $pid, '_elementor_css' ); $o[ $pid ] = 'ok'; }
		do_action( 'litespeed_purge_all' );
		return array( 'summary' => $o );
	}
	if ( 'revrestore' === $fn ) {
		// Gendan titel og indhold fra seneste revision, der afviger fra det nuværende (fortryd en mkpage-overskrivning).
		$pid = (int) $op['post']; $cur = get_post( $pid ); if ( ! $cur ) { return array( 'error' => 'ingen side' ); }
		foreach ( wp_get_post_revisions( $pid ) as $rv ) {
			if ( $rv->post_content !== $cur->post_content || $rv->post_title !== $cur->post_title ) {
				wp_update_post( wp_slash( array( 'ID' => $pid, 'post_title' => $rv->post_title, 'post_content' => $rv->post_content ) ) );
				return array( 'summary' => 'gendannet: ' . $rv->post_title . ' (' . strlen( $rv->post_content ) . ' tegn)' );
			}
		}
		return array( 'summary' => 'ingen ældre revision' );
	}
	if ( 'pcdb' === $fn ) {
		// Ret indhold/status direkte i databasen (uden wp_update_post, som afviser sider med en skabelon, der ikke er registreret i denne forespørgsel).
		global $wpdb; $log = array();
		foreach ( (array) $op['set'] as $x ) { $pid = (int) $x['id']; $f = array(); foreach ( array( 'post_content', 'post_status', 'post_title' ) as $k ) { if ( isset( $x[ $k ] ) ) { $f[ $k ] = $x[ $k ]; } }
			$log[] = $pid . ': ' . (int) $wpdb->update( $wpdb->posts, $f, array( 'ID' => $pid ) ); clean_post_cache( $pid ); }
		return array( 'summary' => $log );
	}
	if ( 'elbtn' === $fn ) {
		// Sæt tekst og/eller link på klassiske knap-elementer: b = [[post, id, tekst|null, url|null], ...]. Backup pr. indlæg.
		$log = array(); $by = array(); foreach ( (array) $op['b'] as $r ) { $by[ (int) $r[0] ][ $r[1] ] = $r; }
		foreach ( $by as $pid => $want ) {
			$raw = (string) get_post_meta( $pid, '_elementor_data', true ); $tree = json_decode( $raw, true ); $hit = 0;
			$walk = function ( &$els ) use ( &$walk, $want, &$log, &$hit, $pid ) {
				foreach ( $els as &$e ) {
					if ( isset( $want[ $e['id'] ] ) ) { $w = $want[ $e['id'] ];
						$old = ( $e['settings']['text'] ?? '?' ) . ' -> ' . ( $e['settings']['link']['url'] ?? '?' );
						if ( null !== $w[2] ) { $e['settings']['text'] = $w[2]; }
						if ( null !== $w[3] ) { if ( ! isset( $e['settings']['link'] ) || ! is_array( $e['settings']['link'] ) ) { $e['settings']['link'] = array(); } $e['settings']['link']['url'] = $w[3]; $e['settings']['link']['is_external'] = ''; }
						$log[] = $pid . '/' . $e['id'] . ': ' . $old . '  =>  ' . ( $e['settings']['text'] ?? '' ) . ' -> ' . ( $e['settings']['link']['url'] ?? '' ); $hit++; }
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $tree );
			if ( $hit ) { if ( ! metadata_exists( 'post', $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); } update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) ); delete_post_meta( $pid, '_elementor_css' ); }
		}
		return array( 'summary' => $log );
	}
	if ( 'devmail' === $fn ) {
		// Kun testmiljø: læs de seneste loggede mails (nordic_dev_mail) med emne, der matcher et mønster.
		if ( false === strpos( (string) home_url(), '//dev.' ) ) { return array( 'error' => 'kun dev' ); }
		$o = array(); foreach ( (array) get_option( 'nordic_dev_mail', array() ) as $m ) { if ( preg_match( '/' . preg_quote( (string) $op['subject'], '/' ) . '/i', (string) $m['subject'] ) ) { $o[] = array( 'at' => $m['at'], 'to' => $m['to'], 'subject' => $m['subject'], 'body' => $m['body'] ); if ( count( $o ) >= (int) ( $op['n'] ?? 2 ) ) { break; } } }
		return array( 'summary' => $o );
	}
	if ( 'nbmail' === $fn ) {
		// Kun testmiljø: send (log) en bookingmail igen for en booking, fx bekræftelsen.
		if ( false === strpos( (string) home_url(), '//dev.' ) || ! function_exists( 'nb_get' ) ) { return array( 'error' => 'kun dev' ); }
		$b = nb_get( 'id', (int) $op['b'] ); $f = 'nb_mail_' . preg_replace( '/[^a-z_]/', '', (string) $op['kind'] );
		if ( ! $b || ! function_exists( $f ) ) { return array( 'error' => 'ingen booking eller mail' ); }
		return array( 'summary' => $f( $b ) ? 'sendt' : 'fejl' );
	}
	if ( 'elcache' === $fn ) { if ( class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); } do_action( 'litespeed_purge_all' ); return array( 'summary' => 'cache ryddet' ); }
	if ( 'users' === $fn ) { $o = array(); foreach ( get_users( array( 'role__in' => array( 'administrator', 'editor' ) ) ) as $u ) { $o[] = $u->user_login . ' | ' . $u->user_email . ' | ' . implode( ',', $u->roles ); } return array( 'summary' => $o ); }
	if ( 'pwreset' === $fn ) {
		// Send WordPress' egen mail med link til ny adgangskode til brugerens registrerede e-mail. Linket returneres ikke.
		$err = ''; add_action( 'wp_mail_failed', function ( $e ) use ( &$err ) { $err = $e->get_error_message(); } );
		$r = retrieve_password( (string) $op['login'] );
		return array( 'summary' => true === $r ? ( $err ? 'mail fejlede: ' . $err : 'mail sendt' ) : ( is_wp_error( $r ) ? 'fejl: ' . $r->get_error_message() : 'ukendt' ) );
	}
	if ( 'devdiag' === $fn ) {
		// Kun læsning: hvad kræver login på forsiden, og hvordan sendes mail (uden hemmeligheder).
		global $wpdb; $o = array();
		$o['mu'] = array_keys( get_mu_plugins() ); $o['plugins'] = get_option( 'active_plugins' );
		$fs = get_option( 'fluentmail-settings' ); $o['fluent'] = is_array( $fs ) ? array( 'default' => $fs['misc']['default_connection'] ?? '', 'conns' => array_map( function ( $c ) { return ( $c['provider_settings']['provider'] ?? '' ) . ' ' . ( $c['provider_settings']['sender_email'] ?? '' ); }, (array) ( $fs['connections'] ?? array() ) ) ) : null;
		$t = $wpdb->prefix . 'fsmpt_email_logs'; if ( $wpdb->get_var( "SHOW TABLES LIKE '$t'" ) ) { $o['maillog'] = $wpdb->get_results( "SELECT created_at, status, subject, response FROM $t ORDER BY id DESC LIMIT 3", ARRAY_A ); }
		$cb = array(); foreach ( array( 'template_redirect', 'init', 'wp' ) as $h ) { global $wp_filter; if ( isset( $wp_filter[ $h ] ) ) { foreach ( $wp_filter[ $h ]->callbacks as $pr => $fns ) { foreach ( $fns as $k => $f ) { $fn2 = $f['function']; $cb[] = $h . ' ' . $pr . ' ' . ( is_string( $fn2 ) ? $fn2 : ( is_array( $fn2 ) ? ( is_object( $fn2[0] ) ? get_class( $fn2[0] ) : $fn2[0] ) . '::' . $fn2[1] : 'closure' ) ); } } } }
		$o['hooks'] = $cb; $o['blog_public'] = get_option( 'blog_public' );
		return array( 'summary' => $o );
	}
	if ( 'secaudit' === $fn ) {
		// Kun læsning: sikkerhedsrelevante indstillinger og alle brugere med e-mail og rolle.
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$u = array(); foreach ( get_users( array( 'fields' => 'all' ) ) as $x ) { $ap = class_exists( 'WP_Application_Passwords' ) ? count( WP_Application_Passwords::get_user_application_passwords( $x->ID ) ) : 0; $u[] = $x->ID . ' | ' . $x->user_login . ' | ' . $x->user_email . ' | ' . implode( ',', $x->roles ) . ' | ' . substr( $x->user_registered, 0, 10 ) . ' | app-pw:' . $ap; }
		$pl = array(); foreach ( get_plugins() as $f => $d ) { $pl[] = ( is_plugin_active( $f ) ? 'ON ' : 'off ' ) . $f . ' ' . $d['Version']; }
		$th = array(); foreach ( wp_get_themes() as $k => $t ) { $th[] = ( get_stylesheet() === $k ? 'ON ' : 'off ' ) . $k . ' ' . $t->get( 'Version' ); }
		$mu = array_keys( get_mu_plugins() );
		return array( 'summary' => array( 'site' => home_url(), 'wp' => get_bloginfo( 'version' ), 'php' => PHP_VERSION, 'admin_email' => get_option( 'admin_email' ), 'new_admin_email' => get_option( 'new_admin_email' ), 'users_can_register' => get_option( 'users_can_register' ), 'default_role' => get_option( 'default_role' ), 'file_edit_off' => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT, 'debug' => defined( 'WP_DEBUG' ) && WP_DEBUG, 'debug_display' => defined( 'WP_DEBUG_DISPLAY' ) ? WP_DEBUG_DISPLAY : null, 'xmlrpc' => apply_filters( 'xmlrpc_enabled', true ), 'auto_core' => defined( 'WP_AUTO_UPDATE_CORE' ) ? WP_AUTO_UPDATE_CORE : null, 'auto_plugins' => get_site_option( 'auto_update_plugins' ), 'users' => $u, 'plugins' => $pl, 'themes' => $th, 'mu' => $mu, 'blog_public' => get_option( 'blog_public' ), 'woo_email' => get_option( 'woocommerce_email_from_address' ), 'fluentmail_from' => ( get_option( 'fluentmail-settings' )['misc']['default_connection'] ?? null ) ) );
	}
	if ( 'rawel' === $fn ) {
		// Kun læsning: rå Elementor-data og udvalgte metadata for indlæg + tema og header/footer-plugins.
		$o = array( 'theme' => get_stylesheet(), 'template' => get_template(), 'plugins' => get_option( 'active_plugins' ), 'hfe' => array( 'compat' => get_option( 'hfe_compatibility_option' ) ) );
		foreach ( (array) $op['ids'] as $pid ) {
			$m = array(); foreach ( (array) get_post_meta( (int) $pid ) as $k => $v ) { if ( '_elementor_data' !== $k && 0 !== strpos( $k, '_nordic_bk' ) && 0 !== strpos( $k, '_elementor_css' ) ) { $m[ $k ] = $v[0]; } }
			$o[ $pid ] = array( 'title' => get_the_title( $pid ), 'type' => get_post_type( $pid ), 'status' => get_post_status( $pid ), 'meta' => $m, 'data' => json_decode( (string) get_post_meta( (int) $pid, '_elementor_data', true ), true ) );
		}
		return array( 'summary' => $o );
	}
	if ( 'setel' === $fn ) {
		// Erstat hele Elementor-data for et indlæg (backup gemmes). post, data (array).
		$pid = (int) $op['post']; $raw = (string) get_post_meta( $pid, '_elementor_data', true );
		if ( ! is_array( $op['data'] ) ) { return array( 'error' => 'data mangler' ); }
		if ( ! empty( $op['dry'] ) ) { return array( 'summary' => 'ville skrive ' . strlen( wp_json_encode( $op['data'] ) ) . ' tegn' ); }
		update_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) );
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $op['data'] ) ) ); delete_post_meta( $pid, '_elementor_css' );
		return array( 'summary' => 'skrevet ' . $pid );
	}
	if ( 'mkhf' === $fn ) {
		// Opret/opdater en skabelon (post_type, titel, status, meta, Elementor-data). key gør det idempotent.
		$ex = get_posts( array( 'post_type' => $op['ptype'], 'post_status' => 'any', 'meta_key' => '_nordic_key', 'meta_value' => $op['key'], 'numberposts' => 1, 'fields' => 'ids' ) );
		$pid = $ex ? (int) $ex[0] : wp_insert_post( array( 'post_type' => $op['ptype'], 'post_title' => $op['title'], 'post_status' => $op['status'] ?? 'publish' ) );
		if ( ! $pid || is_wp_error( $pid ) ) { return array( 'error' => 'kunne ikke oprette' ); }
		if ( $ex ) { wp_update_post( array( 'ID' => $pid, 'post_title' => $op['title'], 'post_status' => $op['status'] ?? 'publish' ) ); }
		update_post_meta( $pid, '_nordic_key', $op['key'] );
		foreach ( (array) ( $op['meta'] ?? array() ) as $k => $v ) { update_post_meta( $pid, $k, $v ); }
		if ( isset( $op['data'] ) ) { update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $op['data'] ) ) ); update_post_meta( $pid, '_elementor_edit_mode', 'builder' ); delete_post_meta( $pid, '_elementor_css' ); }
		return array( 'summary' => array( 'id' => $pid ) );
	}
	if ( 'plugin' === $fn ) {
		// Aktivér/deaktivér plugin: file, on (bool).
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( ! empty( $op['on'] ) ) { $r = activate_plugin( $op['file'] ); return is_wp_error( $r ) ? array( 'error' => $r->get_error_message() ) : array( 'summary' => 'aktiveret ' . $op['file'] ); }
		deactivate_plugins( $op['file'] ); return array( 'summary' => 'deaktiveret ' . $op['file'] );
	}
	if ( 'delopt' === $fn ) { delete_option( $op['name'] ); return array( 'summary' => 'slettet ' . $op['name'] ); }
	if ( 'setopt' === $fn ) { update_option( $op['name'], $op['value'] ); return array( 'summary' => 'sat ' . $op['name'] ); }
	if ( 'droptext' === $fn ) {
		// Fjern det nærmeste overliggende element af typen 'type' (fx e-accordion eller e-div-block), som indeholder et element med præcis teksten 'text'. Kun ét match pr. post accepteres.
		$pid = (int) $op['post']; $raw = (string) get_post_meta( $pid, '_elementor_data', true ); $tree = json_decode( $raw, true ); $hits = array();
		$txt = function ( $e ) { $s = (array) ( $e['settings'] ?? array() ); foreach ( array( 'paragraph', 'title', 'text' ) as $k ) { if ( isset( $s[ $k ] ) ) { $v = is_array( $s[ $k ] ) ? ( $s[ $k ]['value'] ?? '' ) : $s[ $k ]; if ( is_string( $v ) ) { return trim( wp_strip_all_tags( $v ) ); } } } return ''; };
		$find = function ( $els, $stack ) use ( &$find, &$hits, $txt, $op ) { foreach ( (array) $els as $e ) { $st2 = array_merge( $stack, array( $e ) ); if ( $txt( $e ) === $op['text'] ) { for ( $i = count( $st2 ) - 1; $i >= 0; $i-- ) { if ( ( $st2[ $i ]['elType'] ?? '' ) === $op['type'] ) { $hits[] = $st2[ $i ]['id']; break; } } } if ( ! empty( $e['elements'] ) ) { $find( $e['elements'], $st2 ); } } };
		$find( $tree, array() ); $hits = array_values( array_unique( $hits ) );
		if ( count( $hits ) !== 1 ) { return array( 'error' => 'forventede 1 match, fandt ' . count( $hits ), 'hits' => $hits ); }
		if ( ! empty( $op['dry'] ) ) { return array( 'summary' => 'ville fjerne ' . $hits[0] ); }
		update_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) );
		$drop = function ( &$els ) use ( &$drop, $hits ) { $o = array(); foreach ( $els as $e ) { if ( $e['id'] === $hits[0] ) { continue; } if ( ! empty( $e['elements'] ) ) { $drop( $e['elements'] ); } $o[] = $e; } $els = $o; };
		$drop( $tree ); update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) ); delete_post_meta( $pid, '_elementor_css' );
		return array( 'summary' => 'fjernet ' . $hits[0] );
	}
	if ( 'eltree' === $fn ) {
		// Kun læsning: kompakt træ (id type: tekst) for en side.
		if ( ! empty( $op['path'] ) ) { $op['post'] = url_to_postid( home_url( $op['path'] ) ); }
		$tree = json_decode( (string) get_post_meta( (int) $op['post'], '_elementor_data', true ), true ); $o = array( 'post ' . (int) $op['post'] );
		$w = function ( $els, $d ) use ( &$w, &$o ) { foreach ( (array) $els as $e ) { $s = (array) ( $e['settings'] ?? array() ); $tx = '';
			foreach ( array( 'title', 'paragraph', 'text', 'editor' ) as $k ) { if ( isset( $s[ $k ] ) ) { $v = is_array( $s[ $k ] ) ? ( $s[ $k ]['value'] ?? '' ) : $s[ $k ]; if ( is_array( $v ) ) { $v = wp_json_encode( $v ); } $tx = mb_substr( wp_strip_all_tags( (string) $v ), 0, 70 ); } }
			$ln = isset( $s['link']['value']['destination']['value'] ) ? ' ->' . $s['link']['value']['destination']['value'] : '';
			$o[] = str_repeat( '.', $d ) . $e['id'] . ' ' . ( $e['widgetType'] ?? $e['elType'] ) . ( $tx ? ': ' . $tx : '' ) . $ln; if ( ! empty( $e['elements'] ) ) { $w( $e['elements'], $d + 1 ); } } };
		$w( $tree, 0 );
		return array( 'summary' => $o );
	}
	if ( 'elpath' === $fn ) {
		// Kun læsning: forfædre (id og type) for et element: post, el.
		$tree = json_decode( (string) get_post_meta( (int) $op['post'], '_elementor_data', true ), true ); $path = null;
		$w = function ( $els, $trail ) use ( &$w, $op, &$path ) { foreach ( (array) $els as $e ) { $t = array_merge( $trail, array( $e['id'] . ' ' . ( $e['widgetType'] ?? $e['elType'] ) . ' [' . count( (array) ( $e['elements'] ?? array() ) ) . ']' ) ); if ( $e['id'] === $op['el'] ) { $path = $t; return; } if ( ! empty( $e['elements'] ) ) { $w( $e['elements'], $t ); if ( $path ) { return; } } } };
		$w( $tree, array() );
		return array( 'summary' => $path );
	}
	if ( 'seofix' === $fn ) {
		// Ret titel/metabeskrivelse uanset kilde: items = [ [sti, gammel, ny], ... ]. Leder i nordic_seo_current-filen, Rank Math-felter og _nordic_seo. dry = kun vis.
		$o = array(); $dry = ! empty( $op['dry'] );
		$file = function_exists( 'nordic_seo_current' ) ? ( new ReflectionFunction( 'nordic_seo_current' ) )->getFileName() : '';
		$fc = $file ? file_get_contents( $file ) : ''; $f0 = $fc;
		foreach ( $op['items'] as $it ) {
			list( $path, $from, $to ) = $it; $pid = url_to_postid( home_url( $path ) ); $where = array();
			$n = $fc ? substr_count( $fc, $from ) : 0;
			if ( $n ) { $fc = str_replace( $from, $to, $fc ); $where[] = 'fil x' . $n; }
			if ( $pid ) {
				foreach ( array( 'rank_math_title', 'rank_math_description' ) as $k ) { $v = (string) get_post_meta( $pid, $k, true ); if ( false !== strpos( $v, $from ) ) { $where[] = $k; if ( ! $dry ) { update_post_meta( $pid, $k, wp_slash( str_replace( $from, $to, $v ) ) ); } } }
				$s = get_post_meta( $pid, '_nordic_seo', true );
				if ( is_array( $s ) ) { foreach ( $s as $k => $v ) { if ( is_string( $v ) && false !== strpos( $v, $from ) ) { $s[ $k ] = str_replace( $from, $to, $v ); $where[] = '_nordic_seo.' . $k; } } if ( ! $dry ) { update_post_meta( $pid, '_nordic_seo', $s ); } }
			}
			$o[] = $path . ' (' . $pid . '): ' . ( $where ? implode( ', ', $where ) : 'IKKE FUNDET' );
		}
		if ( ! $dry && $fc !== $f0 ) {
			if ( 0 !== strpos( realpath( $file ), realpath( WP_CONTENT_DIR ) ) ) { return array( 'error' => 'fil uden for wp-content' ); }
			copy( $file, $file . '.bak-' . gmdate( 'Ymd-His' ) ); file_put_contents( $file, $fc ); if ( function_exists( 'opcache_invalidate' ) ) { opcache_invalidate( $file, true ); }
		}
		return array( 'summary' => $o );
	}
	if ( 'ability' === $fn ) {
		$in = nordic_imp_subst( $op['input'], $st['vars'] );
		$r = nordic_imp_ability( $op['ability'], $in );
		if ( is_wp_error( $r ) ) { return array( 'error' => $r->get_error_message() ); }
		// Ændringer i et udgivet dokument gemmes som autosave; udgiv straks, så næste trin ser dem.
		if ( ! empty( $in['post_id'] ) && in_array( $op['ability'], array( 'elementor/manage-elements', 'elementor/build-composition' ), true ) && 'publish' === get_post_status( (int) $in['post_id'] ) ) {
			nordic_imp_ability( 'elementor/publish-document', array( 'post_id' => (int) $in['post_id'] ) );
		}
		return array( 'summary' => substr( wp_json_encode( $r ), 0, (int) ( $op['max'] ?? 300 ) ) );
	}
	if ( 'page' === $fn ) {
		$p = $op['page'];
		$vk = 'page:' . $p['key'];
		if ( empty( $st['vars'][ $vk ] ) ) {
			$r = nordic_imp_ability( 'elementor/create-page', array( 'title' => $p['title'], 'post_type' => 'page' ) );
			if ( is_wp_error( $r ) || empty( $r['id'] ) ) { return array( 'error' => is_wp_error( $r ) ? $r->get_error_message() : wp_json_encode( $r ) ); }
			$st['vars'][ $vk ] = (int) $r['id'];
			update_option( 'nordic_import_state', $st, false );
		}
		$pid = (int) $st['vars'][ $vk ];
		$r = nordic_imp_ability( 'elementor/update-page-settings', array( 'post_id' => $pid, 'settings' => $p['settings'] ) );
		if ( is_wp_error( $r ) ) { return array( 'error' => $r->get_error_message() ); }
		// Siden bygges altid forfra (replace_children), så et afbrudt forsøg ikke giver dobbelt indhold.
		$ids = nordic_imp_build( $pid, 'document', $p['root'], 'replace_children' );
		if ( is_wp_error( $ids ) ) { return array( 'error' => $ids->get_error_message() ); }
		$root = $ids['side'];
		$all = $ids;
		foreach ( $p['chunks'] as $c ) {
			$ids = nordic_imp_build( $pid, $root, nordic_imp_subst( $c, $st['vars'] ) );
			if ( is_wp_error( $ids ) ) { return array( 'error' => $ids->get_error_message() ); }
			$all = array_merge( $all, $ids );
		}
		foreach ( (array) ( $p['finders'] ?? array() ) as $f ) {
			if ( empty( $all[ $f['card'] ] ) ) { return array( 'error' => 'finderkort mangler: ' . $f['card'] ); }
			$a = nordic_imp_build( $pid, $all[ $f['card'] ], $f['A'] );
			if ( is_wp_error( $a ) ) { return array( 'error' => $a->get_error_message() ); }
			$b = nordic_imp_build( $pid, $a[ $f['spec_ct'] ], $f['B'] );
			if ( is_wp_error( $b ) ) { return array( 'error' => $b->get_error_message() ); }
		}
		$r = nordic_imp_ability( 'elementor/publish-document', array( 'post_id' => $pid ) );
		if ( is_wp_error( $r ) ) { return array( 'error' => $r->get_error_message() ); }
		$upd = array( 'ID' => $pid, 'post_name' => $p['slug'] );
		if ( ! empty( $p['parent'] ) ) {
			if ( empty( $st['vars'][ 'page:' . $p['parent'] ] ) ) { return array( 'error' => 'foraelder mangler: ' . $p['parent'] ); }
			$upd['post_parent'] = (int) $st['vars'][ 'page:' . $p['parent'] ];
		}
		if ( isset( $p['menu_order'] ) ) { $upd['menu_order'] = (int) $p['menu_order']; }
		wp_update_post( $upd );
		if ( ! empty( $p['seo'] ) ) { update_post_meta( $pid, '_nordic_seo', $p['seo'] ); }
		return array( 'summary' => $pid );
	}
	if ( 'copy_hf' === $fn ) {
		// Henter header/footer fra Nordic Specialklinik og genskaber dem her med lokale klasse- og variabel-id'er.
		$resp = wp_remote_post( $op['url'], array( 'body' => $op['secret'], 'timeout' => 60 ) );
		if ( is_wp_error( $resp ) ) { return array( 'error' => $resp->get_error_message() ); }
		$src = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( empty( $src['posts'] ) ) { return array( 'error' => 'ingen eksportdata' ); }
		$map = array();
		$here = nordic_imp_ability( 'elementor/read-resource', array( 'uri' => 'elementor://global-classes' ) );
		$here = json_decode( $here['content'] ?? '{}', true );
		$lab = array();
		foreach ( (array) ( $here['classes'] ?? array() ) as $c ) { $lab[ $c['label'] ] = $c['id']; }
		$there = json_decode( $src['classes']['content'] ?? '{}', true );
		foreach ( (array) ( $there['classes'] ?? array() ) as $c ) { if ( isset( $lab[ $c['label'] ] ) ) { $map[ $c['id'] ] = $lab[ $c['label'] ]; } }
		$vh = nordic_imp_ability( 'elementor/read-resource', array( 'uri' => 'elementor://global-variables' ) );
		$vh = json_decode( $vh['content'] ?? '{}', true );
		$vl = array();
		foreach ( (array) ( $vh['variables'] ?? array() ) as $id => $v ) { $vl[ $v['label'] ] = $id; }
		$vt = json_decode( $src['vars']['content'] ?? '{}', true );
		foreach ( (array) ( $vt['variables'] ?? array() ) as $id => $v ) { if ( isset( $vl[ $v['label'] ] ) ) { $map[ $id ] = $vl[ $v['label'] ]; } }
		$made = array();
		foreach ( $src['posts'] as $sid => $sp ) {
			$type = $sp['meta']['ehf_template_type'];
			$title = str_replace( $op['from_name'], $op['to_name'], $sp['post_title'] );
			$exist = get_posts( array( 'post_type' => 'elementor-hf', 'title' => $title, 'post_status' => 'any', 'numberposts' => 1 ) );
			$id = $exist ? $exist[0]->ID : wp_insert_post( array( 'post_type' => 'elementor-hf', 'post_title' => $title, 'post_status' => 'publish' ) );
			$data = strtr( $sp['meta']['_elementor_data'], $map );
			foreach ( $op['replace'] as $from => $to ) { $data = str_replace( $from, $to, $data ); }
			update_post_meta( $id, '_elementor_data', wp_slash( $data ) );
			foreach ( array( '_elementor_page_settings', '_elementor_template_type', '_elementor_edit_mode', '_elementor_version', '_wp_page_template', 'ehf_target_include_locations', 'ehf_target_exclude_locations', 'ehf_target_user_roles', 'ehf_template_type' ) as $k ) {
				update_post_meta( $id, $k, $sp['meta'][ $k ] );
			}
			delete_post_meta( $id, '_elementor_css' );
			delete_post_meta( $id, '_elementor_element_cache' );
			$st['vars'][ 'hf:' . $type ] = $id;
			$made[] = $id;
		}
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $made );
	}
	if ( 'hf_patch' === $fn ) {
		// Præcise tekst-/linkrettelser i header/footer. Fejler, hvis en tekst ikke findes.
		$pid = (int) nordic_imp_subst( $op['post'], $st['vars'] );
		$data = (string) get_post_meta( $pid, '_elementor_data', true );
		foreach ( $op['pairs'] as $pr ) {
			$n = substr_count( $data, $pr[0] );
			if ( ! $n ) { return array( 'error' => 'findes ikke: ' . substr( $pr[0], 0, 80 ) ); }
			$data = str_replace( $pr[0], $pr[1], $data );
		}
		json_decode( $data );
		if ( json_last_error() ) { return array( 'error' => 'ugyldig json efter rettelse' ); }
		update_post_meta( $pid, '_elementor_data', wp_slash( $data ) );
		delete_post_meta( $pid, '_elementor_css' );
		delete_post_meta( $pid, '_elementor_element_cache' );
		if ( class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => count( $op['pairs'] ) );
	}
	if ( 'tree' === $fn ) {
		// Rettelser i et Elementor-dokuments træ: tekst, link, billede, klasser, kopi af element.
		$pid = (int) nordic_imp_subst( $op['post'], $st['vars'] );
		$tree = json_decode( (string) get_post_meta( $pid, '_elementor_data', true ), true );
		if ( ! is_array( $tree ) ) { return array( 'error' => 'intet træ' ); }
		$miss = array();
		foreach ( $op['ops'] as $o ) {
			$hit = false;
			nordic_imp_walk( $tree, $o, $hit );
			if ( ! $hit ) { $miss[] = $o[1]; }
		}
		if ( $miss ) { return array( 'error' => 'ikke fundet: ' . implode( ',', $miss ) ); }
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		delete_post_meta( $pid, '_elementor_css' );
		delete_post_meta( $pid, '_elementor_element_cache' );
		if ( class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => count( $op['ops'] ) );
	}
	if ( 'kit' === $fn ) {
		// Flet indstillinger ind i Elementors aktive kit (fx brudpunkter som på Specialklinik).
		$kid = (int) get_option( 'elementor_active_kit' );
		if ( ! $kid ) { return array( 'error' => 'intet aktivt kit' ); }
		$ps = get_post_meta( $kid, '_elementor_page_settings', true );
		if ( ! is_array( $ps ) ) { $ps = array(); }
		$ps = array_merge( $ps, $op['settings'] );
		update_post_meta( $kid, '_elementor_page_settings', $ps );
		if ( class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $kid );
	}
	if ( 'seo' === $fn ) {
		// Ret titel/metabeskrivelse på en side: [ ['post' => id|'{{page:X}}', 'meta' => '...', 'title' => '...'], ... ]
		$n = 0;
		foreach ( $op['items'] as $it ) {
			$pid = (int) nordic_imp_subst( $it['post'], $st['vars'] );
			if ( ! $pid || 'page' !== get_post_type( $pid ) ) { return array( 'error' => 'ukendt side: ' . $it['post'] ); }
			$s = get_post_meta( $pid, '_nordic_seo', true );
			if ( ! is_array( $s ) ) { $s = array(); }
			foreach ( array( 'title', 'meta' ) as $k ) { if ( isset( $it[ $k ] ) ) { $s[ $k ] = $it[ $k ]; } }
			update_post_meta( $pid, '_nordic_seo', $s );
			$n++;
		}
		return array( 'summary' => $n );
	}
	if ( 'options' === $fn ) {
		foreach ( $op['options'] as $k => $v ) { update_option( $k, nordic_imp_subst( $v, $st['vars'] ) ); }
		return array( 'summary' => array_keys( $op['options'] ) );
	}
	if ( 'koko' === $fn ) {
		// Kun læsning: Koko Analytics-tal for perioder [[fra, til], ...] samt top-sider for første periode.
		global $wpdb; $t = $wpdb->prefix . 'koko_analytics_site_stats'; $pt = $wpdb->prefix . 'koko_analytics_post_stats'; $o = array();
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$t'" ) !== $t ) { return array( 'summary' => 'ingen koko-tabel' ); }
		foreach ( (array) $op['p'] as $i => $pp ) {
			$o[ 'p' . $i ] = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(visitors) v, SUM(pageviews) pv FROM $t WHERE date BETWEEN %s AND %s", $pp[0], $pp[1] ), ARRAY_A );
			$o[ 'top' . $i ] = $wpdb->get_results( $wpdb->prepare( "SELECT s.id, SUM(s.pageviews) pv FROM $pt s WHERE s.date BETWEEN %s AND %s GROUP BY s.id ORDER BY pv DESC LIMIT 12", $pp[0], $pp[1] ), ARRAY_A );
		}
		$rt = $wpdb->prefix . 'koko_analytics_referrer_stats'; $ru = $wpdb->prefix . 'koko_analytics_referrer_urls';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$rt'" ) === $rt ) {
			$o['ref0'] = $wpdb->get_results( $wpdb->prepare( "SELECT u.url, SUM(r.pageviews) pv FROM $rt r JOIN $ru u ON u.id=r.id WHERE r.date BETWEEN %s AND %s GROUP BY u.url ORDER BY pv DESC LIMIT 8", $op['p'][0][0], $op['p'][0][1] ), ARRAY_A );
		}
		return array( 'summary' => $o );
	}
	if ( 'ffget' === $fn ) {
		// Kun læsning: formularens felter og meta (indstillinger, notifikationer).
		global $wpdb; $id = (int) $op['form'];
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT id, title, form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id=%d", $id ), ARRAY_A );
		$m = $wpdb->get_results( $wpdb->prepare( "SELECT id, meta_key, value FROM {$wpdb->prefix}fluentform_form_meta WHERE form_id=%d", $id ), ARRAY_A );
		return array( 'summary' => array( 'form' => $r, 'meta' => $m ) );
	}
	if ( 'ffput' === $fn ) {
		// Skriv formularens felter (fields) og/eller fletning i en meta-række (meta_id + merge). Backup i option _nordic_bk_<op-id>.
		global $wpdb; $id = (int) $op['form']; $o = array();
		$old = $wpdb->get_var( $wpdb->prepare( "SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id=%d", $id ) );
		if ( false === get_option( '_nordic_bk_' . $op['id'] ) ) { add_option( '_nordic_bk_' . $op['id'], array( 'fields' => $old ), '', 'no' ); }
		if ( isset( $op['fields'] ) ) { $o['fields'] = $wpdb->update( $wpdb->prefix . 'fluentform_forms', array( 'form_fields' => wp_json_encode( $op['fields'] ) ), array( 'id' => $id ) ); }
		foreach ( (array) ( $op['meta'] ?? array() ) as $mm ) {
			$v = json_decode( (string) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$wpdb->prefix}fluentform_form_meta WHERE id=%d AND form_id=%d", (int) $mm['meta_id'], $id ) ), true );
			if ( ! is_array( $v ) ) { $o[ 'meta' . $mm['meta_id'] ] = 'ikke fundet'; continue; }
			$v = array_replace_recursive( $v, (array) $mm['merge'] );
			$o[ 'meta' . $mm['meta_id'] ] = $wpdb->update( $wpdb->prefix . 'fluentform_form_meta', array( 'value' => wp_json_encode( $v ) ), array( 'id' => (int) $mm['meta_id'] ) );
		}
		do_action( 'litespeed_purge_all' );
		return array( 'summary' => $o );
	}
	if ( 'ffopt' === $fn ) {
		// Fjern svarmuligheder i en radio/select i Fluent Forms: field = feltnavn, drop = regex på label. dry = kun vis. Backup i option _nordic_bk_<op-id>.
		global $wpdb; $t = $wpdb->prefix . 'fluentform_forms'; $o = array();
		foreach ( $wpdb->get_results( "SELECT id, title, form_fields FROM $t", ARRAY_A ) as $r ) {
			$ff = json_decode( $r['form_fields'], true ); if ( ! is_array( $ff ) ) { continue; } $hit = false;
			$walk = function ( &$fields ) use ( &$walk, $op, &$hit, &$o, $r ) {
				foreach ( $fields as &$fl ) {
					if ( ( $fl['attributes']['name'] ?? '' ) === $op['field'] && isset( $fl['settings']['advanced_options'] ) ) {
						$before = array_column( $fl['settings']['advanced_options'], 'label' );
						$fl['settings']['advanced_options'] = array_values( array_filter( $fl['settings']['advanced_options'], function ( $a ) use ( $op ) { return ! preg_match( $op['drop'], $a['label'] ); } ) );
						$o[] = array( $r['id'], $r['title'], $before, array_column( $fl['settings']['advanced_options'], 'label' ) ); $hit = true;
					}
					if ( ! empty( $fl['columns'] ) ) { foreach ( $fl['columns'] as &$c ) { if ( ! empty( $c['fields'] ) ) { $walk( $c['fields'] ); } } }
				}
			};
			$walk( $ff['fields'] );
			if ( $hit && empty( $op['dry'] ) ) {
				add_option( '_nordic_bk_' . $op['id'] . '_' . $r['id'], $r['form_fields'], '', 'no' );
				$wpdb->update( $t, array( 'form_fields' => wp_json_encode( $ff ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $r['id'] ) );
			}
		}
		return array( 'summary' => $o );
	}
	if ( 'fluentform' === $fn ) {
		global $wpdb;
		$t = $wpdb->prefix . 'fluentform_forms';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$t'" ) !== $t ) { return array( 'error' => 'Fluent Forms-tabel mangler' ); }
		$radio = function ( $key, $name, $label, $opts, $msg ) {
			$o = array();
			foreach ( $opts as $x ) { $o[] = array( 'label' => $x, 'value' => $x, 'calc_value' => '', 'image' => '' ); }
			return array( 'index' => 0, 'element' => 'input_radio', 'attributes' => array( 'type' => 'radio', 'name' => $name, 'value' => '' ),
				'settings' => array( 'label' => $label, 'container_class' => '', 'label_placement' => '', 'display_type' => '', 'help_message' => '', 'admin_field_label' => $label,
					'advanced_options' => $o, 'calc_value_status' => false, 'enable_image_input' => false, 'randomize_options' => false, 'layout_class' => 'ff_list_inline',
					'validation_rules' => array( 'required' => array( 'value' => true, 'message' => $msg ) ), 'conditional_logics' => array() ),
				'editor_options' => array( 'title' => 'Radio Field', 'icon_class' => 'ff-edit-radio', 'element' => 'input-radio', 'template' => 'inputCheckable' ), 'uniqElKey' => $key );
		};
		$text = function ( $key, $type, $name, $label, $auto, $req, $msg ) {
			$el = 'email' === $type ? 'input_email' : 'input_text';
			$rules = array( 'required' => array( 'value' => $req, 'message' => $msg ) );
			if ( 'email' === $type ) { $rules['email'] = array( 'value' => true, 'message' => 'Skriv en gyldig e-mail' ); }
			return array( 'index' => 0, 'element' => $el, 'attributes' => array( 'type' => $type, 'name' => $name, 'value' => '', 'class' => '', 'placeholder' => '', 'autocomplete' => $auto ),
				'settings' => array( 'container_class' => '', 'label' => $label, 'label_placement' => '', 'admin_field_label' => $label, 'help_message' => '', 'validation_rules' => $rules, 'conditional_logics' => array() ),
				'editor_options' => array( 'title' => $label, 'icon_class' => 'ff-edit-text', 'template' => 'inputText' ), 'uniqElKey' => $key );
		};
		$html = function ( $key, $code ) {
			return array( 'index' => 0, 'element' => 'custom_html', 'attributes' => array(), 'settings' => array( 'html_codes' => $code, 'conditional_logics' => array(), 'container_class' => '' ),
				'editor_options' => array( 'title' => 'Custom HTML', 'icon_class' => 'ff-edit-html', 'template' => 'customHTML' ), 'uniqElKey' => $key );
		};
		$fields = array(
			$radio( 'el_1', 'ydelse', '1. Hvad drejer det sig om?', $op['ydelser'], 'Vælg hvad det drejer sig om' ),
			$radio( 'el_2', 'patienttype', '2. Hvordan er du patient?', $op['patienttyper'] ?? array( 'Privat', 'Forsikring', 'Offentlig - ventetidsgaranti' ), 'Vælg hvordan du er patient' ),
			$html( 'el_h3', '<p class="nsh-ff-legend">3. Dine kontaktoplysninger</p>' ),
			$text( 'el_3', 'text', 'navn', 'Navn', 'name', true, 'Skriv dit navn' ),
			$text( 'el_4', 'tel', 'telefon', 'Telefon', 'tel', true, 'Skriv dit telefonnummer' ),
			$text( 'el_5', 'email', 'email', 'E-mail (valgfri)', 'email', false, '' ),
			$radio( 'el_6', 'tidspunkt', '4. Hvornår må vi ringe?', array( 'Formiddag', 'Eftermiddag', 'Når som helst' ), 'Vælg hvornår vi må ringe' ),
			$html( 'el_note', '<p class="nsh-ff-note">' . ( $op['note'] ?? 'Skriv ikke helbredsoplysninger her. Dem gennemgår vi med dig i telefonen.' ) . '</p>' ),
			array( 'index' => 0, 'element' => 'gdpr_agreement', 'attributes' => array( 'type' => 'checkbox', 'name' => 'samtykke', 'value' => false, 'data-type' => 'gdpr-agreement' ),
				'settings' => array( 'label' => 'Samtykke', 'tnc_html' => $op['consent_html'], 'admin_field_label' => 'Samtykke', 'has_checkbox' => true, 'container_class' => '',
					'validation_rules' => array( 'required' => array( 'value' => true, 'message' => 'Du skal acceptere for at sende' ) ), 'required_field_message' => '', 'conditional_logics' => array() ),
				'editor_options' => array( 'title' => 'GDPR Agreement', 'icon_class' => 'ff-edit-gdpr', 'template' => 'termsCheckbox' ), 'uniqElKey' => 'el_7' ),
		);
		$ff = array( 'fields' => $fields, 'submitButton' => array( 'uniqElKey' => 'el_sb', 'element' => 'button', 'attributes' => array( 'type' => 'submit', 'class' => '' ),
			'settings' => array( 'align' => 'left', 'button_style' => 'default', 'container_class' => '', 'help_message' => '', 'background_color' => '#183A70', 'button_size' => 'md', 'color' => '#ffffff',
				'button_ui' => array( 'type' => 'default', 'text' => 'Send anmodning', 'img_url' => '' ) ), 'editor_options' => array( 'title' => 'Submit Button' ) ) );
		$row = array( 'title' => $op['title'], 'status' => 'published', 'appearance_settings' => null, 'form_fields' => wp_json_encode( $ff ), 'has_payment' => 0, 'type' => 'form', 'conditions' => null,
			'created_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) );
		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE title=%s", $op['title'] ) );
		if ( $existing ) { $wpdb->update( $t, $row, array( 'id' => $existing ) ); $id = $existing; } else { $wpdb->insert( $t, $row ); $id = (int) $wpdb->insert_id; }
		$m = $wpdb->prefix . 'fluentform_form_meta';
		$wpdb->delete( $m, array( 'form_id' => $id ) );
		$settings = array( 'confirmation' => array( 'redirectTo' => 'samePage', 'messageToShow' => $op['confirmation'], 'customPage' => null, 'samePageFormBehavior' => 'hide_form', 'customUrl' => null ),
			'restrictions' => array( 'limitNumberOfEntries' => array( 'enabled' => false ), 'scheduleForm' => array( 'enabled' => false ), 'requireLogin' => array( 'enabled' => false ), 'denyEmptySubmission' => array( 'enabled' => true, 'message' => 'Udfyld formularen' ) ),
			'layout' => array( 'labelPlacement' => 'top', 'helpMessagePlacement' => 'with_label', 'errorMessagePlacement' => 'inline', 'asteriskPlacement' => 'asterisk-right', 'cssClassName' => '' ),
			'delete_entry_on_submission' => 'no', 'appendSurveyResult' => array( 'enabled' => false ) );
		$notif = array( 'name' => 'Ny anmodning om tid', 'sendTo' => array( 'type' => 'email', 'email' => $op['receiver'], 'field' => '', 'routing' => array() ),
			'fromName' => $op['from_name'], 'fromEmail' => '', 'replyTo' => '', 'bcc' => '', 'subject' => 'Ny anmodning om tid: {inputs.ydelse}',
			'message' => '<p>Ny anmodning om tid via hjemmesiden:</p><p>{all_data}</p><p>Formularen indeholder ingen helbredsoplysninger.</p>',
			'conditionals' => array( 'status' => false, 'type' => 'all', 'conditions' => array() ), 'enabled' => true, 'email_template' => '', 'media' => '' );
		$wpdb->insert( $m, array( 'form_id' => $id, 'meta_key' => 'formSettings', 'value' => wp_json_encode( $settings ) ) );
		$wpdb->insert( $m, array( 'form_id' => $id, 'meta_key' => 'notifications', 'value' => wp_json_encode( $notif ) ) );
		$wpdb->insert( $m, array( 'form_id' => $id, 'meta_key' => 'template_name', 'value' => 'blank_form' ) );
		$g = get_option( '_fluentform_global_form_settings', array() );
		if ( ! is_array( $g ) ) { $g = array(); }
		if ( ! isset( $g['misc'] ) || ! is_array( $g['misc'] ) ) { $g['misc'] = array(); }
		$g['misc']['honeypotStatus'] = 'yes';
		update_option( '_fluentform_global_form_settings', $g, 'no' );
		$st['vars']['ff'] = $id;
		return array( 'summary' => $id );
	}
	if ( 'pageinfo' === $fn ) {
		// Oversigt over sider, Rank Math-felter og (for udvalgte sider) Elementor-elementer med tekst/overskrifter.
		$o = array( 'pages' => array() );
		foreach ( get_pages( array( 'post_status' => 'publish', 'number' => 200 ) ) as $p ) {
			$o['pages'][] = array( $p->ID, $p->post_name, $p->post_title, get_post_meta( $p->ID, 'rank_math_title', true ), get_post_meta( $p->ID, 'rank_math_description', true ), get_post_meta( $p->ID, 'rank_math_focus_keyword', true ), get_post_meta( $p->ID, '_elementor_edit_mode', true ) );
		}
		$o['front'] = (int) get_option( 'page_on_front' );
		$o['tpl'] = array();
		foreach ( get_posts( array( 'post_type' => 'elementor_library', 'numberposts' => 50, 'post_status' => 'publish' ) ) as $t ) { $o['tpl'][] = array( $t->ID, $t->post_title, get_post_meta( $t->ID, '_elementor_template_type', true ) ); }
		$o['el'] = array();
		foreach ( (array) ( $op['ids'] ?? array() ) as $pid ) {
			$data = json_decode( (string) get_post_meta( (int) $pid, '_elementor_data', true ), true );
			$list = array();
			$walk = function ( $els, $d ) use ( &$walk, &$list ) {
				foreach ( (array) $els as $e ) {
					$st = $e['settings'] ?? array();
					$txt = '';
					foreach ( array( 'title', 'editor', 'text', 'description_text', 'title_text', 'heading', 'price', 'button_text' ) as $k ) { if ( ! empty( $st[ $k ] ) && is_string( $st[ $k ] ) ) { $txt .= $k . '=' . mb_substr( wp_strip_all_tags( $st[ $k ] ), 0, 90 ) . ' '; } }
					$w = $e['widgetType'] ?? $e['elType'];
					if ( $txt || in_array( $w, array( 'image', 'heading' ), true ) ) {
						$list[] = str_repeat( ' ', $d ) . $e['id'] . ' ' . $w . ( isset( $st['header_size'] ) ? ' [' . $st['header_size'] . ']' : '' ) . ( isset( $st['image']['url'] ) ? ' img=' . basename( $st['image']['url'] ) . ' alt=' . ( $st['image']['alt'] ?? '' ) : '' ) . ' ' . $txt;
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'], $d + 1 ); }
				}
			};
			$walk( $data, 0 );
			$o['el'][ $pid ] = $list;
		}
		return array( 'summary' => $o );
	}
	if ( 'html_strip' === $fn ) {
		// Fjern et regex-mønster fra HTML-widgets i alle publicerede Elementor-sider (backup i meta _nordic_bk_<op-id>).
		global $wpdb;
		$ids = $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" );
		$log = array();
		foreach ( $ids as $pid ) {
			$raw = (string) get_post_meta( (int) $pid, '_elementor_data', true );
			$tree = json_decode( $raw, true );
			if ( ! is_array( $tree ) ) { continue; }
			$n = 0;
			$walk = function ( &$els ) use ( &$walk, &$n, $op ) {
				foreach ( $els as &$e ) {
					if ( isset( $e['settings']['html'] ) && is_string( $e['settings']['html'] ) ) {
						$e['settings']['html'] = preg_replace( $op['re'], '', $e['settings']['html'], -1, $c );
						$n += $c;
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $tree );
			if ( $n && empty( $op['dry'] ) ) {
				update_post_meta( (int) $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) );
				update_post_meta( (int) $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
				delete_post_meta( (int) $pid, '_elementor_css' );
			}
			if ( $n ) { $log[ $pid ] = $n; }
		}
		if ( empty( $op['dry'] ) && class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $log );
	}
	if ( 'htag' === $fn ) {
		// Skift HTML-tag (header_size) på overskrift-widgets efter element-id. Synlig tekst og stil røres ikke. Backup i _nordic_bk_<op-id>.
		global $wpdb;
		$map = (array) $op['map'];
		$ids = $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" );
		$log = array();
		foreach ( $ids as $pid ) {
			$raw = (string) get_post_meta( (int) $pid, '_elementor_data', true );
			$tree = json_decode( $raw, true );
			if ( ! is_array( $tree ) ) { continue; }
			$n = 0;
			$walk = function ( &$els ) use ( &$walk, &$n, $map ) {
				foreach ( $els as &$e ) {
					if ( 'heading' === ( $e['widgetType'] ?? '' ) && isset( $map[ $e['id'] ] ) ) {
						$old = $e['settings']['header_size'] ?? 'h2';
						if ( $old !== $map[ $e['id'] ] ) { $e['settings']['header_size'] = $map[ $e['id'] ]; $n++; }
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $tree );
			if ( $n && empty( $op['dry'] ) ) {
				if ( ! metadata_exists( 'post', (int) $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( (int) $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
				update_post_meta( (int) $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
				delete_post_meta( (int) $pid, '_elementor_css' );
				delete_post_meta( (int) $pid, '_elementor_element_cache' );
			}
			if ( $n ) { $log[ $pid ] = $n; }
		}
		if ( empty( $op['dry'] ) && class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $log );
	}
	if ( 'restore_bk' === $fn ) {
		// Gendan _elementor_data fra backup-nøgle for de angivne indlæg (eller alle med nøglen).
		global $wpdb;
		$key = '_nordic_bk_' . $op['bk'];
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key=%s", $key ), ARRAY_A );
		$log = array();
		foreach ( $rows as $r ) {
			if ( ! empty( $op['posts'] ) && ! in_array( (int) $r['post_id'], array_map( 'intval', $op['posts'] ), true ) ) { continue; }
			update_post_meta( (int) $r['post_id'], '_elementor_data', wp_slash( $r['meta_value'] ) );
			delete_post_meta( (int) $r['post_id'], '_elementor_css' );
			$log[] = (int) $r['post_id'];
		}
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $log );
	}
	if ( 'elfind' === $fn || 'eldrop' === $fn ) {
		// elfind: find elementer, hvis indstillinger indeholder en af tekststrengene i q (kun læsning).
		// eldrop: fjern elementer: drop = [[post, id], ...] og/eller has = [tekst, ...] (element hvis direkte børn har præcis disse tekster). Backup i _nordic_bk_<op-id>. dry = kun vis.
		global $wpdb;
		$posts = ! empty( $op['posts'] ) ? array_map( 'intval', (array) $op['posts'] ) : array_map( 'intval', $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish' AND p.post_type IN ('page','elementor-hf','elementor_library','post')" ) );
		$txtof = function ( $e ) {
			$out = array();
			$sx = $e['settings'] ?? array(); array_walk_recursive( $sx, function ( $v, $k ) use ( &$out ) { if ( is_string( $v ) && ! in_array( $k, array( '$$type' ), true ) && '' !== trim( $v ) ) { $out[] = $v; } } );
			return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( implode( ' ', $out ) ) ) );
		};
		$found = array(); $log = array();
		foreach ( $posts as $pid ) {
			$raw = (string) get_post_meta( $pid, '_elementor_data', true );
			$tree = json_decode( $raw, true );
			if ( ! is_array( $tree ) ) { continue; }
			$dropids = array();
			foreach ( (array) ( $op['drop'] ?? array() ) as $d ) { if ( (int) $d[0] === $pid ) { $dropids[] = $d[1]; } }
			$changed = 0;
			$walk = function ( &$els, $parent ) use ( &$walk, &$found, &$dropids, &$changed, $op, $pid, $txtof, $fn ) {
				foreach ( $els as $i => &$e ) {
					if ( 'elfind' === $fn ) {
						$js = wp_json_encode( $e['settings'] ?? array(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
						foreach ( (array) $op['q'] as $q ) { if ( false !== strpos( $js, $q ) ) { $found[] = array( $pid, $e['id'], $e['widgetType'] ?? $e['elType'], $parent, mb_substr( $txtof( $e ), 0, 60 ) ); break; } }
					} else {
						$hit = in_array( $e['id'], $dropids, true );
						if ( ! $hit && ! empty( $op['has'] ) && ! empty( $e['elements'] ) ) {
							$kids = array_map( $txtof, $e['elements'] );
							$ok = 0; foreach ( (array) $op['has'] as $j => $h ) { if ( isset( $kids[ $j ] ) && false !== strpos( $kids[ $j ], $h ) ) { $ok++; } } $hit = $ok === count( (array) $op['has'] ) && count( $e['elements'] ) === count( (array) $op['has'] );
						}
						if ( $hit ) { $found[] = array( $pid, $e['id'] ); unset( $els[ $i ] ); $changed++; continue; }
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'], $e['id'] ); }
				}
				$els = array_values( $els );
			};
			$walk( $tree, '' );
			if ( 'eldrop' === $fn && $changed && empty( $op['dry'] ) ) {
				if ( ! metadata_exists( 'post', $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
				update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
				delete_post_meta( $pid, '_elementor_css' );
				delete_post_meta( $pid, '_elementor_element_cache' );
				$log[] = $pid . ':' . $changed;
			}
		}
		if ( 'eldrop' === $fn && class_exists( '\\Elementor\\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => array( 'found' => $found, 'changed' => $log ) );
	}
	if ( 'elget' === $fn ) {
		// Rå indstillinger for udvalgte elementer (kun læsning): ids = [[post, id], ...].
		$o = array();
		foreach ( (array) $op['ids'] as $x ) {
			$tree = json_decode( (string) get_post_meta( (int) $x[0], '_elementor_data', true ), true );
			$f = function ( $els ) use ( &$f, $x ) { foreach ( (array) $els as $e ) { if ( $e['id'] === $x[1] ) { return $e; } if ( ! empty( $e['elements'] ) && ( $r = $f( $e['elements'] ) ) ) { return $r; } } return null; };
			$e = $f( $tree );
			$o[ $x[0] . '/' . $x[1] ] = $e ? array( 'type' => $e['widgetType'] ?? $e['elType'], 'settings' => $e['settings'], 'kids' => array_map( function ( $k ) { return $k['id'] . ' ' . ( $k['widgetType'] ?? $k['elType'] ); }, (array) ( $e['elements'] ?? array() ) ) ) : null;
		}
		return array( 'summary' => $o );
	}
	if ( 'draftpage' === $fn ) {
		// Opretter eller opdaterer en side, der altid forbliver kladde (aldrig udgivet).
		$ex = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'private', 'pending' ), 'meta_key' => '_nordic_draft_key', 'meta_value' => $op['key'], 'numberposts' => 1, 'fields' => 'ids' ) );
		$arr = array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $op['title'], 'post_name' => $op['slug'], 'post_content' => $op['content'] );
		if ( $ex ) { $arr['ID'] = $ex[0]; $pid = wp_update_post( $arr, true ); } else { $pid = wp_insert_post( $arr, true ); }
		if ( is_wp_error( $pid ) ) { return array( 'error' => $pid->get_error_message() ); }
		update_post_meta( $pid, '_nordic_draft_key', $op['key'] );
		update_post_meta( $pid, 'rank_math_robots', array( 'noindex', 'nofollow' ) );
		return array( 'summary' => array( 'id' => $pid, 'status' => get_post_status( $pid ), 'preview' => add_query_arg( array( 'page_id' => $pid, 'preview' => 'true' ), home_url( '/' ) ) ) );
	}
	if ( 'seccheck' === $fn ) {
		// Kun læsning: tjek for CVE-2026-32475 (Elementor Pro formular med filupload) og tegn på kompromittering.
		global $wpdb;
		$o = array();
		$o['upload_fields'] = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_status, p.post_title FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE m.meta_value LIKE '%\"field_type\":\"upload\"%'", ARRAY_A );
		$o['form_widgets'] = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_status, p.post_title FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE m.meta_value LIKE '%\"widgetType\":\"form\"%'", ARRAY_A );
		$up = wp_upload_dir(); $base = $up['basedir'];
		$o['forms_dir'] = array();
		if ( is_dir( $base . '/elementor/forms' ) ) {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base . '/elementor/forms', FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $f ) { $o['forms_dir'][] = array( substr( $f->getPathname(), strlen( $base ) ), $f->getSize(), gmdate( 'Y-m-d H:i', $f->getMTime() ) ); if ( count( $o['forms_dir'] ) > 200 ) { break; } }
		} else { $o['forms_dir'] = 'findes ikke'; }
		$o['php_in_uploads'] = array();
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) { if ( preg_match( '/\.(php\d?|phtml|phar|pht)$/i', $f->getFilename() ) || preg_match( '/\.php\./i', $f->getFilename() ) ) { $o['php_in_uploads'][] = array( substr( $f->getPathname(), strlen( $base ) ), $f->getSize(), gmdate( 'Y-m-d H:i', $f->getMTime() ) ); if ( count( $o['php_in_uploads'] ) > 100 ) { break; } } }
		$o['admins'] = array_map( function ( $u ) { return array( $u->user_login, $u->user_registered ); }, get_users( array( 'role' => 'administrator' ) ) );
		$o['users_total'] = count_users()['total_users'];
		$o['mu_plugins'] = array_values( array_diff( (array) @scandir( WPMU_PLUGIN_DIR ), array( '.', '..' ) ) );
		$o['wpcontent_root_php'] = array_map( 'basename', (array) glob( WP_CONTENT_DIR . '/*.php' ) );
		$o['plugin_dirs'] = array_values( array_diff( (array) @scandir( WP_PLUGIN_DIR ), array( '.', '..' ) ) );
		$lic = get_option( '_elementor_pro_license_v2_data' );
		$o['epro_license'] = array( 'key_set' => (bool) get_option( 'elementor_pro_license_key' ), 'data' => is_array( $lic ) ? array_intersect_key( (array) ( is_string( $lic['value'] ?? null ) ? json_decode( $lic['value'], true ) : $lic ), array_flip( array( 'success', 'license', 'expires', 'error' ) ) ) : $lic );
		$o['epro_version'] = defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : null;
		return array( 'summary' => $o );
	}
	if ( 'bkplug' === $fn ) {
		// Kopiér plugin-mapper til en backup uden for public_html (før opdatering).
		$dst = dirname( untrailingslashit( ABSPATH ) ) . '/nordic-bk/' . preg_replace( '/[^0-9a-z_-]/i', '', $op['tag'] );
		$cp = function ( $a, $b ) use ( &$cp ) {
			if ( is_dir( $a ) ) { if ( ! is_dir( $b ) && ! mkdir( $b, 0755, true ) ) { return false; } foreach ( array_diff( scandir( $a ), array( '.', '..' ) ) as $f ) { if ( ! $cp( $a . '/' . $f, $b . '/' . $f ) ) { return false; } } return true; }
			return copy( $a, $b );
		};
		$o = array( 'dst' => $dst );
		foreach ( (array) $op['plugins'] as $p ) {
			$p = sanitize_key( $p );
			if ( ! is_dir( WP_PLUGIN_DIR . '/' . $p ) ) { $o[ $p ] = 'findes ikke'; continue; }
			$d = get_file_data( WP_PLUGIN_DIR . '/' . $p . '/' . $p . '.php', array( 'v' => 'Version' ) );
			$o[ $p ] = ( $cp( WP_PLUGIN_DIR . '/' . $p, $dst . '/' . $p ) ? 'ok ' : 'FEJL ' ) . $d['v'];
		}
		return array( 'summary' => $o );
	}
	if ( 'plugupd' === $fn ) {
		// Tving opdateringskontrol og opdater ét plugin (bruges når Hostinger ikke ser opdateringen, fx Elementor Pro).
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$file = $op['file'];
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		$tr = get_site_transient( 'update_plugins' );
		$o = array( 'before' => get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false )['Version'], 'offer' => isset( $tr->response[ $file ] ) ? $tr->response[ $file ]->new_version : null );
		if ( ! empty( $op['go'] ) && $o['offer'] ) {
			wp_set_current_user( (int) $op['as'] );
			$up = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
			$r = $up->upgrade( $file );
			$o['result'] = is_wp_error( $r ) ? $r->get_error_message() : $r;
			$o['messages'] = $up->skin->get_upgrade_messages();
			wp_clean_plugins_cache();
			$o['after'] = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false )['Version'];
			$o['active'] = is_plugin_active( $file );
		}
		return array( 'summary' => $o );
	}
	if ( 'eproupd' === $fn ) {
		// Elementor Pro: hent version og pakke via Elementors licens-API (licensen er gyldig), opdater hvis nyere.
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$file = 'elementor-pro/elementor-pro.php';
		$o = array( 'before' => get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false )['Version'] );
		if ( ! class_exists( '\ElementorPro\License\API' ) ) { return array( 'error' => 'API-klasse mangler' ); }
		$v = \ElementorPro\License\API::get_version( false );
		if ( is_wp_error( $v ) ) { return array( 'summary' => array( 'wperr' => $v->get_error_codes(), 'msg' => $v->get_error_messages(), 'data' => $v->get_error_data() ) ); }
		if ( ! is_array( $v ) ) { return array( 'summary' => array( 'raw' => $v ) ); }
		$o['keys'] = array_keys( $v );
		$o['new_version'] = $v['new_version'] ?? null;
		$pkg = $v['package'] ?? ( $v['download_link'] ?? '' );
		$o['has_package'] = (bool) $pkg;
		if ( ! empty( $op['go'] ) && $pkg && version_compare( $o['new_version'], $o['before'], '>' ) ) {
			$up = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
			$r = $up->run( array( 'package' => $pkg, 'destination' => WP_PLUGIN_DIR, 'clear_destination' => true, 'clear_working' => true, 'hook_extra' => array( 'plugin' => $file, 'type' => 'plugin', 'action' => 'update' ) ) );
			$o['result'] = is_wp_error( $r ) ? $r->get_error_message() : ( is_array( $r ) ? 'ok' : $r );
			$o['messages'] = $up->skin->get_upgrade_messages();
			wp_clean_plugins_cache();
			$o['after'] = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false )['Version'];
			$o['active'] = is_plugin_active( $file );
		}
		return array( 'summary' => $o );
	}
	if ( 'devclone' === $fn ) {
		// Kopiér livesitet til en lukket testkopi: filer (genoptageligt), database med nyt præfiks i samme database, wp-config og testlås.
		global $wpdb; @set_time_limit( 120 );
		$dst = $op['dst']; $np = $op['prefix']; $start = microtime( true );
		if ( 0 !== strpos( $dst, '/home/' . $op['user'] . '/domains/dev.' ) || ! is_dir( $dst ) ) { return array( 'error' => 'ugyldig destination' ); }
		if ( $np === $wpdb->prefix || ! preg_match( '/^[a-z]{2,4}_$/', $np ) ) { return array( 'error' => 'ugyldigt praefiks' ); }
		$src = untrailingslashit( ABSPATH );
		if ( 'files' === $op['phase'] ) {
			$skip = '#^/wp-content/(cache|litespeed|ai1wm-backups|wpvivid|wpvividbackups|upgrade|uploads/wpvivid|backup)#';
			$n = 0; $bytes = 0; $done = true;
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
			foreach ( $it as $f ) {
				$rel = substr( $f->getPathname(), strlen( $src ) );
				if ( preg_match( $skip, $rel ) || '/wp-config.php' === $rel ) { continue; }
				$t = $dst . $rel;
				if ( $f->isDir() ) { if ( ! is_dir( $t ) ) { mkdir( $t, 0755, true ); } continue; }
				if ( $f->isLink() ) { continue; }
				if ( file_exists( $t ) && filesize( $t ) === $f->getSize() && filemtime( $t ) >= $f->getMTime() ) { continue; }
				if ( microtime( true ) - $start > 90 ) { $done = false; break; }
				copy( $f->getPathname(), $t ); $n++; $bytes += $f->getSize();
			}
			return array( 'summary' => array( 'copied' => $n, 'mb' => round( $bytes / 1048576, 1 ), 'done' => $done ) );
		}
		if ( 'db' === $op['phase'] ) {
			$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
			$o = array();
			foreach ( $tables as $t ) {
				$nt = $np . substr( $t, strlen( $wpdb->prefix ) );
				$wpdb->query( "DROP TABLE IF EXISTS `$nt`" );
				$wpdb->query( "CREATE TABLE `$nt` LIKE `$t`" );
				$wpdb->query( "INSERT INTO `$nt` SELECT * FROM `$t`" );
				$o[] = $nt . ':' . $wpdb->get_var( "SELECT COUNT(*) FROM `$nt`" );
			}
			$wpdb->query( $wpdb->prepare( "UPDATE `{$np}options` SET option_name=%s WHERE option_name=%s", $np . 'user_roles', $wpdb->prefix . 'user_roles' ) );
			$wpdb->query( $wpdb->prepare( "UPDATE `{$np}usermeta` SET meta_key=CONCAT(%s, SUBSTRING(meta_key, %d)) WHERE meta_key LIKE %s", $np, strlen( $wpdb->prefix ) + 1, $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
			$wpdb->query( "UPDATE `{$np}options` SET option_value='0' WHERE option_name='blog_public'" );
			$wpdb->query( "DELETE FROM `{$np}options` WHERE option_name IN ('nordic_import_state')" );
			return array( 'summary' => array( 'tables' => $o ) );
		}
		if ( 'sr' === $op['phase'] ) {
			$old = $wpdb->prefix; $wpdb->set_prefix( $np );
			$r = nordic_imp_sr( $op['from'], $op['to'], false );
			$wpdb->set_prefix( $old );
			return array( 'summary' => $r );
		}
		if ( 'config' === $op['phase'] ) {
			$c = file_get_contents( ABSPATH . 'wp-config.php' );
			$c = preg_replace( '/\$table_prefix\s*=\s*[\'"][^\'"]+[\'"]\s*;/', '$table_prefix = \'' . $np . '\';', $c, 1, $cnt );
			if ( 1 !== $cnt ) { return array( 'error' => 'table_prefix ikke fundet' ); }
			$add = "define( 'WP_HOME', '" . esc_url_raw( $op['to'] ) . "' );\ndefine( 'WP_SITEURL', '" . esc_url_raw( $op['to'] ) . "' );\ndefine( 'WP_ENVIRONMENT_TYPE', 'staging' );\n";
			$c = preg_replace( '/<\?php\s*/', "<?php\n" . $add, $c, 1 );
			file_put_contents( $dst . '/wp-config.php', $c );
			@chmod( $dst . '/wp-config.php', 0600 );
			if ( ! is_dir( $dst . '/wp-content/mu-plugins' ) ) { mkdir( $dst . '/wp-content/mu-plugins', 0755, true ); }
			copy( __DIR__ . '/dev/nordic-dev-laas.php', $dst . '/wp-content/mu-plugins/nordic-dev-laas.php' );
			foreach ( array( 'default.php', 'index2.php' ) as $junk ) { if ( file_exists( $dst . '/' . $junk ) && ! file_exists( $src . '/' . $junk ) ) { @unlink( $dst . '/' . $junk ); } }
			return array( 'summary' => array( 'config' => 'ok', 'mu' => file_exists( $dst . '/wp-content/mu-plugins/nordic-dev-laas.php' ) ) );
		}
		return array( 'error' => 'ukendt fase' );
	}
	if ( 'eprodiag' === $fn ) {
		// Kun læsning: vis Elementor Pros API-kode og svar fra licensserveren (uden licensnøgle).
		$f = WP_PLUGIN_DIR . '/elementor-pro/license/api.php';
		$src = (string) @file_get_contents( $f );
		$o = array();
		foreach ( array( 'const STORE_URL', 'const BASE_URL', 'function remote_post', 'function get_version' ) as $k ) { $i = strpos( $src, $k ); $o[ $k ] = false === $i ? null : substr( $src, $i, 900 ); }
		return array( 'summary' => $o );
	}
	if ( 'devscrub' === $fn ) {
		// Fjern persondata fra testkopiens tabeller (kun tabeller med testpræfikset).
		global $wpdb; $np = $op['prefix']; $o = array();
		if ( $np === $wpdb->prefix || ! preg_match( '/^[a-z]{2,4}_$/', $np ) ) { return array( 'error' => 'ugyldigt praefiks' ); }
		foreach ( array( 'fluentform_submissions', 'fluentform_entry_details', 'fluentform_submission_meta', 'fluentform_logs', 'frm_items', 'frm_item_metas', 'fsmpt_email_logs', 'e_submissions', 'e_submissions_values', 'e_submissions_actions_log', 'comments', 'commentmeta', 'actionscheduler_logs' ) as $t ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $np . $t ) ) ) { $wpdb->query( "TRUNCATE TABLE `{$np}{$t}`" ); $o[] = $np . $t; }
		}
		return array( 'summary' => $o );
	}
	if ( 'eprohttp' === $fn ) {
		// Kun læsning: kald Elementors get_version direkte og vis statuskode og svar (licensnøglen vises ikke).
		$key = (string) get_option( 'elementor_pro_license_key' );
		$r = wp_remote_post( 'https://my.elementor.com/api/v2/pro/get_version', array( 'timeout' => 40, 'body' => array( 'api_version' => ELEMENTOR_PRO_VERSION, 'item_name' => 'Elementor Pro', 'site_lang' => get_bloginfo( 'language' ), 'url' => home_url(), 'license' => $key, 'beta' => 'no' ) ) );
		if ( is_wp_error( $r ) ) { return array( 'summary' => array( 'wp_error' => $r->get_error_message() ) ); }
		$b = wp_remote_retrieve_body( $r );
		$b = str_replace( $key, '[NØGLE]', $b );
		$j = json_decode( $b, true );
		if ( is_array( $j ) ) { foreach ( array( 'package', 'download_link' ) as $k ) { if ( ! empty( $j[ $k ] ) ) { $j[ $k ] = '[link findes]'; } } unset( $j['sections'] ); }
		return array( 'summary' => array( 'code' => wp_remote_retrieve_response_code( $r ), 'body' => is_array( $j ) ? $j : substr( $b, 0, 400 ), 'lock' => get_option( '_elementor_pro_api_requests_lock' ) ) );
	}
	if ( 'uploadsguard' === $fn ) {
		// Bloker kørsel af PHP i uploads (værn mod filupload-sårbarheder). Test med en ufarlig testfil.
		$up = wp_upload_dir(); $h = $up['basedir'] . '/.htaccess';
		$rule = "# BEGIN nordic-uploads-guard\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|pht|phps)$\">\nRequire all denied\n</FilesMatch>\n# END nordic-uploads-guard\n";
		$cur = file_exists( $h ) ? (string) file_get_contents( $h ) : '';
		$o = array( 'existed' => file_exists( $h ), 'had_rule' => false !== strpos( $cur, 'nordic-uploads-guard' ) );
		if ( ! $o['had_rule'] ) { file_put_contents( $h, $cur . ( $cur && "\n" !== substr( $cur, -1 ) ? "\n" : '' ) . $rule ); }
		$tf = $up['basedir'] . '/nordic-guard-test.php';
		file_put_contents( $tf, "<?php echo 'KOERER';" );
		$r = wp_remote_get( $up['baseurl'] . '/nordic-guard-test.php?nc=' . wp_rand(), array( 'timeout' => 15, 'sslverify' => false ) );
		$o['test_code'] = is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r );
		$o['test_ran'] = ! is_wp_error( $r ) && false !== strpos( wp_remote_retrieve_body( $r ), 'KOERER' );
		@unlink( $tf );
		$o['test_removed'] = ! file_exists( $tf );
		return array( 'summary' => $o );
	}
	if ( 'devsetup' === $fn ) {
		// Kun testkopien: konfiguration, aktivering af booking-plugin, testside og fejllog.
		global $wpdb; $np = $op['prefix']; $dst = '/home/' . $op['user'] . '/domains/dev.' . preg_replace( '/[^a-z0-9.-]/', '', $op['domain'] ) . '/public_html';
		if ( $np === $wpdb->prefix || ! preg_match( '/^[a-z]{2,4}_$/', $np ) || ! is_dir( $dst ) ) { return array( 'error' => 'ugyldig' ); }
		$o = array();
		if ( ! empty( $op['config'] ) ) {
			$c = file_get_contents( $dst . '/wp-config.php' );
			foreach ( (array) $op['config'] as $k => $v ) {
				if ( false === strpos( $c, "'" . $k . "'" ) ) { $c = preg_replace( '/<\?php\s*/', "<?php\ndefine( '" . $k . "', " . var_export( $v, true ) . " );\n", $c, 1 ); $o['cfg'][] = $k; }
			}
			file_put_contents( $dst . '/wp-config.php', $c );
		}
		if ( ! empty( $op['activate'] ) ) {
			$ap = maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM `{$np}options` WHERE option_name='active_plugins'" ) );
			$ap = is_array( $ap ) ? $ap : array();
			if ( ! in_array( $op['activate'], $ap, true ) ) { $ap[] = $op['activate']; sort( $ap ); $wpdb->update( $np . 'options', array( 'option_value' => serialize( $ap ) ), array( 'option_name' => 'active_plugins' ) ); }
			$o['active'] = $ap;
		}
		if ( ! empty( $op['page'] ) ) {
			$id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM `{$np}posts` WHERE post_name=%s AND post_type='page'", $op['page']['slug'] ) );
			if ( ! $id ) {
				$now = current_time( 'mysql' ); $g = current_time( 'mysql', 1 );
				$wpdb->insert( $np . 'posts', array( 'post_author' => 1, 'post_date' => $now, 'post_date_gmt' => $g, 'post_modified' => $now, 'post_modified_gmt' => $g, 'post_content' => $op['page']['content'], 'post_title' => $op['page']['title'], 'post_excerpt' => '', 'post_status' => 'publish', 'comment_status' => 'closed', 'ping_status' => 'closed', 'post_name' => $op['page']['slug'], 'to_ping' => '', 'pinged' => '', 'post_content_filtered' => '', 'post_type' => 'page', 'guid' => '' ) );
				$id = $wpdb->insert_id;
			}
			$o['page'] = (int) $id;
		}
		if ( ! empty( $op['mu'] ) ) { $o['mu'] = copy( __DIR__ . '/dev/nordic-dev-laas.php', $dst . '/wp-content/mu-plugins/nordic-dev-laas.php' ); }
		if ( ! empty( $op['cfgrepl'] ) ) { $c = file_get_contents( $dst . '/wp-config.php' ); foreach ( (array) $op['cfgrepl'] as $r ) { $c = str_replace( $r[0], $r[1], $c, $n ); $o['cfgrepl'][] = $n; } file_put_contents( $dst . '/wp-config.php', $c ); }
		if ( ! empty( $op['nbslots'] ) ) {
			$tz = new DateTimeZone( 'Europe/Copenhagen' ); $n = 0;
			for ( $i = 0; $i < (int) $op['nbslots']; $i++ ) {
				$d = new DateTime( 'today +' . $i . ' days', $tz ); if ( (int) $d->format( 'N' ) > 5 ) { continue; }
				for ( $a = new DateTime( $d->format( 'Y-m-d' ) . ' 08:30', $tz ), $e = new DateTime( $d->format( 'Y-m-d' ) . ' 15:00', $tz ); $a < $e; $a->modify( '+20 minutes' ) ) {
					$u = clone $a; $u->setTimezone( new DateTimeZone( 'UTC' ) );
					$n += (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `{$np}nb_slots` (starts_utc, dur_min, status) VALUES (%s, 20, 'open')", $u->format( 'Y-m-d H:i:s' ) ) );
				}
			}
			$o['nbslots'] = $n;
		}
		if ( ! empty( $op['rm'] ) ) { foreach ( (array) $op['rm'] as $f ) { $p = $dst . '/' . ltrim( $f, '/' ); if ( false === strpos( $f, '..' ) && file_exists( $p ) ) { $o['rm'][ $f ] = @unlink( $p ); } } }
		if ( ! empty( $op['sql'] ) ) {
			foreach ( (array) $op['sql'] as $i => $q ) {
				$q = str_replace( '{p}', $np, $q );
				if ( ! preg_match( '/^\s*SELECT\b/i', $q ) || preg_match( '/;/', $q ) ) { $o[ 'sql' . $i ] = 'afvist'; continue; }
				$o[ 'sql' . $i ] = $wpdb->get_results( $q, ARRAY_A );
			}
		}
		$log = $dst . '/wp-content/debug.log';
		$o['debug'] = file_exists( $log ) ? substr( (string) file_get_contents( $log ), -4000 ) : '';
		if ( ! empty( $op['clearlog'] ) && file_exists( $log ) ) { file_put_contents( $log, '' ); }
		return array( 'summary' => $o );
	}
	if ( 'smtpinfo' === $fn ) {
		// Kun læsning: hvordan sender sitet e-mail (FluentSMTP), uden adgangskoder.
		$s = get_option( 'fluentmail-settings' ); $o = array();
		foreach ( (array) ( $s['connections'] ?? array() ) as $k => $c ) {
			$p = (array) ( $c['provider_settings'] ?? array() );
			$o['conn'][ $k ] = array_intersect_key( $p, array_flip( array( 'provider', 'sender_email', 'host', 'port', 'encryption', 'auth', 'force_from_email', 'sender_name' ) ) );
		}
		$o['mappings'] = $s['mappings'] ?? null; $o['misc'] = array_intersect_key( (array) ( $s['misc'] ?? array() ), array_flip( array( 'default_connection', 'fallback_connection' ) ) );
		return array( 'summary' => $o );
	}
	if ( 'pgrep' === $fn ) {
		// Kun læsning: find tekst i et plugins PHP-filer (linjer med kontekst).
		$dir = WP_PLUGIN_DIR . '/' . sanitize_key( $op['plugin'] ); $o = array();
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) {
			if ( 'php' !== $f->getExtension() || false !== strpos( $f->getPathname(), '/vendor/' ) ) { continue; }
			foreach ( (array) file( $f->getPathname() ) as $n => $line ) { if ( preg_match( '/' . $op['re'] . '/', $line ) ) { $o[] = substr( $f->getPathname(), strlen( $dir ) ) . ':' . ( $n + 1 ) . ': ' . trim( substr( $line, 0, 220 ) ); if ( count( $o ) > 60 ) { break 2; } } }
		}
		return array( 'summary' => $o );
	}
	if ( 'mkpage' === $fn ) {
		// Opret eller opdater en udgivet side ud fra slug (godkendt indhold). Sætter skabelon og Rank Math titel/beskrivelse.
		$ex = get_page_by_path( $op['slug'], OBJECT, 'page' );
		$arr = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $op['title'], 'post_name' => $op['slug'], 'post_content' => $op['content'] );
		if ( $ex ) { $arr['ID'] = $ex->ID; if ( ! metadata_exists( 'post', $ex->ID, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $ex->ID, '_nordic_bk_' . $op['id'], wp_slash( $ex->post_content ) ); } $pid = wp_update_post( wp_slash( $arr ), true ); } else { $pid = wp_insert_post( wp_slash( $arr ), true ); }
		if ( is_wp_error( $pid ) ) { return array( 'error' => $pid->get_error_message() ); }
		if ( ! empty( $op['template'] ) ) { update_post_meta( $pid, '_wp_page_template', $op['template'] ); }
		foreach ( (array) ( $op['meta'] ?? array() ) as $k => $v ) { update_post_meta( $pid, $k, wp_slash( $v ) ); }
		return array( 'summary' => array( 'id' => $pid, 'url' => get_permalink( $pid ) ) );
	}
	if ( 'kokoq' === $fn ) {
		// Kun læsning af Koko Analytics-tabeller: q = [SELECT ...] med {p} for tabelpræfiks. Andre tabeller og andre kommandoer afvises.
		global $wpdb; $o = array( 'tables' => array() );
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'koko' ) . '%' ) ) as $tb ) { $o['tables'][ $tb ] = $wpdb->get_col( "SHOW COLUMNS FROM `$tb`" ); }
		foreach ( (array) ( $op['q'] ?? array() ) as $i => $sql ) {
			$sql = str_replace( '{p}', $wpdb->prefix, $sql );
			if ( ! preg_match( '/^\s*SELECT\b/i', $sql ) || preg_match( '/;|\b(insert|update|delete|drop|alter|create|replace|grant|into)\b/i', $sql ) ) { $o[ 'q' . $i ] = 'afvist'; continue; }
			preg_match_all( '/(?:from|join)\s+`?([a-z0-9_]+)/i', $sql, $m );
			$ok = true; foreach ( $m[1] as $tb ) { if ( 0 !== strpos( $tb, $wpdb->prefix . 'koko' ) ) { $ok = false; } }
			$o[ 'q' . $i ] = $ok ? $wpdb->get_results( $sql, ARRAY_A ) : 'afvist';
		}
		return array( 'summary' => $o );
	}
	if ( 'eltree' === $fn ) {
		// Kompakt elementtræ med type, tekst og links for de angivne indlæg (kun læsning).
		$o = array();
		foreach ( (array) $op['ids'] as $pid ) {
			$tree = json_decode( (string) get_post_meta( (int) $pid, '_elementor_data', true ), true );
			$list = array();
			$walk = function ( $els, $d ) use ( &$walk, &$list ) {
				foreach ( (array) $els as $e ) {
					$st = $e['settings'] ?? array(); $w = $e['widgetType'] ?? $e['elType'];
					$txt = '';
					foreach ( array( 'title', 'editor', 'text', 'title_text', 'description_text', 'button_text', 'html', 'paragraph' ) as $k ) {
						$v = $st[ $k ] ?? ''; if ( is_array( $v ) && isset( $v['value'] ) && is_string( $v['value'] ) ) { $v = $v['value']; } elseif ( is_array( $v ) && isset( $v['value']['content']['value'] ) ) { $v = (string) $v['value']['content']['value']; }
						if ( $v && is_string( $v ) ) { $txt .= $k . '=' . mb_substr( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $v ) ), 0, 50 ) . ' '; }
					}
					if ( ! empty( $st['link']['url'] ) ) { $txt .= 'link=' . $st['link']['url'] . ' '; }
					if ( ! empty( $st['icon_list'] ) ) { foreach ( $st['icon_list'] as $li ) { $txt .= '[' . mb_substr( wp_strip_all_tags( $li['text'] ?? '' ), 0, 40 ) . ( ! empty( $li['link']['url'] ) ? '->' . $li['link']['url'] : '' ) . '] '; } }
					$list[] = str_repeat( ' ', $d ) . $e['id'] . ' ' . $w . ' ' . $txt;
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'], $d + 1 ); }
				}
			};
			$walk( $tree, 0 );
			$o[ $pid ] = $list;
		}
		return array( 'summary' => $o );
	}
	if ( 'clone_after' === $fn ) {
		// Kopiér element src (med børn) og indsæt det efter element "after" i samme forælder. Nye id'er.
		// drop: originale børne-id'er, der udelades. set: originalt id => indstillinger, der overskrives.
		$pid = (int) $op['post'];
		$raw = (string) get_post_meta( $pid, '_elementor_data', true );
		$tree = json_decode( $raw, true );
		$find = function ( $els, $id ) use ( &$find ) { foreach ( $els as $e ) { if ( $e['id'] === $id ) { return $e; } if ( ! empty( $e['elements'] ) && ( $r = $find( $e['elements'], $id ) ) ) { return $r; } } return null; };
		$src = $find( ! empty( $op['src_post'] ) ? json_decode( (string) get_post_meta( (int) $op['src_post'], '_elementor_data', true ), true ) : $tree, $op['src'] );
		if ( ! $src ) { return array( 'error' => 'src ikke fundet' ); }
		$drop = (array) ( $op['drop'] ?? array() ); $set = (array) ( $op['set'] ?? array() ); $map = array();
		$re = function ( $e ) use ( &$re, $drop, $set, &$map ) {
			if ( isset( $set[ $e['id'] ] ) ) { $e['settings'] = array_replace_recursive( (array) $e['settings'], (array) $set[ $e['id'] ] ); }
			$nid = substr( md5( $e['id'] . wp_rand() ), 0, 7 ); $map[ $e['id'] ] = $nid; $e['id'] = $nid;
			$kids = array();
			foreach ( (array) ( $e['elements'] ?? array() ) as $k ) { if ( ! in_array( $k['id'], $drop, true ) ) { $kids[] = $re( $k ); } }
			$e['elements'] = $kids;
			return $e;
		};
		$copy = $re( $src );
		if ( ! empty( $op['repl'] ) ) { $rw = function ( &$e ) use ( &$rw, $op ) { if ( ! empty( $e['settings'] ) && is_array( $e['settings'] ) ) { array_walk_recursive( $e['settings'], function ( &$v ) use ( $op ) { if ( is_string( $v ) ) { foreach ( $op['repl'] as $p ) { $v = str_replace( $p[0], $p[1], $v ); } } } ); } foreach ( $e['elements'] as &$k ) { $rw( $k ); } }; $rw( $copy ); }
		$done = false;
		$ins = function ( &$els ) use ( &$ins, $op, $copy, &$done ) {
			foreach ( $els as $i => $e ) {
				if ( $e['id'] === $op['after'] ) { array_splice( $els, $i + 1, 0, array( $copy ) ); $done = true; return; }
				if ( ! empty( $els[ $i ]['elements'] ) ) { $ins( $els[ $i ]['elements'] ); if ( $done ) { return; } }
			}
		};
		$ins( $tree );
		if ( ! $done ) { return array( 'error' => 'after ikke fundet' ); }
		if ( ! metadata_exists( 'post', $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		delete_post_meta( $pid, '_elementor_css' );
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $map );
	}
	if ( 'elset' === $fn ) {
		// Overskriv indstillinger på elementer efter id i ét indlæg: set: id => settings. Backup i _nordic_bk_<op-id>.
		$pid = (int) $op['post'];
		$raw = (string) get_post_meta( $pid, '_elementor_data', true );
		$tree = json_decode( $raw, true ); $n = array();
		$walk = function ( &$els ) use ( &$walk, $op, &$n ) {
			foreach ( $els as &$e ) {
				if ( isset( $op['set'][ $e['id'] ] ) ) { $e['settings'] = array_replace_recursive( (array) $e['settings'], (array) $op['set'][ $e['id'] ] ); $n[] = $e['id']; }
				if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
			}
		};
		$walk( $tree );
		if ( ! metadata_exists( 'post', $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		delete_post_meta( $pid, '_elementor_css' );
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $n );
	}
	if ( 'pcrepl' === $fn ) {
		// Erstat præcis tekst i en sides post_content (ikke-Elementor-sider): r = [[post, fra, til], ...]. Backup i _nordic_bk_<op-id>.
		$log = array();
		foreach ( (array) $op['r'] as $r ) {
			$p = get_post( (int) $r[0] ); if ( ! $p ) { $log[] = $r[0] . ': ingen side'; continue; }
			$n = substr_count( $p->post_content, $r[1] );
			if ( ! $n ) { $log[] = $r[0] . ': ikke fundet'; continue; }
			if ( ! metadata_exists( 'post', $p->ID, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $p->ID, '_nordic_bk_' . $op['id'], wp_slash( $p->post_content ) ); }
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => str_replace( $r[1], $r[2], $p->post_content ) ) ) );
			$log[] = $r[0] . ': ok x' . $n;
		}
		return array( 'summary' => $log );
	}
	if ( 'metarepl' === $fn ) {
		// Erstat tekst i SEO-felter på alle publicerede sider: _nordic_seo (array) og rank_math_*-tekstfelter. r = [[fra, til], ...]. dry = kun vis.
		global $wpdb; $log = array();
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_type IN ('page','post')" );
		foreach ( $ids as $pid ) {
			foreach ( array( '_nordic_seo', 'rank_math_title', 'rank_math_description', 'rank_math_facebook_title', 'rank_math_facebook_description', 'rank_math_twitter_title', 'rank_math_twitter_description' ) as $k ) {
				$v = get_post_meta( $pid, $k, true ); if ( '' === $v || null === $v ) { continue; } $n = 0;
				foreach ( (array) $op['r'] as $r ) { if ( is_array( $v ) ) { foreach ( $v as $kk => $vv ) { if ( is_string( $vv ) && false !== strpos( $vv, $r[0] ) ) { $v[ $kk ] = str_replace( $r[0], $r[1], $vv ); $n++; } } } elseif ( is_string( $v ) && false !== strpos( $v, $r[0] ) ) { $v = str_replace( $r[0], $r[1], $v ); $n++; } }
				if ( $n ) { $log[] = $pid . ' ' . $k . ' x' . $n; if ( empty( $op['dry'] ) ) { update_post_meta( $pid, $k, is_array( $v ) ? $v : wp_slash( $v ) ); } }
			}
		}
		return array( 'summary' => $log );
	}
	if ( 'proaudit' === $fn ) {
		// Kun læsning: hvilke Elementor Pro-funktioner bruges (widgets, skabeloner, betingelser, formularindsendelser).
		global $wpdb; $w = array(); $per = array();
		$rows = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_status, p.post_title, m.meta_value FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status IN ('publish','draft','private') AND p.post_type NOT IN ('revision')" );
		foreach ( $rows as $r ) {
			$t = json_decode( $r->meta_value, true ); if ( ! is_array( $t ) ) { continue; }
			$walk = function ( $els ) use ( &$walk, &$w, &$per, $r ) {
				foreach ( $els as $e ) {
					$k = isset( $e['widgetType'] ) ? $e['widgetType'] : ( isset( $e['elType'] ) ? 'el:' . $e['elType'] : '?' );
					$w[ $k ] = ( isset( $w[ $k ] ) ? $w[ $k ] : 0 ) + 1;
					$per[ $k ][ $r->ID ] = $r->post_type . '/' . $r->post_status . ' ' . $r->post_title;
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $t );
		}
		arsort( $w );
		$tpl = $wpdb->get_results( "SELECT p.ID, p.post_title, p.post_status, (SELECT meta_value FROM $wpdb->postmeta WHERE post_id=p.ID AND meta_key='_elementor_template_type') AS type, (SELECT meta_value FROM $wpdb->postmeta WHERE post_id=p.ID AND meta_key='_elementor_conditions') AS cond FROM $wpdb->posts p WHERE p.post_type='elementor_library'", ARRAY_A );
		$sub = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'e_submissions' ) ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}e_submissions" ) : -1;
		$small = array(); foreach ( $per as $k => $v ) { if ( count( $v ) <= 12 ) { $small[ $k ] = $v; } else { $small[ $k ] = count( $v ) . ' poster'; } }
		return array( 'summary' => array( 'widgets' => $w, 'where' => $small, 'templates' => $tpl, 'pro_conditions' => get_option( 'elementor_pro_theme_builder_conditions' ), 'submissions' => $sub, 'plugins' => get_option( 'active_plugins' ), 'pro_ver' => defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : null, 'el_ver' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null ) );
	}
	if ( 'grep899' === $fn ) {
		// Kun læsning: find mønster i posts (indhold, titel, uddrag), postmeta, options, Fluent Forms og nordic-filer. q = tekst.
		global $wpdb; $q = $op['q']; $o = array(); $like = '%' . $wpdb->esc_like( $q ) . '%';
		$ctx = function ( $s ) use ( $q ) { $r = array(); $i = 0; while ( false !== ( $i = strpos( $s, $q, $i ) ) && count( $r ) < 8 ) { $r[] = substr( $s, max( 0, $i - 70 ), 110 ); $i += strlen( $q ); } return $r; };
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status, post_title, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status IN ('publish','private','draft') AND post_type NOT IN ('revision') AND (post_content LIKE %s OR post_title LIKE %s OR post_excerpt LIKE %s)", $like, $like, $like ), ARRAY_A ) as $r ) { $o[] = array( 'post', $r['ID'], $r['post_type'], $r['post_status'], $ctx( $r['post_title'] . ' | ' . $r['post_excerpt'] . ' | ' . $r['post_content'] ) ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key, m.meta_value, p.post_status, p.post_type FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_status IN ('publish','private','draft') AND p.post_type<>'revision' AND m.meta_key NOT LIKE '\\_nordic\\_bk\\_%%' AND m.meta_key NOT IN ('_elementor_css','_elementor_element_cache','_elementor_page_assets') AND m.meta_value LIKE %s", $like ), ARRAY_A ) as $r ) { $o[] = array( 'meta', $r['post_id'], $r['post_type'], $r['meta_key'], $ctx( $r['meta_value'] ) ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE '%%transient%%' AND option_name NOT LIKE 'litespeed%%'", $like ), ARRAY_A ) as $r ) { $o[] = array( 'option', $r['option_name'], $ctx( $r['option_value'] ) ); }
		foreach ( array( 'fluentform_forms' => 'form_fields', 'fluentform_form_meta' => 'value' ) as $tb => $col ) { $tbl = $wpdb->prefix . $tb; if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) !== $tbl ) { continue; } foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT id, $col AS v FROM `$tbl` WHERE $col LIKE %s", $like ), ARRAY_A ) as $r ) { $o[] = array( $tb, $r['id'], $ctx( $r['v'] ) ); } }
		$files = array_merge( glob( WP_CONTENT_DIR . '/plugins/nordic-*/*.php' ) ?: array(), glob( WP_CONTENT_DIR . '/plugins/nordic-*/*/*.php' ) ?: array(), glob( WP_CONTENT_DIR . '/plugins/nordic-*/*/*.html' ) ?: array(), glob( WP_CONTENT_DIR . '/mu-plugins/*.php' ) ?: array(), glob( get_stylesheet_directory() . '/*.php' ) ?: array() );
		foreach ( $files as $f ) { $s = (string) file_get_contents( $f ); if ( false !== strpos( $s, $q ) ) { $o[] = array( 'file', str_replace( WP_CONTENT_DIR, '', $f ), $ctx( $s ) ); } }
		if ( function_exists( 'nordic_seo_current' ) ) { $o[] = array( 'seo_fn', ( new ReflectionFunction( 'nordic_seo_current' ) )->getFileName() ); }
		return array( 'summary' => $o );
	}
	if ( 'dbgrep' === $fn ) {
		// Kun læsning: find tekst i Fluent Forms (felter, bekræftelser, notifikationer) og options. q = [tekst, ...].
		global $wpdb; $o = array();
		$t = array( 'fluentform_forms' => array( 'id', 'form_fields' ), 'fluentform_form_meta' => array( 'meta_key', 'value' ), 'options' => array( 'option_name', 'option_value' ) );
		foreach ( (array) $op['q'] as $q ) {
			foreach ( $t as $tb => $c ) {
				$tbl = $wpdb->prefix . $tb;
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) !== $tbl ) { continue; }
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$c[0]} AS k, SUBSTRING({$c[1]}, GREATEST(1, LOCATE(%s, {$c[1]}) - 100), 220) AS s FROM `$tbl` WHERE {$c[1]} LIKE %s LIMIT 20", $q, '%' . $wpdb->esc_like( $q ) . '%' ), ARRAY_A );
				if ( $rows ) { $o[ $q . ' @ ' . $tb ] = $rows; }
			}
		}
		return array( 'summary' => $o );
	}
	if ( 'elrepl' === $fn ) {
		// Erstat præcis tekst i et elements tekstfelt: [post, id, felt, fra, til]. Fejler hvis "fra" ikke findes.
		$log = array();
		$rows = array();
		foreach ( $op['r'] as $r ) {
			if ( '*' === $r[0] ) { global $wpdb; foreach ( $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" ) as $x ) { $r[0] = (int) $x; $rows[] = $r; } } else { $rows[] = $r; }
		}
		foreach ( $rows as $r ) {
			list( $pid, $id, $field, $from, $to ) = $r;
			$raw = (string) get_post_meta( (int) $pid, '_elementor_data', true );
			$tree = json_decode( $raw, true ); $hit = 0;
			$walk = function ( &$els ) use ( &$walk, $id, $field, $from, $to, &$hit ) {
				foreach ( $els as &$e ) {
					if ( '*' === $field && ( '*' === $id || $e['id'] === $id ) && ! empty( $e['settings'] ) && is_array( $e['settings'] ) ) {
						array_walk_recursive( $e['settings'], function ( &$v ) use ( $from, $to, &$hit ) { if ( is_string( $v ) && false !== strpos( $v, $from ) ) { $v = str_replace( $from, $to, $v ); $hit++; } } );
					} elseif ( $e['id'] === $id ) {
						if ( false !== strpos( $field, '.' ) ) { list( $a, $i, $b ) = explode( '.', $field ); $ref = &$e['settings'][ $a ][ (int) $i ][ $b ]; } else { $ref = &$e['settings'][ $field ]; }
						if ( is_string( $ref ) && false !== strpos( $ref, $from ) ) { $ref = str_replace( $from, $to, $ref ); $hit++; }
						unset( $ref );
					}
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $tree );
			if ( $hit ) {
				if ( ! metadata_exists( 'post', (int) $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( (int) $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
				update_post_meta( (int) $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
				delete_post_meta( (int) $pid, '_elementor_css' );
			}
			if ( $hit || '*' !== $op['r'][0][0] ) { $log[] = $pid . '/' . $id . ': ' . ( $hit ? 'ok x' . $hit : 'IKKE FUNDET' ); }
		}
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $log );
	}
	if ( 'postmeta' === $fn ) {
		// Sæt metafelter: set: [ [post, nøgle, værdi], ... ]. Gammel værdi logges.
		$log = array();
		foreach ( $op['set'] as $x ) { $log[] = $x[0] . ' ' . $x[1] . ' (før: ' . mb_substr( (string) get_post_meta( (int) $x[0], $x[1], true ), 0, 80 ) . ')'; update_post_meta( (int) $x[0], $x[1], wp_slash( $x[2] ) ); }
		return array( 'summary' => $log );
	}
	if ( 'clone_page' === $fn ) {
		// Ny side som kopi af en eksisterende Elementor-side: behold udvalgte topsektioner, fjern/ret elementer, indsæt nye efter et id.
		$src = (int) $op['src'];
		$vk = 'page:' . $op['key'];
		$pid = (int) ( $st['vars'][ $vk ] ?? 0 );
		if ( ! $pid ) {
			$pid = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $op['title'], 'post_name' => $op['slug'] ) );
			if ( ! $pid ) { return array( 'error' => 'kunne ikke oprette side' ); }
			$st['vars'][ $vk ] = $pid; update_option( 'nordic_import_state', $st, false );
		}
		foreach ( array( '_elementor_edit_mode', '_elementor_template_type', '_elementor_version', '_elementor_pro_version', '_elementor_page_settings', '_wp_page_template' ) as $k ) {
			$v = get_post_meta( $src, $k, true ); if ( '' !== $v ) { update_post_meta( $pid, $k, wp_slash( $v ) ); }
		}
		$tree = json_decode( (string) get_post_meta( $src, '_elementor_data', true ), true );
		$tree = array_values( array_filter( $tree, function ( $e ) use ( $op ) { return in_array( $e['id'], $op['keep'], true ); } ) );
		$json = wp_json_encode( $op['insert'] ?? array() );
		$json = str_replace( '{{ff}}', (string) ( $st['vars']['ff'] ?? '' ), $json );
		$insert = json_decode( $json, true );
		$walk = function ( &$els ) use ( &$walk, $op, $insert ) {
			$out = array();
			foreach ( $els as $e ) {
				if ( in_array( $e['id'], (array) ( $op['drop'] ?? array() ), true ) ) { continue; }
				if ( isset( $op['set'][ $e['id'] ] ) ) { $e['settings'] = array_replace_recursive( (array) $e['settings'], (array) $op['set'][ $e['id'] ] ); }
				if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				$out[] = $e;
				foreach ( $insert as $after => $new ) { if ( $after === $e['id'] ) { foreach ( $new as $n ) { $out[] = $n; } } }
			}
			$els = $out;
		};
		$walk( $tree );
		// Element-id'er beholdes: Elementors CSS er pr. side, så de kolliderer ikke.
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		delete_post_meta( $pid, '_elementor_css' );
		wp_update_post( array( 'ID' => $pid, 'post_title' => $op['title'], 'post_name' => $op['slug'], 'post_status' => 'publish' ) );
		foreach ( (array) ( $op['meta'] ?? array() ) as $k => $v ) { update_post_meta( $pid, $k, wp_slash( $v ) ); }
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $pid );
	}
	if ( 'menu_item' === $fn ) {
		// Tilføj et link-menupunkt til den menu, som en nav-menu-widget i en skabelon bruger.
		$tree = json_decode( (string) get_post_meta( (int) $op['tpl'], '_elementor_data', true ), true );
		$find = function ( $els ) use ( &$find, $op ) { foreach ( $els as $e ) { if ( $e['id'] === $op['widget'] ) { return $e['settings']['menu'] ?? ''; } if ( ! empty( $e['elements'] ) && ( $r = $find( $e['elements'] ) ) ) { return $r; } } return ''; };
		$slug = $find( $tree );
		$menu = wp_get_nav_menu_object( $slug );
		if ( ! $menu ) { return array( 'error' => 'menu ikke fundet: ' . $slug ); }
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $it ) { if ( $it->url === $op['url'] ) { return array( 'summary' => 'findes allerede ' . $it->ID ); } }
		$id = wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => $op['title'], 'menu-item-url' => $op['url'], 'menu-item-type' => 'custom', 'menu-item-status' => 'publish', 'menu-item-classes' => $op['classes'] ?? '', 'menu-item-position' => (int) ( $op['position'] ?? 99 ) ) );
		return array( 'summary' => array( 'menu' => $slug, 'item' => $id ) );
	}
	if ( 'btnlink' === $fn ) {
		// Skift link på knapper med en bestemt tekst og et bestemt nuværende link i alle publicerede Elementor-sider.
		global $wpdb;
		$ids = $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_elementor_data' WHERE p.post_status='publish'" );
		$log = array();
		foreach ( $ids as $pid ) {
			$GLOBALS['nordic_btn_pid'] = (int) $pid;
			$raw = (string) get_post_meta( (int) $pid, '_elementor_data', true );
			$tree = json_decode( $raw, true ); if ( ! is_array( $tree ) ) { continue; }
			$n = 0;
			$walk = function ( &$els ) use ( &$walk, &$n, $op ) {
				foreach ( $els as &$e ) {
					if ( 'button' === ( $e['widgetType'] ?? '' ) && trim( (string) ( $e['settings']['text'] ?? '' ) ) === $op['text'] && ( $e['settings']['link']['url'] ?? '' ) === $op['from'] && ( empty( $op['posts'] ) || in_array( $GLOBALS['nordic_btn_pid'], $op['posts'], true ) ) ) { $e['settings']['link']['url'] = $op['to']; if ( ! empty( $op['new_text'] ) ) { $e['settings']['text'] = $op['new_text']; } $n++; }
					if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
				}
			};
			$walk( $tree );
			if ( $n ) {
				if ( ! metadata_exists( 'post', (int) $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( (int) $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
				update_post_meta( (int) $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
				delete_post_meta( (int) $pid, '_elementor_css' );
				$log[ $pid ] = $n;
			}
		}
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => $log );
	}
	if ( 'reorder' === $fn ) {
		// Ny rækkefølge for børnene i en container: order = liste af barn-id'er (alle skal være med).
		$pid = (int) $op['post'];
		$raw = (string) get_post_meta( $pid, '_elementor_data', true );
		$tree = json_decode( $raw, true ); $ok = false;
		$walk = function ( &$els ) use ( &$walk, $op, &$ok ) {
			foreach ( $els as &$e ) {
				if ( $e['id'] === $op['parent'] ) {
					$by = array(); foreach ( $e['elements'] as $k ) { $by[ $k['id'] ] = $k; }
					if ( count( $by ) !== count( $op['order'] ) || array_diff( $op['order'], array_keys( $by ) ) ) { return; }
					$e['elements'] = array_map( function ( $i ) use ( $by ) { return $by[ $i ]; }, $op['order'] ); $ok = true; return;
				}
				if ( ! empty( $e['elements'] ) ) { $walk( $e['elements'] ); }
			}
		};
		$walk( $tree );
		if ( ! $ok ) { return array( 'error' => 'reorder: forælder ikke fundet eller id-liste passer ikke' ); }
		if ( ! metadata_exists( 'post', $pid, '_nordic_bk_' . $op['id'] ) ) { add_post_meta( $pid, '_nordic_bk_' . $op['id'], wp_slash( $raw ) ); }
		update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		delete_post_meta( $pid, '_elementor_css' ); delete_post_meta( $pid, '_elementor_element_cache' );
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => 'ok' );
	}
	if ( 'metarepl' === $fn ) {
		// Erstat tekst i et metafelt (også serialiseret) på alle publicerede indlæg: keys, r = [[fra, til], ...].
		global $wpdb; $log = array();
		foreach ( (array) $op['keys'] as $key ) {
			foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT m.post_id FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID=m.post_id AND p.post_status='publish' WHERE m.meta_key=%s", $key ) ) as $pid ) {
				$v = get_post_meta( (int) $pid, $key, true ); $n = 0;
				$f = function ( $x ) use ( &$f, $op, &$n ) {
					if ( is_array( $x ) ) { foreach ( $x as $k => $y ) { $x[ $k ] = $f( $y ); } return $x; }
					if ( is_string( $x ) ) { foreach ( $op['r'] as $r ) { if ( false !== strpos( $x, $r[0] ) ) { $x = str_replace( $r[0], $r[1], $x ); $n++; } } }
					return $x;
				};
				$nv = $f( $v );
				if ( $n ) { update_post_meta( (int) $pid, $key, wp_slash( $nv ) ); $log[] = $pid . ' ' . $key . ' x' . $n; }
			}
		}
		return array( 'summary' => $log );
	}
	if ( 'filerepl' === $fn ) {
		// Erstat tekst i den fil, der definerer en funktion (fx et kodeudsnit). Backup ved siden af filen.
		if ( ! function_exists( $op['func'] ) ) { return array( 'error' => 'funktion findes ikke' ); }
		$rf = new ReflectionFunction( $op['func'] ); $file = $rf->getFileName();
		if ( 0 !== strpos( realpath( $file ), realpath( WP_CONTENT_DIR ) ) ) { return array( 'error' => 'fil uden for wp-content: ' . $file ); }
		$c = file_get_contents( $file ); $n = 0;
		foreach ( (array) ( $op['r'] ?? array() ) as $r ) { $k = substr_count( $c, $r[0] ); if ( $k ) { $c = str_replace( $r[0], $r[1], $c ); $n += $k; } }
		if ( $n && empty( $op['dry'] ) ) { copy( $file, $file . '.bak-' . gmdate( 'Ymd-His' ) ); file_put_contents( $file, $c ); if ( function_exists( 'opcache_invalidate' ) ) { opcache_invalidate( $file, true ); } }
		return array( 'summary' => array( 'file' => str_replace( WP_CONTENT_DIR, '', $file ), 'hits' => $n ) );
	}
	if ( 'poststatus' === $fn ) {
		// Skift status på sider (fx publish -> draft). Gammel status logges, så det kan rulles tilbage.
		$log = array();
		foreach ( (array) $op['ids'] as $pid ) { $p = get_post( (int) $pid ); if ( $p ) { $log[] = $pid . ' ' . $p->post_name . ': ' . $p->post_status . ' -> ' . $op['status']; wp_update_post( array( 'ID' => (int) $pid, 'post_status' => $op['status'] ) ); } }
		return array( 'summary' => $log );
	}
	if ( 'menu_retarget' === $fn ) {
		// Menupunkter, der peger på siden med slug X, laves om til et link til en anden adresse (titlen bevares).
		$page = get_page_by_path( $op['slug'] ); if ( ! $page ) { return array( 'error' => 'side ikke fundet' ); }
		$log = array();
		foreach ( get_posts( array( 'post_type' => 'nav_menu_item', 'numberposts' => -1, 'post_status' => 'any', 'meta_key' => '_menu_item_object_id', 'meta_value' => $page->ID ) ) as $it ) {
			if ( 'post_type' !== get_post_meta( $it->ID, '_menu_item_type', true ) ) { continue; }
			$title = $it->post_title ? $it->post_title : $page->post_title;
			wp_update_post( array( 'ID' => $it->ID, 'post_title' => $title ) );
			update_post_meta( $it->ID, '_menu_item_type', 'custom' ); update_post_meta( $it->ID, '_menu_item_object', 'custom' );
			update_post_meta( $it->ID, '_menu_item_object_id', $it->ID ); update_post_meta( $it->ID, '_menu_item_url', $op['url'] );
			$log[] = $it->ID . ' "' . $title . '"';
		}
		return array( 'summary' => $log );
	}
	if ( 'grep' === $fn ) {
		// Find en tekststreng i indlæg, metadata og options (kun læsning).
		global $wpdb;
		$q = '%' . $wpdb->esc_like( $op['q'] ) . '%';
		$o = array(
			'posts' => $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status, post_title FROM $wpdb->posts WHERE post_content LIKE %s LIMIT 20", $q ), ARRAY_A ),
			'meta'  => $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_key FROM $wpdb->postmeta WHERE meta_value LIKE %s LIMIT 20", $q ), ARRAY_A ),
			'opts'  => $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_value LIKE %s LIMIT 20", $q ) ),
		);
		$files = array();
		foreach ( array( get_stylesheet_directory(), get_template_directory() ) as $d ) {
			foreach ( (array) glob( $d . '/*.{css,php}', GLOB_BRACE ) as $f ) { if ( false !== strpos( (string) file_get_contents( $f ), $op['q'] ) ) { $files[] = $f; } }
		}
		$o['files'] = array_values( array_unique( $files ) );
		if ( ! empty( $op['ctx_all'] ) ) {
			$o['ctx_all'] = array();
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_value FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID=m.post_id AND p.post_status='publish' WHERE m.meta_key='_elementor_data' AND m.meta_value LIKE %s", $q ), ARRAY_A ) as $r ) {
				$v = $r['meta_value'];
				for ( $i = strpos( $v, $op['q'] ); false !== $i && count( $o['ctx_all'] ) < 40; $i = strpos( $v, $op['q'], $i + 1 ) ) { $o['ctx_all'][] = $r['post_id'] . ' ' . get_post_field( 'post_name', $r['post_id'] ) . ': ' . substr( $v, max( 0, $i - 220 ), 380 ); }
			}
		}
		if ( ! empty( $op['ctx_post'] ) ) {
			$v = (string) get_post_meta( (int) $op['ctx_post'], '_elementor_data', true );
			$o['ctx'] = array();
			for ( $i = strpos( $v, $op['q'] ); false !== $i && count( $o['ctx'] ) < 5; $i = strpos( $v, $op['q'], $i + 1 ) ) { $o['ctx'][] = substr( $v, max( 0, $i - 300 ), 600 ); }
		}
		return array( 'summary' => $o );
	}
	if ( 'opts' === $fn ) {
		global $wpdb;
		$o = array();
		foreach ( $op['like'] as $l ) {
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_name, LEFT(option_value,300) v FROM $wpdb->options WHERE option_name LIKE %s LIMIT 30", $l ), ARRAY_A ) as $r ) { $o[ $r['option_name'] ] = $r['v']; }
		}
		$o['_files'] = array( 'maintenance' => file_exists( ABSPATH . '.maintenance' ), 'mu' => array_values( array_diff( (array) @scandir( WP_CONTENT_DIR . '/mu-plugins' ), array( '.', '..' ) ) ) );
		return array( 'summary' => $o );
	}
	if ( 'fs' === $fn ) {
		// Filoperationer inden for kontoens domænemapper: [ ['rename', fra, til], ['rmtree', sti] ]
		$root = '/home/' . $op['user'] . '/domains/';
		$log = array();
		$rm = function ( $p ) use ( &$rm ) {
			if ( is_link( $p ) || is_file( $p ) ) { return @unlink( $p ); }
			if ( ! is_dir( $p ) ) { return true; }
			foreach ( array_diff( (array) scandir( $p ), array( '.', '..' ) ) as $f ) { $rm( $p . '/' . $f ); }
			return @rmdir( $p );
		};
		foreach ( $op['steps'] as $s ) {
			foreach ( array_slice( $s, 1 ) as $p ) { if ( 0 !== strpos( $p, $root ) || false !== strpos( $p, '..' ) ) { return array( 'error' => 'sti uden for domæner: ' . $p ); } }
			if ( 'rename' === $s[0] ) { $log[] = 'rename ' . basename( $s[1] ) . ': ' . ( @rename( $s[1], $s[2] ) ? 'ok' : 'FEJL' ); }
			if ( 'rmtree' === $s[0] ) { $log[] = 'rmtree ' . basename( $s[1] ) . ': ' . ( $rm( $s[1] ) ? 'ok' : 'FEJL' ); }
			if ( 'exists' === $s[0] ) { $log[] = 'exists ' . $s[1] . ': ' . ( file_exists( $s[1] ) ? 'ja' : 'nej' ); }
		}
		return array( 'summary' => $log );
	}
	if ( 'fscheck' === $fn ) {
		$base = '/home/' . $op['user'] . '/domains/';
		$o = array( 'abspath' => ABSPATH );
		foreach ( array( $op['src_domain'], $op['dst_domain'] ) as $d ) {
			$dir = $base . $d;
			$t1 = $dir . '/nordic_rename_test_a'; $t2 = $dir . '/nordic_rename_test_b';
			$ok = @mkdir( $t1 ) && @rename( $t1, $t2 ) && @rmdir( $t2 );
			$o[ $d ] = array( 'dir_writable' => is_writable( $dir ), 'rename_ok' => $ok, 'public_html' => is_dir( $dir . '/public_html' ),
				'entries' => array_slice( (array) @scandir( $dir . '/public_html' ), 0, 40 ), 'wpconfig_has_dev' => false !== strpos( (string) @file_get_contents( $dir . '/public_html/wp-config.php' ), 'dev.' ) );
		}
		global $wpdb;
		$o['db_mb'] = $wpdb->get_var( $wpdb->prepare( 'SELECT ROUND(SUM(data_length+index_length)/1048576,1) FROM information_schema.tables WHERE table_schema=%s', DB_NAME ) );
		return array( 'summary' => $o );
	}
	if ( 'sr' === $fn || 'golive' === $fn || 'rollback' === $fn ) {
		return nordic_imp_golive( $fn, $op );
	}
	if ( 'maildiag' === $fn ) {
		// Fejlsøgning af formular-mail: seneste indsendelser, Fluent Forms-log og én testmail med fuld fejltekst.
		global $wpdb;
		$o = array();
		$o['subs'] = $wpdb->get_results( "SELECT id, form_id, created_at, status FROM {$wpdb->prefix}fluentform_submissions ORDER BY id DESC LIMIT 5", ARRAY_A );
		$o['logs'] = $wpdb->get_results( "SELECT created_at, title, status, description FROM {$wpdb->prefix}fluentform_logs ORDER BY id DESC LIMIT 8", ARRAY_A );
		$o['notif'] = $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$wpdb->prefix}fluentform_form_meta WHERE meta_key='notifications' AND form_id=%d", (int) nordic_imp_subst( '{{ff}}', $st['vars'] ) ) );
		$o['smtp_plugins'] = array_values( array_filter( (array) get_option( 'active_plugins' ), function ( $p ) { return false !== stripos( $p, 'smtp' ) || false !== stripos( $p, 'mail' ); } ) );
		$err = null;
		add_action( 'wp_mail_failed', function ( $e ) use ( &$err ) { $err = $e->get_error_message(); } );
		if ( ! empty( $op['send_to'] ) ) {
			$o['sent'] = wp_mail( $op['send_to'], 'Test fra hjemmesiden ' . wp_parse_url( home_url(), PHP_URL_HOST ), "Teknisk test af formular-mail fra hjemmesiden. Kan slettes.\n", array( 'From: Nordic Specialhospital <' . $op['from'] . '>' ) );
			$o['err'] = $err;
		}
		return array( 'summary' => $o );
	}
	if ( 'ff_mail' === $fn ) {
		// Afsender på formularens mail: fast adresse (SPF-godkendt) + svar-til patientens e-mail, hvis udfyldt.
		global $wpdb;
		$id = ( 'all' === ( $op['form'] ?? '' ) ) ? 0 : (int) nordic_imp_subst( $op['form'] ?? '{{ff}}', $st['vars'] );
		$t = $wpdb->prefix . 'fluentform_form_meta';
		$rows = ( 'all' === ( $op['form'] ?? '' ) ) ? $wpdb->get_results( "SELECT id, value FROM $t WHERE meta_key = 'notifications'" ) : $wpdb->get_results( $wpdb->prepare( "SELECT id, value FROM $t WHERE form_id = %d AND meta_key = 'notifications'", $id ) );
		if ( ! $rows ) { return array( 'error' => 'ingen notifikation for formular ' . $id ); }
		foreach ( $rows as $r ) {
			$v = json_decode( $r->value, true );
			$v['fromEmail'] = $op['from_email'];
			$v['replyTo'] = '{inputs.email}';
			$wpdb->update( $t, array( 'value' => wp_json_encode( $v ) ), array( 'id' => $r->id ) );
		}
		return array( 'summary' => count( $rows ) );
	}
	if ( 'clear_cache' === $fn ) {
		if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
		return array( 'summary' => 'ok' );
	}
	return array( 'error' => 'ukendt trin ' . $fn );
}
