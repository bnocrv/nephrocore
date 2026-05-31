# Gestão de Pacientes

## Diagnósticos

O perfil do paciente exibe seção de diagnósticos com principal, base nefrológica, hipóteses, ativos e alertas. A gestão detalhada fica em `/clinical/patients/{patient}/diagnoses`.

O módulo de pacientes é a primeira fundação clínica real do NephroCore. Ele mantém cadastro administrativo e dados clínicos iniciais sem implementar prontuário completo, sessões HD, exames ou faturamento.

## Model

O model modular é `App\Modules\Clinical\Models\Patient` e usa a tabela `patients`, preservando compatibilidade com estruturas legadas. Ele inclui `SoftDeletes`, `Auditable` e `BelongsToUnit`.

Campos principais:

- identificação: `uuid`, `unit_id`, `registration_number`
- pessoais: nome, nascimento, sexo, CPF, RG, filiação
- contato e endereço
- clínicos iniciais: tipo sanguíneo, RH, peso, altura, alergias, comorbidades
- status: `active`, `inactive`, `transferred`, `deceased`
- LGPD e emergência

## Matrícula

A matrícula é gerada por `PatientRegistrationService` no formato:

```text
NCR-2026-000001
```

A sequência é única, anual e preparada para evolução multiunidade.

## Permissões

- `patients.view`
- `patients.create`
- `patients.update`
- `patients.activate`
- `patients.deactivate`
- `patients.transfer`
- `patients.mark_deceased`

Master possui todas. Administrador e médico cadastram e editam. Enfermeiro visualiza e atualiza. Auditor visualiza. Operador visualiza e cadastra.

## Multiunidade

Pacientes pertencem a uma unidade por `unit_id`. A busca respeita `current_unit_id` quando presente. A policy bloqueia acesso fora da unidade quando o schema multiunidade completo está disponível.

## Auditoria e LGPD

Criação, atualização, ativação, desativação, transferência e óbito são auditados com `patient_id`, `unit_id` e `registration_number`. Dados sensíveis extensos devem permanecer em observações clínicas futuras, não em notificações.

## Notificações

Eventos relevantes disparam notificações clínicas:

- paciente cadastrado
- paciente transferido
- óbito registrado

## Integrações Futuras

O cadastro prepara vínculo futuro com prontuário, evoluções, exames, prescrições, sessões HD, convênios e faturamento sem implementar esses módulos neste prompt.

## Convênios

A tela do paciente exibe "Convênios e Cobertura", com convênio principal, planos ativos, vigência, cobertura HD e ação para vincular convênio.

## Documentos

A tela do paciente exibe "Documentos do Paciente", com totais, pendências, vencimentos, aprovados e últimos documentos.
Uploads são privados em `storage/app/private/patient-documents` e downloads passam por autorização.

## Timeline Clínica

A tela do paciente exibe "Histórico Clínico Consolidado", com últimos eventos, críticos, alertas e fixados da tabela `patient_timeline_events`.

## Contatos e Responsáveis

O cadastro do paciente agora possui a seção "Contatos e Responsáveis", alimentada por `patient_contacts`. Ela consolida contato principal, contatos de emergência, responsáveis legais, responsáveis financeiros, cuidadores e acompanhantes autorizados, com autorizações LGPD por tipo de informação.
# Atualização: Perfil Clínico

O cadastro do paciente agora se integra ao módulo de comorbidades, alergias e fatores de risco por meio das relações `clinicalConditions`, `allergies` e `riskFactors`. A tela do paciente exibe a seção "Perfil Clínico" com alertas, isolamento, anticoagulação, condições crônicas e alergias críticas.

# Atualização: Portal do Paciente

A tela do paciente inclui a seção "Portal do Paciente" para criar conta, enviar convite, resetar acesso, desativar e acompanhar último login/aceite de termos. O portal usa conta separada em `patient_portal_accounts`.
# Agenda e Consultas

A tela do paciente exibe próximas consultas, histórico recente, faltas, retornos pendentes e atalho para agendamento médico integrado ao prontuário.
