<?php

use App\Livewire\Forms\UserSettingsForm;
use App\Support\BaleClient;
use Flux\Flux;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public UserSettingsForm $form;

    public string $baleStartUrl = '';

    public function mount(): void
    {
        $this->form->setUser(auth()->user());
        $this->refreshBaleStartUrl();
    }

    #[Computed]
    public function isBaleLinked(): bool
    {
        return auth()->user()->fresh()->isBaleLinked();
    }

    public function save(): void
    {
        $this->form->update(auth()->user());

        Flux::toast(__('bitmosis.user_settings_saved'));
    }

    public function refreshBaleStartUrl(): void
    {
        if (auth()->user()->fresh()->isBaleLinked()) {
            $this->baleStartUrl = '';

            return;
        }

        $token = Str::lower(Str::random(32));

        Cache::put('bale_link:'.$token, auth()->id(), now()->addMinutes(15));

        $bot = config('bale.name', 'BitMosisBot');

        $this->baleStartUrl = 'https://ble.ir/'.$bot.'?start='.$token;
    }

    public function disconnectBale(): void
    {
        auth()->user()->update(['bale_id' => null]);

        unset($this->isBaleLinked);

        $this->refreshBaleStartUrl();

        Flux::toast(__('bitmosis.bale_disconnected'));
    }

    public function sendBaleTestMessage(): void
    {
        App::setLocale('fa');

        $user = auth()->user()->fresh();

        if (! $user->isBaleLinked()) {
            Flux::toast(text: __('bitmosis.bale_test_not_linked'), variant: 'danger');

            return;
        }

        $message = __('bitmosis.bale_test_message', [
            'time' => now()->format('Y/m/d H:i'),
        ]);

        $response = BaleClient::sendMessage($user->bale_id, $message);

        if (! $response || ! ($response->json('ok') ?? false)) {
            Flux::toast(text: __('bitmosis.bale_test_failed'), variant: 'danger');

            return;
        }

        Flux::toast(__('bitmosis.bale_test_sent'));
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.user_settings') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.user_settings') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex items-center justify-between">
            <flux:heading size="xl">{{ __('bitmosis.user_settings') }}</flux:heading>
        </div>

        <flux:card>
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.contact_info') }}</flux:heading>

                <flux:input
                    wire:model="form.mobile"
                    :label="__('bitmosis.mobile')"
                    type="tel"
                    autocomplete="tel"
                />

                <flux:input
                    wire:model="form.email"
                    :label="__('bitmosis.email')"
                    type="email"
                    autocomplete="email"
                />

                <flux:button variant="primary" color="orange" type="submit" class="w-full" icon="save">
                    {{ __('bitmosis.save') }}
                </flux:button>
            </form>
        </flux:card>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.bale_connection') }}</flux:heading>

                @if ($this->isBaleLinked)
                    <flux:callout icon="circle-check" variant="success" inline>
                        <flux:callout.heading>{{ __('bitmosis.bale_linked') }}</flux:callout.heading>
                        <flux:callout.text>{{ __('bitmosis.bale_linked_description') }}</flux:callout.text>
                    </flux:callout>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <flux:tooltip content="{{ __('bitmosis.bale_test') }}">
                            <flux:button
                                variant="primary"
                                color="teal"
                                icon="send"
                                wire:click="sendBaleTestMessage"
                                class="w-full"
                            >
                                {{ __('bitmosis.bale_test') }}
                            </flux:button>
                        </flux:tooltip>

                        <flux:tooltip content="{{ __('bitmosis.bale_disconnect') }}">
                            <flux:button
                                variant="primary"
                                color="red"
                                icon="unplug"
                                wire:click="disconnectBale"
                                wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                                class="w-full"
                            >
                                {{ __('bitmosis.bale_disconnect') }}
                            </flux:button>
                        </flux:tooltip>
                    </div>
                @else
                    <flux:callout icon="info" variant="secondary" inline>
                        <flux:callout.heading>{{ __('bitmosis.bale_connect_help') }}</flux:callout.heading>
                    </flux:callout>

                    <flux:button
                        variant="primary"
                        color="teal"
                        icon="bot"
                        href="{{ $baleStartUrl }}"
                        target="_blank"
                        class="w-full"
                    >
                        {{ __('bitmosis.bale_start') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>

        <flux:card>
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.alert_channels') }}</flux:heading>

                <flux:text>{{ __('bitmosis.alert_channels_help') }}</flux:text>

                <flux:switch wire:model.live="form.notify_sms" :label="__('bitmosis.channel_sms')" />

                <div class="space-y-2">
                    <flux:switch wire:model.live="form.notify_bale" :label="__('bitmosis.channel_bale')" />

                    @if ($form->notify_bale && ! $this->isBaleLinked)
                        <flux:text class="text-amber-600 dark:text-amber-400">
                            {{ __('bitmosis.bale_enable_requires_link') }}
                        </flux:text>
                    @endif
                </div>

                <flux:button variant="primary" color="orange" type="submit" class="w-full" icon="save">
                    {{ __('bitmosis.save') }}
                </flux:button>
            </form>
        </flux:card>
    </div>
</div>
