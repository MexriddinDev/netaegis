<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Finding;
use App\Services\SettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FindingAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Finding $finding) {}

    public function via(object $notifiable): array
    {
        return app(SettingService::class)->get('email_notifications', false) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Sizga zaiflik biriktirildi')->line($this->finding->code.' · '.$this->finding->title)->action('Zaiflikni ko‘rish', url('/findings/'.$this->finding->id));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => 'Sizga zaiflik biriktirildi', 'body' => $this->finding->code.' · '.$this->finding->title, 'finding_id' => $this->finding->id, 'url' => '/findings/'.$this->finding->id];
    }
}
