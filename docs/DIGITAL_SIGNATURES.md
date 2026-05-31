# Assinatura Digital ICP-Brasil

O módulo cria a base enterprise para assinatura digital de registros clínicos, com evidências, manifesto, auditoria e storage privado. A assinatura ICP-Brasil criptográfica real ainda não foi implementada: o fluxo usa o driver `internal_stub`, preparado para substituição futura por A1, A3 ou provedor externo.

## Solicitações

`digital_signature_requests` registra o alvo polimórfico (`signable_type` e `signable_id`), paciente, prontuário, tipo de assinatura, status, assinante, prazos e evidências como `document_hash`, `signature_hash`, certificado, provider e algoritmo.

## Documentos Assinados

`signed_documents` guarda o payload assinado e o manifesto em `storage/app/private/signed-documents`. Nenhum arquivo é exposto em `public`; download passa pelo controller autorizado e auditado.

## Driver

A interface `DigitalSignatureDriver` define `sign()` e `validate()`. O driver atual `internal_stub` gera hash e HMAC para trilha jurídica preparatória, sem afirmar assinatura ICP-Brasil real.

## Bloqueio de Alteração

Registros assinados passam a ser bloqueados por `DigitalSignatureService::ensureNotSigned()` em documentos, SOAP e prescrições. Para alterar conteúdo assinado, o fluxo correto é correção formal ou novo registro.

## Evidências

Cada assinatura gera:
- hash do documento
- hash da assinatura
- provider e algoritmo
- dados declarativos do certificado
- manifesto JSON
- auditoria crítica de assinatura

## Limitações

Não há validação de cadeia ICP-Brasil, carimbo de tempo oficial, assinatura PAdES/CAdES/XAdES ou uso de token A3. Esses pontos ficam para o driver/provedor futuro.
# Integração com profissionais

`DigitalSignatureService` valida `can_sign_records`, status e conselho quando o assinante possui perfil em `healthcare_professionals`.
