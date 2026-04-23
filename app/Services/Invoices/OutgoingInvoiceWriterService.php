<?php

namespace App\Services\Invoices;

use App\Enums\EInvoiceFormat;
use App\Enums\InvoiceDirection;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Services\Currency\InvoiceFxSnapshotService;
use App\Services\Invoices\CountryInvoiceConfig;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use NumberFormatter;

class OutgoingInvoiceWriterService
{
    public function __construct(
        private readonly InvoiceFxSnapshotService $fxSnapshot,
        private readonly InvoiceNumberingService $numbering,
        private readonly ZugferdInvoiceBuilder $zugferd,
    ) {}

    /**
     * @param  array{
     *   invoice_number: string,
     *   invoice_sequence: int,
     *   customer_id: ?int,
     *   customer_name: string,
     *   customer_address: array,
     *   customer_tax_id: ?string,
     *   customer_country_code: ?string,
     *   lines: array<int, array{description: string, quantity: float, unit_price: float, tax_rate_percent: float, tax_category: string}>,
     *   issued_at: string,
     *   due_at: ?string,
     *   currency_code: string,
     *   language: string,
     *   legislation: string,
     *   output_format: string,
     *   logo_path: ?string,
     *   buyer_reference: ?string,
     * }  $payload
     */
    public function create(Company $company, array $payload): Invoice
    {
        $issuedAt = CarbonImmutable::parse($payload['issued_at']);
        $currency = strtoupper($payload['currency_code']);
        $output = $payload['output_format'];
        $legislation = $payload['legislation'];
        $language = $payload['language'];

        $lines = $this->computeLines($payload['lines']);
        $taxSummary = $this->buildTaxSummary($lines);
        $netAmount = array_sum(array_column($lines, 'line_total'));
        $taxAmount = array_sum(array_column($taxSummary, 'amount'));
        $grossAmount = round($netAmount + $taxAmount, 4);

        $fx = $this->fxSnapshot->build($company, $grossAmount, $currency, $issuedAt);

        $dir = 'invoices/'.$company->id.'/'.now()->format('Y/m');
        $base = Str::slug($payload['invoice_number'].'-'.now()->format('His').'-out');

        return DB::transaction(function () use (
            $company, $payload, $issuedAt, $currency, $output, $legislation, $language,
            $lines, $taxSummary, $netAmount, $taxAmount, $grossAmount, $fx, $dir, $base,
        ) {
            $pdfBinary = null;
            $pdfPath = null;
            $xmlContent = null;
            $xmlPath = null;

            $customer = $payload['customer_id']
                ? Customer::query()
                    ->where('company_id', $company->id)
                    ->whereKey($payload['customer_id'])
                    ->first()
                : null;

            $payload['customer_id'] = $customer?->id;

            $sellerCountry = $company->country_code ?? 'DE';
            $buyerCountry = $customer?->country_code
                ?? ($payload['customer_country_code'] ?? ($payload['customer_address']['country'] ?? ''));
            $taxConfig = CountryInvoiceConfig::countryTaxConfig($sellerCountry);
            $buyerTaxConfig = $buyerCountry ? CountryInvoiceConfig::countryTaxConfig($buyerCountry) : $taxConfig;

            $legalFootnotes = $taxConfig['legal_footnotes'] ?? [];
            $reverseCharge = CountryInvoiceConfig::reverseChargeFootnote($sellerCountry, $buyerCountry);
            if ($reverseCharge) {
                $legalFootnotes[] = $reverseCharge;
            }

            $pdfData = [
                'company' => $company,
                'customer' => $customer,
                'payload' => $payload,
                'lines' => $lines,
                'taxSummary' => $taxSummary,
                'netAmount' => $netAmount,
                'taxAmount' => $taxAmount,
                'grossAmount' => $grossAmount,
                'currency' => $currency,
                'logoDataUri' => $this->logoDataUri($payload['logo_path'] ?? null),
                'language' => $language,
                'legislation' => $legislation,
                'taxConfig' => $taxConfig,
                'buyerTaxConfig' => $buyerTaxConfig,
                'legalFootnotes' => $legalFootnotes,
            ];

            if (in_array($output, ['pdf', 'both'], true)) {
                $previousLocale = App::getLocale();
                App::setLocale($language);

                $pdfBinary = Pdf::loadView('pdf.outgoing-invoice', $pdfData)
                    ->setPaper('a4')
                    ->output();

                App::setLocale($previousLocale);

                $pdfPath = $dir.'/'.$base.'.pdf';
                Storage::disk('local')->put($pdfPath, $pdfBinary);
            }

            if (in_array($output, ['einvoice', 'both'], true)) {
                if (ZugferdInvoiceBuilder::supportsZugferdBuilder($legislation)) {
                    $zugferdDoc = $this->zugferd->build(
                        $company, $payload, $lines, $taxSummary,
                        $netAmount, $taxAmount, $grossAmount,
                        $legislation, $customer,
                    );
                    $xmlContent = $this->zugferd->getXmlContent($zugferdDoc);
                    $xmlPath = $dir.'/'.$base.'.xml';
                    Storage::disk('local')->put($xmlPath, $xmlContent);

                    if ($legislation === 'zugferd' && $pdfBinary !== null) {
                        try {
                            $hybridPdf = $this->zugferd->buildHybridPdf($zugferdDoc, $pdfBinary);
                            Storage::disk('local')->put($pdfPath, $hybridPdf);
                            $pdfBinary = $hybridPdf;
                        } catch (\Throwable $e) {
                            Log::warning('ZUGFeRD hybrid PDF build failed; stored PDF is not Factur-X compliant.', [
                                'company_id' => $company->id,
                                'invoice_number' => $payload['invoice_number'],
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
                // Legislations without automated XML generation (FatturaPA, CFDI, etc.)
                // produce PDF only — XML must be submitted via national portals.
            }

            $hashSource = $pdfBinary ?? $xmlContent ?? '';
            $contentHash = hash('sha256', $hashSource);

            $invoice = Invoice::query()->create([
                'company_id' => $company->id,
                'portal_id' => null,
                'invoice_direction' => InvoiceDirection::Ausgang,
                'customer_id' => $payload['customer_id'],
                'supplier_name' => $payload['customer_name'],
                'invoice_number' => $payload['invoice_number'],
                'invoice_sequence' => $payload['invoice_sequence'],
                'buyer_reference' => $payload['buyer_reference'] ?? null,
                'issued_at' => $issuedAt->toDateString(),
                'due_at' => $payload['due_at'] ?: null,
                'amount' => $grossAmount,
                'net_amount' => round($netAmount, 4),
                'tax_amount' => round($taxAmount, 4),
                'gross_amount' => round($grossAmount, 4),
                'tax_summary' => $taxSummary,
                'currency_code' => $currency,
                'base_currency_code' => $fx['base_currency_code'],
                'base_amount' => $fx['base_amount'],
                'fx_rate' => $fx['fx_rate'],
                'fx_rate_date' => $fx['fx_rate_date'],
                'status' => 'issued',
                'einvoice_format' => $this->mapLegislationToFormat($payload['legislation'])?->value,
                'content_hash' => $contentHash,
                'pdf_path' => $pdfPath,
                'xml_path' => $xmlPath,
                'metadata' => [
                    'source' => 'outgoing_writer',
                    'language' => $language,
                    'legislation' => $payload['legislation'],
                    'customer_address' => $payload['customer_address'],
                ],
            ]);

            foreach ($lines as $pos => $line) {
                InvoiceLine::query()->create([
                    'invoice_id' => $invoice->id,
                    'position' => $pos + 1,
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate_percent' => $line['tax_rate_percent'],
                    'tax_category' => $line['tax_category'],
                    'line_total' => $line['line_total'],
                ]);
            }

            return $invoice;
        });
    }

    /**
     * @param  array<int, array{description: string, quantity: float, unit_price: float, tax_rate_percent: float, tax_category: string}>  $rawLines
     * @return array<int, array{description: string, quantity: float, unit_price: float, tax_rate_percent: float, tax_category: string, line_total: float}>
     */
    public function computeLines(array $rawLines): array
    {
        $result = [];
        foreach ($rawLines as $line) {
            $qty = round((float) $line['quantity'], 4);
            $price = round((float) $line['unit_price'], 4);
            $lineTotal = round($qty * $price, 4);

            $result[] = [
                'description' => $line['description'],
                'quantity' => $qty,
                'unit_price' => $price,
                'tax_rate_percent' => round((float) $line['tax_rate_percent'], 2),
                'tax_category' => $line['tax_category'] ?? 'S',
                'line_total' => $lineTotal,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array{tax_rate_percent: float, tax_category: string, line_total: float}>  $lines
     * @return array<int, array{rate: float, category: string, base: float, amount: float}>
     */
    public function buildTaxSummary(array $lines): array
    {
        $groups = [];
        foreach ($lines as $line) {
            $rate = round((float) $line['tax_rate_percent'], 2);
            $key = $line['tax_category'].'-'.sprintf('%.2f', $rate);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'rate' => $rate,
                    'category' => $line['tax_category'],
                    'base' => 0.0,
                    'amount' => 0.0,
                ];
            }
            $groups[$key]['base'] = round($groups[$key]['base'] + $line['line_total'], 4);
        }

        foreach ($groups as &$g) {
            $g['amount'] = round($g['base'] * ($g['rate'] / 100), 4);
        }

        return array_values($groups);
    }

    private function logoDataUri(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        if ($disk->size($path) > 512000) {
            return null;
        }

        $bin = $disk->get($path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($bin);
    }

    private function mapLegislationToFormat(string $legislation): ?EInvoiceFormat
    {
        return match ($legislation) {
            'xrechnung' => EInvoiceFormat::XRechnung,
            'peppol-ubl', 'efaktura-no', 'svefaktura', 'peppolbe', 'nlcius',
            'peppolat', 'peppolsg', 'peppolau', 'peppoluk' => EInvoiceFormat::PeppolUbl,
            'cii' => EInvoiceFormat::Cii,
            'zugferd' => EInvoiceFormat::Zugferd,
            'fatturapa' => EInvoiceFormat::FatturaPa,
            'facturae' => EInvoiceFormat::FacturaE,
            'ksef' => EInvoiceFormat::KSeF,
            'cfdi' => EInvoiceFormat::Cfdi,
            'nfe' => EInvoiceFormat::Nfe,
            'thai-etax' => EInvoiceFormat::ThaiEtax,
            'myinvois' => EInvoiceFormat::MyInvois,
            'efaktur-id' => EInvoiceFormat::EFakturId,
            'zatca' => EInvoiceFormat::Zatca,
            'efatura-tr' => EInvoiceFormat::EFaturaTr,
            'ke-tims' => EInvoiceFormat::KeTims,
            'gst-in' => EInvoiceFormat::GstIn,
            'jp-pint' => EInvoiceFormat::JpPint,
            'kr-etax' => EInvoiceFormat::KrEtax,
            'cn-fapiao' => EInvoiceFormat::CnFapiao,
            'ph-eis' => EInvoiceFormat::PhEis,
            'vn-einvoice' => EInvoiceFormat::VnEinvoice,
            'pdf-only', 'us-pdf', 'ca-pdf', 'uk-pdf', 'au-pdf', 'nz-pdf', 'sa-efiling' => EInvoiceFormat::None,
            default => null,
        };
    }

    public static function formatAmount(float $amount, string $locale, string $currencyCode): string
    {
        $fmt = new NumberFormatter($locale, NumberFormatter::DECIMAL);
        $fmt->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 2);
        $fmt->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);

        return $fmt->format($amount).' '.$currencyCode;
    }
}
