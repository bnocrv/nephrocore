# Faturamento SUS Enterprise

O módulo SUS organiza competências, APACs, produção HD, BPAs, faturamentos, validações, exportações preparadas e glosas auditáveis por unidade.

## Fluxo operacional

1. Abra uma competência mensal.
2. Cadastre a APAC do paciente com vigência, procedimento e limite de sessões.
3. Ao concluir uma sessão HD, o observer tenta vinculá-la automaticamente à APAC válida.
4. Gere BPA para consolidar procedimentos aprovados e faturamento para preparar itens APAC/SIA.
5. Valide o faturamento. Duplicidades, códigos inválidos e produção sem paciente geram glosa potencial.
6. Exporte somente itens validados.

## Integrações

- HD: sessões concluídas alimentam APAC; sessão cancelada não entra em produção; ausência de APAC válida gera alerta auditado.
- Paciente: models expõem APACs e glosas relacionadas.
- Financeiro: `total_amount` oferece previsão de receita SUS e valor potencialmente glosado sem lançar movimentação bancária.
- Dashboard: competências abertas, sessões faturadas e pendentes, APACs vencendo, glosas e receita estimada.

## Exportação preparada

A exportação cria JSON versionado em `storage/app/private/exports/sus`. O artefato possui `official_layout=false`. Ele não afirma compatibilidade com layout oficial SIA/SUS até que versão, regras locais e homologação sejam parametrizadas.

## Auditoria e permissões

Abertura e fechamento de competência, criação e alteração de APAC, vínculo de sessão, BPA, faturamento, validação, exportação, detecção e resolução de glosa são auditados. As permissões `sus.*`, `sus_competencies.*`, `sus_apacs.*`, `sus_bpas.*`, `sus_billings.*` e `sus_glosses.*` limitam operação por perfil.

## Limitações atuais

AIH está preparada como tipo estrutural. Layout oficial, transmissão, retorno governamental, tabela SIGTAP versionada e integração bancária não são simulados nem inventados.
# Integração financeira estratégica

Os totais de faturamento e glosas SUS alimentam receita por fonte pagadora, DRE avançada e KPIs financeiros sem duplicação de dados.
