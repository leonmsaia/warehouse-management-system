<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión · {{ config('app.name', 'WMS') }}</title>
    <link rel="stylesheet" href="{{ asset('css/wms-material.css') }}?v=2">
    <style>
        *{box-sizing:border-box}
        body.wms-login{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at top left,#e5eaff 0,transparent 46%),#f6f6fb}
        .login-shell{width:min(100%,440px)}
        .login-brand{display:flex;align-items:center;gap:12px;margin:0 0 24px 4px}
        .login-mark{width:48px;height:48px;display:grid;place-items:center;border-radius:15px;background:#e0e7ff;color:#4255a5}
        .login-mark svg{width:25px;height:25px}
        .login-brand strong{display:block;color:#252b54;font-size:19px;letter-spacing:-.02em}
        .login-brand span{display:block;color:#616574;font-size:13px;margin-top:2px}
        .login-card{background:#fff;border:1px solid #e0e1eb;border-radius:24px;box-shadow:0 12px 40px #252b4c10;padding:36px}
        .login-card h1{margin:0;color:#252b54;font-size:28px;line-height:1.2;letter-spacing:-.035em}
        .login-subtitle{margin:9px 0 28px;color:#616574;font-size:14px;line-height:1.5}
        .login-field{margin-bottom:20px}.login-field label{display:block;font-size:14px;font-weight:600;margin-bottom:8px}
        .wms-login .login-field input{display:block;width:100%;min-height:50px;padding:12px 14px;font:inherit}
        .wms-login .login-field input:focus{border-color:#4255a5;outline:2px solid #c6d1ff;outline-offset:0}
        .login-error{color:#a32929;font-size:13px;margin:7px 0 0}
        .login-alert{border-radius:12px;padding:14px 16px;margin-bottom:20px;font-size:14px;line-height:1.45}
        .login-alert--error{background:#fff0ef;color:#8f2924}.login-alert--success{background:#e8f5ed;color:#28613e}
        .login-alert ul{padding-left:20px;margin:6px 0 0}
        .login-options{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;margin:4px 0 24px;font-size:14px}
        .login-remember{display:inline-flex;align-items:center;gap:8px;color:#4e5365}.login-remember input{width:17px;height:17px}
        .login-link{color:#354996;text-decoration:none;font-weight:600}.login-link:hover{text-decoration:underline}
        .wms-login .login-submit{width:100%;min-height:50px;border:0;border-radius:999px;background:#4255a5;color:white;font:inherit;font-weight:650;cursor:pointer}
        .wms-login .login-submit:hover{background:#283d8b}
        @media(max-width:480px){body.wms-login{padding:20px}.login-card{padding:28px 24px}.login-card h1{font-size:25px}}
    </style>
</head>
<body class="wms-login">
    <main class="login-shell">
        <div class="login-brand">
            <div class="login-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-5 9 5v10H3V9z"/><path d="M7 19v-6h10v6M9 16h6M9 10h6"/></svg></div>
            <div><strong>WMS</strong><span>Gestión de depósitos</span></div>
        </div>
        <section class="login-card" aria-labelledby="login-title">
            <h1 id="login-title">Iniciar sesión</h1>
            <p class="login-subtitle">Ingresá a tu espacio de trabajo.</p>

            @if (session('status'))
                <div class="login-alert login-alert--success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="login-alert login-alert--error" role="alert">
                    <strong>Revisá los datos ingresados:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="login-field">
                    <label for="email">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
                </div>
                <div class="login-field">
                    <label for="password">Contraseña</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" @enderror>
                </div>
                <div class="login-options">
                    <label class="login-remember" for="remember_me"><input id="remember_me" type="checkbox" name="remember"> Recordarme</label>
                    @if (Route::has('password.request'))
                        <a class="login-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                    @endif
                </div>
                <button class="login-submit" type="submit">Ingresar</button>
            </form>
        </section>
    </main>
</body>
</html>
