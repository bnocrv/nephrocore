<?php

namespace App\Modules\Sus\Enums;

enum SusGlossType: string
{
    case MissingData = 'missing_data';
    case DuplicateProcedure = 'duplicate_procedure';
    case InvalidProcedure = 'invalid_procedure';
    case AuthorizationExpired = 'authorization_expired';
    case InconsistentProduction = 'inconsistent_production';
    case AttendanceMissing = 'attendance_missing';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::MissingData => 'Dados ausentes',self::DuplicateProcedure => 'Procedimento duplicado',self::InvalidProcedure => 'Procedimento inválido',self::AuthorizationExpired => 'Autorização expirada',self::InconsistentProduction => 'Produção inconsistente',self::AttendanceMissing => 'Presença ausente',self::Other => 'Outro'
        };
    }
}
