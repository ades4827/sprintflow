<?php

namespace Ades4827\Sprintflow\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class AdminNotification extends Notification
{
    use Queueable;

    protected HtmlString $notification_body;

    protected string $type;

    protected array $ccUsers;

    /**
     * Create a new notification instance.
     *
     * A plain string body is escaped and its line breaks ("\n") are kept.
     * Pass an HtmlString to send trusted HTML as it is.
     */
    public function __construct(string|Htmlable $notification_body, string $type = 'error', array $ccUsers = [])
    {
        $this->notification_body = $notification_body instanceof Htmlable
            ? new HtmlString($notification_body->toHtml())
            : new HtmlString(nl2br(e($notification_body)));
        $this->type = $type;
        $this->ccUsers = $ccUsers;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        if ($this->type === 'error') {
            $mailMessage = (new MailMessage)
                ->subject(config('app.name').' - Notifica errore')
                ->greeting('Buongiorno')
                ->line('Si è verificato un errore su: '.config('app.name'))
                ->line(new HtmlString('Dettagli errore: '.$this->notification_body->toHtml()))
                ->salutation(config('app.name'));
        } else {
            $mailMessage = (new MailMessage)
                ->subject(config('app.name').' - Notifica')
                ->greeting('Buongiorno')
                ->line('Nuova notifica per: '.config('app.name'))
                ->line($this->notification_body)
                ->salutation(config('app.name'));
        }

        if (!empty($this->ccUsers)) {
            $mailMessage->cc($this->ccUsers);
        }

        return $mailMessage;
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
