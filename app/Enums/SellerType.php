<?php

namespace App\Enums;

enum SellerType: string
{
    case Company = 'company';
    case Bank = 'bank';
    case Individual = 'individual';
    case FinancialInstitution = 'financial_institution';
    case Government = 'government';
    case JudicialAuthority = 'judicial_authority';
}
