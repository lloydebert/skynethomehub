<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'SkyNet' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-gray-50 text-gray-900 antialiased">
    <x-skynet-nav />
    <main>{{ $slot }}</main>
    <livewire:kiosk.pin-gate-modal />
    <livewire:toasts />
    @livewireScripts
</body>
</html>
