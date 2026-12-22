<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Portal</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 32px auto; max-width: 760px; padding: 0 20px; color: #202938; }
        dl { display: grid; grid-template-columns: 160px 1fr; gap: 10px; }
        dt { font-weight: 700; }
        .alert { padding: 11px 13px; border-radius: 6px; margin: 12px 0; }
        .success { background: #e9f7ef; color: #17633a; }
        button { padding: 8px 14px; border: 0; border-radius: 5px; background: #1f4f82; color: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Employee Portal</h1>

    @if (session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif

    <h2>{{ $employee->first_name }} {{ $employee->last_name }}</h2>
    <dl>
        <dt>Employee code</dt>
        <dd>{{ $employee->employee_code }}</dd>
        <dt>Email</dt>
        <dd>{{ $employee->email }}</dd>
        <dt>Department</dt>
        <dd>{{ $employee->department?->name ?? '—' }}</dd>
        <dt>Designation</dt>
        <dd>{{ $employee->designation?->name ?? '—' }}</dd>
        <dt>Account status</dt>
        <dd>{{ ucfirst($employee->status) }}</dd>
        <dt>Last portal access</dt>
        <dd>{{ $lastAccessedAt }}</dd>
    </dl>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</body>
</html>
