<?php

namespace App\Modules\Sus\Services;

class SusProcedureService
{
    public function normalize(string $code): string
    {
        return preg_replace('/\D/', '', $code) ?: $code;
    }

    public function isValid(string $code): bool
    {
        return strlen($this->normalize($code)) >= 8;
    }

    public function amountFor(string $code, ?float $amount = null): float
    {
        return round($amount ?? 0, 2);
    }

    public function exportRecord(array $data): array
    {
        return ['procedure_code' => $this->normalize((string) $data['procedure_code']), 'quantity' => (int) ($data['quantity'] ?? 1), 'amount' => $this->amountFor((string) $data['procedure_code'], isset($data['amount']) ? (float) $data['amount'] : null)];
    }
}
