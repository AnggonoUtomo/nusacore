<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light dark; --surface: #ffffff; --background: #f3f6f8; --text: #152b3a; --muted: #526675; --accent: #17618c; --line: #d9e3ea; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100svh; display: grid; place-items: center; padding: 1.5rem; background: var(--background); color: var(--text); font-family: system-ui, sans-serif; line-height: 1.6; }
        main { width: min(100%, 36rem); border: 1px solid var(--line); border-top: 0.25rem solid var(--accent); padding: clamp(1.5rem, 5vw, 3rem); background: var(--surface); }
        .identity { margin: 0 0 2rem; color: var(--accent); font-size: 0.875rem; font-weight: 700; letter-spacing: 0.125em; }
        h1 { margin: 0 0 0.75rem; font-size: clamp(1.75rem, 5vw, 2.25rem); line-height: 1.25; }
        .description { margin: 0; color: var(--muted); }
        footer { margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--line); font-size: 0.875rem; color: var(--muted); }
        @media (prefers-color-scheme: dark) { :root { --surface: #132633; --background: #0c1922; --text: #edf4f8; --muted: #b2c6d2; --accent: #7ac9f2; --line: #314956; } }
    </style>
</head>
<body>
    <main>
        <p class="identity">NusaCore</p>
        <h1>Pemasangan awal berhasil</h1>
        <p class="description">Fondasi NusaCore siap untuk tahap pengembangan berikutnya.</p>
        <footer>Satu organisasi, fondasi terpadu.</footer>
    </main>
</body>
</html>
