<?php
defined('ABSPATH') || exit;

class Investoryspot_Stock_Ticker_API {

    private $providers = array('yahoo', 'alphavantage', 'finnhub');

    const LAST_KNOWN_TTL = 2592000; // 30 days

    public function get_quotes($symbols) {
        $symbols = self::sanitize_symbols($symbols);
        if (empty($symbols)) {
            return array();
        }

        foreach ($this->providers as $provider) {
            $data = $this->fetch_from_provider($provider, $symbols);
            if (!empty($data)) {
                $this->remember_last_known($symbols, $data);
                return $data;
            }
        }

        $last_known = get_transient($this->last_known_key($symbols));
        return is_array($last_known) ? $last_known : array();
    }

    public static function sanitize_symbols($symbols) {
        if (is_string($symbols)) {
            $symbols = explode(',', $symbols);
        }

        if (!is_array($symbols)) {
            return array();
        }

        $clean = array();
        foreach ($symbols as $symbol) {
            if (!is_scalar($symbol)) {
                continue;
            }

            $symbol = strtoupper(trim((string) $symbol));
            if ($symbol === '' || !preg_match('/^[A-Z0-9.\-=^:]{1,20}$/', $symbol)) {
                continue;
            }

            $clean[$symbol] = true;

            if (count($clean) >= 50) {
                break;
            }
        }

        return array_keys($clean);
    }

    private function fetch_from_provider($provider, $symbols) {
        $cache_key = 'investoryspot_stk_' . md5(implode(',', $symbols) . '_' . $provider);

        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        $refresh = max(60, (int) get_option('investoryspot_stock_ticker_refresh', 300));

        switch ($provider) {
            case 'yahoo':
                $data = $this->fetch_yahoo($symbols);
                break;
            case 'alphavantage':
                $api_key = get_option('investoryspot_stock_ticker_alphavantage_key', '');
                $data    = !empty($api_key) ? $this->fetch_alphavantage($symbols, $api_key) : false;
                break;
            case 'finnhub':
                $api_key = get_option('investoryspot_stock_ticker_finnhub_key', '');
                $data    = !empty($api_key) ? $this->fetch_finnhub($symbols, $api_key) : false;
                break;
            default:
                $data = false;
        }

        if (!empty($data)) {
            set_transient($cache_key, $data, $refresh);
            return $data;
        }

        return array();
    }

    private function last_known_key($symbols) {
        return 'investoryspot_stk_last_' . md5(implode(',', $symbols));
    }

    private function remember_last_known($symbols, $data) {
        set_transient($this->last_known_key($symbols), $data, self::LAST_KNOWN_TTL);
    }

    private function fetch_yahoo($symbols) {
        $results = array();

        foreach ($symbols as $symbol) {
            $url = sprintf(
                'https://query1.finance.yahoo.com/v8/finance/chart/%s?interval=1d&range=1d',
                urlencode(strtoupper($symbol))
            );

            $response = wp_remote_get($url, array(
                'timeout' => 10,
                'headers' => array(
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ),
            ));

            if (is_wp_error($response)) {
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!isset($data['chart']['result'][0])) {
                continue;
            }

            $result   = $data['chart']['result'][0];
            $meta     = $result['meta'];
            $quotes   = isset($result['indicators']['quote'][0]) ? $result['indicators']['quote'][0] : array();

            if (!isset($meta['regularMarketPrice'])) {
                continue;
            }

            $current_price   = $meta['regularMarketPrice'];
            $prev_close      = isset($meta['chartPreviousClose']) ? $meta['chartPreviousClose'] : $current_price;
            $change          = $current_price - $prev_close;
            $change_percent  = ($prev_close > 0) ? ($change / $prev_close) * 100 : 0;

            $results[$symbol] = array(
                'symbol'         => $symbol,
                'price'          => round($current_price, 2),
                'change'         => round($change, 2),
                'change_percent' => round($change_percent, 2),
                'open'           => isset($meta['regularMarketOpen']) ? round($meta['regularMarketOpen'], 2) : 0,
                'high'           => isset($meta['regularMarketDayHigh']) ? round($meta['regularMarketDayHigh'], 2) : 0,
                'low'            => isset($meta['regularMarketDayLow']) ? round($meta['regularMarketDayLow'], 2) : 0,
                'volume'         => isset($meta['regularMarketVolume']) ? (int) $meta['regularMarketVolume'] : (isset($quotes['volume'][0]) ? (int) $quotes['volume'][0] : 0),
                'currency'       => isset($meta['currency']) ? $meta['currency'] : 'USD',
                'exchange'       => isset($meta['exchangeName']) ? $meta['exchangeName'] : '',
                'marketState'    => isset($meta['marketState']) ? $meta['marketState'] : '',
                'provider'       => 'yahoo',
            );
        }

        return !empty($results) ? $results : false;
    }

    private function fetch_alphavantage($symbols, $api_key) {
        $results = array();

        foreach ($symbols as $symbol) {
            $url = sprintf(
                'https://www.alphavantage.co/query?function=GLOBAL_QUOTE&symbol=%s&apikey=%s',
                urlencode(strtoupper($symbol)),
                rawurlencode($api_key)
            );

            $response = wp_remote_get($url, array('timeout' => 10));
            if (is_wp_error($response)) {
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!isset($data['Global Quote']['01. symbol'])) {
                continue;
            }

            $q = $data['Global Quote'];

            $results[$symbol] = array(
                'symbol'         => $q['01. symbol'],
                'price'          => round((float) $q['05. price'], 2),
                'change'         => round((float) $q['09. change'], 2),
                'change_percent' => round((float) str_replace('%', '', $q['10. change percent']), 2),
                'open'           => round((float) $q['02. open'], 2),
                'high'           => round((float) $q['03. high'], 2),
                'low'            => round((float) $q['04. low'], 2),
                'volume'         => (int) $q['06. volume'],
                'currency'       => 'USD',
                'exchange'       => '',
                'marketState'    => '',
                'provider'       => 'alphavantage',
            );
        }

        return !empty($results) ? $results : false;
    }

    private function fetch_finnhub($symbols, $api_key) {
        $results = array();

        foreach ($symbols as $symbol) {
            $url = sprintf(
                'https://finnhub.io/api/v1/quote?symbol=%s&token=%s',
                urlencode(strtoupper($symbol)),
                rawurlencode($api_key)
            );

            $response = wp_remote_get($url, array('timeout' => 10));
            if (is_wp_error($response)) {
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!isset($data['c']) || $data['c'] <= 0) {
                continue;
            }

            $current         = $data['c'];
            $prev_close      = isset($data['pc']) ? $data['pc'] : $current;
            $change          = $current - $prev_close;
            $change_percent  = ($prev_close > 0) ? ($change / $prev_close) * 100 : 0;

            $results[$symbol] = array(
                'symbol'         => $symbol,
                'price'          => round($current, 2),
                'change'         => round($change, 2),
                'change_percent' => round($change_percent, 2),
                'open'           => isset($data['o']) ? round($data['o'], 2) : 0,
                'high'           => isset($data['h']) ? round($data['h'], 2) : 0,
                'low'            => isset($data['l']) ? round($data['l'], 2) : 0,
                'volume'         => isset($data['v']) ? (int) $data['v'] : 0,
                'currency'       => 'USD',
                'exchange'       => '',
                'marketState'    => '',
                'provider'       => 'finnhub',
            );
        }

        return !empty($results) ? $results : false;
    }
}
