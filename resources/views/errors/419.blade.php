<!DOCTYPE html>
<html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Sitzung abgelaufen – Mühlmattenschule</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen min-h-dvh overflow-x-clip bg-surface text-ink flex items-center justify-center p-4 sm:p-6">
        <div class="max-w-lg w-full rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 text-center shadow-xs">
            <img src="/images/logo.png" alt="Logo der Mühlmattenschule" width="64" height="64" class="mx-auto h-16 w-16 rounded-xl object-contain" />
            <p class="mt-4 text-xs font-bold uppercase tracking-wider text-brand-700">Fehler 419</p>
            <h1 class="mt-1 text-xl sm:text-2xl font-extrabold text-slate-900">Ihre Sitzung ist abgelaufen</h1>
            <p class="mt-2 text-sm text-slate-600">
                Aus Sicherheitsgründen läuft Ihre Sitzung nach 120 Minuten Inaktivität automatisch ab. Bitte laden Sie die Seite neu oder melden Sie sich erneut an.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <a
                    href="/admin/login"
                    target="_top"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"
                >
                    Erneut anmelden
                </a>
                <a
                    href="{{ url()->current() }}"
                    target="_top"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Seite neu laden
                </a>
                <a
                    href="/"
                    target="_top"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Zur Startseite
                </a>
            </div>
        </div>
    </body>
</html>
