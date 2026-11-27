{{-- Calculadora da home: quanto tempo (e dinheiro) o faturamento manual custa.
     Espelha components/iv/SavingsCalculator.tsx. --}}
<div x-data="savingsCalculator()" class="grid gap-6 rounded-2xl border border-themed surface-card p-6 md:p-8 lg:grid-cols-2">
    <div class="space-y-6">
        <div>
            <div class="flex items-center justify-between gap-3">
                <label class="text-sm font-medium text-heading" for="sav-invoices"
                    data-i18n="savings.invoices" x-text="$t('savings.invoices')">Faturas por mês</label>
                <span class="text-sm font-semibold text-brand-600 dark:text-brand-400" x-text="invoices"></span>
            </div>
            <input id="sav-invoices" type="range" min="5" max="200" step="5" x-model.number="invoices" class="mt-3 w-full accent-brand-500">
        </div>
        <div>
            <div class="flex items-center justify-between gap-3">
                <label class="text-sm font-medium text-heading" for="sav-minutes"
                    data-i18n="savings.minutes" x-text="$t('savings.minutes')">Minutos por fatura, hoje</label>
                <span class="text-sm font-semibold text-brand-600 dark:text-brand-400"
                    x-text="$t('savings.minutesValue', { count: minutes })"></span>
            </div>
            <input id="sav-minutes" type="range" min="3" max="40" step="1" x-model.number="minutes" class="mt-3 w-full accent-brand-500">
        </div>
        <div>
            <div class="flex items-center justify-between gap-3">
                <label class="text-sm font-medium text-heading" for="sav-rate"
                    data-i18n="savings.rate" x-text="$t('savings.rate')">Valor da sua hora</label>
                <span class="text-sm font-semibold text-brand-600 dark:text-brand-400" x-text="$currency(hourlyRate)"></span>
            </div>
            <input id="sav-rate" type="range" min="40" max="400" step="10" x-model.number="hourlyRate" class="mt-3 w-full accent-brand-500">
        </div>
        <p class="flex items-start gap-2 text-xs text-muted">
            <x-icon name="info" :size="14" class="mt-0.5 shrink-0" />
            <span x-text="$t('savings.disclaimer', { percent: 80 })"></span>
        </p>
    </div>

    <div class="flex flex-col justify-center rounded-2xl bg-brand-500 p-6 text-white md:p-8">
        <p class="text-sm text-brand-100" data-i18n="savings.resultLabel" x-text="$t('savings.resultLabel')">Você recupera por mês</p>
        <p class="mt-2 text-title-sm font-bold" x-text="$t('savings.hoursValue', { count: savedHours })"></p>
        <p class="mt-1 text-sm text-brand-100" x-text="$t('savings.ofHours', { count: manualHours })"></p>

        <div class="mt-6 space-y-3 border-t border-white/20 pt-6">
            <div class="flex items-center justify-between gap-3">
                <span class="text-sm text-brand-100" data-i18n="savings.perMonth" x-text="$t('savings.perMonth')">Economia por mês</span>
                <span class="text-lg font-semibold" x-text="$currency(savedMonthly)"></span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-sm text-brand-100" data-i18n="savings.perYear" x-text="$t('savings.perYear')">Economia por ano</span>
                <span class="text-lg font-semibold" x-text="$currency(savedYearly)"></span>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            /** Redução de tempo assumida ao trocar planilha + editor de texto pelo app. */
            const IV_AUTOMATION_FACTOR = 0.8;

            function savingsCalculator() {
                return {
                    invoices: 40,
                    minutes: 12,
                    hourlyRate: 120,

                    get manualHours() {
                        return window.ivHelpers.round2((this.invoices * this.minutes) / 60);
                    },
                    get savedHours() {
                        return window.ivHelpers.round2(this.manualHours * IV_AUTOMATION_FACTOR);
                    },
                    get savedMonthly() {
                        return window.ivHelpers.round2(this.savedHours * this.hourlyRate);
                    },
                    get savedYearly() {
                        return window.ivHelpers.round2(this.savedMonthly * 12);
                    },
                };
            }
        </script>
    @endpush
@endonce
