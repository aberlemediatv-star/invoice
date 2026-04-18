<?php

namespace App\Services\Export;

use App\Services\Export\Contracts\AccountingCsvExporter;
use InvalidArgumentException;

final class AccountingCsvExportRegistry
{
    /** @var array<string, class-string<AccountingCsvExporter>> */
    private const FORMATS = [
        'xero' => XeroBillsCsvExporter::class,
        'lexoffice' => LexofficeCsvExporter::class,
        'lexware' => LexwareCsvExporter::class,
        'sage' => SageCsvExporter::class,
        'sage_intacct' => SageIntacctCsvExporter::class,
        'sage_50' => Sage50CsvExporter::class,
        'sage_200' => Sage200CsvExporter::class,
        'quickbooks_desktop' => QuickBooksDesktopCsvExporter::class,
        'freeagent' => FreeAgentCsvExporter::class,
        'moneybird' => MoneybirdCsvExporter::class,
        'bexio' => BexioCsvExporter::class,
        'universal' => UniversalAccountingCsvExporter::class,
    ];

    /**
     * @return list<string>
     */
    public static function formats(): array
    {
        return array_keys(self::FORMATS);
    }

    public static function resolve(string $format): AccountingCsvExporter
    {
        $key = strtolower($format);
        if (! isset(self::FORMATS[$key])) {
            throw new InvalidArgumentException("Unknown accounting export format [{$format}].");
        }

        $class = self::FORMATS[$key];

        return app($class);
    }
}
