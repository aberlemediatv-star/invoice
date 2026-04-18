<?php

namespace App\Services\BuchhaltungsButler;

use App\Enums\InvoiceDirection;
use App\Models\BuchhaltungsbutlerConnection;
use App\Models\Invoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BuchhaltungsButlerService
{
    /**
     * Upload the invoice PDF as a receipt (Beleg) in BuchhaltungsButler.
     *
     * @return array{id_by_customer: string, filename: string}
     */
    public function uploadReceipt(BuchhaltungsbutlerConnection $connection, Invoice $invoice): array
    {
        if (! $invoice->pdf_path) {
            throw new RuntimeException(__('This invoice has no PDF file to upload.'));
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($invoice->pdf_path)) {
            throw new RuntimeException(__('The invoice PDF file is missing on the server.'));
        }

        $absolutePath = $disk->path($invoice->pdf_path);
        $uploadName = $this->safePdfFilename($invoice);
        $type = $this->receiptType($invoice);

        $payload = [
            'api_key' => $connection->api_key,
            'type' => $type,
        ];

        if ($invoice->supplier_name) {
            $payload['counterparty'] = Str::limit(trim((string) $invoice->supplier_name), 255, '');
        }

        if ($invoice->invoice_number) {
            $payload['invoice_number'] = Str::limit((string) $invoice->invoice_number, 60, '');
        }

        if ($invoice->issued_at) {
            $payload['date'] = $invoice->issued_at->format('Y-m-d');
        }

        $amount = $invoice->amount !== null ? (float) $invoice->amount : null;
        if ($amount !== null && abs($amount) > 0.00001) {
            $payload['amount'] = round($amount, 2);
        }

        if (strtoupper((string) $invoice->currency_code) === 'EUR') {
            $payload['currency'] = 'EUR';
        }

        if ($invoice->due_at) {
            $payload['date_payment_due'] = $invoice->due_at->format('Y-m-d');
        }

        $url = $this->endpoint('/receipts/upload');

        $response = Http::withBasicAuth($connection->api_client, $connection->api_secret)
            ->timeout(120)
            ->attach('file', file_get_contents($absolutePath) ?: '', $uploadName, ['Content-Type' => 'application/pdf'])
            ->post($url, $payload);

        if (! $response->successful()) {
            Log::error('BuchhaltungsButler upload failed', [
                'invoice_id' => $invoice->id,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 800),
            ]);
            throw new RuntimeException(
                __('BuchhaltungsButler API error (:status): :body', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 200),
                ])
            );
        }

        $data = $response->json();
        if (! ($data['success'] ?? false)) {
            throw new RuntimeException(__('BuchhaltungsButler returned an unsuccessful response.'));
        }

        $idByCustomer = isset($data['id_by_customer']) ? (string) $data['id_by_customer'] : '';
        $filename = isset($data['filename']) ? (string) $data['filename'] : '';

        if ($idByCustomer === '' || $filename === '') {
            throw new RuntimeException(__('BuchhaltungsButler response missing receipt identifiers.'));
        }

        $invoice->update([
            'metadata' => array_merge($invoice->metadata ?? [], [
                'bb_id_by_customer' => $idByCustomer,
                'bb_receipt_filename' => $filename,
                'bb_synced_at' => now()->toIso8601String(),
            ]),
        ]);

        return [
            'id_by_customer' => $idByCustomer,
            'filename' => $filename,
        ];
    }

    private function endpoint(string $path): string
    {
        return config('buchhaltungsbutler.base_url').$path;
    }

    private function receiptType(Invoice $invoice): string
    {
        $direction = $invoice->invoice_direction ?? InvoiceDirection::Eingang;
        $amount = $invoice->amount !== null ? (float) $invoice->amount : 0.0;

        if ($direction === InvoiceDirection::Ausgang) {
            return $amount < 0 ? 'credit outbound' : 'invoice outbound';
        }

        return $amount < 0 ? 'credit inbound' : 'invoice inbound';
    }

    private function safePdfFilename(Invoice $invoice): string
    {
        $base = $invoice->invoice_number
            ? preg_replace('/[^a-zA-Z0-9._-]+/', '-', (string) $invoice->invoice_number)
            : 'invoice-'.$invoice->id;
        $base = trim((string) $base, '-.') ?: 'invoice-'.$invoice->id;

        return Str::limit($base, 80, '').'.pdf';
    }
}
