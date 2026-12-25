<?php

namespace App\Mail;

use App\Models\Company;
use App\Support\AppInfo;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerificationCodeMail extends Mailable
{
    public function __construct(public string $code, public string $purpose, public ?Company $company = null, public ?string $link = null) {}

    public function envelope(): Envelope
    {
        $what = match ($this->purpose) { 'reset' => 'Reset Password', 'activate' => 'Aktivasi Akun', default => 'Verifikasi Pendaftaran' };

        return new Envelope(subject: "[{$this->code}] Kode {$what} ".AppInfo::NAME);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.code');
    }
}
