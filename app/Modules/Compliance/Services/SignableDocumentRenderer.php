<?php

namespace App\Modules\Compliance\Services;

use Illuminate\Database\Eloquent\Model;

class SignableDocumentRenderer
{
    public function render(Model $signable): string
    {
        $payload = [
            'type' => $signable->getMorphClass(),
            'id' => $signable->getKey(),
            'attributes' => collect($signable->getAttributes())->except(['updated_at', 'deleted_at'])->all(),
            'rendered_at' => now()->toIso8601String(),
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function titleFor(Model $signable): string
    {
        return match (true) {
            isset($signable->title) && filled($signable->title) => (string) $signable->title,
            isset($signable->prescription_number) => 'Prescrição '.$signable->prescription_number,
            isset($signable->note_number) => 'Evolução '.$signable->note_number,
            isset($signable->request_number) => 'Solicitação '.$signable->request_number,
            default => class_basename($signable).' #'.$signable->getKey(),
        };
    }
}
