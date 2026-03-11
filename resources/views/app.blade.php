<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'VercturaCore') }}</title>


        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
        <link rel="shortcut icon" sizes="192x192" href="/assets/img/android-chrome-192x192.png" type="image/png">
        <link rel="shortcut icon" sizes="512x512" href="/assets/img/android-chrome-512x512.png" type="image/png">
        <link rel="shortcut icon" sizes="16x16" href="/assets/img/favicon-16x16.png" type="image/png">
        <link rel="shortcut icon" sizes="32x32" href="/assets/img/favicon-32x32.png" type="image/png">
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
