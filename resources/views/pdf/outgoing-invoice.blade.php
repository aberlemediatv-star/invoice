<!doctype html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.5; }
        .page { padding: 30px 40px; }
        .header { width: 100%; margin-bottom: 24px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; padding: 0; }
        .logo { height: 56px; margin-bottom: 6px; }
        .title { font-size: 18px; font-weight: bold; color: #0f172a; margin-bottom: 4px; }
        .invoice-number { font-size: 11px; color: #475569; }
        .parties { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .parties td { width: 50%; vertical-align: top; padding-right: 20px; }
        .party-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 4px; font-weight: bold; }
        .party-name { font-size: 11px; font-weight: bold; color: #0f172a; }
        .party-detail { font-size: 9px; color: #475569; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-table td { padding: 2px 0; font-size: 9px; }
        .meta-label { color: #64748b; width: 120px; }
        .meta-value { color: #1e293b; font-weight: 500; }
        .lines { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .lines th { background: #f1f5f9; color: #475569; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; padding: 6px 8px; text-align: left; border-bottom: 1px solid #cbd5e1; }
        .lines td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
        .lines .num { text-align: right; }
        .lines th.num { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-bottom: 20px; border-collapse: collapse; }
        .totals td { padding: 3px 0; font-size: 9px; }
        .totals .label { color: #64748b; text-align: left; }
        .totals .value { text-align: right; color: #1e293b; font-weight: 500; }
        .totals .grand td { padding-top: 6px; border-top: 2px solid #0f172a; font-size: 12px; font-weight: bold; color: #0f172a; }
        .tax-summary { margin-bottom: 16px; }
        .tax-summary-title { font-size: 9px; font-weight: bold; color: #475569; margin-bottom: 4px; }
        .tax-summary-table { width: 320px; border-collapse: collapse; }
        .tax-summary-table th { font-size: 8px; text-transform: uppercase; color: #94a3b8; text-align: left; padding: 2px 6px; border-bottom: 1px solid #e2e8f0; }
        .tax-summary-table td { font-size: 9px; padding: 2px 6px; }
        .tax-summary-table .num { text-align: right; }
        .footer { border-top: 1px solid #e2e8f0; padding-top: 12px; margin-top: 20px; }
        .footer-table { width: 100%; border-collapse: collapse; }
        .footer-table td { vertical-align: top; font-size: 8px; color: #64748b; line-height: 1.6; width: 33%; }
        .footer-label { font-weight: bold; color: #475569; }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 60%;">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="" class="logo">
                    @endif
                    <div class="title">{{ __('Invoice') }}</div>
                    <div class="invoice-number">{{ $payload['invoice_number'] }}</div>
                </td>
                <td style="width: 40%; text-align: right; padding-top: 10px;">
                    <table class="meta-table" style="margin-left: auto; width: auto;">
                        <tr><td class="meta-label">{{ __('Issue date') }}:</td><td class="meta-value" style="padding-left: 8px;">{{ \Carbon\Carbon::parse($payload['issued_at'])->locale($language)->isoFormat('L') }}</td></tr>
                        @if(!empty($payload['due_at']))
                        <tr><td class="meta-label">{{ __('Due date') }}:</td><td class="meta-value" style="padding-left: 8px;">{{ \Carbon\Carbon::parse($payload['due_at'])->locale($language)->isoFormat('L') }}</td></tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="parties">
        <tr>
            <td>
                <div class="party-label">{{ __('From') }}</div>
                <div class="party-name">{{ $company->legal_name ?: $company->name }}</div>
                @if($company->address_line1)<div class="party-detail">{{ $company->address_line1 }}</div>@endif
                @if($company->address_line2)<div class="party-detail">{{ $company->address_line2 }}</div>@endif
                @if($company->postal_code || $company->city)
                    <div class="party-detail">{{ $company->postal_code }} {{ $company->city }}</div>
                @endif
                @if($company->state)<div class="party-detail">{{ $company->state }}</div>@endif
                @if($company->country_code)<div class="party-detail">{{ $company->country_code }}</div>@endif
                @if($company->vat_id)<div class="party-detail" style="margin-top: 4px;">{{ $taxConfig['tax_id_label'] ?? __('VAT ID') }}: {{ $company->vat_id }}</div>@endif
                @if($company->tax_number)<div class="party-detail">{{ __('Tax number') }}: {{ $company->tax_number }}</div>@endif
            </td>
            <td>
                <div class="party-label">{{ __('To') }}</div>
                <div class="party-name">{{ $payload['customer_name'] }}</div>
                @php $addr = $payload['customer_address']; @endphp
                @if(!empty($addr['line1']))<div class="party-detail">{{ $addr['line1'] }}</div>@endif
                @if(!empty($addr['line2']))<div class="party-detail">{{ $addr['line2'] }}</div>@endif
                @if(!empty($addr['postal_code']) || !empty($addr['city']))
                    <div class="party-detail">{{ $addr['postal_code'] ?? '' }} {{ $addr['city'] ?? '' }}</div>
                @endif
                @if(!empty($addr['state']))<div class="party-detail">{{ $addr['state'] }}</div>@endif
                @if(!empty($addr['country']))<div class="party-detail">{{ $addr['country'] }}</div>@endif
                @if(!empty($payload['customer_tax_id']))<div class="party-detail" style="margin-top: 4px;">{{ $buyerTaxConfig['tax_id_label'] ?? __('Tax ID') }}: {{ $payload['customer_tax_id'] }}</div>@endif
            </td>
        </tr>
    </table>

    @if(!empty($payload['buyer_reference']))
    <table class="meta-table" style="margin-bottom: 12px;">
        <tr><td class="meta-label">{{ __('Buyer reference') }}:</td><td class="meta-value">{{ $payload['buyer_reference'] }}</td></tr>
    </table>
    @endif

    <table class="lines">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>{{ __('Description') }}</th>
                <th class="num" style="width: 60px;">{{ __('Qty') }}</th>
                <th class="num" style="width: 90px;">{{ __('Unit price') }}</th>
                <th class="num" style="width: 60px;">{{ $taxConfig['tax_label'] ?? __('Tax') }} %</th>
                <th class="num" style="width: 90px;">{{ __('Line total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lines as $i => $line)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $line['description'] }}</td>
                <td class="num">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($line['quantity'], $language, '') }}</td>
                <td class="num">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($line['unit_price'], $language, $currency) }}</td>
                <td class="num">{{ number_format($line['tax_rate_percent'], 1) }}%</td>
                <td class="num">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($line['line_total'], $language, $currency) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if(count($taxSummary) > 0)
    <div class="tax-summary">
        <div class="tax-summary-title">{{ __('Tax summary') }}</div>
        <table class="tax-summary-table">
            <thead>
                <tr>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Rate') }}</th>
                    <th class="num">{{ __('Base') }}</th>
                    <th class="num">{{ __('Tax') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($taxSummary as $tax)
                <tr>
                    <td>{{ $tax['category'] }}</td>
                    <td>{{ number_format($tax['rate'], 1) }}%</td>
                    <td class="num">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($tax['base'], $language, $currency) }}</td>
                    <td class="num">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($tax['amount'], $language, $currency) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <table class="totals">
        <tr><td class="label">{{ __('Net amount') }}</td><td class="value">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($netAmount, $language, $currency) }}</td></tr>
        <tr><td class="label">{{ $taxConfig['tax_label'] ?? __('Tax') }}</td><td class="value">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($taxAmount, $language, $currency) }}</td></tr>
        <tr class="grand"><td class="label">{{ __('Total') }}</td><td class="value">{{ \App\Services\Invoices\OutgoingInvoiceWriterService::formatAmount($grossAmount, $language, $currency) }}</td></tr>
    </table>

    @if(!empty($legalFootnotes))
    <div style="margin-top: 14px; padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 4px; background: #f8fafc;">
        @foreach($legalFootnotes as $fn)
        <div style="font-size: 8px; color: #475569; line-height: 1.5;">{{ $fn }}</div>
        @endforeach
    </div>
    @endif

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>
                    <span class="footer-label">{{ $company->legal_name ?: $company->name }}</span><br>
                    @if($company->address_line1){{ $company->address_line1 }}<br>@endif
                    @if($company->postal_code || $company->city){{ $company->postal_code }} {{ $company->city }}<br>@endif
                    @if($company->country_code){{ $company->country_code }}@endif
                </td>
                <td>
                    @if($company->vat_id)<span class="footer-label">{{ $taxConfig['tax_id_label'] ?? __('VAT ID') }}:</span> {{ $company->vat_id }}<br>@endif
                    @if($company->tax_number)<span class="footer-label">{{ __('Tax number') }}:</span> {{ $company->tax_number }}<br>@endif
                    @if($company->registration_number)<span class="footer-label">{{ __('Reg. no.') }}:</span> {{ $company->registration_number }}<br>@endif
                    @if($company->billing_email)<span class="footer-label">{{ __('E-mail') }}:</span> {{ $company->billing_email }}<br>@endif
                    @if($company->phone)<span class="footer-label">{{ __('Phone') }}:</span> {{ $company->phone }}@endif
                </td>
                <td>
                    @if($company->iban)
                        <span class="footer-label">{{ __('Bank details') }}</span><br>
                        IBAN: {{ $company->iban }}<br>
                        @if($company->bic)BIC: {{ $company->bic }}<br>@endif
                    @endif
                    @if($company->website){{ $company->website }}@endif
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
