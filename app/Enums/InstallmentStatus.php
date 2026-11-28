<?php

namespace App\Enums;

enum InstallmentStatus: string
{
    case Unpaid = 'unpaid';
    case Overdue = 'overdue';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
