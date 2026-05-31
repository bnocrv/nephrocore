# Gestão de Documentos do Paciente

O módulo documental do NephroCore armazena documentos de pacientes em storage privado, com versionamento, auditoria LGPD e autorização por policy.

## Arquitetura

- `patient_document_categories`: categorias globais ou por unidade.
- `patient_documents`: metadados, status, confidencialidade, validade e vínculo com paciente/unidade.
- `patient_document_versions`: arquivos físicos versionados com checksum SHA-256.

O arquivo atual é referenciado por `patient_documents.current_version_id`.

## Storage Privado

Os arquivos são gravados no disco `local`, cujo root é `storage/app/private`.

```text
storage/app/private/patient-documents/{unit_id}/{patient_uuid}/{document_uuid}/v{version}/arquivo.ext
```

Nenhum documento é publicado em `public/storage`. Todo download passa pelo controller autorizado.

## Tipos e Status

Tipos: identificação, consentimento, exame, prescrição, laudo, convênio, administrativo, clínico e outros.

Status: pendente de revisão, aprovado, rejeitado, vencido e arquivado.

Confidencialidade: normal, restrito e sensível. Documentos sensíveis exigem `patient_documents.view_sensitive`.

## Permissões

- `patient_documents.view`
- `patient_documents.upload`
- `patient_documents.update`
- `patient_documents.download`
- `patient_documents.approve`
- `patient_documents.reject`
- `patient_documents.archive`
- `patient_documents.manage_categories`
- `patient_documents.view_sensitive`

## Auditoria LGPD

São auditados criação, upload de versão, download, aprovação, rejeição, arquivamento, alteração de metadados e acesso sensível.
O conteúdo do arquivo nunca é gravado em auditoria.

## Futuro

A estrutura está preparada para assinatura digital, prontuário completo e integração laboratorial, sem implementar esses fluxos neste prompt.
# Atualização: Visibilidade no Portal

Documentos possuem `patient_visible`, `patient_visible_from` e `patient_visible_until`. O paciente só acessa documentos aprovados, ativos, da própria unidade/paciente e explicitamente liberados.
# Atualização: anexos de exames

Anexos de resultado são mantidos em storage privado (`storage/app/private/exam-results`) e podem criar referência em documentos do paciente sem duplicar o arquivo físico.

# Atualização: assinatura digital

Documentos do paciente podem ser alvo de `digital_signature_requests`. Após assinatura, alterações e arquivamento direto são bloqueados pelo serviço de assinatura.
