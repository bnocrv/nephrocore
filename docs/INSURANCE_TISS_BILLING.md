# Faturamento de convênios e TISS

O módulo organiza lotes, guias, itens, exportações, glosas e recursos por unidade, operadora e plano.

## Fluxo

Crie um lote mensal, registre guias e procedimentos, valide elegibilidade e autorização preparada, gere XML interno versionado e acompanhe glosas. Sessões HD e consultas somente podem originar guia após conclusão.

## TISS preparado

`TissXmlBuilderService` gera XML interno com `officialSchema=false`, versão do builder e checksum SHA-256. O arquivo fica em storage privado. O conteúdo não declara compatibilidade com schema oficial.

## Autorizações

Enquanto não houver entidade dedicada de autorização, a validação usa `patient_insurances.authorization_code` e mantém `authorization_id` preparado na guia.

## Limitações

Schema oficial TISS, assinatura, transmissão, retorno de operadora, elegibilidade online e conciliação bancária dependem de parametrização e homologação externas.
# Integração financeira estratégica

Lotes TISS e glosas de convênios alimentam relatórios de receita, impacto de glosas e recuperação financeira.
