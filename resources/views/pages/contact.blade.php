<x-layout.public :pageTitle="$pageTitle ?? null">
    @php($subjects = ['demo', 'support', 'billing', 'partnership'])
    @php($channels = [
        ['icon' => 'mail', 'key' => 'contact.channels.email', 'value' => $company['email']],
        ['icon' => 'phone', 'key' => 'contact.channels.phone', 'value' => $company['phone']],
        ['icon' => 'map-pin', 'key' => 'contact.channels.address', 'value' => $company['address']],
        ['icon' => 'clock', 'key' => 'contact.channels.hours', 'valueKey' => 'contact.channels.hoursValue'],
    ])

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16 lg:px-8" x-data>
        <header class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="contact.eyebrow" x-text="$t('contact.eyebrow')">Contato</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                data-i18n="contact.title" x-text="$t('contact.title')">Fale com quem cuida do produto</h1>
            <p class="mt-3 text-muted" data-i18n="contact.subtitle" x-text="$t('contact.subtitle')"></p>
        </header>

        <div class="mt-10 grid gap-8 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <div class="rounded-2xl border border-themed surface-card p-6 shadow-theme-sm md:p-8" x-data="contactForm()">
                    <form class="space-y-5" @submit.prevent="submit()">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.name" x-text="$t('contact.form.name')">Nome</label>
                                <input x-model="form.name" placeholder="Ana Martins"
                                    class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                                <template x-if="errors.name">
                                    <p class="mt-1 text-xs text-error-500" x-text="errors.name"></p>
                                </template>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.email" x-text="$t('contact.form.email')">E-mail</label>
                                <input type="email" x-model="form.email" placeholder="ana@empresa.com.br"
                                    class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                                <template x-if="errors.email">
                                    <p class="mt-1 text-xs text-error-500" x-text="errors.email"></p>
                                </template>
                            </div>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.company" x-text="$t('contact.form.company')">Empresa</label>
                                <input x-model="form.company" placeholder="Empresa"
                                    class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.phone" x-text="$t('contact.form.phone')">Telefone</label>
                                <input x-model="form.phone" placeholder="(11) 90000-0000"
                                    class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="contact.form.subject" x-text="$t('contact.form.subject')">Assunto</label>
                            <select x-model="form.subject"
                                class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                                <option value="" x-text="$t('contact.form.subjectPlaceholder')"></option>
                                @foreach ($subjects as $s)
                                    <option value="{{ $s }}" data-i18n="contact.subjects.{{ $s }}" x-text="$t('contact.subjects.{{ $s }}')"></option>
                                @endforeach
                            </select>
                            <template x-if="errors.subject">
                                <p class="mt-1 text-xs text-error-500" x-text="errors.subject"></p>
                            </template>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="contact.form.message" x-text="$t('contact.form.message')">Mensagem</label>
                            <textarea rows="5" x-model="form.message" :placeholder="$t('contact.form.messagePlaceholder')"
                                class="w-full rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body focus-ring"></textarea>
                            <template x-if="errors.message">
                                <p class="mt-1 text-xs text-error-500" x-text="errors.message"></p>
                            </template>
                        </div>
                        <button type="submit"
                            class="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                            <span data-i18n="contact.form.submit" x-text="$t('contact.form.submit')">Enviar mensagem</span>
                            <x-icon name="arrow-right" :size="18" />
                        </button>
                    </form>
                </div>
            </div>

            <aside class="space-y-4 lg:col-span-2">
                @foreach ($channels as $c)
                    <div class="flex gap-4 rounded-2xl border border-themed surface-card p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                            <x-icon name="{{ $c['icon'] }}" :size="20" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-wider text-muted"
                                data-i18n="{{ $c['key'] }}" x-text="$t('{{ $c['key'] }}')"></p>
                            @if (isset($c['valueKey']))
                                <p class="mt-1 text-sm font-medium text-heading"
                                    data-i18n="{{ $c['valueKey'] }}" x-text="$t('{{ $c['valueKey'] }}')"></p>
                            @else
                                <p class="mt-1 text-sm font-medium text-heading">{{ $c['value'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="overflow-hidden rounded-2xl border border-themed">
                    <div class="flex h-48 items-center justify-center bg-gray-100 text-muted dark:bg-gray-800">
                        <div class="text-center">
                            <x-icon name="map-pin" :size="28" class="mx-auto" />
                            <p class="mt-2 text-xs" data-i18n="contact.mapPlaceholder" x-text="$t('contact.mapPlaceholder')"></p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function contactForm() {
                return {
                    form: { name: '', email: '', company: '', phone: '', subject: '', message: '' },
                    errors: {},
                    validate() {
                        const e = {};
                        if (!this.form.name.trim()) e.name = this.$t('validation.required');
                        if (!/.+@.+\..+/.test(this.form.email)) e.email = this.$t('validation.email');
                        if (!this.form.subject) e.subject = this.$t('validation.required');
                        if (this.form.message.trim().length < 10) {
                            e.message = this.$t('validation.min', { count: 10 });
                        }
                        this.errors = e;
                        return Object.keys(e).length === 0;
                    },
                    submit() {
                        if (!this.validate()) return;
                        this.$store.ui.notifySuccess(this.$t('contact.success'));
                        this.form = { name: '', email: '', company: '', phone: '', subject: '', message: '' };
                        this.errors = {};
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
