<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('layouts.partials.head', [
    'title' => $title ?? config('app.name', 'Shadowfall'),
    'metaDescription' => $metaDescription ?? null,
])

<body class="min-h-screen bg-shadow-950 font-sans text-stone-200 antialiased">
    @include('layouts.partials.header')

    <main>
        @yield('content')
    </main>

    @include('layouts.partials.footer')

    @livewireScripts
</body>

</html>
