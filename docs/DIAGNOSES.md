# Gestão de Diagnósticos CID e CIAP

O módulo estrutura diagnósticos do paciente dentro do prontuário eletrônico, com referências controladas CID-10, CIAP-2 e customizadas. A base oficial completa não é importada neste momento.

## Referências Diagnósticas

`diagnostic_code_references` armazena `code_system`, `code`, descrições, categoria, hierarquia simples, status ativo e metadata. A busca suporta código, descrição e sistema.

## Diagnósticos do Paciente

`patient_diagnoses` vincula diagnóstico ao paciente, unidade, prontuário, episódio, SOAP, comorbidade e referência diagnóstica. Há suporte a diagnóstico principal, secundário, hipótese, diferencial, histórico, complicação e base nefrológica.

## Fluxo Clínico

Diagnósticos podem ser suspeitos, confirmados, descartados, resolvidos, inativos ou monitorados. Confirmação preenche `confirmed_at`; descarte preenche `ruled_out_at`; resolução preenche `resolved_at`.

## Regras

Apenas um diagnóstico principal ativo é permitido quando o diagnóstico já nasce como principal. A ação "definir principal" troca o principal anterior com auditoria. Diagnósticos descartados, resolvidos ou inativos não aparecem como ativos e não podem ser principal.

Diagnósticos críticos ativam alerta, timeline e notificação controlada. Alertas não são diagnóstico automático nem motor decisório.

## Integrações

O módulo integra com paciente, prontuário, SOAP, comorbidades, timeline, auditoria, notificações e dashboard. A evolução SOAP exibe diagnósticos ativos e permite entrada para hipótese diagnóstica.

## Auditoria e LGPD

Eventos auditados: criação, atualização, confirmação, descarte, resolução, alteração de principal e busca CID/CIAP. Metadata usa identificadores, código, status, severidade e unidade, sem copiar conteúdo clínico sensível integral.

## Limitações

Não há importação completa CID/CIAP, integração terminológica externa, motor de decisão clínica ou IA diagnóstica.
