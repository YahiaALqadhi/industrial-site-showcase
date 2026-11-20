<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InquiryReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        $subject = $this->inquiry->reply_subject ?: 'Re: '.($this->inquiry->subject ?: 'Your inquiry #'.$this->inquiry->id);
        $subject = preg_replace('/[\r\n]+/', ' ', $subject);

        return new Envelope(
            subject: $subject,
            from: config('mail.from.address'),
            replyTo: config('mail.from.address'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inquiry_reply',
            with: [
                'inquiry' => $this->inquiry,
            ]
        );
    }
}
