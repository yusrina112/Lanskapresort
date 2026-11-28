<?php

namespace App\Enums;

enum PaymentType: string
{
    case Cash = 'cash';               // bayar lunas sekali
    case Installment = 'installment'; // DP + cicilan
}
