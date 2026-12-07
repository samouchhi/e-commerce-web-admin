<?php

namespace App\Services;

use App\Models\PaymentMethod;

class TelegramService
{
    /**
     * Create a new class instance.
     */
    public function settings(): ?PaymentMethod
    {
        return once(fn (): ?PaymentMethod => PaymentMethod::query()->select(['id', 'bot_token', 'bot_chat_id'])->first());
    }

    public function token(): ?string
    {
        return $this->settings()?->bot_token;
    }

    public function chatId(): ?string
    {
        return $this->settings()?->bot_chat_id;
    }
}
