# Evolução Multidisciplinar

O módulo registra evoluções assistenciais por disciplina dentro do prontuário eletrônico, sem implementar SAE completa, NANDA/NIC/NOC, prescrição médica ou exames completos.

## Disciplinas

- Enfermagem
- Nutrição
- Psicologia
- Fisioterapia
- Assistência social
- Farmácia clínica
- Terapia ocupacional
- Fonoaudiologia
- Outras especialidades futuras

## Campos Gerais

Cada nota possui resumo subjetivo, achados objetivos, avaliação, plano e notas profissionais. O campo `structured_data` guarda campos sugeridos por disciplina sem transformar a evolução em módulo específico completo.

## Campos Estruturados

Exemplos:

- Enfermagem: sinais observados, orientações, intercorrências, cuidados realizados e resposta do paciente.
- Nutrição: apetite, restrição hídrica, adesão alimentar, peso seco estimado e orientação nutricional.
- Psicologia: estado emocional, adesão ao tratamento, rede de apoio, risco psicossocial e intervenção.
- Fisioterapia: mobilidade, força, dor, tolerância ao esforço e plano terapêutico.
- Assistência social: contexto familiar, vulnerabilidade, benefícios, transporte e encaminhamentos.
- Farmácia: adesão medicamentosa, interação suspeita, orientação farmacêutica e conciliação preparada.

## Fluxo

1. Profissional cria rascunho.
2. Rascunho pode ser editado.
3. Finalização exige avaliação, plano ou notas profissionais.
4. Finalização cria `medical_record_entries`.
5. Nota finalizada não é editada diretamente.
6. Correção cria novo registro vinculado ao original.
7. Cancelamento exige justificativa.

## Prontuário e Timeline

Ao finalizar, a nota gera entrada no prontuário com `category = multidisciplinary` e `entry_type = nursing_note` para enfermagem ou `clinical_note` para demais disciplinas. Timeline registra criação, finalização, correção, cancelamento e follow-up.

## Auditoria e LGPD

Eventos auditados incluem criação, atualização, finalização, correção, cancelamento, acesso confidencial e tentativa bloqueada. Metadata usa identificadores técnicos e não expõe conteúdo assistencial integral.

## Permissões

Permissões gerais: `multidisciplinary_notes.view`, `create`, `update`, `finalize`, `correct`, `cancel`, `view_confidential`.

Permissões por disciplina: `nursing`, `nutrition`, `psychology`, `physiotherapy`, `social_work` e `pharmacy`.

## Limites Atuais

SAE completa, NANDA/NIC/NOC, prescrição e exames permanecem fora do escopo atual.
