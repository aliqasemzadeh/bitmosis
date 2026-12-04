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

        $sms = __('bitmosis.position_opened').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice;

        $rich = __('bitmosis.bale_position_opened', [
            'symbol' => $symbol,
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

        $sms = __('bitmosis.position_closed').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice.PHP_EOL.
            __('bitmosis.profit').': '.$formattedProfit.'٪'.PHP_EOL.
            __('bitmosis.net_profit').': '.$formattedNet.'٪';

        $rich = __('bitmosis.bale_position_closed', [
            'symbol' => $symbol,
            'price' => $formattedPrice,
            'profit' => $formattedProfit,
            'net_profit' => $formattedNet,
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

        $sms = __('bitmosis.position_liquidated').': '.$symbol.PHP_EOL.
            __('bitmosis.price').': '.$formattedPrice.PHP_EOL.
            __('bitmosis.profit').': '.$formattedProfit.'٪'.PHP_EOL.
            __('bitmosis.net_profit').': '.$formattedNet.'٪';

        $rich = __('bitmosis.bale_position_liquidated', [
            'symbol' => $symbol,
            'price' => $formattedPrice,
            'profit' => $formattedProfit,
            'net_profit' => $formattedNet,
            'reason' => $translatedReason,
            'time' => $this->alertTime(),
        ]);

        return [$sms, $rich];
    }
}
