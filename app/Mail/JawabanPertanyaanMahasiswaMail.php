<?php

namespace App\Mail;

use App\Models\Pertanyaan;
use App\Models\PertanyaanLanjutan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JawabanPertanyaanMahasiswaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PertanyaanLanjutan $tiket,
        public Pertanyaan $faq,
        public string $jenisTindakLanjut = 'faq_baru'
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->jenisTindakLanjut === 'perbarui_faq_asal'
            ? 'Pembaruan Jawaban Resmi Pertanyaan Anda - ASK UBAYA'
            : 'Jawaban Resmi Pertanyaan Anda - ASK UBAYA';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.jawaban-pertanyaan-mahasiswa',
        );
    }
}
