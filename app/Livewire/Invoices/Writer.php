<?php

namespace App\Livewire\Invoices;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Services\Invoices\CountryInvoiceConfig;
use App\Services\Invoices\InvoiceNumberingService;
use App\Services\Invoices\OutgoingInvoiceWriterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Component;
use Livewire\WithFileUploads;

class Writer extends Component
{
    use WithFileUploads;

    public string $invoice_number = '';

    public string $customer_search = '';

    public ?int $customer_id = null;

    public string $customer_name = '';

    public string $customer_tax_id = '';

    public string $customer_country_code = '';

    public string $customer_address_line1 = '';

    public string $customer_address_line2 = '';

    public string $customer_address_postal_code = '';

    public string $customer_address_city = '';

    public string $customer_address_state = '';

    public string $customer_address_country = '';

    public string $buyer_reference = '';

    /** @var array<int, array{description: string, quantity: string, unit_price: string, tax_rate_percent: string, tax_category: string}> */
    public array $lines = [];

    public string $issued_at = '';

    public string $due_at = '';

    public string $currency_code = 'EUR';

    public string $language = 'en';

    public string $legislation = 'peppol-ubl';

    public string $output_format = 'both';

    public bool $remove_logo = false;

    public $logo = null;

    public bool $create_new_customer = false;

    public function mount(): void
    {
        $this->issued_at = now()->toDateString();
        $this->addLine();

        $companyId = auth()->user()?->current_company_id;
        if (! $companyId) {
            return;
        }

        $company = Company::query()->with('baseCurrency')->find($companyId);
        if ($company) {
            $this->currency_code = $company->baseCurrency?->code ?? 'EUR';
            $supported = config('app.supported_locales', ['en']);
            $this->language = in_array($company->default_locale, $supported, true) ? $company->default_locale : 'en';

            $numbering = app(InvoiceNumberingService::class);
            $this->invoice_number = $numbering->previewNext($company, (int) date('Y'));
        }
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'description' => '',
            'quantity' => '1',
            'unit_price' => '',
            'tax_rate_percent' => '19.00',
            'tax_category' => 'S',
        ];
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) <= 1) {
            return;
        }
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function selectCustomer(int $customerId): void
    {
        $companyId = auth()->user()?->current_company_id;
        $customer = Customer::query()
            ->where('company_id', $companyId)
            ->find($customerId);

        if (! $customer) {
            return;
        }

        $this->customer_id = $customer->id;
        $this->customer_name = $customer->name;
        $this->customer_tax_id = (string) $customer->tax_id;
        $this->customer_country_code = (string) $customer->country_code;
        $this->customer_search = $customer->name;
        $this->create_new_customer = false;

        $address = is_array($customer->address) ? $customer->address : [];
        $this->customer_address_line1 = (string) ($address['line1'] ?? '');
        $this->customer_address_line2 = (string) ($address['line2'] ?? '');
        $this->customer_address_postal_code = (string) ($address['postal_code'] ?? '');
        $this->customer_address_city = (string) ($address['city'] ?? '');
        $this->customer_address_state = (string) ($address['state'] ?? '');
        $this->customer_address_country = (string) ($address['country'] ?? '');
    }

    public function clearCustomer(): void
    {
        $this->customer_id = null;
        $this->customer_name = '';
        $this->customer_tax_id = '';
        $this->customer_country_code = '';
        $this->customer_search = '';
        $this->customer_address_line1 = '';
        $this->customer_address_line2 = '';
        $this->customer_address_postal_code = '';
        $this->customer_address_city = '';
        $this->customer_address_state = '';
        $this->customer_address_country = '';
        $this->create_new_customer = false;
    }

    public function save(OutgoingInvoiceWriterService $writer, InvoiceNumberingService $numbering): void
    {
        $companyId = auth()->user()?->current_company_id;
        if (! $companyId) {
            $this->addError('invoice_number', __('Select a company first (Companies).'));

            return;
        }
        $company = Company::query()->with('baseCurrency')->findOrFail($companyId);

        $this->validate([
            'invoice_number' => ['required', 'string', 'max:128'],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'customer_name' => ['required', 'string', 'max:255'],
            'issued_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'currency_code' => ['required', 'string', 'size:3'],
            'language' => ['required', 'string', 'in:'.implode(',', CountryInvoiceConfig::languageKeys())],
            'legislation' => ['required', 'string', 'in:'.implode(',', CountryInvoiceConfig::legislationKeys())],
            'output_format' => ['required', 'string', 'in:pdf,einvoice,both'],
            'logo' => ['nullable', File::types(['png', 'jpg', 'jpeg', 'webp'])->max(512)],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:500'],
            'lines.*.quantity' => ['required', 'string', 'max:20'],
            'lines.*.unit_price' => ['required', 'string', 'max:40'],
            'lines.*.tax_rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_category' => ['required', 'string', 'in:S,Z,E,AE,K,G,O,L,M'],
        ]);

        $parsedLines = [];
        foreach ($this->lines as $i => $line) {
            $qty = $this->parseAmount($line['quantity']);
            $price = $this->parseAmount($line['unit_price']);
            if ($qty === null || $qty <= 0) {
                $this->addError("lines.{$i}.quantity", __('Enter a valid positive quantity.'));

                return;
            }
            if ($price === null) {
                $this->addError("lines.{$i}.unit_price", __('Enter a valid price.'));

                return;
            }
            $parsedLines[] = [
                'description' => $line['description'],
                'quantity' => $qty,
                'unit_price' => $price,
                'tax_rate_percent' => (float) $line['tax_rate_percent'],
                'tax_category' => $line['tax_category'],
            ];
        }

        $allocated = $numbering->allocateNext($company, (int) date('Y', strtotime($this->issued_at)));

        $settings = is_array($company->settings) ? $company->settings : [];
        $logoPath = (string) ($settings['invoice_logo_path'] ?? '');
        if ($this->logo) {
            if ($logoPath !== '' && Storage::disk('local')->exists($logoPath)) {
                Storage::disk('local')->delete($logoPath);
            }
            $ext = strtolower((string) $this->logo->getClientOriginalExtension());
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $ext = 'png';
            }
            $logoPath = 'company-logos/'.$companyId.'/'.Str::uuid().'.'.$ext;
            Storage::disk('local')->put($logoPath, $this->logo->getContent());
            $settings['invoice_logo_path'] = $logoPath;
        } elseif ($this->remove_logo && $logoPath !== '') {
            if (Storage::disk('local')->exists($logoPath)) {
                Storage::disk('local')->delete($logoPath);
            }
            unset($settings['invoice_logo_path']);
            $logoPath = '';
        }
        $company->update(['settings' => $settings]);

        $customerId = $this->customer_id;
        if ($this->create_new_customer && ! $customerId && $this->customer_name !== '') {
            $newCustomer = Customer::query()->create([
                'company_id' => $companyId,
                'name' => $this->customer_name,
                'tax_id' => $this->customer_tax_id ?: null,
                'country_code' => $this->customer_country_code ?: null,
                'email' => null,
                'address' => [
                    'line1' => $this->customer_address_line1,
                    'line2' => $this->customer_address_line2,
                    'postal_code' => $this->customer_address_postal_code,
                    'city' => $this->customer_address_city,
                    'state' => $this->customer_address_state,
                    'country' => $this->customer_address_country,
                ],
            ]);
            $customerId = $newCustomer->id;
        }

        $invoice = $writer->create($company, [
            'invoice_number' => $allocated['invoice_number'],
            'invoice_sequence' => $allocated['invoice_sequence'],
            'customer_id' => $customerId,
            'customer_name' => $this->customer_name,
            'customer_tax_id' => $this->customer_tax_id ?: null,
            'customer_country_code' => $this->customer_country_code ?: null,
            'customer_address' => [
                'line1' => $this->customer_address_line1,
                'line2' => $this->customer_address_line2,
                'postal_code' => $this->customer_address_postal_code,
                'city' => $this->customer_address_city,
                'state' => $this->customer_address_state,
                'country' => $this->customer_address_country,
            ],
            'lines' => $parsedLines,
            'issued_at' => $this->issued_at,
            'due_at' => $this->due_at !== '' ? $this->due_at : null,
            'currency_code' => strtoupper($this->currency_code),
            'language' => $this->language,
            'legislation' => $this->legislation,
            'output_format' => $this->output_format,
            'logo_path' => $logoPath !== '' ? $logoPath : null,
            'buyer_reference' => $this->buyer_reference ?: null,
        ]);

        $this->resetForm($company);

        session()->flash('status', __('Outgoing invoice created: :number', ['number' => $invoice->invoice_number]));
    }

    private function resetForm(Company $company): void
    {
        $this->clearCustomer();
        $this->buyer_reference = '';
        $this->due_at = '';
        $this->logo = null;
        $this->remove_logo = false;
        $this->lines = [];
        $this->addLine();
        $this->issued_at = now()->toDateString();

        $numbering = app(InvoiceNumberingService::class);
        $this->invoice_number = $numbering->previewNext($company, (int) date('Y'));
    }

    private function parseAmount(string $raw): ?float
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $raw = str_replace(["\xc2\xa0", ' ', "'"], ['', '', ''], $raw);
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,6})$/', $raw)) {
            $raw = str_replace(['.', ','], ['', '.'], $raw);
        } elseif (preg_match('/^\d{1,3}(,\d{3})*(\.\d{1,6})$/', $raw)) {
            $raw = str_replace(',', '', $raw);
        } else {
            $raw = str_replace(',', '.', $raw);
        }

        return is_numeric($raw) ? round((float) $raw, 4) : null;
    }

    public function render(): View
    {
        $companyId = auth()->user()?->current_company_id;
        $recent = collect();
        $logoPath = null;
        $customers = collect();

        if ($companyId) {
            $recent = Invoice::query()
                ->where('company_id', $companyId)
                ->where('invoice_direction', 'ausgang')
                ->latest('id')
                ->limit(10)
                ->get();

            $company = Company::query()->find($companyId);
            $settings = is_array($company?->settings) ? $company->settings : [];
            $logoPath = $settings['invoice_logo_path'] ?? null;

            if ($this->customer_search !== '' && strlen($this->customer_search) >= 2 && ! $this->customer_id) {
                $customers = Customer::query()
                    ->where('company_id', $companyId)
                    ->where('name', 'like', '%'.$this->customer_search.'%')
                    ->orderBy('name')
                    ->limit(10)
                    ->get();
            }
        }

        return view('livewire.invoices.writer', [
            'recent' => $recent,
            'logoPath' => $logoPath,
            'customers' => $customers,
            'availableLanguages' => CountryInvoiceConfig::languages(),
            'availableLegislations' => CountryInvoiceConfig::legislations(),
        ]);
    }
}
