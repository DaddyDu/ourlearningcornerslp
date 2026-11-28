<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Gcash = 'gcash';
    case Maya = 'maya';
    case Card = 'card';
    case BankTransfer = 'bank_transfer';
}
