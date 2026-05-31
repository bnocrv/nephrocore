<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisMachineProtocol: string
{
    case None = 'none';
    case Serial = 'serial';
    case TcpIp = 'tcp_ip';
    case Hl7 = 'hl7';
    case Proprietary = 'proprietary';
    case TdmsPrepared = 'tdms_prepared';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Nenhum',
            self::Serial => 'Serial',
            self::TcpIp => 'TCP/IP',
            self::Hl7 => 'HL7 preparado',
            self::Proprietary => 'Proprietário',
            self::TdmsPrepared => 'TDMS preparado',
        };
    }
}
