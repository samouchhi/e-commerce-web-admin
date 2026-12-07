<?php

namespace App\Notifications;

use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class TelegramNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [5, 15, 30];

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    /**
     * Get the mail representation of the notification.
     */
    // public function toMail(object $notifiable): MailMessage
    // {
    //     return (new MailMessage)
    //         ->line('The introduction to the notification.')
    //         ->action('Notification Action', url('/'))
    //         ->line('Thank you for using our application!');
    // }

    public function toTelegram($notifiable): ?TelegramMessage
    {
        $telegram = app(TelegramService::class);
        $token = $telegram->token();
        $chatId = $telegram->chatId();

        if (empty($token) || empty($chatId)) {
            return null;
        }

        $notifiable->loadMissing([
            'items.productVariant.product:id,name',
            'payment:id,order_id,aba_last_action',
            'address:id,order_id,phone',
            'customer:id,phone',
        ]);

        $url = url("dashboard/orders/{$notifiable->id}");

        $items = $notifiable->items
            ->map(function ($item) {
                $product = $item->productVariant->product->name;
                $variant = $item->productVariant->name;

                return "• {$product}\n".
                    "   ប្រភេទ: {$variant}\n".
                    "   ចំនួន: {$item->quantity} × {$item->unit_price}$ = {$item->subtotal_price}$";
            })
            ->implode("\n");

        $manual_approve = $notifiable->payment->aba_last_action != 'approved'
            ? '⚠️ *ការទូទាត់ត្រូវបានអនុម័តដោយដៃ!*'
            : '✅ *ការទូទាត់ត្រូវបានអនុម័តដោយស្វ័យប្រវត្តិ!*';

        $customerPhone = $notifiable->address?->phone ?? $notifiable->customer?->phone ?? '-';

        return TelegramMessage::create()
            ->token($token)
            ->to($chatId)

            ->content(
                $manual_approve.
                    "\n🛒 *ទទួលបានការបញ្ជាទិញថ្មី!*\n\n".
                    "📦 *លេខបញ្ជាទិញ:* `{$notifiable->order_number}`\n".
                    "📞 *ទូរស័ព្ទ:* {$customerPhone}\n".
                    "💰 *ប្រាក់សរុប:* {$notifiable->total_amount}$\n\n".
                    "━━━━━━━━━━━━━━\n\n".
                    "🛍️ *ទំនិញដែលបានបញ្ជាទិញ:*\n\n".
                    $items.
                    "\n\n━━━━━━━━━━━━━━"
            )
            ->button('📄 វិក័យប័ត្រ', $url);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
