<?php

namespace App\Modules\Financial\Enums;

enum FinancialReportFormat: string
{
    case Html = 'html';
    case PdfPrepared = 'pdf_prepared';
    case Csv = 'csv';
    case XlsxPrepared = 'xlsx_prepared';

    public function label(): string
    {
        return match ($this) {
            self::Html => 'HTML',self::PdfPrepared => 'PDF preparado',self::Csv => 'CSV',self::XlsxPrepared => 'XLSX preparado'
        };
    }
}
