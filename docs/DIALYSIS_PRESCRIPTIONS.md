# Prescrição Dialítica

O módulo controla a prescrição dialítica por paciente, com versionamento, validade, parâmetros técnicos, anticoagulação, instruções assistenciais e aplicação por snapshot em sessões HD.

## Escopo

- Duração, sessões por semana, peso seco, UF alvo, QB e QD.
- Dialisador, área, membrana e linha.
- Banho dialítico: sódio, potássio, cálcio, bicarbonato, magnésio, glicose, temperatura e condutividade.
- Anticoagulação: nenhuma, heparinas, citrato, lavagem com soro ou conduta personalizada.
- Instruções de enfermagem, instruções médicas, restrições e alertas.

## Versionamento

Apenas rascunhos podem ser editados diretamente. Ao finalizar, a prescrição passa a ativa e atual, substituindo a anterior do paciente. Nova versão replica a base anterior e preserva histórico.

## Aplicação Na Sessão

`hemodialysis_session_prescriptions` armazena o snapshot JSON dos parâmetros usados na sessão. Overrides exigem justificativa e ficam auditados em `override_data` e `override_reason`.

## Alertas Básicos

Limites operacionais geram alerta visual e auditoria, sem decisão médica automática: duração 120-360 min, QB 100-600, QD 300-1000, sódio 130-150, potássio 0-5, cálcio 2-4, bicarbonato 20-40 e temperatura 35-38.

## Integrações

Finalização gera entrada no prontuário. Timeline registra criação, ativação, finalização, substituição, cancelamento, aplicação e override. Dashboard mostra prescrições atuais, expiradas, sessões sem prescrição, overrides recentes e revisão.

O monitoramento HD compara QB, QD e UF ao snapshot aplicado na sessão e gera alerta de desvio quando ultrapassa a tolerância operacional configurada.

## Limitações

Kt/V avançado, TDMS real, IA clínica, protocolo automatizado e farmácia/estoque completo ainda não foram implementados.
# Integração com agenda operacional

Templates e ocorrências sugerem a prescrição dialítica atual. Ao gerar sessão, a aplicação continua usando o snapshot auditável já existente.
# Integração com estoque

Prescrições dialíticas podem consultar disponibilidade básica de insumos HD. O consumo real é registrado na sessão de hemodiálise, com FEFO e rastreabilidade de lote.
