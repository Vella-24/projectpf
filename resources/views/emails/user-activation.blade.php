<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun ASK UBAYA</title>
</head>
<body style="margin:0; padding:0; background-color:#f8f5f5; font-family: Arial, Helvetica, sans-serif; color:#1f2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px; background-color:#f8f5f5;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:16px; border:1px solid #e5dede; overflow:hidden;">
                    <tr>
                        <td style="background:#741228; padding:24px 28px; color:#ffffff;">
                            <h1 style="margin:0; font-size:20px; font-weight:bold;">ASK UBAYA</h1>
                            <p style="margin:4px 0 0; font-size:12px; color:#fbcfe8;">Aktivasi Akun Portal Staf</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px; font-size:15px;">Halo, <strong>{{ $user->name }}</strong>,</p>
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#4b5563;">
                                Akun Anda telah didaftarkan oleh Super Admin pada sistem <strong>ASK UBAYA</strong> dengan detail berikut:
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf8f8; border:1px solid #f3e8ea; border-radius:10px; margin-bottom:20px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.7;">
                                        <div><strong>Email:</strong> {{ $user->email }}</div>
                                        <div><strong>Role:</strong> {{ ucwords(str_replace('_', ' ', $user->role)) }}</div>
                                        <div><strong>Unit:</strong> {{ $user->nama_unit }}</div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#4b5563;">
                                Untuk mengaktifkan akun dan mengatur password Anda sendiri, silakan klik tombol di bawah ini:
                            </p>

                            <p style="text-align:center; margin:0 0 24px;">
                                <a href="{{ $activationUrl }}"
                                   style="display:inline-block; background:#741228; color:#ffffff; text-decoration:none; font-weight:bold; font-size:14px; padding:12px 24px; border-radius:10px;">
                                    Aktivasi Akun &amp; Atur Password
                                </a>
                            </p>

                            <p style="margin:0 0 8px; font-size:12px; color:#6b7280; line-height:1.5;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0 0 20px; font-size:12px; word-break:break-all; color:#741228;">
                                {{ $activationUrl }}
                            </p>

                            <div style="border-top:1px solid #f3f4f6; padding-top:14px; font-size:12px; color:#6b7280; line-height:1.5;">
                                <strong>Penting:</strong> Tautan ini hanya dapat digunakan <strong>satu kali</strong> dan berlaku hingga
                                <strong>{{ $expiresAt->copy()->locale('id')->isoFormat('D MMMM Y, HH:mm') }}</strong> (24 jam).
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
