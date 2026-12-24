<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') · NEXUS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Main Navigation --}}
    <header>
        <nav class="shell flex items-center" aria-label="Main">
            <a class="brand" href="{{ route('orders.create') }}">
                <span aria-hidden="true">◈</span> NEXUS
            </a>

            <div class="links flex">
                @foreach ([
                    'orders.create' => 'New order',
                    'orders.history' => 'Order history',
                    'inventory.index' => 'Inventory',
                ] as $name => $text)
                    <a
                        href="{{ route($name) }}"
                        @if (request()->routeIs($name)) aria-current="page" @endif
                    >
                        {{ $text }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <main class="shell">
        @yield('content')
    </main>

    <noscript>Please enable JavaScript to use NEXUS.</noscript>
</body>
</html>