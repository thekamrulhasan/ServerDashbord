<?php

namespace App\Notifications;

use App\Models\Alert;
use App\Models\UserNotification;
use App\Events\NewNotificationEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $alert;

    /**
     * Create a new notification instance.
     */
    public function __construct(Alert $alert)
    {
        $this->alert = $alert;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // and 'mail' if configured
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->error()
                    ->subject('System Alert: ' . $this->alert->title)
                    ->line('A ' . $this->alert->severity . ' alert has been triggered.')
                    ->line($this->alert->message)
                    ->action('View Alert', route('alerts.index'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        // Inside the toDatabase, we also create the UserNotification model manually to trigger the event 
        // since we built a custom notification table, or we can just use the created UserNotification.
        // Actually, since we're using our own `user_notifications` table instead of Laravel's built in `notifications`, 
        // we'll insert it manually here. Laravel's toDatabase saves to `notifications` table by default.
        // To bypass Laravel's default table, we save to our model and broadcast manually, or just return data.
        
        $userNotif = UserNotification::create([
            'user_id' => $notifiable->id,
            'type' => $this->alert->severity === 'critical' || $this->alert->severity === 'error' ? 'alert' : 'warning',
            'title' => $this->alert->title,
            'body' => $this->alert->message,
            'icon' => 'fas fa-exclamation-triangle',
            'data' => [
                'alert_id' => $this->alert->id,
                'server_id' => $this->alert->server_id,
                'url' => route('alerts.index')
            ]
        ]);

        // Broadcast it
        broadcast(new NewNotificationEvent($userNotif));

        return [
            'id' => $userNotif->id,
            'title' => $this->alert->title,
            'body' => $this->alert->message
        ];
    }
}
