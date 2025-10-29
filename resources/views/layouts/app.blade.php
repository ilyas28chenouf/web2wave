<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web2Wave Quiz</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        /* Basic page-level tweaks */
        .container { max-width: 1100px; }
    </style>
    @yield('head')
    </head>
<body class="bg-gray-50 text-gray-900">
    <header class="bg-white shadow">
        <div class="container mx-auto px-4 py-4 flex items-center justify-between">
            <a href="/" class="font-semibold text-lg">Web2Wave</a>
            <nav class="flex items-center gap-4">
                <a href="/admin" class="text-sm text-gray-700 hover:text-gray-900">Admin</a>
                <a href="/admin/submissions" class="text-sm text-gray-700 hover:text-gray-900">Submissions</a>
                <a href="/run/onboarding" class="text-sm text-gray-700 hover:text-gray-900">Run demo</a>
            </nav>
        </div>
    </header>

    <main class="container mx-auto px-4 py-6">
        @yield('content')
    </main>

    @yield('scripts')
</body>
</html>



