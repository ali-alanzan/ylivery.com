<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DeliveryPasswordUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;

    public string $plainPassword;

    public function __construct(User $user, string $plainPassword)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
    }

    public function build(): self
    {
        return $this
            ->subject(__('Your delivery account password has been updated'))
            ->view('emails.delivery.password-updated');
    }
}
