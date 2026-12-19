<?php

namespace App\Mail;

use App\Models\KursusKegiatan;
use App\Models\KursusPeserta;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KursusActivationMail extends Mailable
{
    use Queueable, SerializesModels;

    public KursusKegiatan $kegiatan;
    public KursusPeserta $peserta;
    public string $activationUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(KursusKegiatan $kegiatan, KursusPeserta $peserta, string $activationUrl)
    {
        $this->kegiatan = $kegiatan;
        $this->peserta = $peserta;
        $this->activationUrl = $activationUrl;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Aktivasi Akun & Sertifikat - ' . $this->kegiatan->nama_kegiatan,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.kursus_aktivasi',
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
