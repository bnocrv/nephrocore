<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Patient;
use Illuminate\Validation\ValidationException;

class PatientRegistrationService
{
    public function generate(?int $unitId = null): string
    {
        $year = now()->format('Y');
        $last = Patient::query()
            ->where('registration_number', 'like', "NCR-{$year}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('registration_number');

        $next = $last ? ((int) substr($last, -6)) + 1 : 1;

        do {
            $registration = sprintf('NCR-%s-%06d', $year, $next++);
        } while (Patient::query()->where('registration_number', $registration)->exists());

        return $registration;
    }

    public function validateDuplicate(array $data, ?Patient $ignore = null): void
    {
        $cpf = $this->onlyDigits($data['cpf'] ?? null);

        if ($cpf && Patient::query()->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))->where('cpf', $cpf)->exists()) {
            throw ValidationException::withMessages(['cpf' => 'Já existe paciente com este CPF.']);
        }
    }

    public function validCpf(?string $cpf): bool
    {
        $cpf = $this->onlyDigits($cpf);

        if (! $cpf || strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public function prepare(array $data): array
    {
        $data['cpf'] = $this->onlyDigits($data['cpf'] ?? null);
        $data['phone'] = $this->onlyDigits($data['phone'] ?? null);
        $data['mobile_phone'] = $this->onlyDigits($data['mobile_phone'] ?? null);
        $data['emergency_contact_phone'] = $this->onlyDigits($data['emergency_contact_phone'] ?? null);
        $data['zipcode'] = $this->onlyDigits($data['zipcode'] ?? null);
        $data['country'] ??= 'BR';

        return $data;
    }

    private function onlyDigits(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }
}
