# Contatos, Responsáveis e Familiares

O módulo de contatos do paciente controla familiares, responsáveis legais, responsáveis financeiros, cuidadores, acompanhantes autorizados e contatos de emergência sem expor dados sensíveis fora do painel autorizado.

## Arquitetura

- Tabela principal: `patient_contacts`
- Model: `App\Modules\Clinical\Models\PatientContact`
- Controller: `PatientContactController`
- Services: `PatientContactService`, `PatientContactSearchService`, `PatientContactAuthorizationService`
- Rotas: `/clinical/patients/{patient}/contacts`

Cada contato pertence a um paciente e a uma unidade, respeitando `unit.context` e policies.

## Regras

- Apenas um contato principal ativo por paciente.
- Contatos de emergência, responsáveis legais, financeiros, cuidadores e acompanhantes podem coexistir.
- Contatos inativos não podem ser definidos como principais.
- `contact_allowed = false` impede sugestão de comunicação.
- `sensitive_notes` exige `patient_contacts.view_sensitive_notes` e gera auditoria ao ser visualizado.
- Autorizações de informação clínica, financeira, retirada de documentos e procedimentos exigem `patient_contacts.manage_authorizations`.

## Permissões

- `patient_contacts.view`
- `patient_contacts.create`
- `patient_contacts.update`
- `patient_contacts.activate`
- `patient_contacts.deactivate`
- `patient_contacts.set_primary`
- `patient_contacts.view_sensitive_notes`
- `patient_contacts.manage_authorizations`

## Timeline e Auditoria

Eventos relevantes são enviados ao histórico clínico consolidado:

- contato criado
- contato atualizado
- contato principal alterado
- contato desativado
- autorizações críticas alteradas

A auditoria registra criação, atualização, ativação, desativação, alteração de principal, visualização de notas sensíveis e tentativas bloqueadas com `patient_id`, `contact_id`, `unit_id`, parentesco e tipo de contato.

## Notificações

O sistema notifica eventos relevantes sem excesso: mudança de contato principal, alteração de autorizações críticas e desativação de contato de emergência.

## LGPD

As autorizações são explícitas por canal de informação. Dados sensíveis devem permanecer em `sensitive_notes` e não devem ser enviados por email, toast ou notificações com conteúdo clínico detalhado.

## Uso

```php
$contact = app(PatientContactService::class)->create($patient, [
    'full_name' => 'Maria Silva',
    'relationship_type' => 'mother',
    'contact_type' => 'family',
    'is_emergency_contact' => true,
], auth()->user(), request());
```
