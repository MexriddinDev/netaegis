<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Scan;
use App\Services\SettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ScanFinishedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Scan $scan) {}

    public function via(object $notifiable): array
    {
        return app(SettingService::class)->get('email_notifications', false) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Skanlash yakunlandi')->line($this->scan->name.' · '.$this->scan->done_targets.'/'.$this->scan->total_targets.' ta aktiv tekshirildi')->action('Skan natijalarini ko‘rish', url('/scans/'.$this->scan->id));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => 'Skanlash yakunlandi', 'body' => $this->scan->name.' · '.$this->scan->done_targets.'/'.$this->scan->total_targets.' ta aktiv tekshirildi', 'scan_id' => $this->scan->id, 'url' => '/scans/'.$this->scan->id];
    }
}
