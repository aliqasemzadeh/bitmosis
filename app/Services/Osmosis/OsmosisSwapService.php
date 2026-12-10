<?php

namespace App\Services\Osmosis;

use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class OsmosisSwapService
{
    /**
     * @return array{
     *     ok: bool,
     *     direction?: string,
     *     address?: string,
     *     poolId?: string,
     *     denomIn?: string,
     *     denomOut?: string,
     *     amountIn?: string,
     *     amountOutEstimated?: string,
     *     tokenOutMinAmount?: string,
     *     txHash?: string,
     *     error?: string
     * }
     */
    public function swap(string $direction, ?string $amountIn = null): array
    {
        $direction = strtolower($direction);

        if (! in_array($direction, ['buy', 'sell'], true)) {
            throw new RuntimeException("Invalid swap direction [{$direction}]");
        }

        if (! config('bitmosis.auto_trade.enabled')) {
            return [
                'ok' => false,
                'error' => 'auto_trade_disabled',
            ];
        }

        $script = base_path('scripts/osmosis/swap.mjs');
        $node = config('bitmosis.auto_trade.node_binary', 'node');

        Log::channel('swap')->info('جزئیات swap', [
            'stage' => 'starting',
            'direction' => $direction,
            'amountIn' => $amountIn,
        ]);

        $result = Process::path(base_path())
            ->timeout((int) config('bitmosis.auto_trade.timeout', 120))
            ->env($this->processEnv($amountIn))
            ->run([$node, $script, $direction]);

        $output = trim($result->output());
        $payload = $this->decodePayload($output);

        if (! $result->successful()) {
            Log::channel('swap')->error('جزئیات swap', [
                'stage' => 'process_failed',
                'direction' => $direction,
                'amountIn' => $amountIn,
                'exit_code' => $result->exitCode(),
                'stderr' => $result->errorOutput(),
                'stdout' => $output,
                'payload' => $payload,
            ]);

            throw new ProcessFailedException($result);
        }

        if (! ($payload['ok'] ?? false)) {
            $message = $payload['error'] ?? 'Osmosis swap returned unsuccessful payload';

            Log::channel('swap')->error('جزئیات swap', [
                'stage' => 'unsuccessful',
                'direction' => $direction,
                'amountIn' => $amountIn,
                'payload' => $payload,
            ]);

            throw new RuntimeException($message);
        }

        Log::channel('swap')->info('جزئیات swap', [
            'stage' => 'succeeded',
            'direction' => $direction,
            'txHash' => $payload['txHash'] ?? null,
            'amountIn' => $payload['amountIn'] ?? null,
            'amountOutEstimated' => $payload['amountOutEstimated'] ?? null,
            'denomIn' => $payload['denomIn'] ?? null,
            'denomOut' => $payload['denomOut'] ?? null,
            'poolId' => $payload['poolId'] ?? null,
            'address' => $payload['address'] ?? null,
            'tokenOutMinAmount' => $payload['tokenOutMinAmount'] ?? null,
            'payload' => $payload,
        ]);

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    protected function processEnv(?string $amountIn = null): array
    {
        $trade = config('bitmosis.auto_trade');

        return array_filter([
            'OSMOSIS_RPC' => (string) ($trade['rpc'] ?? ''),
            'OSMOSIS_LCD' => (string) ($trade['lcd'] ?? ''),
            'OSMOSIS_POOL_ID' => (string) ($trade['pool_id'] ?? '3502'),
            'OSMOSIS_WALLET_AUTH' => (string) ($trade['wallet_auth'] ?? 'mnemonic'),
            'OSMOSIS_MNEMONIC' => (string) ($trade['mnemonic'] ?? ''),
            'OSMOSIS_PRIVATE_KEY' => (string) ($trade['private_key'] ?? ''),
            'OSMOSIS_SLIPPAGE_BPS' => (string) ($trade['slippage_bps'] ?? 100),
            'OSMOSIS_ALL_USDC_DENOM' => (string) ($trade['all_usdc_denom'] ?? ''),
            'OSMOSIS_ALL_BTC_DENOM' => (string) ($trade['all_btc_denom'] ?? ''),
            'OSMOSIS_GAS_FEE' => (string) ($trade['gas_fee'] ?? '25000'),
            'OSMOSIS_GAS_LIMIT' => (string) ($trade['gas_limit'] ?? '500000'),
            'OSMOSIS_AMOUNT_IN' => $amountIn !== null && $amountIn !== '' ? (string) $amountIn : '',
            'PATH' => (string) getenv('PATH'),
            'SystemRoot' => (string) getenv('SystemRoot'),
        ], fn ($value) => $value !== '' && $value !== false);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodePayload(string $output): array
    {
        if ($output === '') {
            return [];
        }

        $lines = preg_split('/\R/', $output) ?: [];
        $jsonLine = end($lines) ?: $output;
        $decoded = json_decode($jsonLine, true);

        return is_array($decoded) ? $decoded : [];
    }
}
