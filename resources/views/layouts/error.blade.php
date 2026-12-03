<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · Abdallah Elhasany</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="site-header"><div class="bar"><a class="brand" href="/"><span class="brand-mark">Abdallah Elhasany</span><span class="brand-product">AI Support Assistant</span></a></div></header>
<main class="page">
    <div class="card error-card">
        <p class="error-code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p class="muted">@yield('message')</p>
        <p><a class="btn" href="/">Back to the assistant</a></p>
    </div>
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
