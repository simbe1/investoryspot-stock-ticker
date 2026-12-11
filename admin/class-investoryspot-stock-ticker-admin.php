<?php
defined('ABSPATH') || exit;

class Investoryspot_Stock_Ticker_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function add_admin_menu() {
        add_options_page(
            esc_html__('InvestorySpot Stock Ticker', 'investoryspot-stock-ticker'),
            esc_html__('InvestorySpot Stock Ticker', 'investoryspot-stock-ticker'),
            'manage_options',
            'investoryspot-stock-ticker',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings() {
        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_symbols', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_symbols',
        ));

        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_display', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_display',
        ));

        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_color_up', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_color_up',
        ));

        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_color_down', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_color_down',
        ));

        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_refresh', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_refresh',
        ));

        register_setting('investoryspot_stock_ticker_settings', 'investoryspot_stock_ticker_decimals', array(
            'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_decimals',
        ));

        $key_settings = array(
            'investoryspot_stock_ticker_alphavantage_key',
            'investoryspot_stock_ticker_finnhub_key',
        );

        foreach ($key_settings as $setting) {
            register_setting('investoryspot_stock_ticker_settings', $setting, array(
                'sanitize_callback' => 'investoryspot_stock_ticker_sanitize_api_key',
            ));
        }
    }

    public function enqueue_styles($hook) {
        if ($hook !== 'settings_page_investoryspot-stock-ticker') {
            return;
        }
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('investoryspot-stock-ticker-admin', INVESTORYSPOT_STOCK_TICKER_URL . 'admin/css/investoryspot-stock-ticker-admin.css', array(), INVESTORYSPOT_STOCK_TICKER_VERSION);
    }

    public function enqueue_scripts($hook) {
        if ($hook !== 'settings_page_investoryspot-stock-ticker') {
            return;
        }
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('investoryspot-stock-ticker-admin', INVESTORYSPOT_STOCK_TICKER_URL . 'admin/js/investoryspot-stock-ticker-admin.js', array('jquery', 'wp-color-picker'), INVESTORYSPOT_STOCK_TICKER_VERSION, true);
    }

    public function render_settings_page() {
        ?>
        <div class="wrap investoryspot-stock-ticker-settings">
            <div class="ist-header">
                <div>
                    <h1><?php esc_html_e('InvestorySpot Stock Ticker', 'investoryspot-stock-ticker'); ?></h1>
                    <p class="ist-header-sub"><?php esc_html_e('Real-time stock data for your WordPress site', 'investoryspot-stock-ticker'); ?></p>
                </div>
                <div>
                    <span class="ist-badge">v<?php echo esc_html(INVESTORYSPOT_STOCK_TICKER_VERSION); ?></span>
                </div>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields('investoryspot_stock_ticker_settings'); ?>

                <div class="ist-card ist-card-display">
                    <h2><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('Display Settings', 'investoryspot-stock-ticker'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="investoryspot_stock_ticker_symbols"><?php esc_html_e('Default Symbols', 'investoryspot-stock-ticker'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="investoryspot_stock_ticker_symbols" name="investoryspot_stock_ticker_symbols"
                                       value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_symbols', 'AAPL,GOOGL,MSFT,AMZN,NVDA')); ?>"
                                       class="regular-text" placeholder="AAPL,GOOGL,MSFT" />
                                <p class="description"><?php esc_html_e('Comma-separated stock symbols.', 'investoryspot-stock-ticker'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="investoryspot_stock_ticker_display"><?php esc_html_e('Display Mode', 'investoryspot-stock-ticker'); ?></label>
                            </th>
                            <td>
                                <select id="investoryspot_stock_ticker_display" name="investoryspot_stock_ticker_display">
                                    <?php $display = get_option('investoryspot_stock_ticker_display', 'ticker'); ?>
                                    <option value="ticker" <?php selected($display, 'ticker'); ?>><?php esc_html_e('Scrolling Ticker', 'investoryspot-stock-ticker'); ?></option>
                                    <option value="table" <?php selected($display, 'table'); ?>><?php esc_html_e('Table', 'investoryspot-stock-ticker'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="investoryspot_stock_ticker_refresh"><?php esc_html_e('Cache Duration', 'investoryspot-stock-ticker'); ?></label>
                            </th>
                            <td>
                                <input type="number" id="investoryspot_stock_ticker_refresh" name="investoryspot_stock_ticker_refresh"
                                       value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_refresh', '300')); ?>"
                                       min="60" step="60" class="small-text" />
                                <p class="description"><?php esc_html_e('Seconds between data refreshes (minimum 60).', 'investoryspot-stock-ticker'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="investoryspot_stock_ticker_decimals"><?php esc_html_e('Decimal Places', 'investoryspot-stock-ticker'); ?></label>
                            </th>
                            <td>
                                <input type="number" id="investoryspot_stock_ticker_decimals" name="investoryspot_stock_ticker_decimals"
                                       value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_decimals', '2')); ?>"
                                       min="0" max="8" step="1" class="small-text" />
                                <p class="description"><?php esc_html_e('Number of decimal places shown. Use 4+ for crypto (e.g., BTC-USD).', 'investoryspot-stock-ticker'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Change Colors', 'investoryspot-stock-ticker'); ?></th>
                            <td>
                                <div class="ist-color-row">
                                    <input type="text" id="investoryspot_stock_ticker_color_up" name="investoryspot_stock_ticker_color_up"
                                           value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_color_up', '#00a32a')); ?>"
                                           class="investoryspot-stock-ticker-color-picker" />
                                    <span class="ist-color-label"><?php esc_html_e('Positive', 'investoryspot-stock-ticker'); ?></span>
                                </div>
                                <div class="ist-color-row" style="margin-top:8px;">
                                    <input type="text" id="investoryspot_stock_ticker_color_down" name="investoryspot_stock_ticker_color_down"
                                           value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_color_down', '#d63638')); ?>"
                                           class="investoryspot-stock-ticker-color-picker" />
                                    <span class="ist-color-label"><?php esc_html_e('Negative', 'investoryspot-stock-ticker'); ?></span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="ist-card ist-card-api">
                    <h2><span class="dashicons dashicons-networking"></span> <?php esc_html_e('API Configuration', 'investoryspot-stock-ticker'); ?></h2>
                    <p class="ist-card-desc"><?php esc_html_e('Providers are tried in order. If one fails, the next is used automatically.', 'investoryspot-stock-ticker'); ?></p>

                    <div class="ist-provider-box ist-yahoo">
                        <div class="ist-provider-header">
                            <h4><span class="dashicons dashicons-chart-line"></span> Yahoo Finance</h4>
                            <span class="ist-status-badge ist-primary"><?php esc_html_e('Primary', 'investoryspot-stock-ticker'); ?></span>
                        </div>
                        <p class="ist-provider-desc"><?php esc_html_e('Used by default. No API key required. Data is fetched from Yahoo Finance\'s public chart endpoint. This is an unofficial integration.', 'investoryspot-stock-ticker'); ?></p>
                        <div class="ist-provider-links">
                            <a href="https://legal.yahoo.com/us/en/yahoo/terms/otos/index.html" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Terms of Service', 'investoryspot-stock-ticker'); ?></a>
                            <span class="sep">|</span>
                            <a href="https://legal.yahoo.com/us/en/yahoo/privacy/index.html" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Privacy Policy', 'investoryspot-stock-ticker'); ?></a>
                        </div>
                    </div>

                    <div class="ist-provider-box ist-alphavantage">
                        <div class="ist-provider-header">
                            <h4><span class="dashicons dashicons-database"></span> Alpha Vantage</h4>
                            <span class="ist-status-badge ist-fallback"><?php esc_html_e('Fallback 1', 'investoryspot-stock-ticker'); ?></span>
                        </div>
                        <p class="ist-provider-desc"><?php esc_html_e('Optional fallback provider. Requires a free API key.', 'investoryspot-stock-ticker'); ?></p>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="investoryspot_stock_ticker_alphavantage_key"><?php esc_html_e('API Key', 'investoryspot-stock-ticker'); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="investoryspot_stock_ticker_alphavantage_key" name="investoryspot_stock_ticker_alphavantage_key"
                                           value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_alphavantage_key', '')); ?>"
                                           class="regular-text" placeholder="Enter your Alpha Vantage API key" />
                                    <div class="ist-provider-links" style="margin-top:6px;">
                                        <a href="https://www.alphavantage.co/support/#api-key" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get a free API key', 'investoryspot-stock-ticker'); ?></a>
                                        <span class="sep">|</span>
                                        <a href="https://www.alphavantage.co/terms_of_service/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Terms of Service', 'investoryspot-stock-ticker'); ?></a>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="ist-provider-box ist-finnhub">
                        <div class="ist-provider-header">
                            <h4><span class="dashicons dashicons-chart-area"></span> Finnhub</h4>
                            <span class="ist-status-badge ist-fallback"><?php esc_html_e('Fallback 2', 'investoryspot-stock-ticker'); ?></span>
                        </div>
                        <p class="ist-provider-desc"><?php esc_html_e('Optional second fallback. Requires a free API key. Free tier is for personal use only.', 'investoryspot-stock-ticker'); ?></p>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="investoryspot_stock_ticker_finnhub_key"><?php esc_html_e('API Key', 'investoryspot-stock-ticker'); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="investoryspot_stock_ticker_finnhub_key" name="investoryspot_stock_ticker_finnhub_key"
                                           value="<?php echo esc_attr(get_option('investoryspot_stock_ticker_finnhub_key', '')); ?>"
                                           class="regular-text" placeholder="Enter your Finnhub API key" />
                                    <div class="ist-provider-links" style="margin-top:6px;">
                                        <a href="https://finnhub.io/register" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get a free API key', 'investoryspot-stock-ticker'); ?></a>
                                        <span class="sep">|</span>
                                        <a href="https://finnhub.io/terms-of-service" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Terms of Service', 'investoryspot-stock-ticker'); ?></a>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="ist-disclaimer">
                        <span class="dashicons dashicons-info-outline"></span>
                        <div class="ist-disclaimer-text">
                            <strong><?php esc_html_e('Disclaimer:', 'investoryspot-stock-ticker'); ?></strong>
                            <?php esc_html_e('Stock data is for informational purposes only and not for trading decisions. Data may be delayed. Always verify prices with your broker. This plugin is not affiliated with Yahoo, Alpha Vantage, or Finnhub.', 'investoryspot-stock-ticker'); ?>
                        </div>
                    </div>

                    <div class="ist-save-section">
                        <?php submit_button(esc_html__('Save Settings', 'investoryspot-stock-ticker'), 'primary', 'submit', false); ?>
                        <span style="color:#787c82;font-size:12px;"><?php esc_html_e('Changes are saved automatically to your WordPress options.', 'investoryspot-stock-ticker'); ?></span>
                    </div>
                </div>
            </form>

            <div class="ist-card ist-card-exchanges">
                <h2><span class="dashicons dashicons-building"></span> <?php esc_html_e('Supported Stock Exchanges', 'investoryspot-stock-ticker'); ?></h2>
                <p class="ist-card-desc"><?php esc_html_e('Yahoo Finance provides stock data for the following exchanges:', 'investoryspot-stock-ticker'); ?></p>
                <div class="ist-exchange-grid">
                    <div class="ist-exchange-col">
                        <div class="ist-exchange-item"><strong>NASDAQ</strong> <span class="ist-exchange-name">NASDAQ Exchange</span></div>
                        <div class="ist-exchange-item"><strong>NYSE</strong> <span class="ist-exchange-name">New York Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>LON</strong> <span class="ist-exchange-name">London Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>TSE</strong> <span class="ist-exchange-name">Toronto Securities Exchange</span></div>
                        <div class="ist-exchange-item"><strong>FRA / ETR</strong> <span class="ist-exchange-name">Deutsche Börse Frankfurt</span></div>
                        <div class="ist-exchange-item"><strong>AMS</strong> <span class="ist-exchange-name">Euronext Amsterdam</span></div>
                        <div class="ist-exchange-item"><strong>EBR</strong> <span class="ist-exchange-name">Euronext Brussels</span></div>
                        <div class="ist-exchange-item"><strong>EPA</strong> <span class="ist-exchange-name">Euronext Paris</span></div>
                        <div class="ist-exchange-item"><strong>ELI</strong> <span class="ist-exchange-name">Euronext Lisbon</span></div>
                        <div class="ist-exchange-item"><strong>CPH</strong> <span class="ist-exchange-name">NASDAQ OMX Copenhagen</span></div>
                    </div>
                    <div class="ist-exchange-col">
                        <div class="ist-exchange-item"><strong>HEL</strong> <span class="ist-exchange-name">NASDAQ OMX Helsinki</span></div>
                        <div class="ist-exchange-item"><strong>ICE</strong> <span class="ist-exchange-name">NASDAQ OMX Iceland</span></div>
                        <div class="ist-exchange-item"><strong>STO</strong> <span class="ist-exchange-name">NASDAQ OMX Stockholm</span></div>
                        <div class="ist-exchange-item"><strong>BOM</strong> <span class="ist-exchange-name">Bombay Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>SHA</strong> <span class="ist-exchange-name">Shanghai Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>SHE</strong> <span class="ist-exchange-name">Shenzhen Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>TYO</strong> <span class="ist-exchange-name">Tokyo Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>TPE</strong> <span class="ist-exchange-name">Taiwan Stock Exchange</span></div>
                        <div class="ist-exchange-item"><strong>BIT</strong> <span class="ist-exchange-name">Borsa Italiana Milan</span></div>
                    </div>
                </div>
                <div class="ist-exchange-note">
                    <span class="dashicons dashicons-info"></span>
                    <?php esc_html_e('Use EXCHANGE:SYMBOL or SYMBOL.EXCHANGE for non-US stocks, e.g. LON:LLOY or LLOY.L.', 'investoryspot-stock-ticker'); ?>
                </div>

                <h3 style="margin:1.2em 0 0.6em;font-size:13px;color:#d63638;display:flex;align-items:center;gap:6px;">
                    <span class="dashicons dashicons-warning" style="font-size:16px;width:16px;height:16px;"></span>
                    <?php esc_html_e('Unsupported exchanges:', 'investoryspot-stock-ticker'); ?>
                </h3>
                <div class="ist-exchange-grid">
                    <div class="ist-exchange-col">
                        <div class="ist-exchange-item ist-exchange-unsupported"><strong>MCX</strong> <span class="ist-exchange-name">Moscow Exchange</span></div>
                        <div class="ist-exchange-item ist-exchange-unsupported"><strong>ASX</strong> <span class="ist-exchange-name">Australian Securities Exchange</span></div>
                    </div>
                    <div class="ist-exchange-col">
                        <div class="ist-exchange-item ist-exchange-unsupported"><strong>SGX</strong> <span class="ist-exchange-name">Singapore Exchange</span></div>
                        <div class="ist-exchange-item ist-exchange-unsupported"><strong>NSE</strong> <span class="ist-exchange-name">National Stock Exchange of India</span></div>
                    </div>
                </div>
            </div>

            <div class="ist-usage-card">
                <h2><span class="dashicons dashicons-editor-code"></span> <?php esc_html_e('Usage', 'investoryspot-stock-ticker'); ?></h2>
                <p class="ist-usage-label"><?php esc_html_e('Basic shortcode:', 'investoryspot-stock-ticker'); ?></p>
                <div class="ist-shortcode-display">[investoryspot_stock_ticker]</div>
                <p class="ist-usage-label"><?php esc_html_e('With custom options:', 'investoryspot-stock-ticker'); ?></p>
                <div class="ist-shortcode-display">[investoryspot_stock_ticker symbols="AAPL,GOOGL,MSFT" display="table"]</div>
                <p class="ist-usage-label"><?php esc_html_e('Shortcode Attributes', 'investoryspot-stock-ticker'); ?></p>
                <table class="widefat striped shortcode-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Attribute', 'investoryspot-stock-ticker'); ?></th>
                            <th><?php esc_html_e('Default', 'investoryspot-stock-ticker'); ?></th>
                            <th><?php esc_html_e('Description', 'investoryspot-stock-ticker'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>symbols</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_symbols', 'AAPL,GOOGL,MSFT,AMZN,NVDA')); ?></td>
                            <td><?php esc_html_e('Comma-separated stock symbols', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                        <tr>
                            <td><code>display</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_display', 'ticker')); ?></td>
                            <td><?php esc_html_e('ticker (scrolling) or table', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                        <tr>
                            <td><code>color_up</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_color_up', '#00a32a')); ?></td>
                            <td><?php esc_html_e('Hex color for positive change', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                        <tr>
                            <td><code>color_down</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_color_down', '#d63638')); ?></td>
                            <td><?php esc_html_e('Hex color for negative change', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                        <tr>
                            <td><code>refresh</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_refresh', '300')); ?></td>
                            <td><?php esc_html_e('Cache duration in seconds', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                        <tr>
                            <td><code>decimals</code></td>
                            <td><?php echo esc_html(get_option('investoryspot_stock_ticker_decimals', '2')); ?></td>
                            <td><?php esc_html_e('Decimal places for prices', 'investoryspot-stock-ticker'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="ist-footer-note">
                <?php esc_html_e('InvestorySpot Stock Ticker', 'investoryspot-stock-ticker'); ?> &mdash;
                <a href="https://paypal.me/HBesim" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Donate', 'investoryspot-stock-ticker'); ?></a>
            </div>
        </div><?php
    }
}

function investoryspot_stock_ticker_sanitize_api_key($value) {
    return preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string) $value));
}

function investoryspot_stock_ticker_sanitize_symbols($value) {
    return implode(',', Investoryspot_Stock_Ticker_API::sanitize_symbols($value));
}

function investoryspot_stock_ticker_sanitize_display($value) {
    return ($value === 'table') ? 'table' : 'ticker';
}

function investoryspot_stock_ticker_sanitize_hex($value, $fallback) {
    $value = is_string($value) ? trim($value) : '';
    return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $value) ? strtolower($value) : $fallback;
}

function investoryspot_stock_ticker_sanitize_color_up($value) {
    return investoryspot_stock_ticker_sanitize_hex($value, '#00a32a');
}

function investoryspot_stock_ticker_sanitize_color_down($value) {
    return investoryspot_stock_ticker_sanitize_hex($value, '#d63638');
}

function investoryspot_stock_ticker_sanitize_refresh($value) {
    return max(60, min(DAY_IN_SECONDS, absint($value)));
}

function investoryspot_stock_ticker_sanitize_decimals($value) {
    return min(8, absint($value));
}
