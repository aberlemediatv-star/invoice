<x-layouts.legal-page :title="__('Imprint')">
    <h1 class="mb-4 text-2xl font-semibold tracking-tight text-slate-900">{{ __('Imprint / Legal Notice') }}</h1>
    <div class="max-w-none space-y-4 text-sm leading-relaxed text-slate-700">
        <p><strong>IMH Group, Inc.</strong></p>
        <p>{{ __('Add registered address, registration numbers, and supervisory contact details as required by your jurisdiction.') }}</p>
        <p><a href="{{ config('branding.owner_url') }}" class="font-medium text-brand-700 hover:text-brand-600 hover:underline" target="_blank" rel="noopener">imh-group.us</a></p>
    </div>
</x-layouts.legal-page>
