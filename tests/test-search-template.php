<?php
/**
 * Product searches (?s=…&post_type=product) must resolve to the theme's
 * templates/search.html, not WooCommerce's `product-search-results` template:
 * that one renders woocommerce/product-button, which prints a crawlable
 * ?add-to-cart= URL for every product on the page.
 */
require __DIR__ . '/bootstrap.php';
require OSA_THEME_DIR . '/inc/search.php';

// What WooCommerce hands over after its own priority-10 filter.
$hierarchy = apply_filters( 'search_template_hierarchy', [ 'product-search-results', 'search', 'index' ] );
osa_assert( [ 'search', 'index' ] === $hierarchy, 'product search must fall through to search.html; got ' . json_encode( $hierarchy ) );

// A plain search hierarchy passes through unchanged.
osa_assert( [ 'search', 'index' ] === apply_filters( 'search_template_hierarchy', [ 'search', 'index' ] ), 'plain search hierarchy was altered' );

// The template it falls through to must not carry the Woo button either.
$search = file_get_contents( OSA_THEME_DIR . '/templates/search.html' );
osa_assert( false === strpos( $search, 'woocommerce/product-button' ), 'templates/search.html must not render woocommerce/product-button' );
osa_assert( ! file_exists( OSA_THEME_DIR . '/templates/product-search-results.html' ), 'a theme product-search-results.html would never be used; edit search.html instead' );

osa_pass( 'product searches render templates/search.html' );
