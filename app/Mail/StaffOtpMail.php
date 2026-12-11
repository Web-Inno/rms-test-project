<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $code,
        public readonly int $expiresInMinutes = 5,
    ) {
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::siteName();

        return new Envelope(
            subject: "{$siteName} - Your Login Verification Code ({$this->code})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-otp',
            with: [
                'siteName' => Setting::siteName(),
                'userName' => $this->user->name,
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ],
        );
    }
}
