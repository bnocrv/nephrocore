# Escalas e plantões profissionais

O módulo administra tipos de plantão, escalas por unidade, cobertura assistencial, trocas, presença e carga horária realizada. Plantões sempre apontam para `HealthcareProfessional`, nunca diretamente para usuário interno.

## Fluxo

1. Cadastre tipos de plantão em `/administration/shift-types`.
2. Crie uma escala em `/administration/rosters`.
3. Adicione plantões com profissional, intervalo, equipe e cobertura.
4. Envie para aprovação, aprove e publique.
5. Registre trocas e frequência conforme a operação.

## Regras

Plantões sobrepostos são bloqueados. O profissional precisa estar ativo e possuir vínculo vigente com a unidade. Trocas aprovadas substituem o responsável com auditoria. Check-in calcula atraso e check-out calcula minutos trabalhados.

## Integrações

A agenda médica consulta plantões publicados como bloqueios operacionais. O serviço `ProfessionalRosterDashboardService` expõe cobertura por setor para operação HD e dashboard. Banco de horas avançado permanece preparado pelos registros de carga horária.

## Auditoria e RBAC

Criação, edição, publicação, plantões, trocas, presença e faltas geram eventos auditáveis. Administradores gerenciam; perfis assistenciais consultam e solicitam trocas; operador gerencia frequência; auditor consulta.
# Integração com Motor de Agendamentos

Plantões executam o contexto `professional_roster` antes da criação ou alteração de turnos. O motor valida disponibilidade profissional, sobreposição e carga horária, registrando conflitos e sugestões quando aplicável.
