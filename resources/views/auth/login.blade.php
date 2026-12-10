<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Bels Fashion Distro Kids</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login">
    <div class="card login-card">
        <div class="brand">
            <span class="brand-mark">B</span>
            <span><span class="brand-name" style="display:block">Bels Fashion</span><span class="brand-sub" style="display:block">Distro Kids</span></span>
        </div>
        <h1>Masuk ke sistem</h1>
        <p class="lead">Kelola stok, penjualan, dan laporan semua cabang dalam satu tempat.</p>

        <form method="POST" action="{{ route('login.proses') }}">
            @csrf
            <div class="f @error('username') invalid @enderror">
                <label for="username">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" autofocus required>
                @error('username')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="f @error('password') invalid @enderror">
                <label for="password">Kata sandi</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                @error('password')<div class="err">{{ $message }}</div>@enderror
            </div>
            <button class="btn-primary" style="width:100%;justify-content:center;height:42px;margin-top:6px" type="submit">Masuk</button>
        </form>

        <div class="demo">
            <strong>Akun demo prototype</strong><br>
            Owner: <code>owner</code> / <code>password</code><br>
            Kasir cabang: <code>kasir.medankota</code>, <code>kasir.setiabudi</code>, <code>kasir.marelan</code> / <code>password</code>
        </div>
    </div>
</div>
</body>
</html>
