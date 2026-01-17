<?php

namespace App\Enums;

enum AuctionType: string
{
    case Judicial = 'judicial';
    case ExtraJudicial = 'extrajudicial';
    case DirectSale = 'direct_sale';
    case Particular = 'particular';
    case Other = 'other';
}
