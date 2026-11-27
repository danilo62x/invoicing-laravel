@props(['pageTitle' => null])
<!DOCTYPE html>
<html lang="pt-BR" :class="{ 'dark': $store.ui.darkMode }" x-data>
<head>
    @include('layouts.partials-head')
</head>
<body>
    {{-- `app-shell` / `app-scroll` são os ganchos do print.css: em papel o shell
         deixa de ser uma viewport rolável e sobra só o `.print-document`. --}}
    <div class="app-shell flex h-screen overflow-hidden" style="background-color: var(--tx-body-bg)" x-data>
        <x-layout.app-sidebar />

        <div x-show="$store.ui.sidebarMobileOpen" x-cloak
            class="no-print fixed inset-0 z-40 bg-gray-900/50 lg:hidden"
            @click="$store.ui.toggleSidebarMobile(false)"></div>

        <div class="app-scroll relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
            <x-layout.app-header />
            <main class="flex-1">
                <div class="mx-auto max-w-screen-2xl p-4 md:p-6 2xl:p-10">
                    {{ $slot }}
                </div>
            </main>
            <x-layout.app-footer />
        </div>

        <x-ui.toast-stack />
    </div>
    @stack('scripts')
</body>
</html>
