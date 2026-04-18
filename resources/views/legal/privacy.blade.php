<x-layouts.legal-page :title="__('Privacy Policy')">
    <h1 class="mb-4 text-2xl font-semibold tracking-tight text-slate-900">{{ __('Privacy Policy') }}</h1>
    <div class="max-w-none space-y-4 text-sm leading-relaxed text-slate-700">
        <p>{{ __('This application processes invoice and supplier data for accounting purposes. Processing is governed by applicable laws including GDPR (EU/UK), CCPA/CPRA (where applicable), and Thailand PDPA where relevant.') }}</p>
        <p>{{ __('Data subjects may request access, rectification, portability, or erasure subject to legal retention requirements for tax and accounting records.') }}</p>
        <p>{{ __('Contact the data controller at your organization or via the site administrator for privacy requests.') }}</p>
    </div>
</x-layouts.legal-page>
