<?php

namespace App\Enums;

enum EInvoiceFormat: string
{
    case Zugferd = 'zugferd';
    case XRechnung = 'xrechnung';
    case PeppolUbl = 'peppol-ubl';
    case Cii = 'cii';
    case FatturaPa = 'fatturapa';
    case FacturaE = 'facturae';
    case KSeF = 'ksef';
    case Cfdi = 'cfdi';
    case Nfe = 'nfe';
    case ThaiEtax = 'thai-etax';
    case MyInvois = 'myinvois';
    case EFakturId = 'efaktur-id';
    case Zatca = 'zatca';
    case EFaturaTr = 'efatura-tr';
    case KeTims = 'ke-tims';
    case GstIn = 'gst-in';
    case JpPint = 'jp-pint';
    case KrEtax = 'kr-etax';
    case CnFapiao = 'cn-fapiao';
    case PhEis = 'ph-eis';
    case VnEinvoice = 'vn-einvoice';
    case EdiX12 = 'edi-x12';
    case None = 'none';
}
