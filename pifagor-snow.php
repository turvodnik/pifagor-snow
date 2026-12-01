<?php
/**
 * Plugin Name:       Pifagor Snow
 * Description:       Light snow over the site: one canvas, no libraries, about 1.6 KB gzip, starts after the page has loaded. Clicks pass through.
 * Version:           1.0.0
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            Pifagor Studio
 * License:           GPL-2.0-or-later
 * Text Domain:       pifagor-snow
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

/** Default look. */
function pfsnow_defaults() {
	return array(
		'on'     => 1,
		'amount' => 2,
		'size'   => 1,
		'speed'  => 1,
		'color'  => '#ffffff',
		'mouse'  => 1,
		'delay'  => 0,
		'phone'  => 0,
	);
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
	$cfg    = array(
		'n' => $lv[0],
		'k' => $lv[1],
		's' => (float) $o['size'],
		'v' => (float) $o['speed'],
		'c' => sanitize_hex_color( $o['color'] ) ? $o['color'] : '#ffffff',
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
		'color'  => array( __( 'Color', 'pifagor-snow' ), 'color', '' ),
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
			printf( '<input type="color" id="%s" name="%s" value="%s">', esc_attr( $fid ), esc_attr( $name ), esc_attr( $v ) );
			break;
	}
}

function pfsnow_sanitize( $in ) {
	$in  = (array) $in;
	$d   = pfsnow_defaults();
	$num = function ( $k, $min, $max ) use ( $in, $d ) {
		return isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( $min, min( $max, round( (float) $in[ $k ], 1 ) ) ) : $d[ $k ];
	};
	$color = isset( $in['color'] ) ? sanitize_hex_color( $in['color'] ) : '';
	return array(
		'on'     => empty( $in['on'] ) ? 0 : 1,
		'amount' => (int) $num( 'amount', 1, 3 ),
		'size'   => $num( 'size', 0.5, 2 ),
		'speed'  => $num( 'speed', 0.3, 3 ),
		'color'  => $color ? $color : $d['color'],
		'mouse'  => empty( $in['mouse'] ) ? 0 : 1,
		'delay'  => (int) $num( 'delay', 0, 30 ),
		'phone'  => empty( $in['phone'] ) ? 0 : 1,
	);
}

function pfsnow_admin_menu() {
	add_options_page( 'Pifagor Snow', 'Pifagor Snow', 'manage_options', 'pfsnow', 'pfsnow_page' );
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
