<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    {{-- Before the first paint, so a dark screen never flashes white. The key is the one of theme-provider.tsx. --}}
    <script>
        try {
            const theme = localStorage.getItem('vevey.theme') ?? 'system';
            const isDark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);

            document.documentElement.classList.toggle('dark', isDark);
        } catch {}
    </script>
    {{ \Illuminate\Support\Facades\Vite::fonts(['instrument-sans']) }}
    @viteReactRefresh
    @vite('app-modules/panel-admin/resources/js/' . (str_starts_with($page['component'], 'auth/') ? 'auth' : 'app') . '.tsx')
    <x-inertia::head>
        <title>Vevey</title>
    </x-inertia::head>
</head>
<body>
    <x-inertia::app />
</body>
</html>
