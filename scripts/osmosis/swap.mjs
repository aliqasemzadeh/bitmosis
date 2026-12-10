#!/usr/bin/env node

import {
    DirectSecp256k1HdWallet,
    DirectSecp256k1Wallet,
    makeCosmoshubPath,
} from '@cosmjs/proto-signing';
import { getSigningOsmosisClient, osmosis } from 'osmojs';

const { createRPCQueryClient } = osmosis.ClientFactory;
const { swapExactAmountIn } = osmosis.poolmanager.v1beta1.MessageComposer.withTypeUrl;

function requiredEnv(name) {
    const value = process.env[name];
    if (!value) {
        throw new Error(`Missing required env: ${name}`);
    }

    return value;
}

function envOr(name, fallback) {
    return process.env[name] || fallback;
}

function fromHex(hex) {
    if (!/^[0-9a-fA-F]*$/.test(hex) || hex.length === 0 || hex.length % 2 !== 0) {
        throw new Error('Invalid hex private key');
    }

    return Uint8Array.from(Buffer.from(hex, 'hex'));
}

function fail(message, extra = {}) {
    console.log(JSON.stringify({ ok: false, error: message, ...extra }));
    process.exit(1);
}

function success(payload) {
    console.log(JSON.stringify({ ok: true, ...payload }));
    process.exit(0);
}

async function createSigner() {
    const auth = (process.env.OSMOSIS_WALLET_AUTH || 'mnemonic').toLowerCase();
    const prefix = 'osmo';

    if (auth === 'private_key') {
        const key = requiredEnv('OSMOSIS_PRIVATE_KEY').replace(/^0x/i, '');
        return DirectSecp256k1Wallet.fromKey(fromHex(key), prefix);
    }

    if (auth !== 'mnemonic') {
        throw new Error(`Unsupported OSMOSIS_WALLET_AUTH: ${auth}`);
    }

    const mnemonic = requiredEnv('OSMOSIS_MNEMONIC');

    return DirectSecp256k1HdWallet.fromMnemonic(mnemonic, {
        prefix,
        hdPaths: [makeCosmoshubPath(0)],
    });
}

async function main() {
    const direction = (process.argv[2] || '').toLowerCase();

    if (!['buy', 'sell'].includes(direction)) {
        fail('Usage: node scripts/osmosis/swap.mjs <buy|sell>');
    }

    const rpcEndpoint = envOr('OSMOSIS_RPC', 'https://rpc.osmosis.zone');
    const poolId = BigInt(envOr('OSMOSIS_POOL_ID', '3502'));
    const slippageBps = BigInt(envOr('OSMOSIS_SLIPPAGE_BPS', '100'));
    const allUsdc = envOr(
        'OSMOSIS_ALL_USDC_DENOM',
        'factory/osmo147h5x9pcj7lm0cttlaefx6sqq5vdfnmwfcqxkmjd7exqm9gc7grqhr75m0/alloyed/allUSDC',
    );
    const allBtc = envOr(
        'OSMOSIS_ALL_BTC_DENOM',
        'factory/osmo1z6r6qdknhgsc0zeracktgpcxf43j6sekq07nw8sxduc9lg0qjjlqfu25e3/alloyed/allBTC',
    );

    const denomIn = direction === 'buy' ? allUsdc : allBtc;
    const denomOut = direction === 'buy' ? allBtc : allUsdc;
    const requestedAmount = (process.env.OSMOSIS_AMOUNT_IN || '').trim();

    const signer = await createSigner();
    const [account] = await signer.getAccounts();
    const address = account.address;

    const queryClient = await createRPCQueryClient({ rpcEndpoint });
    const balances = await queryClient.cosmos.bank.v1beta1.allBalances({ address });
    const coin = (balances.balances || []).find((item) => item.denom === denomIn);
    const available = BigInt(coin?.amount || '0');

    if (available === 0n) {
        fail('Insufficient balance for swap', { address, denomIn, direction });
    }

    let amountIn = available.toString();

    if (requestedAmount !== '') {
        if (!/^\d+$/.test(requestedAmount) || requestedAmount === '0') {
            fail('Invalid OSMOSIS_AMOUNT_IN', { requestedAmount, direction });
        }

        const requested = BigInt(requestedAmount);

        if (requested > available) {
            // After a buy, estimated BTC out can be slightly above the received amount.
            if (direction === 'sell') {
                amountIn = available.toString();
            } else {
                fail('Insufficient balance for requested amount', {
                    address,
                    denomIn,
                    direction,
                    requestedAmount,
                    available: available.toString(),
                });
            }
        } else {
            amountIn = requested.toString();
        }
    }

    const estimate = await queryClient.osmosis.poolmanager.v1beta1.estimateSinglePoolSwapExactAmountIn({
        poolId,
        tokenIn: `${amountIn}${denomIn}`,
        tokenOutDenom: denomOut,
    });

    const estimatedOut = BigInt(estimate.tokenOutAmount);
    const tokenOutMinAmount = ((estimatedOut * (10000n - slippageBps)) / 10000n).toString();

    const msg = swapExactAmountIn({
        sender: address,
        routes: [
            {
                poolId,
                tokenOutDenom: denomOut,
            },
        ],
        tokenIn: {
            denom: denomIn,
            amount: amountIn,
        },
        tokenOutMinAmount,
    });

    const client = await getSigningOsmosisClient({
        rpcEndpoint,
        signer,
    });

    const fee = {
        amount: [{ denom: 'uosmo', amount: envOr('OSMOSIS_GAS_FEE', '25000') }],
        gas: envOr('OSMOSIS_GAS_LIMIT', '500000'),
    };

    const result = await client.signAndBroadcast(address, [msg], fee, `bitmosis ${direction}`);

    if (result.code !== 0) {
        fail(result.rawLog || 'Swap transaction failed', {
            txHash: result.transactionHash,
            code: result.code,
        });
    }

    success({
        direction,
        address,
        poolId: poolId.toString(),
        denomIn,
        denomOut,
        amountIn,
        amountOutEstimated: estimatedOut.toString(),
        tokenOutMinAmount,
        txHash: result.transactionHash,
    });
}

main().catch((error) => {
    fail(error?.message || String(error));
});
