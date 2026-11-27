<footer class="no-print surface-header border-t px-4 py-4 md:px-6 2xl:px-10" x-data>
    <div class="flex flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
        <p class="text-xs text-muted">
            © {{ date('Y') }} <span data-i18n="brand" x-text="$t('brand')">Conta Certa</span>.
            <span data-i18n="landing.footer.rights" x-text="$t('landing.footer.rights')">Todos os direitos reservados.</span>
        </p>
        <div class="flex items-center gap-4 text-xs text-muted">
            <a href="#" class="hover:text-brand-500" data-i18n="landing.footer.docs" x-text="$t('landing.footer.docs')">Documentação</a>
            <a href="#" class="hover:text-brand-500" data-i18n="landing.footer.help" x-text="$t('landing.footer.help')">Ajuda</a>
            <a href="#" class="hover:text-brand-500" data-i18n="landing.footer.privacy" x-text="$t('landing.footer.privacy')">Privacidade</a>
        </div>
    </div>
</footer>
