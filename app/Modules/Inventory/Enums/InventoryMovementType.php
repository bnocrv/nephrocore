<?php

namespace App\Modules\Inventory\Enums;

enum InventoryMovementType: string
{
    case Entry = 'entry';
    case Exit = 'exit';
    case Transfer = 'transfer';
    case AdjustmentPositive = 'adjustment_positive';
    case AdjustmentNegative = 'adjustment_negative';
    case Consumption = 'consumption';
    case Return = 'return';
    case Disposal = 'disposal';
    case Loss = 'loss';
    case Reservation = 'reservation';
    case ReleaseReservation = 'release_reservation';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada', self::Exit => 'Saída', self::Transfer => 'Transferência', self::AdjustmentPositive => 'Ajuste positivo', self::AdjustmentNegative => 'Ajuste negativo', self::Consumption => 'Consumo', self::Return => 'Devolução', self::Disposal => 'Descarte', self::Loss => 'Perda', self::Reservation => 'Reserva', self::ReleaseReservation => 'Liberação de reserva'
        };
    }
}
