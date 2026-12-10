<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\BaleClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

class BaleWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret): Response
    {
        if (! hash_equals((string) config('bale.webhook_secret'), $secret)) {
            return response('Forbidden', 403);
        }

        App::setLocale('fa');

        $message = $request->input('message');

        if (! is_array($message)) {
            return response('OK');
        }

        $chatId = data_get($message, 'chat.id');
        $text = trim((string) data_get($message, 'text', ''));

        if (! $chatId || $text === '') {
            return response('OK');
        }

        if (preg_match('/^\/start(?:\s+(.+))?$/u', $text, $matches)) {
            $token = isset($matches[1]) ? trim($matches[1]) : '';

            if ($token === '') {
                BaleClient::sendMessage($chatId, __('bitmosis.bale_start_from_settings'));

                return response('OK');
            }

            $userId = Cache::pull('bale_link:'.$token);

            if (! $userId) {
                BaleClient::sendMessage($chatId, __('bitmosis.bale_link_expired'));

                return response('OK');
            }

            $user = User::query()->find($userId);

            if (! $user) {
                BaleClient::sendMessage($chatId, __('bitmosis.bale_link_expired'));

                return response('OK');
            }

            User::query()
                ->where('bale_id', (string) $chatId)
                ->where('id', '!=', $user->id)
                ->update(['bale_id' => null]);

            $user->update(['bale_id' => (string) $chatId]);

            BaleClient::sendMessage($chatId, __('bitmosis.bale_linked_success'));

            return response('OK');
        }

        return response('OK');
    }
}
