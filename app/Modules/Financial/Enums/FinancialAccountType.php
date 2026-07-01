<?php

namespace App\Modules\Financial\Enums;

enum FinancialAccountType: string
{
    case Checking = 'checking';
    case Savings = 'savings';
    case Cash = 'cash';
    case Investment = 'investment';
    case DigitalWallet = 'digital_wallet';

    public function label(): string
    {
        return match ($this) {
            self::Checking => 'Conta corrente',self::Savings => 'Poupança',self::Cash => 'Caixa',self::Investment => 'Investimento',self::DigitalWallet => 'Carteira digital'
        };
    }
}
