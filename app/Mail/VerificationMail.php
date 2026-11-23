<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class VerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $code;
    public $studentName;

    /**
     * Create a new message instance.
     */
    public function __construct($code, $studentName = null)
    {
        $this->code = $code;
        $this->studentName = $studentName;
    }

    /**
     * Get the message envelope with matching SPF/DKIM authenticated domain.
     */
    public function envelope(): Envelope
    {
        $fromAddress = config('mail.from.address') ?: 'kiprotichmeshack935@gmail.com';
        $fromName = config('mail.from.name') ?: 'DeKUT Attendee System';

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: [new Address($fromAddress, $fromName)],
            subject: 'DeKUT Attendee: Your Account Verification Code (' . $this->code . ')'
        );
    }

    /**
     * Get the message content definition (both HTML and Plain Text).
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.verification_code',
            text: 'emails.verification_code_plain',
            with: [
                'code' => $this->code,
                'name' => $this->studentName,
            ]
        );
    }

    /**
     * Priority and anti-spam transactional headers.
     */
    public function headers(): Headers
    {
        return new Headers(
            text: [
                'X-Priority' => '1 (Highest)',
                'Importance' => 'High',
                'X-Auto-Response-Suppress' => 'All',
                'Auto-Submitted' => 'auto-generated',
                'X-Mailer' => 'DeKUT Attendee Academic System',
            ]
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
