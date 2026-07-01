<?php

namespace App\Modules\Financial\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FinancialStrategicAlertNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $title, public readonly string $message, public readonly string $severity = 'attention', public readonly array $metadata = []) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'severity' => $this->severity, 'metadata' => $this->metadata, 'module' => 'financial'];
    }
}
