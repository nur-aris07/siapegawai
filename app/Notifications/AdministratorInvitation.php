<?php
namespace App\Notifications;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
final class AdministratorInvitation extends Notification
{
    public function __construct(public readonly string $token) {}
    public function via(object $notifiable): array { return ['mail']; }
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Undangan administrator SIAPEGAWAI')
            ->line('Tetapkan kata sandi Anda sendiri. Tautan berlaku 60 menit dan hanya dapat digunakan sekali.')
            ->action('Aktifkan akun',route('staff.activation.form',['token'=>$this->token,'email'=>$notifiable->email]));
    }
}
