<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jawaban Resmi Pertanyaan Anda - ASK UBAYA</title>
</head>
<body style="margin:0; padding:0; background-color:#f8f5f5; font-family: Arial, Helvetica, sans-serif; color:#1f2937;">
    @php
        $namaPenerima = $tiket->nama_mahasiswa ?: 'Mahasiswa UBAYA';
        $isPembaruan = $jenisTindakLanjut === 'perbarui_faq_asal';
        $searchParams = array_filter([
            'q' => $faq->judul_pertanyaan,
            'nrp' => $tiket->nrp,
        ]);
        $portalUrl = route('mahasiswa.index', $searchParams);
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px; background-color:#f8f5f5;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background:#ffffff; border-radius:16px; border:1px solid #e5dede; overflow:hidden;">
                    <tr>
                        <td style="background:#741228; padding:24px 28px; color:#ffffff;">
                            <h1 style="margin:0; font-size:20px; font-weight:bold;">ASK UBAYA</h1>
                            <p style="margin:4px 0 0; font-size:12px; color:#fbcfe8;">
                                {{ $isPembaruan ? 'Pembaruan Jawaban Resmi FAQ' : 'Jawaban Resmi Pertanyaan Mahasiswa' }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px; font-size:15px;">Halo, <strong>{{ $namaPenerima }}</strong>,</p>
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#4b5563;">
                                @if($isPembaruan)
                                    Terima kasih atas masukan Anda. Usulan pembaruan jawaban pada FAQ terkait telah disetujui oleh <strong>Validator</strong> dan kini telah tayang resmi di portal <strong>ASK UBAYA</strong>.
                                @else
                                    Terima kasih telah menghubungi <strong>ASK UBAYA</strong>. Pertanyaan Anda telah dijawab dan disetujui oleh <strong>Validator</strong> untuk tayang resmi sebagai FAQ di portal <strong>ASK UBAYA</strong>.
                                @endif
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf8f8; border:1px solid #f3e8ea; border-radius:10px; margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.7;">
                                        <div><strong>No. Tiket:</strong> #{{ $tiket->id }}</div>
                                        @if($tiket->nrp)
                                            <div><strong>NRP:</strong> {{ $tiket->nrp }}</div>
                                        @endif
                                        <div><strong>Unit Layanan:</strong> {{ $tiket->nama_fakultas }}</div>
                                        <div><strong>Kanal:</strong> {{ $tiket->kanal_label }}</div>
                                    </td>
                                </tr>
                            </table>

                            <div style="margin-bottom:16px;">
                                <div style="font-size:11px; font-weight:bold; letter-spacing:0.06em; text-transform:uppercase; color:#741228; margin-bottom:6px;">
                                    Pertanyaan Anda
                                </div>
                                <div style="background:#fff7f8; border:1px solid #f3e8ea; border-radius:10px; padding:12px 15px; font-size:13.5px; line-height:1.6; color:#1f2937;">
                                    {!! nl2br(e($tiket->isi_pertanyaan_bersih)) !!}
                                </div>
                            </div>

                            <div style="margin-bottom:22px;">
                                <div style="font-size:11px; font-weight:bold; letter-spacing:0.06em; text-transform:uppercase; color:#047857; margin-bottom:6px;">
                                    {{ $isPembaruan ? 'Jawaban Resmi Terbaru' : 'Jawaban Resmi' }}
                                </div>
                                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:14px 16px; font-size:13.5px; line-height:1.65; color:#1f2937;">
                                    <div style="font-weight:bold; color:#065f46; margin-bottom:8px;">
                                        {{ $faq->judul_pertanyaan }}
                                    </div>
                                    <div>
                                        {!! nl2br(e($faq->isi_jawaban)) !!}
                                    </div>
                                </div>
                            </div>

                            <p style="text-align:center; margin:0 0 22px;">
                                <a href="{{ $portalUrl }}"
                                   style="display:inline-block; background:#741228; color:#ffffff; text-decoration:none; font-weight:bold; font-size:14px; padding:12px 24px; border-radius:10px;">
                                    Lihat Jawaban di ASK UBAYA
                                </a>
                            </p>

                            <div style="border-top:1px solid #f3f4f6; padding-top:14px; font-size:12px; color:#6b7280; line-height:1.5;">
                                Email ini dikirim otomatis oleh sistem <strong>ASK UBAYA</strong> tepat setelah jawaban disetujui oleh Validator unit terkait. Status tiket Anda kini telah ditandai selesai (<strong>Sudah Dijawab</strong>).
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
