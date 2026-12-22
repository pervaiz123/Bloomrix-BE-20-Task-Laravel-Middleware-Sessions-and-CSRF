<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Management — Sign in</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; color: #202938; margin: 0; }
        main { max-width: 420px; margin: 8vh auto; padding: 30px; background: #fff; border: 1px solid #e2e6ec; border-radius: 10px; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        input[type=email], input[type=password] { width: 100%; box-sizing: border-box; padding: 11px; border: 1px solid #cbd2dc; border-radius: 6px; }
        button { margin-top: 20px; width: 100%; padding: 12px; border: 0; border-radius: 6px; background: #1f4f82; color: #fff; font-weight: 700; cursor: pointer; }
        .alert { padding: 11px 13px; border-radius: 6px; margin: 12px 0; }
        .success { background: #e9f7ef; color: #17633a; }
        .error { background: #fff0f0; color: #9b2525; }
        .remember { display: flex; align-items: center; gap: 8px; margin-top: 14px; }
        .remember label { margin: 0; font-weight: 400; }
    </style>
</head>
<body>
<main>
    <h1>Employee Management</h1>
    <p>Sign in with your employee or administrator account.</p>

    @if (session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label for="email">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">

        <div class="remember">
            <input id="remember" type="checkbox" name="remember" value="1">
            <label for="remember">Remember me</label>
        </div>

        <button type="submit">Sign in</button>
    </form>
</main>
</body>
</html>
