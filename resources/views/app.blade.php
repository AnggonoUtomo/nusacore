<!DOCTYPE html>
<html lang="id" data-theme="{{ data_get($page, 'props.auth.user') ? data_get($page, 'props.ui.preferences.theme', 'light') : '' }}" data-accent="{{ data_get($page, 'props.ui.preferences.accent', 'default') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="csp-nonce" property="csp-nonce" nonce="{{ Vite::cspNonce() }}" content="{{ Vite::cspNonce() }}">
        @viteReactRefresh
        @vite('resources/js/app.tsx')
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
