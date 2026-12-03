<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Support assistant') · Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="bar">
        <a class="brand" href="{{ route('assistant') }}">
            <span class="brand-mark">Abdallah Elhasany</span>
            <span class="brand-product">AI Support Assistant</span>
        </a>
        <nav class="nav">
            <a href="{{ route('assistant') }}" @class(['active' => request()->routeIs('assistant')])>Ask</a>
            <a href="{{ route('kb.index') }}" @class(['active' => request()->routeIs('kb.*')])>Knowledge base</a>
            @auth
                <span class="nav-sep"></span>
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
                <a href="{{ route('admin.articles.index') }}" @class(['active' => request()->routeIs('admin.articles.*')])>Articles</a>
                <a href="{{ route('admin.tickets.index') }}" @class(['active' => request()->routeIs('admin.tickets.*')])>Tickets</a>
                <a href="{{ route('admin.unanswered') }}" @class(['active' => request()->routeIs('admin.unanswered')])>Gaps</a>
                <a href="{{ route('admin.conversations.index') }}" @class(['active' => request()->routeIs('admin.conversations.*')])>Conversations</a>
                <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="link-button" type="submit">Sign out</button></form>
            @else
                <a href="{{ route('login') }}">Staff sign in</a>
            @endauth
        </nav>
    </div>
</header>
<main class="page">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
<script>
document.querySelectorAll('table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
            if (td.tagName === 'TD' && heads[i] && td.colSpan < 2) { td.setAttribute('data-label', heads[i]); }
        });
    });
});
</script>
</body>
</html>
