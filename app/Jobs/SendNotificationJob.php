<?php

namespace App\Jobs;

use App\Jobs\Notification\SendBaleMessageJob;
use App\Jobs\Notification\SendSmsMessageJob;
use App\Jobs\Notification\SendTelegramMessageJob;
use App\Models\User;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $message,
        public ?string $richMessage = null,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->setFaLocale();

        $alerts = config('bitmosis.alerts', []);
        $rich = $this->richMessage ?? $this->message;

        if (in_array('sms', $alerts, true)) {
            $phones = User::query()
                ->where('notify_sms', true)
                ->whereNotNull('mobile')
                ->where('mobile', '!=', '')
                ->pluck('mobile')
                ->merge(config('sms.ids', []))
                ->filter()
                ->unique()
                ->values();

            foreach ($phones as $phone) {
                SendSmsMessageJob::dispatch($this->message, (string) $phone);
            }
        }

        if (in_array('telegram', $alerts, true)) {
            $ids = config('telegram.ids', []);
            foreach ($ids as $id) {
                SendTelegramMessageJob::dispatch($rich, $id);
            }
        }

        if (in_array('bale', $alerts, true)) {
            $ids = User::query()
                ->where('notify_bale', true)
                ->whereNotNull('bale_id')
                ->where('bale_id', '!=', '')
                ->pluck('bale_id')
                ->merge(config('bale.ids', []))
                ->filter()
                ->unique()
                ->values();

            foreach ($ids as $id) {
                SendBaleMessageJob::dispatch($rich, (string) $id);
            }
        }
    }
}
