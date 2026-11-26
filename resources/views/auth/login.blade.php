
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - ASK UBAYA</title>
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
            background: #f8f5f5;
            font-family: Arial, sans-serif;
        }

        .login-container {
            width: 90%;
            max-width: 400px;
            padding: 30px;
            background: white;
            border: 1px solid #e5dede;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        h2 {
            text-align: center;
            color: #781f2b;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .input-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            color: #333;
        }

        input {
            width: 100%;
            height: 45px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #781f2b;
        }

        .login-button {
            width: 100%;
            height: 45px;
            border: none;
            border-radius: 7px;
            background: #781f2b;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        .login-button:hover {
            background: #5f1721;
        }

        .force-login-box {
            margin-top: 16px;
            background: #fff8e1;
            border: 1px solid #ffe082;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 13px;
            color: #5d4037;
        }

        .force-login-box p {
            margin: 0 0 10px 0;
            line-height: 1.5;
        }

        .force-login-btn {
            display: block;
            width: 100%;
            height: 40px;
            border: none;
            border-radius: 7px;
            background: #e65100;
            color: white;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .force-login-btn:hover {
            background: #bf360c;
        }

        .cancel-link {
            display: block;
            text-align: center;
            margin-top: 8px;
            font-size: 12px;
            color: #999;
            text-decoration: underline;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div style="display: flex; justify-content: center; margin-bottom: 16px;">
            <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" style="width: 56px; height: 56px; border-radius: 16px; box-shadow: 0 4px 14px rgba(124, 18, 36, 0.25);">
        </div>
        <h2>ASK UBAYA</h2>
        <p class="subtitle">Login Portal Staf</p>

        <form action="/login" method="POST">
            @csrf

            <div class="input-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="{{ old('email', session('email_terkunci', '')) }}"
                    {{ session('show_paksa_login') ? 'readonly style=background:#f5f5f5' : '' }}
                    required
                >
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            @if(session('show_paksa_login'))
                <input type="hidden" name="email" value="{{ session('email_terkunci') }}">
                <input type="hidden" name="paksa_login" value="1">
            @endif

            <button type="submit" class="login-button" style="{{ session('show_paksa_login') ? 'background:#e65100;' : '' }}">
                {{ session('show_paksa_login') ? '🔓 Paksa Login & Keluarkan Sesi Lain' : 'Login' }}
            </button>
        </form>

        @if(session('show_paksa_login'))
            <a href="/login" class="cancel-link">← Batal, kembali ke login</a>
        @endif

        @if (session('sukses'))
            <div style="margin-top:15px; padding:12px 14px; border-radius:8px; background:#e8f5e9; border:1px solid #a5d6a7; color:#2e7d32; font-size:13px; text-align:center;">
                {{ session('sukses') }}
            </div>
        @endif

        @if (session('error'))
            <p class="error-message" style="margin-top:15px; color:#c62828; font-size:14px; text-align:center;">
                {{ session('error') }}
            </p>
        @endif

        @if ($errors->any())
            <p style="margin-top:10px; color:#c62828; font-size:13px; text-align:center;">
                {{ $errors->first() }}
            </p>
        @endif
    </div>
</body>
</html>
