<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' | ' : '' }}Blood Donor Finder (demo)</title>
    <meta name="description" content="A working demo: choose a blood group and see which donors nearby can give, ask them, and watch the answers come in. All donors are made up.">
    <meta name="theme-color" content="#8e1029">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='4' fill='%238e1029'/%3E%3Cpath d='M16 5c5 7 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7 8-14z' fill='%23fff'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Skip to content</a>
    <div class="bg-ink text-white">
        <p class="mx-auto max-w-6xl px-4 py-2.5 sm:px-6"><strong>This is a demo. Every donor here is made up.</strong> If you need blood now, ask the hospital’s blood bank or call the Pakistan Red Crescent on <a href="tel:1030" class="font-bold whitespace-nowrap underline underline-offset-3">1030</a>.</p>
    </div>
    <header class="border-b-2 border-ink">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-extrabold">
                <svg viewBox="0 0 24 24" class="h-7 w-7 text-vein" fill="currentColor" aria-hidden="true"><path d="M12 1c6 8 9 11.500 9 15a9 9 0 0 1-18 0C3 12.500 6 9 12 1z"/></svg>
                Blood Donor Finder
            </a>
            <nav class="flex flex-wrap items-center gap-x-5 gap-y-1 font-semibold">
                @if ($visitor->request)<a href="{{ route('ask.show', $visitor->request) }}" class="hover:text-vein">My request</a>@endif
                @unless ($chats->isEmpty())<a href="{{ route('messages') }}" class="hover:text-vein">Messages</a>@endunless
                <a href="{{ route('give') }}" class="hover:text-vein">{{ $visitor->donor ? 'My donor card' : 'Give blood' }}</a>
                <a href="{{ route('dashboard') }}" class="hover:text-vein">Dashboard</a>
            </nav>
        </div>
    </header>
    <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-7 sm:px-6 sm:py-10">
        @if (session('status'))<p role="status" class="mb-6 rounded-[3px] border-2 border-ink bg-group-a px-4 py-3 font-semibold">{{ session('status') }}</p>@endif
        @yield('content')
    </main>
    <footer class="mt-8 border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-x-8 gap-y-2 px-4 py-6 text-sm text-mute sm:px-6">
            <p>The blood bank always tests and cross-matches before a transfusion. Areas, hospital names and maps © <a href="https://www.openstreetmap.org/copyright" class="underline">OpenStreetMap contributors</a>.</p>
            <p><a href="{{ route('developers') }}" class="underline">API</a>. Built with Laravel by <a href="https://portfolio-lilac-ten-70.vercel.app" class="underline">Zohaib Mustafa</a>. <a href="https://github.com/zohaib298/blood-donor-finder" class="underline">Source code</a></p>
        </div>
    </footer>
</body>
</html>
