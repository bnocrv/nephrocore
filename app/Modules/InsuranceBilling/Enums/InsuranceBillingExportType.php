<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceBillingExportType: string
{
    case XmlTissPrepared = 'xml_tiss_prepared';
    case InternalJson = 'internal_json';
    case Csv = 'csv';
    case PdfSummary = 'pdf_summary';

    public function label(): string
    {
        return match ($this) {
            self::XmlTissPrepared => 'XML TISS preparado', self::InternalJson => 'JSON interno', self::Csv => 'CSV', self::PdfSummary => 'Resumo PDF',
        };
    }
}
