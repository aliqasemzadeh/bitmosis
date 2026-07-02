<?php

namespace App\Jobs;

use App\Jobs\Notification\SendBaleMessageJob;
use App\Jobs\Notification\SendSmsMessageJob;
use App\Jobs\Notification\SendTelegramMessageJob;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $message)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->setFaLocale();

        $alerts = config('bitmosis.alerts', []);

        if (in_array('sms', $alerts)) {
            $phones = config('sms.ids', []);
            foreach ($phones as $phone) {
                SendSmsMessageJob::dispatch($this->message, $phone);
            }
        }

        if (in_array('telegram', $alerts)) {
            $ids = config('telegram.ids', []);
            foreach ($ids as $id) {
                SendTelegramMessageJob::dispatch($this->message, $id);
            }
        }

        if (in_array('bale', $alerts)) {
            $ids = config('bale.ids', []);
            foreach ($ids as $id) {
                SendBaleMessageJob::dispatch($this->message, $id);
            }
        }
    }
}
