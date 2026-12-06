<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Finding;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class SlaFindingNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Finding $finding, private readonly bool $overdue) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->overdue ? 'Zaiflik muddati o‘tdi' : 'Zaiflik muddati yaqin',
            'body' => $this->finding->code.' · '.$this->finding->title,
            'finding_id' => $this->finding->id,
            'url' => '/findings/'.$this->finding->id,
        ];
    }
}
