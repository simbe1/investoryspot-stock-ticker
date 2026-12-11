(function () {
    'use strict';

    function formatNumber(value, decimals) {
        var number = parseFloat(value);
        if (isNaN(number)) {
            return '';
        }
        try {
            return number.toLocaleString('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        } catch (e) {
            return number.toFixed(decimals);
        }
    }

    function signOf(value) {
        return parseFloat(value) >= 0 ? '+' : '';
    }

    function InvestoryspotStockTicker() {
        this.init();
    }

    InvestoryspotStockTicker.prototype.init = function () {
        var tickers = document.querySelectorAll('.stock-ticker-wrap, .stock-ticker-table-wrap');
        var i;
        for (i = 0; i < tickers.length; i++) {
            this.setupAutoRefresh(tickers[i]);
        }
    };

    InvestoryspotStockTicker.prototype.setupAutoRefresh = function (container) {
        var refresh = parseInt(container.getAttribute('data-refresh'), 10) || 0;
        var self = this;

        if (refresh <= 0) {
            return;
        }

        setInterval(function () {
            self.refresh(container);
        }, refresh * 1000);
    };

    InvestoryspotStockTicker.prototype.refresh = function (container) {
        var items = container.querySelectorAll('[data-symbol]');
        if (!items.length) {
            return;
        }

        var symbols = [];
        var i;
        for (i = 0; i < items.length; i++) {
            var sym = items[i].getAttribute('data-symbol');
            if (sym && symbols.indexOf(sym) === -1) {
                symbols.push(sym);
            }
        }

        if (!symbols.length) {
            return;
        }

        var self = this;
        var xhr = new XMLHttpRequest();
        xhr.open('POST', investoryspotStockTicker.ajaxUrl, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success && response.data) {
                        self.updateDisplay(container, response.data);
                    }
                } catch (e) {
                    console.error('Stock Ticker: Failed to parse response', e);
                }
            }
        };
        xhr.send('action=investoryspot_stock_ticker_refresh&symbols=' + encodeURIComponent(symbols.join(',')) + '&nonce=' + encodeURIComponent(investoryspotStockTicker.nonce));
    };

    InvestoryspotStockTicker.prototype.updateDisplay = function (container, quotes) {
        var items = container.querySelectorAll('[data-symbol]');
        var decimals = parseInt(container.getAttribute('data-decimals'), 10);
        var i;

        if (isNaN(decimals) || decimals < 0 || decimals > 8) {
            decimals = 2;
        }

        for (i = 0; i < items.length; i++) {
            var item = items[i];
            var symbol = item.getAttribute('data-symbol');
            var quote = quotes[symbol];

            if (!quote) {
                continue;
            }

            var change = parseFloat(quote.change);
            var changePercent = parseFloat(quote.change_percent);
            var direction = change >= 0 ? 'up' : 'down';

            var priceEl = item.querySelector('.stock-ticker-price');
            if (priceEl) {
                priceEl.textContent = formatNumber(quote.price, decimals);
            }

            var percentEl = item.querySelector('.stock-ticker-change-percent');
            if (percentEl) {
                percentEl.textContent = signOf(changePercent) + formatNumber(changePercent, decimals) + '%';
                percentEl.classList.remove('up', 'down');
                percentEl.classList.add(direction);
            }

            var changeEl = item.querySelector('.stock-ticker-change');
            if (changeEl) {
                changeEl.classList.remove('up', 'down');
                changeEl.classList.add(direction);

                // Ticker items wrap the percentage in the change element; only table cells hold the raw change value.
                if (!changeEl.querySelector('.stock-ticker-change-percent')) {
                    changeEl.textContent = signOf(change) + formatNumber(change, decimals);
                }
            }
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        new InvestoryspotStockTicker();
    });

})();
