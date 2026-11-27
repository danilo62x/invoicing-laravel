<x-layout.app :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    <div x-data="dashboardPage()">
        <x-app.page-header title="dashboard.title" titleFallback="Visão geral"
            subtitle="dashboard.subtitle" subtitleFallback="O caixa do mês, o que está em aberto e o que já venceu.">
            <x-slot:action>
                <a href="{{ route('app.invoices') }}"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="invoices.new" x-text="$t('invoices.new')">Nova fatura</span>
                </a>
            </x-slot:action>
        </x-app.page-header>

        {{-- KPIs --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-iv.kpi-card title="dashboard.kpi.receivable" titleFallback="A receber"
                value="$currency(totalReceivable)" icon="receipt" accent="brand"
                hint="$t('dashboard.kpi.receivableHint', { count: openInvoices.length })" />
            <x-iv.kpi-card title="dashboard.kpi.overdue" titleFallback="Vencido"
                value="$currency(totalOverdue)" icon="alert-triangle" accent="error"
                hint="$t('dashboard.kpi.overdueHint', { count: overdueRows.length })" />
            <x-iv.kpi-card title="dashboard.kpi.received" titleFallback="Recebido no mês"
                value="$currency(received)" icon="banknote" accent="success"
                hint="$t('dashboard.kpi.receivedHint')" />
            <x-iv.kpi-card title="dashboard.kpi.expenses" titleFallback="Despesas do mês"
                value="$currency(spent)" icon="credit-card" accent="warning"
                hint="$t('dashboard.kpi.expensesHint', { count: monthExpenses.length })" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            {{-- Entradas × saídas --}}
            <div class="rounded-2xl border border-themed surface-card p-5 shadow-theme-sm xl:col-span-2 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-heading" data-i18n="dashboard.chart.title" x-text="$t('dashboard.chart.title')">Entradas × saídas</h2>
                    <span class="text-xs text-muted" x-text="$t('dashboard.chart.months', { count: 6 })"></span>
                </div>
                <div class="mt-4" x-ref="barChart"></div>
            </div>

            {{-- Saldo projetado + top clientes --}}
            <div class="flex flex-col gap-6">
                <div class="rounded-2xl border border-themed bg-brand-500 p-6 text-white shadow-theme-sm">
                    <p class="text-sm text-brand-100" data-i18n="dashboard.projected.title" x-text="$t('dashboard.projected.title')">Saldo projetado</p>
                    <p class="mt-2 text-title-sm font-bold" x-text="$currency(projected)"></p>
                    <p class="mt-2 text-xs text-brand-100" data-i18n="dashboard.projected.hint" x-text="$t('dashboard.projected.hint')"></p>
                </div>

                <div class="flex-1 rounded-2xl border border-themed surface-card p-5 shadow-theme-sm md:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-heading" data-i18n="dashboard.topClients.title" x-text="$t('dashboard.topClients.title')">Top clientes</h2>
                        <a href="{{ route('app.clients') }}" class="text-xs font-medium text-brand-600 dark:text-brand-400"
                            data-i18n="common.viewAll" x-text="$t('common.viewAll')">Ver tudo</a>
                    </div>
                    <template x-if="topClients.length === 0">
                        <p class="mt-6 text-sm text-muted" data-i18n="dashboard.topClients.empty" x-text="$t('dashboard.topClients.empty')"></p>
                    </template>
                    <ul class="mt-5 space-y-4" x-show="topClients.length > 0">
                        <template x-for="row in topClients" :key="row.clientId">
                            <li>
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <span class="truncate text-body" x-text="row.name"></span>
                                    <span class="shrink-0 font-medium text-heading" x-text="$currency(row.amount)"></span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                    <div class="h-full rounded-full bg-brand-500" :style="`width: ${row.share}%`"></div>
                                </div>
                                <p class="mt-1 text-xs text-muted" x-text="$t('dashboard.topClients.invoices', { count: row.invoices })"></p>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            {{-- Faturas vencendo --}}
            <div class="rounded-2xl border border-themed surface-card p-5 shadow-theme-sm md:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-heading" data-i18n="dashboard.upcoming.title" x-text="$t('dashboard.upcoming.title')">Faturas vencendo</h2>
                    <a href="{{ route('app.invoices') }}" class="text-xs font-medium text-brand-600 dark:text-brand-400"
                        data-i18n="common.viewAll" x-text="$t('common.viewAll')">Ver tudo</a>
                </div>
                <template x-if="upcoming.length === 0">
                    <p class="mt-6 text-sm text-muted" data-i18n="dashboard.upcoming.empty" x-text="$t('dashboard.upcoming.empty')"></p>
                </template>
                <ul class="mt-4 divide-y divide-[color:var(--tx-border)]" x-show="upcoming.length > 0">
                    <template x-for="inv in upcoming" :key="inv.id">
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <a :href="`/app/faturas/${inv.id}`" class="truncate text-sm font-medium text-heading hover:text-brand-600"
                                    x-text="inv.number + ' · ' + $store.iv.clientName(inv.clientId)"></a>
                                <p class="truncate text-xs text-muted"
                                    x-text="$date(inv.dueAt) + ' · ' + $t('dashboard.upcoming.dueIn', { count: Math.max(0, ivHelpers.daysUntilDue(inv)) })"></p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-heading" x-text="$currency(ivHelpers.invoiceBalance(inv))"></span>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Em atraso --}}
            <div class="rounded-2xl border border-themed surface-card p-5 shadow-theme-sm md:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-heading" data-i18n="dashboard.overdueList.title" x-text="$t('dashboard.overdueList.title')">Em atraso</h2>
                    <a href="{{ route('app.invoices') }}" class="text-xs font-medium text-brand-600 dark:text-brand-400"
                        data-i18n="common.viewAll" x-text="$t('common.viewAll')">Ver tudo</a>
                </div>
                <template x-if="late.length === 0">
                    <p class="mt-6 text-sm text-muted" data-i18n="dashboard.overdueList.empty" x-text="$t('dashboard.overdueList.empty')"></p>
                </template>
                <ul class="mt-4 divide-y divide-[color:var(--tx-border)]" x-show="late.length > 0">
                    <template x-for="inv in late" :key="inv.id">
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <a :href="`/app/faturas/${inv.id}`" class="truncate text-sm font-medium text-heading hover:text-brand-600"
                                    x-text="inv.number + ' · ' + $store.iv.clientName(inv.clientId)"></a>
                                <p class="truncate text-xs text-error-500"
                                    x-text="$t('dashboard.overdueList.daysLate', { count: ivHelpers.daysOverdue(inv) })"></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <x-iv.invoice-pill status="ivHelpers.effectiveStatus(inv)" />
                                <span class="text-sm font-semibold text-heading" x-text="$currency(ivHelpers.invoiceBalance(inv))"></span>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function dashboardPage() {
                return {
                    chart: null,

                    get invoices() {
                        return this.$store.iv.invoices;
                    },
                    get expenses() {
                        return this.$store.iv.expenses;
                    },
                    get openInvoices() {
                        return this.invoices.filter((inv) => inv.status === 'enviada');
                    },
                    get overdueRows() {
                        return this.invoices.filter((inv) => window.ivHelpers.isOverdue(inv));
                    },
                    get monthExpenses() {
                        const key = window.ivHelpers.monthKey(new Date());
                        return this.expenses.filter((e) => window.ivHelpers.monthKey(e.at) === key);
                    },
                    get totalReceivable() {
                        return window.ivHelpers.receivable(this.invoices);
                    },
                    get totalOverdue() {
                        return window.ivHelpers.overdueTotal(this.invoices);
                    },
                    get received() {
                        const now = new Date();
                        return window.ivHelpers.receivedInMonth(this.invoices, now.getFullYear(), now.getMonth());
                    },
                    get spent() {
                        const now = new Date();
                        return window.ivHelpers.expensesInMonth(this.expenses, now.getFullYear(), now.getMonth());
                    },
                    get projected() {
                        return window.ivHelpers.projectedBalance(this.invoices, this.expenses);
                    },
                    get series() {
                        return window.ivHelpers.revenueByMonth(this.invoices, this.expenses, 6, this.$store.ui.lang);
                    },
                    get topClients() {
                        return window.ivHelpers.revenueByClient(this.invoices, this.$store.iv.clients).slice(0, 5);
                    },
                    get upcoming() {
                        return window.ivHelpers.upcomingDue(this.invoices, 15).slice(0, 5);
                    },
                    get late() {
                        return [...this.overdueRows]
                            .sort((a, b) => window.ivHelpers.daysOverdue(b) - window.ivHelpers.daysOverdue(a))
                            .slice(0, 5);
                    },

                    chartOptions() {
                        const dark = this.$store.ui.darkMode;
                        const fg = dark ? '#98a2b3' : '#667085';
                        const grid = dark ? '#1f2937' : '#e4e7ec';
                        const series = this.series;
                        return {
                            chart: {
                                type: 'bar',
                                height: 320,
                                fontFamily: 'Outfit, sans-serif',
                                foreColor: fg,
                                toolbar: { show: false },
                                zoom: { enabled: false },
                            },
                            colors: ['#12b76a', '#f04438'],
                            grid: { borderColor: grid, strokeDashArray: 4 },
                            tooltip: {
                                theme: dark ? 'dark' : 'light',
                                y: { formatter: (v) => window.ivHelpers.formatCurrency(v) },
                            },
                            dataLabels: { enabled: false },
                            stroke: { width: 0 },
                            plotOptions: { bar: { borderRadius: 5, columnWidth: '55%' } },
                            legend: { position: 'top', horizontalAlign: 'right', labels: { colors: fg } },
                            xaxis: { categories: series.map((p) => p.label) },
                            yaxis: { labels: { formatter: (v) => window.ivHelpers.formatCompact(v) } },
                            series: [
                                { name: this.$t('dashboard.chart.revenue'), data: series.map((p) => p.revenue) },
                                { name: this.$t('dashboard.chart.expenses'), data: series.map((p) => p.expenses) },
                            ],
                        };
                    },

                    init() {
                        this.chart = new ApexCharts(this.$refs.barChart, this.chartOptions());
                        this.chart.render();
                        // Redesenha ao trocar tema ou idioma (rótulos e moeda mudam).
                        this.$watch('$store.ui.darkMode', () => this.chart.updateOptions(this.chartOptions()));
                        this.$watch('$store.ui.lang', () => this.chart.updateOptions(this.chartOptions()));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
