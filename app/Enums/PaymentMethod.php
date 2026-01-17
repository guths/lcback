<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Fgts = 'fgts';
    case Financing = 'financing';
    case Installments = 'installments';
}
