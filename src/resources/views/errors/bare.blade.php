<!DOCTYPE html>
{{-- Standalone on purpose: no @vite, route() or config(), so it still renders when those are what broke. --}}
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('heading') · Crawlers in Waiting</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; text-align: center;
               background: #0c0a09; color: #a8a29e; font-family: ui-monospace, 'JetBrains Mono', monospace; padding: 1rem; }
        .icon { font-size: 3rem; color: #f59e0b; }
        .code { font-size: .75rem; letter-spacing: .1em; color: #57534e; font-weight: bold; margin: 1rem 0 .5rem; }
        h1 { color: #fbbf24; font-size: 1.5rem; margin: 0 0 .75rem; }
        p { max-width: 28rem; margin: 0 auto; font-size: .875rem; line-height: 1.6; }
        a { display: inline-block; margin-top: 2rem; color: #fcd34d; border: 1px solid #92400e; padding: .5rem 1rem; border-radius: .25rem; text-decoration: none; font-weight: bold; font-size: .875rem; }
    </style>
</head>
<body>
    <div>
        <div class="icon">⚔</div>
        <div class="code">ERROR @yield('code')</div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <a href="/">Back to the episodes</a>
    </div>
</body>
</html>
