<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Finding;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class RiskAcceptanceExpiredNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Finding $finding) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => 'Xavfni qabul qilish muddati tugadi', 'body' => $this->finding->code.' · qayta tekshirish kerak', 'finding_id' => $this->finding->id, 'url' => '/findings/'.$this->finding->id];
    }
}
