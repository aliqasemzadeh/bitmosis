<?php

namespace App\Traits;

trait BuildsAlertMessages
{
    protected function alertTime(): string
    {
        return $this->faNum(now()->format('Y/m/d H:i'));
    }

    protected function formatAlertPrice(float|int|string $price): string
    {
        return $this->faNum(number_format((float) $price, 0, '.', ''));
    }

    protected function formatAlertPercent(float $value): string
    {
        return $this->faNum(round($value, 2));
    }

    protected function formatAlertSymbol(string $symbol): string
    {
        $symbol = strtoupper(trim($symbol));

        if (str_ends_with($symbol, 'USDT') && strlen($symbol) > 4) {
            return '#'.substr($symbol, 0, -4).' / USDT';
        }

        if (str_ends_with($symbol, 'USD') && strlen($symbol) > 3) {
            return '#'.substr($symbol, 0, -3).' / USD';
        }

        return '#'.$symbol;
    }

    protected function formatAlertResult(float $netProfit): string
    {
        $abs = $this->formatAlertPercent(abs($netProfit));

        if ($netProfit >= 0) {
            return '+'.$abs.'٪ '.__('bitmosis.bale_result_profit');
        }

        return '-'.$abs.'٪ '.__('bitmosis.bale_result_loss');
    }

    protected function translateAlertReason(string $reason): string
    {
        return match ($reason) {
            'Buy Signal', 'buy' => __('bitmosis.reason_buy_signal'),
            'Profit Target' => __('bitmosis.reason_profit_target'),
            'Quick Profit Target' => __('bitmosis.reason_quick_profit_target'),
            'Sell Signal' => __('bitmosis.reason_sell_signal'),
            'Trailing Stop' => __('bitmosis.reason_trailing_stop'),
            'Hard Stop' => __('bitmosis.reason_hard_stop'),
            default => $reason,
        };
    }

    protected function openedAlertMessages(string $symbol, float $price, string $reason = 'Buy Signal'): array
    {
        $formattedPrice = $this->formatAlertPrice($price);
        $translatedReason = $this->translateAlertReason($reason);
        $displaySymbol = $this->formatAlertSymbol($symbol);

        $sms = __('bitmosis.position_opened').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice;

        $rich = __('bitmosis.bale_position_opened', [
            'symbol' => $displaySymbol,
            'price' => $formattedPrice,
            'reason' => $translatedReason,
            'time' => $this->alertTime(),
        ]);

        return [$sms, $rich];
    }

    protected function closedAlertMessages(string $symbol, float $price, float $profit, float $netProfit, string $reason): array
    {
        $formattedPrice = $this->formatAlertPrice($price);
        $formattedProfit = $this->formatAlertPercent($profit);
        $formattedNet = $this->formatAlertPercent($netProfit);
        $translatedReason = $this->translateAlertReason($reason);
        $displaySymbol = $this->formatAlertSymbol($symbol);

        $sms = __('bitmosis.position_closed').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice.PHP_EOL.
            __('bitmosis.profit').': '.$formattedProfit.'٪'.PHP_EOL.
            __('bitmosis.net_profit').': '.$formattedNet.'٪';

        $rich = __('bitmosis.bale_position_closed', [
            'symbol' => $displaySymbol,
            'price' => $formattedPrice,
            'profit' => $formattedProfit,
            'net_profit' => $formattedNet,
            'result' => $this->formatAlertResult($netProfit),
            'reason' => $translatedReason,
            'time' => $this->alertTime(),
        ]);

        return [$sms, $rich];
    }

    protected function liquidatedAlertMessages(string $symbol, float $price, float $profit, float $netProfit, string $reason = 'Hard Stop'): array
    {
        $formattedPrice = $this->formatAlertPrice($price);
        $formattedProfit = $this->formatAlertPercent($profit);
        $formattedNet = $this->formatAlertPercent($netProfit);
        $translatedReason = $this->translateAlertReason($reason);
        $displaySymbol = $this->formatAlertSymbol($symbol);

        $sms = __('bitmosis.position_liquidated').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice.PHP_EOL.
            __('bitmosis.profit').': '.$formattedProfit.'٪'.PHP_EOL.
            __('bitmosis.net_profit').': '.$formattedNet.'٪';

        $rich = __('bitmosis.bale_position_liquidated', [
            'symbol' => $displaySymbol,
            'price' => $formattedPrice,
            'profit' => $formattedProfit,
            'net_profit' => $formattedNet,
            'result' => $this->formatAlertResult($netProfit),
            'reason' => $translatedReason,
            'time' => $this->alertTime(),
        ]);

        return [$sms, $rich];
    }
}
