<?php

namespace App\Notifications;

use App\Models\Deployment;
use App\Models\UserNotification;
use App\Events\NewNotificationEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DeploymentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $deployment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Deployment $deployment)
    {
        $this->deployment = $deployment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $type = $this->deployment->status === 'success' ? 'success' : 
                ($this->deployment->status === 'failed' ? 'alert' : 'info');
                
        $icon = $this->deployment->status === 'success' ? 'fas fa-check-circle' : 
                ($this->deployment->status === 'failed' ? 'fas fa-times-circle' : 'fas fa-rocket');

        $userNotif = UserNotification::create([
            'user_id' => $notifiable->id,
            'type' => $type,
            'title' => 'Deployment ' . ucfirst($this->deployment->status),
            'body' => 'Deployment of ' . $this->deployment->project_name . ' (' . $this->deployment->branch . ') finished with status ' . $this->deployment->status . '.',
            'icon' => $icon,
            'data' => [
                'deployment_id' => $this->deployment->id,
                'url' => route('deployments.show', $this->deployment->id)
            ]
        ]);

        // Broadcast it
        broadcast(new NewNotificationEvent($userNotif));

        return [
            'id' => $userNotif->id,
            'title' => 'Deployment ' . ucfirst($this->deployment->status),
        ];
    }
}
