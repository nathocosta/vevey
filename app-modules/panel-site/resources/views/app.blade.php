<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    {{ \Illuminate\Support\Facades\Vite::fonts(['inter', 'plus-jakarta-sans']) }}
    @viteReactRefresh
    @vite('app-modules/panel-site/resources/js/app.tsx')
    <x-inertia::head>
        <title>Vevey</title>
    </x-inertia::head>
</head>
<body>
    <x-inertia::app />
</body>
</html>
