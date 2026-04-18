<?php

namespace App\Enums;

enum PortalCategory: string
{
    case Telecom = 'telecom';
    case Hosting = 'hosting';
    case Cloud = 'cloud';
    case Saas = 'saas';
    case Energy = 'energy';
    case Insurance = 'insurance';
    case Ecommerce = 'ecommerce';
    case Government = 'government';
    case Shipping = 'shipping';
    case Payment = 'payment';
    case Travel = 'travel';
    /** Web-to-print / online print shops (invoices in customer account). */
    case Print = 'print';
    /** Ride-hailing, mobility & related corporate portals (e.g. Grab for Business). */
    case Mobility = 'mobility';
}
