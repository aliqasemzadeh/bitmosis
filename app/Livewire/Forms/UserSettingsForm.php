<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Form;

class UserSettingsForm extends Form
{
    public string $mobile = '';

    public string $email = '';

    public bool $notify_sms = true;

    public bool $notify_bale = true;

    public function setUser(User $user): void
    {
        $this->mobile = (string) ($user->mobile ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->notify_sms = (bool) $user->notify_sms;
        $this->notify_bale = (bool) $user->notify_bale;
    }

    public function rules(): array
    {
        $userId = auth()->id();

        return [
            'mobile' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'mobile')->ignore($userId),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'notify_sms' => ['boolean'],
            'notify_bale' => ['boolean'],
        ];
    }

    public function update(User $user): void
    {
        $this->validate();

        $user->update([
            'mobile' => $this->mobile,
            'email' => $this->email,
            'notify_sms' => $this->notify_sms,
            'notify_bale' => $this->notify_bale,
        ]);
    }
}
