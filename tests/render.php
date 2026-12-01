<?php
/* Minimal WordPress stubs: runs the real plugin code, prints the footer script for a given option set.
   Usage: php tests/render.php '{"amount":3}' > out.html-fragment */
define( 'ABSPATH', __DIR__ );
$GLOBALS['opt'] = json_decode( $argv[1] ?? '{}', true );
$GLOBALS['ctx'] = $argv[2] ?? '';
function add_action() {} function plugin_basename( $f ) { return basename( $f ); } function add_filter() {} function is_admin() { return 'admin' === $GLOBALS['ctx']; }
function is_feed() { return 'feed' === $GLOBALS['ctx']; } function is_embed() { return false; } function is_customize_preview() { return false; }
function get_option( $k, $d = false ) { return $GLOBALS['opt']; }
function wp_parse_args( $a, $d ) { return array_merge( $d, $a ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function sanitize_hex_color( $c ) { return preg_match( '|^#([A-Fa-f0-9]{3}){1,2}$|', $c ) ? $c : null; }
function wp_print_inline_script_tag( $js, $attr ) { echo '<script id="' . esc_attr( $attr['id'] ) . '">' . $js . "</script>\n"; }
if ( 'elementor' === $GLOBALS['ctx'] ) { $_GET['elementor-preview'] = 1; }
require dirname( __DIR__ ) . '/pifagor-snow.php';
if ( 'sanitize' === $GLOBALS['ctx'] ) { echo json_encode( pfsnow_sanitize( $GLOBALS['opt'] ) ); exit; }
pfsnow_print();
