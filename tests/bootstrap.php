<?php
/**
 * Lightweight PHPUnit bootstrap for isolated schema behavior.
 *
 * @package MG_Experience
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['mg_test_context'] = array();
$GLOBALS['mg_test_filters'] = array();
$GLOBALS['mg_test_blocks']  = array();
$GLOBALS['mg_test_content'] = '';
$GLOBALS['mg_test_options'] = array();
$GLOBALS['mg_test_option_updates'] = array();
$GLOBALS['mg_test_rewrite_flushes'] = array();
$GLOBALS['mg_test_post_types'] = array();
$GLOBALS['mg_test_taxonomies'] = array();
$GLOBALS['mg_test_actions'] = array();
$GLOBALS['mg_test_post_meta'] = array();
$GLOBALS['mg_test_meta_updates'] = array();
$GLOBALS['mg_test_meta_deletes'] = array();
$GLOBALS['mg_test_nonce_valid'] = true;
$GLOBALS['mg_test_can_edit'] = true;

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	$GLOBALS['mg_test_actions'][] = array(
		'hook'          => $hook_name,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);

	return true;
}

function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return true;
}

function apply_filters( $hook_name, $value, ...$args ) {
	if ( isset( $GLOBALS['mg_test_filters'][ $hook_name ] ) && is_callable( $GLOBALS['mg_test_filters'][ $hook_name ] ) ) {
		return $GLOBALS['mg_test_filters'][ $hook_name ]( $value, ...$args );
	}

	return $value;
}

function wp_json_encode( $value, $flags = 0, $depth = 512 ) {
	return json_encode( $value, $flags, $depth );
}

function wp_strip_all_tags( $value ) {
	return strip_tags( (string) $value );
}

function get_option( $option, $default = false ) {
	return array_key_exists( $option, $GLOBALS['mg_test_options'] ) ? $GLOBALS['mg_test_options'][ $option ] : $default;
}

function update_option( $option, $value, $autoload = null ) {
	$GLOBALS['mg_test_options'][ $option ] = $value;
	$GLOBALS['mg_test_option_updates'][]   = array(
		'option'   => $option,
		'value'    => $value,
		'autoload' => $autoload,
	);

	return true;
}

function flush_rewrite_rules( $hard = true ) {
	$GLOBALS['mg_test_rewrite_flushes'][] = $hard;
}

function register_post_type( $post_type, $args ) {
	$GLOBALS['mg_test_post_types'][ $post_type ] = $args;

	return true;
}

function register_taxonomy( $taxonomy, $object_type, $args ) {
	$GLOBALS['mg_test_taxonomies'][ $taxonomy ] = array(
		'object_type' => $object_type,
		'args'        => $args,
	);

	return true;
}

function __( $text, $domain = 'default' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $text;
}

function esc_url_raw( $value, $protocols = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return (string) $value;
}

function sanitize_text_field( $value ) {
	return trim( wp_strip_all_tags( (string) $value ) );
}

function wp_unslash( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'wp_unslash', $value );
	}

	return stripslashes( (string) $value );
}

function absint( $value ) {
	return abs( (int) $value );
}

function get_post_meta( $post_id, $key, $single = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $GLOBALS['mg_test_post_meta'][ $post_id ][ $key ] ?? '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['mg_test_post_meta'][ $post_id ][ $key ] = $value;
	$GLOBALS['mg_test_meta_updates'][] = array( $post_id, $key, $value );

	return true;
}

function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['mg_test_post_meta'][ $post_id ][ $key ] );
	$GLOBALS['mg_test_meta_deletes'][] = array( $post_id, $key );

	return true;
}

function wp_is_post_autosave( $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	return false;
}

function wp_is_post_revision( $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	return false;
}

function current_user_can( $capability, ...$args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $GLOBALS['mg_test_can_edit'];
}

function wp_verify_nonce( $nonce, $action ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $GLOBALS['mg_test_nonce_valid'];
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function trailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' ) . '/';
}

function get_bloginfo( $show = '' ) {
	return 'charset' === $show ? 'UTF-8' : '';
}

function get_post_field( $field, $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $GLOBALS['mg_test_content'];
}

function parse_blocks( $content ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	return $GLOBALS['mg_test_blocks'];
}

function mg_test_context( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['mg_test_context'] ) ? $GLOBALS['mg_test_context'][ $name ] : $default;
}

function is_admin() {
	return mg_test_context( 'is_admin' );
}

function wp_doing_ajax() {
	return mg_test_context( 'wp_doing_ajax' );
}

function is_feed() {
	return mg_test_context( 'is_feed' );
}

function is_404() {
	return mg_test_context( 'is_404' );
}

function is_search() {
	return mg_test_context( 'is_search' );
}

function is_preview() {
	return mg_test_context( 'is_preview' );
}

function is_front_page() {
	return mg_test_context( 'is_front_page', true );
}

function is_home() {
	return mg_test_context( 'is_home' );
}

function is_singular() {
	return mg_test_context( 'is_singular' );
}

function post_password_required() {
	return mg_test_context( 'post_password_required' );
}

function is_archive() {
	return mg_test_context( 'is_archive' );
}
