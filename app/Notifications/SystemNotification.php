<?php

namespace App\Notifications;

use App\Modules\Core\Enums\NotificationCategory;
use App\Modules\Core\Enums\NotificationSeverity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly array $payload, private readonly array $channels = ['database']) {}

    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toArray(object $notifiable): array
    {
        return $this->normalizedPayload();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payload = $this->normalizedPayload();

        $message = (new MailMessage)
            ->subject($payload['title'])
            ->markdown('notifications.email.enterprise', ['payload' => $payload]);

        if ($payload['action_url']) {
            $message->action($payload['action_label'] ?: 'Abrir no NephroCore', $payload['action_url']);
        }

        return $message;
    }

    protected function normalizedPayload(): array
    {
        $category = $this->payload['category'] ?? NotificationCategory::System->value;
        $severity = $this->payload['severity'] ?? NotificationSeverity::Info->value;

        return [
            'title' => (string) ($this->payload['title'] ?? 'Notificação do sistema'),
            'message' => (string) ($this->payload['message'] ?? ''),
            'category' => $category instanceof \BackedEnum ? $category->value : (string) $category,
            'severity' => $severity instanceof \BackedEnum ? $severity->value : (string) $severity,
            'action_url' => $this->payload['action_url'] ?? null,
            'action_label' => $this->payload['action_label'] ?? null,
            'metadata' => $this->payload['metadata'] ?? [],
            'unit_id' => $this->payload['unit_id'] ?? null,
            'created_context' => $this->payload['created_context'] ?? [
                'source' => app()->runningInConsole() ? 'cli' : 'web',
                'environment' => app()->environment(),
            ],
            'status' => 'unread',
        ];
    }
}
