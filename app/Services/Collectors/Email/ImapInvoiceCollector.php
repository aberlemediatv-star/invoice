<?php

namespace App\Services\Collectors\Email;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Models\Portal;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Generic IMAP inbox collector: connects to a mailbox, searches for PDF attachments
 * in messages matching sender patterns, and yields them as invoices.
 *
 * Credentials:
 *   imap_host, imap_port, email, password
 *   Optional: imap_encryption (ssl/tls/none), sender_filter, folder (default INBOX)
 *
 * Requires PHP ext-imap.
 */
class ImapInvoiceCollector extends BaseCollector
{
    public function key(): string
    {
        return 'email_imap';
    }

    public function name(): string
    {
        return 'E-Mail (IMAP inbox)';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }

    public function requiredCredentialKeys(): array
    {
        return ['imap_host', 'email', 'password'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        if (! function_exists('imap_open')) {
            throw UnimplementedCollectorException::phpExtensionRequired('imap');
        }

        $creds = $this->credentials($portal);
        $host = $creds['imap_host'] ?? '';
        $port = (int) ($creds['imap_port'] ?? 993);
        $email = $creds['email'] ?? '';
        $password = $creds['password'] ?? '';
        $encryption = $creds['imap_encryption'] ?? 'ssl';
        $folder = $creds['folder'] ?? 'INBOX';
        $senderFilter = $creds['sender_filter'] ?? '';

        if ($host === '' || $email === '' || $password === '') {
            throw UnimplementedCollectorException::missingCredentials('imap_host, email, password');
        }

        $flags = match ($encryption) {
            'ssl' => '/imap/ssl/validate-cert',
            'tls' => '/imap/tls',
            'none', '' => '/imap/notls',
            default => '/imap/ssl',
        };

        $mailbox = "{{$host}:{$port}{$flags}}{$folder}";

        $inbox = @imap_open($mailbox, $email, $password);

        if ($inbox === false) {
            $err = imap_last_error() ?: 'unknown IMAP error';
            Log::warning('IMAP open failed', [
                'portal_id' => $portal->id,
                'host' => $host,
                'error' => $err,
            ]);

            throw UnimplementedCollectorException::apiFailure('IMAP connection failed: '.$err);
        }

        try {
            return $this->searchAndExtract($inbox, $since, $senderFilter);
        } finally {
            imap_close($inbox);
        }
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    private function searchAndExtract($inbox, Carbon $since, string $senderFilter): Collection
    {
        $criteria = 'SINCE "'.$since->format('d-M-Y').'"';
        if ($senderFilter !== '') {
            $criteria .= ' FROM "'.$senderFilter.'"';
        }

        $msgNums = imap_search($inbox, $criteria);
        if ($msgNums === false || $msgNums === []) {
            return collect();
        }

        $results = collect();

        foreach ($msgNums as $msgNum) {
            $structure = imap_fetchstructure($inbox, $msgNum);
            $header = imap_headerinfo($inbox, $msgNum);

            if (! $structure || ! $header) {
                continue;
            }

            $subject = $this->decodeHeader($header->subject ?? '');
            $from = $header->from[0]->mailbox.'@'.$header->from[0]->host ?? 'unknown';
            $date = CarbonImmutable::parse($header->date ?? 'now');

            $pdfs = $this->extractPdfAttachments($inbox, $msgNum, $structure);

            foreach ($pdfs as $i => $pdf) {
                $number = $this->extractInvoiceNumber($subject, $pdf['filename']);
                if ($number === '') {
                    $number = 'IMAP-'.$msgNum.($i > 0 ? "-{$i}" : '');
                }

                $results->push($this->makeInvoice(
                    invoiceNumber: $number,
                    issuedAt: $date,
                    amount: null,
                    currencyCode: 'EUR',
                    pdfBinary: $pdf['content'],
                    metadata: [
                        'seller' => $from,
                        'source' => 'imap',
                        'subject' => $subject,
                        'filename' => $pdf['filename'],
                    ],
                ));
            }
        }

        return $results;
    }

    /**
     * @return list<array{filename: string, content: string}>
     */
    private function extractPdfAttachments($inbox, int $msgNum, object $structure): array
    {
        $pdfs = [];
        $parts = $structure->parts ?? [];

        foreach ($parts as $partIndex => $part) {
            $filename = $this->getPartFilename($part);

            if ($filename === '' || ! str_ends_with(strtolower($filename), '.pdf')) {
                continue;
            }

            $body = imap_fetchbody($inbox, $msgNum, (string) ($partIndex + 1));
            if ($body === false || $body === '') {
                continue;
            }

            $decoded = match ((int) ($part->encoding ?? 0)) {
                3 => base64_decode($body, true),
                4 => quoted_printable_decode($body),
                default => $body,
            };

            if ($decoded === false || strlen($decoded) < 100) {
                continue;
            }

            $pdfs[] = ['filename' => $filename, 'content' => $decoded];
        }

        return $pdfs;
    }

    private function getPartFilename(object $part): string
    {
        if (isset($part->dparameters)) {
            foreach ($part->dparameters as $p) {
                if (strtolower($p->attribute) === 'filename') {
                    return $this->decodeHeader($p->value);
                }
            }
        }

        if (isset($part->parameters)) {
            foreach ($part->parameters as $p) {
                if (strtolower($p->attribute) === 'name') {
                    return $this->decodeHeader($p->value);
                }
            }
        }

        return '';
    }

    private function decodeHeader(string $value): string
    {
        $decoded = imap_mime_header_decode($value);
        $text = '';
        foreach ($decoded as $segment) {
            $text .= $segment->text;
        }

        return trim($text);
    }

    private function extractInvoiceNumber(string $subject, string $filename): string
    {
        if (preg_match('/(?:RE|INV|Invoice|Rechnung)[- #:]*(\d{4,}(?:[-\/]\d+)?)/i', $subject, $m)) {
            return $m[1];
        }

        if (preg_match('/(\d{6,})/', pathinfo($filename, PATHINFO_FILENAME), $m)) {
            return $m[1];
        }

        return '';
    }
}
