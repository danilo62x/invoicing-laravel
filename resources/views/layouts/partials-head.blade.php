{{-- Shared <head> contents + window.IV bootstrap for all layouts. --}}
<meta charset="UTF-8" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#465fff" />
<title>{{ isset($pageTitle) && $pageTitle ? $pageTitle . ' · ' : '' }}Conta Certa — Faturamento &amp; Financeiro</title>
@vite(['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'])
{{-- `app.css`/`print.css` são cópias byte a byte do React; a regra do x-cloak
     (que só o Alpine precisa) fica aqui para não tocar nesses arquivos. --}}
<style>[x-cloak]{display:none !important}</style>
<script>
    // Dados canônicos compartilhados com as stores Alpine
    // (espelham invoicing/react src/data + stores).
    window.IV = {
        company: @json(\App\Support\IvData::company()),
        clients: @json(\App\Support\IvData::clients()),
        invoices: @json(\App\Support\IvData::invoices()),
        quotes: @json(\App\Support\IvData::quotes()),
        recurrings: @json(\App\Support\IvData::recurrings()),
        expenses: @json(\App\Support\IvData::expenses()),
        plans: @json(\App\Support\IvData::plans()),
        featureKeys: @json(\App\Support\IvData::featureKeys()),
        faqKeys: @json(\App\Support\IvData::faqKeys()),
        team: @json(\App\Support\IvData::team()),
        timelineKeys: @json(\App\Support\IvData::timelineKeys()),
        user: @json(session('user')),
    };
</script>
@stack('head')
