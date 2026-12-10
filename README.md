# Bitmosis

Crypto price monitoring and position management for Osmosis DEX tokens. Tracks prices, detects buy/sell signals, manages open positions (take-profit / liquidation), and sends alerts via Telegram, Bale, and SMS.

## Stack

- PHP 8.4 / Laravel 13
- Livewire 4 (single-file components)
- Flux UI + Tailwind CSS 4
- Alpine.js
- Vite
- Queue + scheduler for price fetching and alerts

## Features

- **Symbols** — manage Osmosis tokens to track
- **Price records** — scheduled fetching from the Osmosis public API
- **Charts & history** — view price history per symbol
- **Positions** — open/close/liquidate with profit tracking and fee deduction
- **Signal alerts** — buy reversal, period high (sell), strong rise/fall
- **Notifications** — Telegram, Bale, SMS
- **Dashboard** — win rate, total profit, open/closed position stats
- **Bilingual** — English and Persian (`lang/en`, `lang/fa`)

## Requirements

- PHP 8.4+ with `bcmath`
- Composer
- Node.js & npm
- SQLite (default) or MySQL/PostgreSQL
- A running queue worker and scheduler

## Installation

```bash
git clone <repository-url> bitmosis
cd bitmosis

composer install
cp .env.example .env
php artisan key:generate

npm install
npm run build

php artisan migrate
php artisan storage:link
```

Configure environment variables in `.env` (see below), then start the app:

```bash
# Development (server + queue + Vite)
composer run dev

# Or separately
php artisan serve
php artisan queue:work
php artisan schedule:work
```

For production, run the scheduler via cron:

```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

## Environment

Copy `.env.example` and set the values you need. Important keys:

| Variable | Purpose |
|----------|---------|
| `TAAPI_API_KEY` | Optional TAAPI integration |
| `TELEGRAM_BOT_TOKEN` | Telegram bot token |
| `TELEGRAM_CHAT_IDS` | Comma-separated chat IDs (Telegram only; SMS/Bale use User Settings) |
| `BALE_BOT_TOKEN` | Bale bot token |
| `BALE_WEBHOOK_SECRET` | Secret path segment for Bale webhook |
| `SMS_API_URL` | ستارگان SMS send endpoint (default `https://srscrm.ir/api/sms/send`) |
| `SMS_API_KEY` | ستارگان SMS API token |
| `SMS_GATEWAY` | SMS sender line number (not ID) |
| `HTTP_PROXY_*` / `PRICE_PROXY_*` / `*_PROXY_*` | Optional HTTP proxies |
| `CONFIRMATION_CANDLES` | Candles to confirm a buy reversal (default `2`) |
| `PROFIT_TARGET` | Net take-profit % after fees (default `1.0`) |
| `QUICK_PROFIT_TARGET` | Net quick take-profit % after fees (default `0.1`) |
| `TRAILING_STOP` | Trailing stop % (`0` = disabled) |
| `LIQUIDATION_LOSS` | Hard stop-loss % (default `-0.1`) |
| `FEE_PERCENTAGE` | Fee % per side; round-trip cost is ×2 (default `0.05`) |
| `AUTO_TRADE_ENABLED` | Live Osmosis swaps on position open/close (`false` by default) |
| `OSMOSIS_WALLET_AUTH` | `mnemonic` or `private_key` |
| `OSMOSIS_MNEMONIC` / `OSMOSIS_PRIVATE_KEY` | Wallet credentials (never commit) |
| `OSMOSIS_POOL_ID` | Swap pool (default `3502` allBTC/allUSDC) |
| `OSMOSIS_RPC` | Osmosis RPC endpoint |

Never commit real tokens, API keys, mnemonic, private keys, or chat IDs. Keep them only in `.env`.


## Scheduled jobs

| Command | Interval | Role |
|---------|----------|------|
| `app:dispatch-get-price-records-command` | every minute | Fetch latest prices for active symbols |
| `app:check-records-send-alert-command` | every 5 minutes | Detect signals and send alerts |

## Main routes

| Path | Description |
|------|-------------|
| `/` / `/dashboard` | Dashboard |
| `/symbol/index` | Symbols list |
| `/symbol/records/{symbol?}` | Price records |
| `/symbol/chart/{symbol}` | Symbol chart |
| `/position/index` | Positions |
| `/settings/*` | Profile, password, appearance, system |

All app routes require authentication.

## Project structure (high level)

```
app/
  Console/Commands/   # Artisan commands (price fetch, alerts)
  Jobs/               # Queue jobs (prices, alerts, notifications)
  Livewire/Forms/     # Form objects
  Models/             # Symbol, Record, Position, User
config/bitmosis.php   # Trading & alert settings
resources/views/pages # Livewire SFC pages (pages::)
lang/en|fa/           # Translations
```

## License

MIT
