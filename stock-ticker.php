<?php
/**
 * Plugin Name: InvestorySpot Stock Ticker
 * Plugin URI:  https://investoryspot.com/plugins
 * Description: Display real-time stock tickers using Yahoo Finance, Alpha Vantage, and Finnhub with auto-fallback.
 * Version:     1.3.0
 * Author:      simbe1
 * Author URI:  https://investoryspot.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: investoryspot-stock-ticker
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

define('INVESTORYSPOT_STOCK_TICKER_VERSION', '1.3.0');
define('INVESTORYSPOT_STOCK_TICKER_FILE', __FILE__);
define('INVESTORYSPOT_STOCK_TICKER_PATH', plugin_dir_path(__FILE__));
define('INVESTORYSPOT_STOCK_TICKER_URL', plugin_dir_url(__FILE__));

require_once INVESTORYSPOT_STOCK_TICKER_PATH . 'includes/class-investoryspot-stock-ticker.php';

function investoryspot_stock_ticker_init() {
    $plugin = new Investoryspot_Stock_Ticker();
    $plugin->run();
}
add_action('plugins_loaded', 'investoryspot_stock_ticker_init');
