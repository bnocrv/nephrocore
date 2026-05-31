# Eventos Críticos

## Integração com Sala HD

No Dashboard Sala HD, eventos críticos são representados por intercorrências HD abertas, em monitoramento ou encaminhadas, especialmente quando críticas ou com revisão médica pendente. Não foi criada tabela nova de eventos críticos clínicos.
## Evento dialysis_inadequacy

Indicadores dialíticos criam intercorrência crítica com título `dialysis_inadequacy` quando Kt/V fica abaixo de 0,8, URR abaixo de 50% ou UF rate excede o limite de segurança. A revisão médica é obrigatória e a criação é idempotente por sessão.
# Checklists de Enfermagem

Falhas críticas em itens de checklist criam alerta operacional/clínico vinculado à sessão HD. Quando o item tiver `metadata.create_critical_event`, a falha também gera intercorrência crítica para revisão, sem aplicar conduta clínica automaticamente.
# Painel operacional

Eventos críticos abertos de máquinas e alertas críticos de monitoramento HD são agregados no Painel Operacional em Tempo Real para priorização da unidade.

# Estoque

Falta de material crítico, lote vencido ou estoque baixo de insumo HD pode alimentar alertas operacionais e, quando afetar uma sessão, ser tratado como evento crítico operacional.
