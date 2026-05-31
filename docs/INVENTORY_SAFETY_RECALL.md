# Inventory Safety e Recall

O prompt 52 adiciona uma camada sanitária enterprise sobre o inventário existente. Ela não substitui estoque, rastreabilidade, recall nem farmácia: ela consolida validade, bloqueio, quarentena, descarte e impacto assistencial.

## Validade

`php artisan inventory:check-expirations` varre lotes com saldo e validade em até 60 dias. O serviço cria alertas informativos, de atenção, críticos e vencidos. Lotes vencidos recebem bloqueio sanitário ativo automaticamente.

## Recall e Quarentena

Ao vincular um lote a um recall, o sistema cria `inventory_recall_alerts`, calcula impacto e bloqueia o lote. O bloqueio pode ser por recall, quarentena, vencimento, desvio de qualidade, risco de contaminação ou ação manual.

## Consumo e Farmácia

`InventoryMovementService` impede consumo, saída, transferência e dispensação de lotes vencidos, em recall, quarentena ou com safety block ativo. A farmácia continua usando o fluxo de estoque, portanto herda a mesma barreira sanitária.

## Descarte

Descarte usa `InventoryDisposalService`, cria `inventory_disposal_records`, gera movimento `disposal` e alimenta trace event `disposed`. Medicamento controlado exige testemunha.

## Impacto Assistencial

`InventoryRecallImpactService` lista quantidade afetada, consumida, pacientes e sessões impactados a partir dos trace events de consumo. A exposição de pacientes exige `inventory_recall_alerts.patient_exposure`.

## Auditoria e ANVISA-ready

Bloqueio, liberação e descarte geram auditoria. O histórico sanitário não é apagado: alertas, bloqueios, descartes e recall items usam soft delete ou registros permanentes.

## Limitações Atuais

Relatórios ANVISA ficam preparados por dados estruturados e views internas, mas exportações regulatórias formais ainda dependem de templates oficiais da instituição.
