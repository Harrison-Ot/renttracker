<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#0b5d1e" />
    <link rel="manifest" href="/manifest.webmanifest" />
    <link rel="icon" href="/rentwise-icon.svg" type="image/svg+xml" />
    <title inertia>{{ config('app.name', 'Rentwise') }}</title>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @inertiaHead
</head>
<body><div id="app" data-page="{{ json_encode($page) }}"></div></body>
</html>
