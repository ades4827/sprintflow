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
     * Send one email to every user with the role: the first one as recipient, the others in cc.
     *
     * Example: AdminNotification::sendToAdmins(['Import fallito', 'File: clienti.csv']);
     *
     * @param  string|Htmlable|array<int, string>  $notification_body  An array is sent one row per line.
     * @param  string  $type  "error" for the error template, anything else for a generic notice.
     * @param  string  $role  Role whose users receive the email.
     * @param  string  $guard  Guard of the role.
     */
    public static function sendToAdmins(string|Htmlable|array $notification_body, string $type = 'error', string $role = 'admin', string $guard = 'admin'): void
    {
        if (is_array($notification_body)) {
            $notification_body = implode("\n", $notification_body);
        }

        $recipients = config('permission.models.role')::where('name', $role)
            ->where('guard_name', $guard)
            ->first()
            ?->users;

        if (! $recipients || $recipients->isEmpty()) {
            return;
        }

        $firstRecipient = $recipients->shift();
        $firstRecipient->notify(new static($notification_body, $type, $recipients->pluck('email')->all()));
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
