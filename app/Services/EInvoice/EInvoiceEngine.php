<?php

namespace App\Services\EInvoice;

use App\Services\EInvoice\Parsers\EdiX12Parser;
use App\Services\EInvoice\Parsers\PeppolUblParser;
use App\Services\EInvoice\Parsers\ThaiEtaxParser;

/**
 * Routes binary payloads to format-specific parsers (extend with detection logic).
 */
class EInvoiceEngine
{
    public function __construct(
        protected PeppolUblParser $peppol,
        protected ThaiEtaxParser $thai,
        protected EdiX12Parser $edi
    ) {}

    public function peppol(): PeppolUblParser
    {
        return $this->peppol;
    }

    public function thai(): ThaiEtaxParser
    {
        return $this->thai;
    }

    public function edi(): EdiX12Parser
    {
        return $this->edi;
    }
}
