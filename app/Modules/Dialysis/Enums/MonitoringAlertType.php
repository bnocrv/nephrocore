<?php

namespace App\Modules\Dialysis\Enums;

enum MonitoringAlertType: string
{
    case VitalSign = 'vital_sign';
    case BloodPressure = 'blood_pressure';
    case HeartRate = 'heart_rate';
    case Temperature = 'temperature';
    case Glucose = 'glucose';
    case MachineAlarm = 'machine_alarm';
    case PressureAlarm = 'pressure_alarm';
    case ConductivityAlarm = 'conductivity_alarm';
    case UltrafiltrationAlarm = 'ultrafiltration_alarm';
    case PrescriptionDeviation = 'prescription_deviation';
    case ManualAlert = 'manual_alert';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VitalSign => 'Sinal vital',
            self::BloodPressure => 'Pressão arterial',
            self::HeartRate => 'Frequência cardíaca',
            self::Temperature => 'Temperatura',
            self::Glucose => 'Glicemia',
            self::MachineAlarm => 'Alarme da máquina',
            self::PressureAlarm => 'Pressão da máquina',
            self::ConductivityAlarm => 'Condutividade',
            self::UltrafiltrationAlarm => 'Ultrafiltração',
            self::PrescriptionDeviation => 'Desvio de prescrição',
            self::ManualAlert => 'Alerta manual',
            self::Other => 'Outro',
        };
    }
}
