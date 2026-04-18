<?php

namespace App\Enums;

/**
 * Buchhaltung: Eingangsrechnung (Kosten / von Lieferanten) vs. Ausgangsrechnung (Umsatz / an Kunden).
 */
enum InvoiceDirection: string
{
    case Eingang = 'eingang';
    case Ausgang = 'ausgang';

    public function label(): string
    {
        return match ($this) {
            self::Eingang => __('Incoming invoice (expense / payable)'),
            self::Ausgang => __('Outgoing invoice (revenue / receivable)'),
        };
    }
}
