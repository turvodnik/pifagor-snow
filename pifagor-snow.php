<?php
/**
 * Plugin Name:       Pifagor Snow
 * Description:       Light snow over the site: one canvas, no libraries, about 1.6 KB gzip, starts after the page has loaded. Clicks pass through.
 * Version:           1.1.1
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            Pifagor Studio
 * License:           GPL-2.0-or-later
 * Text Domain:       pifagor-snow
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

/** Default look. Shadow #504682 at 0.35 = rgba(80,70,130,0.35): soft lilac outline, visible on light and dark. */
function pfsnow_defaults() {
	return array(
		'on'     => 1,
		'amount' => 2,
		'size'   => 1,
		'speed'  => 1,
		'color'  => '#ffffff',
		'shadow' => '#504682',
		'alpha'  => 0.35,
		'light'  => 0,
		'mouse'  => 1,
		'delay'  => 0,
		'phone'  => 0,
	);
}

/** Ready-made flake colors for the settings page. */
function pfsnow_presets() {
	return array(
		'#ffffff' => __( 'White', 'pifagor-snow' ),
		'#cfe3ff' => __( 'Ice blue', 'pifagor-snow' ),
		'#dfe5ee' => __( 'Silver', 'pifagor-snow' ),
		'#e6dcff' => __( 'Lavender', 'pifagor-snow' ),
	);
}

/** "For a light site": blue-ish flakes (if white is chosen) and a stronger soft outline. */
function pfsnow_look( $o ) {
	$c = sanitize_hex_color( $o['color'] ) ? $o['color'] : '#ffffff';
	$h = sanitize_hex_color( $o['shadow'] ) ? $o['shadow'] : '#504682';
	$a = (float) $o['alpha'];
	$b = 3;
	if ( $o['light'] ) {
		$c = '#ffffff' === strtolower( $c ) ? '#b4d0f7' : $c;
		$h = '#24467e';
		$a = max( $a, 0.8 );
		$b = 2.5;
	}
	$rgb = array_map( 'hexdec', str_split( strlen( $h ) === 4 ? $h[1] . $h[1] . $h[2] . $h[2] . $h[3] . $h[3] : substr( $h, 1 ), 2 ) );
	// %F, not %s: PHP 7.4 casts floats with the server locale ("0,35" under ru_RU), which breaks the CSS color.
	return array( $c, sprintf( 'rgba(%d,%d,%d,%.2F)', $rgb[0], $rgb[1], $rgb[2], max( 0, min( 1, $a ) ) ), $b );
}

function pfsnow_opts() {
	return wp_parse_args( (array) get_option( 'pfsnow', array() ), pfsnow_defaults() );
}

/* ---------- Front end: one inline script at the end of the page ---------- */

add_action( 'wp_footer', 'pfsnow_print', 99 );
function pfsnow_print() {
	$o = pfsnow_opts();
	if ( ! $o['on'] || is_admin() || is_feed() || is_embed() || is_customize_preview() || pfsnow_is_builder() ) {
		return;
	}
	$js = file_get_contents( __DIR__ . '/assets/snow.min.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $js ) {
		return;
	}
	$levels = array( 1 => array( 35, 0.5 ), 2 => array( 70, 1 ), 3 => array( 140, 1.8 ) );
	$lv     = $levels[ (int) $o['amount'] ] ?? $levels[2];
	$look   = pfsnow_look( $o );
	$cfg    = array(
		'n' => $lv[0],
		'k' => $lv[1],
		's' => (float) $o['size'],
		'v' => (float) $o['speed'],
		'c' => $look[0],
		'h' => $look[1],
		'b' => $look[2],
		'm' => (int) $o['mouse'],
		't' => (int) $o['delay'] * 1000,
		'p' => (int) $o['phone'],
	);
	wp_print_inline_script_tag( str_replace( 'PFSNOW_CFG', wp_json_encode( $cfg ), $js ), array( 'id' => 'pifagor-snow' ) );
}

/** Page builders and their previews: no snow inside the editor. */
function pfsnow_is_builder() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( function_exists( 'bricks_is_builder' ) && ( bricks_is_builder() || bricks_is_builder_iframe() ) ) {
		return true;
	}
	foreach ( array( 'elementor-preview', 'fl_builder', 'et_fb', 'ct_builder', 'brizy-edit-iframe', 'vc_editable', 'breakdance_iframe' ) as $k ) {
		if ( isset( $_GET[ $k ] ) ) {
			return true;
		}
	}
	return false;
}

/* ---------- Admin: Settings -> Pifagor Snow ---------- */

if ( is_admin() ) {
	add_action( 'admin_init', 'pfsnow_admin_init' );
	add_action( 'admin_menu', 'pfsnow_admin_menu' );
	add_action( 'admin_enqueue_scripts', 'pfsnow_admin_assets' );
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'pfsnow_links' );
}

function pfsnow_admin_init() {
	load_plugin_textdomain( 'pifagor-snow', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	register_setting( 'pfsnow', 'pfsnow', array( 'sanitize_callback' => 'pfsnow_sanitize' ) );
	add_settings_section( 'pfsnow', '', '__return_false', 'pfsnow' );

	$fields = array(
		'on'     => array( __( 'Enable', 'pifagor-snow' ), 'check', __( 'Show snow on the site', 'pifagor-snow' ) ),
		'amount' => array( __( 'Amount', 'pifagor-snow' ), 'select', array( 1 => __( 'Few', 'pifagor-snow' ), 2 => __( 'Medium', 'pifagor-snow' ), 3 => __( 'Many', 'pifagor-snow' ) ) ),
		'size'   => array( __( 'Size', 'pifagor-snow' ), 'number', array( 0.5, 2, 0.1, __( 'x, 1 = standard', 'pifagor-snow' ) ) ),
		'speed'  => array( __( 'Speed', 'pifagor-snow' ), 'number', array( 0.3, 3, 0.1, __( 'x, 1 = standard', 'pifagor-snow' ) ) ),
		'color'  => array( __( 'Flake color', 'pifagor-snow' ), 'color', '' ),
		'shadow' => array( __( 'Outline color', 'pifagor-snow' ), 'shadow', __( 'Thin outline and soft shadow around flakes: makes them visible on white', 'pifagor-snow' ) ),
		'alpha'  => array( __( 'Outline opacity', 'pifagor-snow' ), 'number', array( 0, 1, 0.05, __( '0 - no outline, 1 - solid', 'pifagor-snow' ) ) ),
		'light'  => array( __( 'Light site', 'pifagor-snow' ), 'check', __( 'For a white or light site: ice-blue flakes instead of white and a stronger soft outline', 'pifagor-snow' ) ),
		'mouse'  => array( __( 'Cursor', 'pifagor-snow' ), 'check', __( 'Flakes move away from the cursor and finger', 'pifagor-snow' ) ),
		'delay'  => array( __( 'Start delay', 'pifagor-snow' ), 'number', array( 0, 30, 1, __( 'seconds after the page has loaded', 'pifagor-snow' ) ) ),
		'phone'  => array( __( 'Phones', 'pifagor-snow' ), 'check', __( 'Do not show on screens narrower than 768 px', 'pifagor-snow' ) ),
	);
	foreach ( $fields as $id => $f ) {
		add_settings_field( $id, $f[0], 'pfsnow_field', 'pfsnow', 'pfsnow', array( 'id' => $id, 'type' => $f[1], 'arg' => $f[2], 'label_for' => 'pfsnow-' . $id ) );
	}
}

function pfsnow_field( $a ) {
	$o    = pfsnow_opts();
	$id   = $a['id'];
	$name = 'pfsnow[' . $id . ']';
	$fid  = 'pfsnow-' . $id;
	$v    = $o[ $id ];
	switch ( $a['type'] ) {
		case 'check':
			printf( '<label><input type="checkbox" id="%s" name="%s" value="1"%s> %s</label>', esc_attr( $fid ), esc_attr( $name ), checked( $v, 1, false ), esc_html( $a['arg'] ) );
			break;
		case 'select':
			printf( '<select id="%s" name="%s">', esc_attr( $fid ), esc_attr( $name ) );
			foreach ( $a['arg'] as $k => $label ) {
				printf( '<option value="%d"%s>%s</option>', (int) $k, selected( $v, $k, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;
		case 'number':
			printf( '<input type="number" class="small-text" id="%s" name="%s" value="%s" min="%s" max="%s" step="%s"> %s', esc_attr( $fid ), esc_attr( $name ), esc_attr( $v ), esc_attr( $a['arg'][0] ), esc_attr( $a['arg'][1] ), esc_attr( $a['arg'][2] ), esc_html( $a['arg'][3] ) );
			break;
		case 'color':
			printf( '<input type="text" class="pfsnow-picker" id="%s" name="%s" value="%s" data-default-color="#ffffff">', esc_attr( $fid ), esc_attr( $name ), esc_attr( $v ) );
			echo '<p class="pfsnow-presets">';
			$h = pfsnow_look( array_merge( $o, array( 'light' => 0 ) ) )[1];
			foreach ( pfsnow_presets() as $hex => $label ) {
				printf( '<button type="button" class="button pfsnow-preset" data-c="%1$s">%2$s%3$s %4$s</button> ', esc_attr( $hex ), pfsnow_flake( $hex, $h, '#ffffff' ), pfsnow_flake( $hex, $h, '#2a1450' ), esc_html( $label ) );
			}
			echo '</p>';
			break;
		case 'shadow':
			printf( '<input type="text" class="pfsnow-picker" id="%s" name="%s" value="%s" data-default-color="#504682"><p class="description">%s</p>', esc_attr( $fid ), esc_attr( $name ), esc_attr( $v ), esc_html( $a['arg'] ) );
			break;
	}
}

/** Small flake preview on a light or dark tile (static SVG, admin only). */
function pfsnow_flake( $c, $h, $bg ) {
	$d = 'M0-11V11M-9.5-5.5 9.5 5.5M-9.5 5.5 9.5-5.5';
	return sprintf( '<span class="pfsnow-tile" style="background:%3$s"><svg width="20" height="20" viewBox="-13 -13 26 26" aria-hidden="true" fill="none" stroke-linecap="round"><path d="%4$s" stroke="%2$s" stroke-width="3.6" style="filter:drop-shadow(0 0 1.5px %2$s)"/><path d="%4$s" stroke="%1$s" stroke-width="2"/></svg></span>', esc_attr( $c ), esc_attr( $h ), esc_attr( $bg ), $d );
}

function pfsnow_sanitize( $in ) {
	$in  = (array) $in;
	$d   = pfsnow_defaults();
	$num = function ( $k, $min, $max ) use ( $in, $d ) {
		return isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( $min, min( $max, round( (float) $in[ $k ], 2 ) ) ) : $d[ $k ];
	};
	$color  = isset( $in['color'] ) ? sanitize_hex_color( $in['color'] ) : '';
	$shadow = isset( $in['shadow'] ) ? sanitize_hex_color( $in['shadow'] ) : '';
	return array(
		'on'     => empty( $in['on'] ) ? 0 : 1,
		'amount' => (int) $num( 'amount', 1, 3 ),
		'size'   => $num( 'size', 0.5, 2 ),
		'speed'  => $num( 'speed', 0.3, 3 ),
		'color'  => $color ? $color : $d['color'],
		'shadow' => $shadow ? $shadow : $d['shadow'],
		'alpha'  => round( (float) $num( 'alpha', 0, 1 ), 2 ),
		'light'  => empty( $in['light'] ) ? 0 : 1,
		'mouse'  => empty( $in['mouse'] ) ? 0 : 1,
		'delay'  => (int) $num( 'delay', 0, 30 ),
		'phone'  => empty( $in['phone'] ) ? 0 : 1,
	);
}

function pfsnow_admin_menu() {
	add_options_page( 'Pifagor Snow', 'Pifagor Snow', 'manage_options', 'pfsnow', 'pfsnow_page' );
}

/** WordPress color picker + preset buttons, only on this settings page. */
function pfsnow_admin_assets( $hook ) {
	if ( 'settings_page_pfsnow' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script( 'wp-color-picker', 'jQuery(function(e){e(".pfsnow-picker").wpColorPicker(),e(".pfsnow-preset").on("click",function(){e("#pfsnow-color").wpColorPicker("color",e(this).data("c"))})});' );
	wp_add_inline_style( 'wp-color-picker', '.pfsnow-presets{margin-top:8px}.pfsnow-preset{display:inline-flex!important;align-items:center;gap:4px;margin:0 6px 6px 0!important}.pfsnow-tile{display:inline-flex;border:1px solid #c3c4c7;border-radius:3px;padding:2px}' );
}

function pfsnow_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Pifagor Snow</h1><form method="post" action="options.php">';
	settings_fields( 'pfsnow' );
	do_settings_sections( 'pfsnow' );
	echo '<p class="description">' . esc_html__( 'If the site uses a page cache, clear it after saving.', 'pifagor-snow' ) . '</p>';
	submit_button();
	echo '</form></div>';
}

function pfsnow_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=pfsnow' ) ) . '">' . esc_html__( 'Settings', 'pifagor-snow' ) . '</a>' );
	return $links;
}
