# Convênios, Planos e Cobertura

O módulo Billing agora possui a fundação de operadoras, planos e vínculos paciente-convênio.

## Estrutura

- `insurance_providers`: operadoras, dados ANS, TISS e regras operacionais.
- `insurance_plans`: planos, categoria, cobertura, autorização e cobertura HD.
- `patient_insurances`: carteirinha, matrícula, vigência, status e convênio principal do paciente.

## Cobertura

`CoverageValidationService` valida elegibilidade local: vínculo ativo, vigência, operadora ativa, plano ativo, cobertura HD e necessidade de autorização. Não há integração externa real neste prompt.

## Permissões

Operadoras, planos e vínculos usam permissões próprias por CRUD e validação de cobertura. Billing gerencia tudo, médico/enfermeiro/auditor consultam, operador visualiza e cria vínculo.

## Multiunidade

Operadoras e planos podem ser globais ou vinculados a unidade. Vínculo paciente-convênio sempre possui `unit_id`.

## Auditoria e Notificações

Criação/alteração de operadoras, planos, vínculos, troca de principal, desativação e validação de cobertura são auditadas. Notificações são geradas para vínculo criado e plano inativo.

## Faturamento TISS preparado

O módulo `InsuranceBilling` utiliza operadoras, planos e vínculos ativos para montar guias, lotes, exportações XML internas e glosas. O código de autorização preparado permanece em `patient_insurances.authorization_code`. Consulte `docs/INSURANCE_TISS_BILLING.md` para o fluxo e as limitações da integração oficial.
