<?php

namespace App\Modules\Clinical\Enums;

enum ExamAttachmentType: string
{
    case LaboratoryReport = 'laboratory_report';
    case Image = 'image';
    case PdfReport = 'pdf_report';
    case ExternalDocument = 'external_document';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::LaboratoryReport => 'Laudo laboratorial',
            self::Image => 'Imagem',
            self::PdfReport => 'Laudo PDF',
            self::ExternalDocument => 'Documento externo',
            self::Other => 'Outro',
        };
    }
}
