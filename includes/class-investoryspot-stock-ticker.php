<?php
defined('ABSPATH') || exit;

class Investoryspot_Stock_Ticker {

    protected $api;
    protected $shortcode;
    protected $admin;

    public function run() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_ajax_hooks();
    }

    private function load_dependencies() {
        require_once INVESTORYSPOT_STOCK_TICKER_PATH . 'includes/class-investoryspot-stock-ticker-api.php';
        require_once INVESTORYSPOT_STOCK_TICKER_PATH . 'includes/class-investoryspot-stock-ticker-shortcode.php';

        if (is_admin()) {
            require_once INVESTORYSPOT_STOCK_TICKER_PATH . 'admin/class-investoryspot-stock-ticker-admin.php';
        }

        $this->api       = new Investoryspot_Stock_Ticker_API();
        $this->shortcode = new Investoryspot_Stock_Ticker_Shortcode($this->api);
    }

    private function define_admin_hooks() {
        if (is_admin()) {
            $this->admin = new Investoryspot_Stock_Ticker_Admin();
            add_action('admin_enqueue_scripts', array($this->admin, 'enqueue_styles'));
            add_action('admin_enqueue_scripts', array($this->admin, 'enqueue_scripts'));
        }
    }

    private function define_public_hooks() {
        add_action('wp_enqueue_scripts', array($this, 'register_public_assets'));
        add_shortcode('investoryspot_stock_ticker', array($this->shortcode, 'render'));
    }

    private function define_ajax_hooks() {
        add_action('wp_ajax_investoryspot_stock_ticker_refresh', array($this, 'ajax_refresh'));
        add_action('wp_ajax_nopriv_investoryspot_stock_ticker_refresh', array($this, 'ajax_refresh'));
    }

    public function register_public_assets() {
        wp_register_style('investoryspot-stock-ticker', INVESTORYSPOT_STOCK_TICKER_URL . 'public/css/investoryspot-stock-ticker.css', array(), INVESTORYSPOT_STOCK_TICKER_VERSION);
        wp_register_script('investoryspot-stock-ticker', INVESTORYSPOT_STOCK_TICKER_URL . 'public/js/investoryspot-stock-ticker.js', array(), INVESTORYSPOT_STOCK_TICKER_VERSION, true);

        wp_localize_script('investoryspot-stock-ticker', 'investoryspotStockTicker', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('investoryspot_stock_ticker_refresh'),
        ));
    }

    public function ajax_refresh() {
        check_ajax_referer('investoryspot_stock_ticker_refresh', 'nonce');

        $symbols = isset($_POST['symbols']) ? sanitize_text_field(wp_unslash($_POST['symbols'])) : '';
        $symbols = Investoryspot_Stock_Ticker_API::sanitize_symbols($symbols);

        if (empty($symbols)) {
            wp_send_json_error(array('message' => __('No valid symbols provided', 'investoryspot-stock-ticker')), 400);
        }

        $quotes = $this->api->get_quotes($symbols);

        if (empty($quotes)) {
            wp_send_json_error(array('message' => __('Unable to fetch quotes', 'investoryspot-stock-ticker')), 502);
        }

        wp_send_json_success($quotes);
    }
}
