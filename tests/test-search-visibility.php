<?php
/**
 * Front-end search filter (inc/search.php):
 *  1. must NOT clobber an explicit ?post_type= search (WooCommerce product search);
 *  2. must exclude catalog-hidden products (product_visibility exclude-from-search)
 *     and, when the shop hides out-of-stock items, out-of-stock products too —
 *     core WP search knows nothing about WooCommerce visibility.
 */
require __DIR__ . '/bootstrap.php';

$GLOBALS['osa_options']['woocommerce_hide_out_of_stock_items'] = 'yes';

function wc_get_product_visibility_term_ids() {
	return [
		'exclude-from-search'  => 7,
		'exclude-from-catalog' => 5,
		'outofstock'           => 9,
	];
}

require OSA_THEME_DIR . '/inc/search.php';

$callbacks = osa_hook_callbacks( 'pre_get_posts' );
osa_assert( 1 === count( $callbacks ), 'expected exactly one pre_get_posts callback' );
$filter = $callbacks[0];

class Fake_WP_Query {
	public $vars = [];
	public function is_main_query() {
		return true;
	}
	public function is_search() {
		return true;
	}
	public function get( $key ) {
		return $this->vars[ $key ] ?? '';
	}
	public function set( $key, $value ) {
		$this->vars[ $key ] = $value;
	}
}

// 1. Explicit post_type searches pass through untouched.
$q = new Fake_WP_Query();
$q->vars['post_type'] = 'product';
$filter( $q );
osa_assert( 'product' === $q->get( 'post_type' ), 'explicit ?post_type=product search was clobbered' );

// 2. Default searches are products only, minus hidden/out-of-stock ones.
$q2 = new Fake_WP_Query();
$filter( $q2 );
osa_assert( 'product' === $q2->get( 'post_type' ), 'default search should query products only (no posts/pages)' );

$tax = $q2->get( 'tax_query' );
osa_assert( is_array( $tax ) && ! empty( $tax ), 'search query has no product_visibility tax_query' );
$clause = $tax[0];
osa_assert( 'product_visibility' === ( $clause['taxonomy'] ?? '' ), 'tax_query clause is not on product_visibility' );
osa_assert( 'NOT IN' === ( $clause['operator'] ?? '' ), 'tax_query clause must be NOT IN' );
osa_assert( in_array( 7, (array) ( $clause['terms'] ?? [] ), true ), 'exclude-from-search term id missing' );
osa_assert( in_array( 9, (array) ( $clause['terms'] ?? [] ), true ), 'outofstock term id missing (hide-out-of-stock is on)' );
osa_pass( 'search respects explicit post_type and excludes hidden products' );
