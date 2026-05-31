@props(['type']) @php($label=\App\Modules\Administration\Enums\HealthcareProfessionalType::tryFrom((string)$type)?->label()??$type)<x-ui.badge variant="info">{{ $label }}</x-ui.badge>
