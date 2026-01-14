<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifique seu endereço de e-mail')
            ->line('Clique no botão abaixo para verificar seu endereço de e-mail.')
            ->action('Verificar E-mail', $verificationUrl)
            ->line('Se você não criou uma conta, nenhuma ação é necessária.');
    }

    protected function verificationUrl(object $notifiable): string
    {
        $frontendUrl = Config::get('app.frontend_url', 'http://localhost:3002');

        $temporarySignedUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        // Extract query params from signed URL
        $parsedUrl = parse_url($temporarySignedUrl);
        parse_str($parsedUrl['query'] ?? '', $queryParams);

        // Build frontend URL with verification params
        return sprintf(
            '%s/auth/verify/%s/%s?expires=%s&signature=%s',
            $frontendUrl,
            $notifiable->getKey(),
            sha1($notifiable->getEmailForVerification()),
            $queryParams['expires'] ?? '',
            $queryParams['signature'] ?? ''
        );
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}