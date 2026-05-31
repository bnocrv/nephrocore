# Prescrição Médica Inteligente

O módulo registra prescrições médicas clínicas dentro do prontuário eletrônico, com itens, posologia, alertas básicos e rastreabilidade. Não implementa dispensação farmacêutica, estoque real, assinatura ICP-Brasil, TISS/TUSS ou prescrição dialítica completa.

## Estrutura

- `medical_prescriptions`: cabeçalho da prescrição.
- `medical_prescription_items`: medicamentos, soluções ou orientações prescritas.
- `medical_record_entries`: entrada consolidada criada ao finalizar.

## Itens e Posologia

Cada item registra medicamento, genérico, classe terapêutica, dose, unidade, via, frequência, horários, duração, orientações e instruções de enfermagem.

## Alertas

Alertas básicos são sinalizadores visuais e auditáveis, não bloqueios:

- alergia medicamentosa por correspondência textual
- duplicidade simples na mesma prescrição
- dose suspeita
- interação preparada

## Fluxo

1. Médico cria rascunho.
2. Médico inclui itens.
3. O sistema gera alertas básicos.
4. Finalização exige pelo menos um item.
5. Finalização cria `medical_record_entries`.
6. Prescrição finalizada não é editada diretamente.
7. Prescrição e itens podem ser suspensos ou cancelados com justificativa.

## Auditoria e Timeline

Eventos auditados: criação, atualização, finalização, suspensão, cancelamento, item criado/alterado/suspenso/cancelado e alerta identificado.

Timeline registra prescrição criada, finalizada, suspensa, cancelada, alerta relevante e item suspenso.

## Limitações Atuais

- Sem dispensação/farmácia completa.
- Sem estoque farmacêutico real.
- Sem assinatura ICP-Brasil.
- Sem interação medicamentosa avançada.
- Sem aprazamento avançado.
# Integração com profissionais

Ao finalizar prescrição, usuários com perfil profissional vinculado precisam ser médicos ativos, possuir CRM válido e vínculo com `can_prescribe`.
# Integração com estoque

Prescrições médicas podem consultar disponibilidade básica de itens de estoque, sem bloqueio automático da conduta prescrita.
# Integração com Farmácia Clínica

Ao finalizar uma prescrição médica, o NephroCore cria uma revisão farmacêutica pendente. Prescrições só podem gerar dispensação clínica quando a revisão estiver aprovada para dispensação.
