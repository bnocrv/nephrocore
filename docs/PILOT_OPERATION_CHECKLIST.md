# Checklist de piloto operacional

Use este checklist para um piloto controlado com uma clínica e uma unidade. O objetivo é validar rotina real sem misturar dados de produção completa antes da aprovação.

## Escopo do piloto

- Uma organização.
- Uma clínica.
- Uma unidade ativa.
- Usuários reais mínimos: administrador, médico, enfermeiro, faturamento, estoque/farmácia e auditor.
- Dados clínicos limitados aos pacientes autorizados para piloto.
- Integrações externas habilitadas somente quando homologadas.

## Carga inicial controlada

- Organização, clínica e unidade revisadas.
- Profissionais com conselho, função e vínculo por unidade.
- Papéis e permissões revisados na matriz RBAC.
- Máquinas, salas, estações e turnos de HD cadastrados.
- Catálogo mínimo de exames.
- Itens críticos de estoque e lotes iniciais cadastrados.
- Convênios/planos necessários para os pacientes do piloto.
- Pacientes cadastrados com consentimento e dados conferidos.

## Rotina diária

### Abertura

- Confirmar worker de fila ativo.
- Confirmar scheduler ativo.
- Verificar `nephrocore:system-check`.
- Conferir dashboard operacional.
- Revisar alertas críticos, estoque baixo e sessões do dia.

### Operação clínica

- Registrar presença dos profissionais.
- Abrir agenda/sala HD.
- Iniciar sessões com paciente, estação, máquina e prescrição corretos.
- Registrar medições, intercorrências, checklist e consumo.
- Validar documentos e downloads privados.
- Revisar notificações e alertas clínicos.

### Fechamento

- Encerrar sessões HD.
- Revisar intercorrências pendentes.
- Confirmar baixas de estoque e devoluções.
- Conferir faturamento/SUS/TISS apenas quando homologado.
- Revisar logs de auditoria sensíveis.
- Confirmar backup executado.

## Critérios de aceite do piloto

- Nenhum acesso indevido entre unidades ou perfis.
- Nenhum documento privado exposto fora das rotas autorizadas.
- Sessões HD completas com rastreabilidade de prescrição, medições e consumo.
- Alertas críticos auditados.
- Backup e restore testados em ambiente isolado.
- Usuários-chave conseguem executar a rotina sem orientação técnica constante.
- Pendências classificadas em bloqueadoras, importantes e melhorias.

## Pendências bloqueadoras

- Falha de login ou perfil.
- Falha de autorização/RBAC.
- Falha de auditoria em ação sensível.
- Falha de storage privado.
- Falha de backup.
- Divergência clínica crítica em sessão HD, prescrição ou prontuário.
- Integração externa gerando dados incorretos.

## Aprovação

Registrar aprovação formal de:

- Responsável técnico médico.
- Enfermagem.
- Administração/faturamento.
- TI/segurança.
- Operação da clínica.
