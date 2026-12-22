<?php

namespace App\Enums;

enum TicketCategory: string
{
    case Billing = 'billing';
    case Bug = 'bug';
    case Account = 'account';
    case FeatureRequest = 'feature_request';
    case Other = 'other';

    public function label(): string
    {
        return str_replace('_', ' ', $this->value);
    }
}
