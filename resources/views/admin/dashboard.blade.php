<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrator Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 32px auto; max-width: 900px; padding: 0 20px; color: #202938; }
        nav { display: flex; flex-wrap: wrap; gap: 12px; margin: 22px 0; }
        a { color: #1f4f82; }
        .alert { padding: 11px 13px; border-radius: 6px; margin: 12px 0; }
        .success { background: #e9f7ef; color: #17633a; }
        .error { background: #fff0f0; color: #9b2525; }
        button { padding: 8px 14px; border: 0; border-radius: 5px; background: #1f4f82; color: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Administrator Dashboard</h1>
    <p>Signed in as {{ auth()->user()->name }}.</p>

    @if (session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error" role="alert">{{ session('error') }}</div>
    @endif

    <nav aria-label="Administration">
        <a href="{{ route('employees.index') }}">Employees</a>
        <a href="{{ route('departments.index') }}">Departments</a>
        <a href="{{ route('designations.index') }}">Designations</a>
        <a href="{{ route('projects.index') }}">Projects</a>
    </nav>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</body>
</html>
