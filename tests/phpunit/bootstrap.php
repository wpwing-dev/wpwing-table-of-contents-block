<?php

// Minimal WordPress stand-ins so the plugin's pure logic loads without a WordPress install.
define( 'ABSPATH', __DIR__ . '/' );
define( 'WPWING_TOC_FILE', dirname( __DIR__, 2 ) . '/src/wpwing-table-of-contents-block.php' );
define( 'WPWING_TOC_DIR', dirname( __DIR__, 2 ) . '/src' );

function add_action() {}
function add_filter() {}
function do_action() {}

$wpwing_toc_test_options    = [];
$wpwing_toc_test_transients = [];
$wpwing_toc_test_post_types = [
	'post'       => (object) [ 'name' => 'post' ],
	'page'       => (object) [ 'name' => 'page' ],
	'product'    => (object) [ 'name' => 'product' ],
	'attachment' => (object) [ 'name' => 'attachment' ],
];

function get_option( $key, $default = false ) {
	global $wpwing_toc_test_options;
	return array_key_exists( $key, $wpwing_toc_test_options ) ? $wpwing_toc_test_options[ $key ] : $default;
}

function update_option( $key, $value ) {
	global $wpwing_toc_test_options;
	$wpwing_toc_test_options[ $key ] = $value;
	return true;
}

function get_post_types( $args = [], $output = 'names' ) {
	global $wpwing_toc_test_post_types;
	return $wpwing_toc_test_post_types;
}

function wp_parse_args( $args, $defaults = [] ) {
	$args     = is_array( $args ) ? $args : [];
	$defaults = is_array( $defaults ) ? $defaults : [];
	return array_merge( $defaults, $args );
}

function get_current_user_id() {
	return 1;
}

function set_transient( $key, $value, $expiration = 0 ) {
	global $wpwing_toc_test_transients;
	$wpwing_toc_test_transients[ $key ] = $value;
	return true;
}

function get_transient( $key ) {
	global $wpwing_toc_test_transients;
	return array_key_exists( $key, $wpwing_toc_test_transients ) ? $wpwing_toc_test_transients[ $key ] : false;
}

function delete_transient( $key ) {
	global $wpwing_toc_test_transients;
	unset( $wpwing_toc_test_transients[ $key ] );
	return true;
}

function remove_accents( $string ) {
	return strtr( $string, [ 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'é' => 'e', 'è' => 'e', 'ñ' => 'n' ] );
}

function sanitize_title_with_dashes( $title ) {
	$title = strtolower( $title );
	$title = preg_replace_callback( '/[^\x00-\x7F]/', function ( $m ) {
		return strtolower( rawurlencode( $m[0] ) );
	}, $title );
	$title = preg_replace( '/[^%a-z0-9 _-]/', '', $title );

	return trim( preg_replace( '/[\s_-]+/', '-', $title ), '-' );
}

function sanitize_text_field( $str ) {
	return trim( strip_tags( (string) $str ) );
}

function get_permalink() {
	return 'http://example.com/post';
}

function get_post() {
	global $wpwing_toc_test_post;
	return $wpwing_toc_test_post ?? null;
}

function wp_strip_all_tags( $text ) {
	return strip_tags( (string) $text );
}

function sanitize_html_class( $class, $fallback = '' ) {
	$sanitized = preg_replace( '|%[a-fA-F0-9][a-fA-F0-9]|', '', $class );
	$sanitized = preg_replace( '/[^A-Za-z0-9_-]/', '', $sanitized );
	return $sanitized ?: $fallback;
}

function get_block_wrapper_attributes( $extra = [] ) {
	$attrs = [];
	foreach ( $extra as $k => $v ) {
		$attrs[] = $k . '="' . htmlspecialchars( (string) $v, ENT_QUOTES ) . '"';
	}
	return implode( ' ', $attrs );
}

function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr__( $t ) { return esc_attr( $t ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_html__( $t ) { return esc_html( $t ); }
function esc_url( $u ) { return $u; }
function wp_json_encode( $data ) { return json_encode( $data ); }
function __( $text ) { return $text; }
function _n( $s, $p, $c ) { return $c === 1 ? $s : $p; }

require_once WPWING_TOC_DIR . '/includes/settings.php';
require_once WPWING_TOC_DIR . '/includes/importers/class-importer-base.php';
require_once WPWING_TOC_DIR . '/includes/importers/class-importer-manager.php';
require_once WPWING_TOC_DIR . '/includes/importers/class-importer-luckywp.php';
require_once WPWING_TOC_DIR . '/includes/importers/class-importer-rich-toc.php';
require_once WPWING_TOC_DIR . '/includes/render.php';
require_once WPWING_TOC_DIR . '/includes/auto-insert.php';
