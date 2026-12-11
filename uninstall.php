<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

$investoryspot_stock_ticker_options = array(
    'investoryspot_stock_ticker_symbols',
    'investoryspot_stock_ticker_display',
    'investoryspot_stock_ticker_refresh',
    'investoryspot_stock_ticker_decimals',
    'investoryspot_stock_ticker_color_up',
    'investoryspot_stock_ticker_color_down',
    'investoryspot_stock_ticker_alphavantage_key',
    'investoryspot_stock_ticker_finnhub_key',
);

foreach ($investoryspot_stock_ticker_options as $investoryspot_stock_ticker_option) {
    delete_option($investoryspot_stock_ticker_option);
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM $wpdb->options WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_investoryspot_stk_') . '%'
    )
);
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM $wpdb->options WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_timeout_investoryspot_stk_') . '%'
    )
);
// phpcs:enable
