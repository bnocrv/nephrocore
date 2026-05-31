# Solicitação e Controle de Exames

O módulo de exames cria a fundação enterprise para catálogo, pedidos, itens, resultados manuais, anexos privados, alertas críticos e rastreabilidade no prontuário eletrônico.

## Catálogo

A tabela `exam_catalog_items` mantém um catálogo controlado e pequeno de exames comuns da nefrologia. O catálogo inicial é populado por `ExamCatalogSeeder` e pode ser consultado por nome, código e categoria em `/clinical/exam-catalog/search`.

## Solicitações

`exam_requests` representa o pedido clínico. Cada solicitação pertence à unidade, paciente e, quando disponível, ao prontuário eletrônico, episódio, SOAP e diagnóstico. O envio exige ao menos um item e prontuário aberto.

## Itens e Resultados

`exam_request_items` guarda cada exame solicitado e permite resultado manual com valor, unidade, referência, texto livre, sinalização de anormalidade e criticidade. Resultado crítico exige motivo, gera auditoria crítica, timeline, notificação e entrada importante no prontuário.

## Anexos

`exam_result_attachments` armazena metadados do arquivo e checksum. O arquivo físico é salvo em `storage/app/private/exam-results` e nunca é exposto via `public`. Download ocorre somente pelo controller autorizado e auditado.

## Integrações

- Prontuário: solicitação enviada cria `MedicalRecordEntry`; resultado crítico cria entrada clínica importante.
- Timeline: criação, envio, resultado, crítico, revisão, anexo e cancelamento geram eventos automáticos.
- Documentos: upload de laudo cria referência documental opcional sem duplicar arquivo.
- Auditoria: criação, alteração, envio, cancelamento, resultado, revisão, upload, download e crítico são registrados.
- Notificações: crítico, urgência, resultado disponível, revisão e cancelamento usam `NotificationService`.
- Dashboard: pendentes, críticos, urgentes, recentes e aguardando revisão usam métricas reais.

## Limitações Atuais

Não há integração laboratorial real, HL7/FHIR, assinatura digital de laudos, OCR ou interpretação clínica automática. A estrutura foi preparada para esses passos sem acoplar regras laboratoriais externas.
