<?php

namespace App\Enums;

enum Country: string
{
    case AE = 'AE';
    case AT = 'AT';
    case AU = 'AU';
    case BE = 'BE';
    case BR = 'BR';
    case CA = 'CA';
    case CH = 'CH';
    case CN = 'CN';
    case CZ = 'CZ';
    case DE = 'DE';
    case DK = 'DK';
    case ES = 'ES';
    case FR = 'FR';
    case HK = 'HK';
    case ID = 'ID';
    case IE = 'IE';
    case IN = 'IN';
    /** International / worldwide (ISO 3166-1 user-assigned XX — not tied to one jurisdiction). */
    case INTL = 'XX';
    case IT = 'IT';
    case JP = 'JP';
    case KR = 'KR';
    case MX = 'MX';
    case MY = 'MY';
    case NL = 'NL';
    case NO = 'NO';
    case NZ = 'NZ';
    case PH = 'PH';
    case PL = 'PL';
    case PT = 'PT';
    case SA = 'SA';
    case SE = 'SE';
    case SG = 'SG';
    case TH = 'TH';
    case TW = 'TW';
    case UK = 'UK';
    case US = 'US';
    case VN = 'VN';
}
