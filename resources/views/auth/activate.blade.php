<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun Staf - ASK UBAYA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: #f8f5f5;
            font-family: Arial, sans-serif;
            color: #1f2937;
        }

        .card-container {
            width: 100%;
            max-width: 440px;
            padding: 30px;
            background: #ffffff;
            border: 1px solid #e5dede;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        h2 {
            text-align: center;
            color: #781f2b;
            margin: 0 0 6px;
        }

        .subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            margin: 0 0 22px;
        }

        .user-summary {
            background: #faf8f8;
            border: 1px solid #efe4e6;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .user-summary strong {
            color: #781f2b;
        }

        .input-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: bold;
            color: #374151;
        }

        input {
            width: 100%;
            height: 44px;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #781f2b;
        }

        .hint {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
        }

        .field-error {
            font-size: 12px;
            color: #c62828;
            margin-top: 5px;
        }

        .submit-button {
            width: 100%;
            height: 45px;
            border: none;
            border-radius: 8px;
            background: #781f2b;
            color: #ffffff;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 6px;
        }

        .submit-button:hover {
            background: #5f1721;
        }

        .status-box {
            padding: 16px;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.6;
            text-align: center;
            margin-bottom: 18px;
        }

        .status-expired {
            background: #fff8e1;
            border: 1px solid #ffe082;
            color: #6d4c41;
        }

        .status-invalid {
            background: #ffebee;
            border: 1px solid #ffcdd2;
            color: #b71c1c;
        }

        .back-link {
            display: block;
            width: 100%;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            background: #781f2b;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            background: #5f1721;
        }
    </style>
</head>
<body>
    <div class="card-container">
        <div style="display: flex; justify-content: center; margin-bottom: 14px;">
            <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" style="width: 56px; height: 56px; border-radius: 16px; box-shadow: 0 4px 14px rgba(124, 18, 36, 0.25);">
        </div>

        <h2>ASK UBAYA</h2>
        <p class="subtitle">Aktivasi Akun &amp; Atur Password</p>

        @if($state === 'valid' && $user)
            <div class="user-summary">
                <div><strong>Nama:</strong> {{ $user->name }}</div>
                <div><strong>Email:</strong> {{ $user->email }}</div>
                <div><strong>Role:</strong> {{ ucwords(str_replace('_', ' ', $user->role)) }} &bull; {{ $user->nama_unit }}</div>
            </div>

            <form action="{{ route('activation.activate', ['token' => $token]) }}" method="POST">
                @csrf

                <div class="input-group">
                    <label for="password">Password Baru</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        required
                        autofocus
                    >
                    <div class="hint">Gunakan minimal 8 karakter yang mudah diingat dan aman.</div>
                    @error('password')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="input-group">
                    <label for="password_confirmation">Konfirmasi Password Baru</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Ulangi password baru"
                        required
                    >
                </div>

                <button type="submit" class="submit-button">
                    Aktifkan Akun &amp; Simpan Password
                </button>
            </form>
        @elseif($state === 'expired')
            <div class="status-box status-expired">
                <strong>Link Aktivasi Kedaluwarsa</strong><br>
                Tautan aktivasi ini telah melewati batas waktu berlaku 24 jam. Silakan hubungi Super Admin untuk membuat link aktivasi baru.
            </div>
            <a href="/login" class="back-link">Kembali ke Halaman Login</a>
        @else
            <div class="status-box status-invalid">
                <strong>Link Aktivasi Tidak Valid</strong><br>
                Tautan aktivasi tidak ditemukan atau sudah pernah digunakan. Jika akun Anda sudah aktif, silakan langsung login.
            </div>
            <a href="/login" class="back-link">Ke Halaman Login</a>
        @endif
    </div>
</body>
</html>
