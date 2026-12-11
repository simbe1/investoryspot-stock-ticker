<?php
defined('ABSPATH') || exit;

class Investoryspot_Stock_Ticker_Shortcode {

    private $api;

    public function __construct($api) {
        $this->api = $api;
    }

    public function render($atts) {
        $atts = shortcode_atts(array(
            'symbols'    => get_option('investoryspot_stock_ticker_symbols', 'AAPL,GOOGL,MSFT,AMZN,NVDA'),
            'display'    => get_option('investoryspot_stock_ticker_display', 'ticker'),
            'color_up'   => get_option('investoryspot_stock_ticker_color_up', '#00a32a'),
            'color_down' => get_option('investoryspot_stock_ticker_color_down', '#d63638'),
            'refresh'    => get_option('investoryspot_stock_ticker_refresh', '300'),
            'decimals'   => get_option('investoryspot_stock_ticker_decimals', '2'),
        ), $atts, 'investoryspot_stock_ticker');

        $atts['display']    = ($atts['display'] === 'table') ? 'table' : 'ticker';
        $atts['color_up']   = $this->sanitize_color($atts['color_up'], '#00a32a');
        $atts['color_down'] = $this->sanitize_color($atts['color_down'], '#d63638');
        $atts['refresh']    = max(0, min(DAY_IN_SECONDS, (int) $atts['refresh']));
        $atts['decimals']   = max(0, min(8, (int) $atts['decimals']));

        wp_enqueue_style('investoryspot-stock-ticker');
        wp_enqueue_script('investoryspot-stock-ticker');

        $symbols = Investoryspot_Stock_Ticker_API::sanitize_symbols($atts['symbols']);
        $quotes  = $this->api->get_quotes($symbols);

        if (empty($quotes)) {
            return '<div class="stock-ticker-error">' . esc_html__('Unable to fetch stock data.', 'investoryspot-stock-ticker') . '</div>';
        }

        ob_start();

        if ($atts['display'] === 'table') {
            $this->render_table($quotes, $atts);
        } else {
            $this->render_ticker($quotes, $atts);
        }

        return ob_get_clean();
    }

    private function sanitize_color($color, $fallback) {
        $color = is_string($color) ? trim($color) : '';
        return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color) ? strtolower($color) : $fallback;
    }

    private function color_style($atts) {
        return sprintf('--ist-up: %s; --ist-down: %s;', $atts['color_up'], $atts['color_down']);
    }

    private function render_ticker($quotes, $atts) {
        ?>
        <div class="stock-ticker-wrap"
             style="<?php echo esc_attr($this->color_style($atts)); ?>"
             data-refresh="<?php echo esc_attr($atts['refresh']); ?>"
             data-decimals="<?php echo esc_attr($atts['decimals']); ?>">
            <div class="stock-ticker-track">
                <?php $this->render_ticker_items($quotes, $atts); ?>
                <?php $this->render_ticker_items($quotes, $atts, true); ?>
            </div>
        </div>
        <?php
    }

    private function render_ticker_items($quotes, $atts, $duplicate = false) {
        foreach ($quotes as $quote) :
            $change_class = ($quote['change'] >= 0) ? 'up' : 'down';
            $sign         = ($quote['change'] >= 0) ? '+' : '';
        ?>
            <div class="stock-ticker-item"<?php echo $duplicate ? ' aria-hidden="true"' : ''; ?>
                 data-symbol="<?php echo esc_attr($quote['symbol']); ?>"
                 data-price="<?php echo esc_attr($quote['price']); ?>"
                 data-change="<?php echo esc_attr($quote['change']); ?>"
                 data-change-percent="<?php echo esc_attr($quote['change_percent']); ?>">
                <span class="stock-ticker-symbol"><?php echo esc_html($quote['symbol']); ?></span>
                <span class="stock-ticker-price"><?php echo esc_html(number_format($quote['price'], $atts['decimals'])); ?></span>
                <span class="stock-ticker-change <?php echo esc_attr($change_class); ?>">(<span class="stock-ticker-change-percent"><?php echo esc_html($sign . number_format($quote['change_percent'], $atts['decimals']) . '%'); ?></span>)</span>
            </div>
        <?php
        endforeach;
    }

    private function render_table($quotes, $atts) {
        ?>
        <div class="stock-ticker-table-wrap"
             style="<?php echo esc_attr($this->color_style($atts)); ?>"
             data-refresh="<?php echo esc_attr($atts['refresh']); ?>"
             data-decimals="<?php echo esc_attr($atts['decimals']); ?>">
            <table class="stock-ticker-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Symbol', 'investoryspot-stock-ticker'); ?></th>
                        <th><?php esc_html_e('Price', 'investoryspot-stock-ticker'); ?></th>
                        <th><?php esc_html_e('Change', 'investoryspot-stock-ticker'); ?></th>
                        <th><?php esc_html_e('Change %', 'investoryspot-stock-ticker'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quotes as $quote) :
                        $change_class = ($quote['change'] >= 0) ? 'up' : 'down';
                        $sign         = ($quote['change'] >= 0) ? '+' : '';
                    ?>
                        <tr class="stock-ticker-row"
                            data-symbol="<?php echo esc_attr($quote['symbol']); ?>"
                            data-price="<?php echo esc_attr($quote['price']); ?>"
                            data-change="<?php echo esc_attr($quote['change']); ?>"
                            data-change-percent="<?php echo esc_attr($quote['change_percent']); ?>">
                            <td class="stock-ticker-symbol"><?php echo esc_html($quote['symbol']); ?></td>
                            <td class="stock-ticker-price"><?php echo esc_html(number_format($quote['price'], $atts['decimals'])); ?></td>
                            <td class="stock-ticker-change <?php echo esc_attr($change_class); ?>">
                                <?php echo esc_html($sign . number_format($quote['change'], $atts['decimals'])); ?>
                            </td>
                            <td class="stock-ticker-change-percent <?php echo esc_attr($change_class); ?>">
                                <?php echo esc_html($sign . number_format($quote['change_percent'], $atts['decimals'])); ?>%
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
