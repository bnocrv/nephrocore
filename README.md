# NephroCore

Sistema enterprise para nefrologia, hemodiálise e gestão integrada de clínicas renais.

O NephroCore é uma plataforma web modular para operação clínica, assistencial, administrativa, financeira e regulatória de unidades de nefrologia. O projeto foi desenhado para centralizar a rotina de uma clínica renal em um núcleo único: prontuário, sala de hemodiálise, enfermagem, estoque, farmácia, faturamento, auditoria, permissões, portal do paciente e indicadores operacionais.

## Visão Geral

O produto combina operação diária e governança clínica em uma aplicação Laravel moderna, com arquitetura por domínios e cobertura automatizada de testes. A proposta não é ser apenas um cadastro de pacientes: o NephroCore funciona como uma base operacional completa para equipes médicas, enfermagem, faturamento, administração, auditoria e gestão.

Principais frentes atendidas:

- Gestão de pacientes e prontuário eletrônico.
- Operação de hemodiálise e monitoramento da sala.
- SAE, NANDA, NIC, NOC e checklists de enfermagem.
- Prescrições, exames, documentos, diagnósticos e timeline clínica.
- Farmácia clínica, dispensação e rastreabilidade de estoque.
- Faturamento SUS, convênios, TISS e financeiro estratégico.
- Auditoria, RBAC, multiunidade, assinatura digital e logs corporativos.
- Portal do paciente com acesso separado do painel interno.
- Dashboards operacionais, indicadores e validação enterprise.

## Estado Atual

Validação local mais recente: 01/07/2026.

| Verificação | Resultado |
| --- | --- |
| `npm run build` | OK |
| `php artisan test` | 210 testes passando, 1070 assertions |
| `php artisan nephrocore:system-check` | OK |
| `php artisan route:list --except-vendor` | 1192 rotas |
| Smoke test HTTP autenticado | Telas e endpoints principais OK |
| `git diff --check` | OK |

Diagnóstico interno validado:

| Área | Status |
| --- | --- |
| Banco de dados | OK |
| Cache | OK |
| Storage privado | OK |
| Fila | Preparada |
| Usuários ativos | 13 |
| Jobs falhos | 0 |

## Stack

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Banco | MySQL |
| Frontend | Blade, Vite, JavaScript modular, CSS próprio |
| Permissões | Spatie Laravel Permission + policies próprias |
| Autenticação | Laravel auth com camadas enterprise |
| Qualidade | PHPUnit, Laravel Pint, comandos de diagnóstico |
| Filas/cache/sessões | Drivers configuráveis, preparados para banco |

## Arquitetura

O sistema segue uma organização modular por domínio dentro de `app/Modules`. Cada módulo concentra controllers, requests, services, models, policies, enums, jobs, actions ou DTOs conforme a necessidade do domínio.

Estrutura principal:

```text
app/
  Modules/
    Administration/
    Analytics/
    Billing/
    Clinical/
    ClinicalProtocols/
    Compliance/
    Consumptions/
    Core/
    Dialysis/
    Financial/
    InsuranceBilling/
    Inventory/
    MedicalAppointments/
    NursingChecklists/
    NursingSAE/
    Pharmacy/
    Purchases/
    Scheduling/
    Sus/
resources/
  views/
  js/
  css/
routes/
  modules/
tests/
  Feature/
  Unit/
```

Diretrizes técnicas usadas no projeto:

- Controllers coordenam fluxo HTTP.
- Form Requests validam entrada.
- Services concentram regras de negócio.
- Policies e RBAC controlam autorização.
- Models representam persistência e relacionamentos.
- Jobs isolam processamento assíncrono.
- Enums padronizam estados e classificações.
- Views Blade usam componentes reutilizáveis.
- JavaScript é modularizado por contexto de tela.

## Módulos

### Core e Administração

- Autenticação interna.
- Usuários, papéis e permissões.
- Proteção de usuário master.
- Multiunidade.
- Configurações operacionais.
- Auditoria de ações críticas.
- Notificações internas.
- Diagnóstico do sistema.
- Health checks protegidos.

### Clínico

- Cadastro e gestão de pacientes.
- Prontuário eletrônico.
- Timeline clínica.
- Notas SOAP.
- Evoluções multidisciplinares.
- Diagnósticos.
- Condições clínicas.
- Alergias.
- Fatores de risco.
- Contatos.
- Documentos e versões.
- Solicitação, resultado e revisão de exames.
- Prescrição médica e itens de prescrição.

### Portal do Paciente

- Login separado do painel interno.
- Convite por token.
- Recuperação de senha.
- Perfil.
- Contatos.
- Convênios.
- Documentos liberados.
- Timeline liberada.
- Preferências e notificações.
- Auditoria de downloads e acessos sensíveis.

### Hemodiálise

- Setores, salas e estações.
- Máquinas e eventos de máquina.
- Mapa físico-operacional.
- Agenda operacional.
- Templates, bloqueios e ocorrências.
- Sessões de hemodiálise.
- Início, encerramento e cancelamento.
- Aplicação e override de prescrição.
- Medições durante sessão.
- Incidentes e revisão.
- Monitoramento em tempo quase real.
- Board de monitoramento.
- Dashboard da sala HD.
- Indicadores de adequação.

### Enfermagem

- SAE.
- Histórico de enfermagem.
- Diagnósticos de enfermagem.
- Plano de cuidados.
- Evoluções.
- Prescrições de enfermagem.
- NANDA.
- NIC.
- NOC.
- Checklists por sessão.
- Bloqueio de fechamento quando há obrigatoriedade pendente.

### Estoque, Consumo e Farmácia

- Itens, lotes e movimentos.
- Entradas, saídas, ajustes e transferências.
- Rastreabilidade por lote.
- FEFO.
- Bloqueio de lote vencido, quarentenado ou em recall.
- Consumo vinculado a paciente e sessão.
- Farmácia clínica.
- Revisão farmacêutica.
- Intervenções.
- Dispensação por lote.
- Devolução e descarte.

### Faturamento, SUS, Convênios e Financeiro

- Faturamento SUS.
- APAC, BPA, competências e glosas.
- Convênios, planos e vínculo do paciente.
- TISS e lotes de faturamento.
- Guias, recursos e exportações.
- Contas financeiras.
- Fluxo de caixa.
- DRE.
- KPIs.
- Relatórios estratégicos.
- Fechamento mensal.

### Compliance e Governança

- Auditoria centralizada.
- Assinatura digital.
- Bloqueio de edição em documentos assinados.
- Storage privado para documentos sensíveis.
- Registro de acessos negados.
- Proteção contra exposição de senhas em logs.
- Políticas por recurso.
- Confirmação de senha para ações sensíveis.

## Segurança

O NephroCore foi construído com foco em software de saúde, onde rastreabilidade, segregação de acesso e integridade de dados são requisitos centrais.

Camadas presentes:

- Autenticação para painel interno.
- Autenticação separada para portal do paciente.
- RBAC por papéis e permissões.
- Policies por recurso.
- Middleware de usuário ativo.
- Middleware de acesso ao painel.
- Middleware de contexto de unidade.
- Middleware para senha alterada.
- Confirmação para ações sensíveis.
- Auditoria de eventos relevantes.
- Storage privado.
- Validação via Form Requests.
- Escape de saída em views e JS dinâmico.
- Separação entre dados internos e dados visíveis ao paciente.

## UX e UI

A interface usa Blade, componentes reutilizáveis, CSS próprio e JavaScript modular. A experiência busca ser direta, operacional e profissional: menos efeito visual gratuito, mais clareza para trabalho repetido em ambiente clínico.

Princípios de interface:

- Hierarquia visual clara.
- Tabelas e cards consistentes.
- Estados vazios úteis.
- Feedbacks de sucesso e erro.
- Botões e ações padronizados.
- Dashboards com leitura rápida.
- Navegação por permissões.
- Telas densas, mas organizadas.
- Componentes reutilizáveis para manter consistência.

## Instalação Local

Requisitos:

- PHP 8.3 ou superior.
- Composer.
- Node.js e npm.
- MySQL.
- Extensões PHP comuns para Laravel.

Passos:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Configure o `.env` com as credenciais do banco:

```env
APP_NAME=NephroCore
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nephrocore
DB_USERNAME=nephrocore
DB_PASSWORD=nephrocore
```

## Ambiente de Demonstração

O projeto possui comando próprio para preparar um cenário de demonstração:

```bash
php artisan nephrocore:demo-prepare
```

Credenciais demonstrativas documentadas:

| Perfil | E-mail |
| --- | --- |
| Administrador | `admin.demo@nephrocore.local` |
| Médico | `medico.demo@nephrocore.local` |
| Enfermagem | `enfermagem.demo@nephrocore.local` |
| Faturamento | `faturamento.demo@nephrocore.local` |
| Auditoria | `auditoria.demo@nephrocore.local` |

Senha padrão da demonstração:

```text
DemoNephroCore123!
```

Para o usuário master local, use as variáveis:

```env
MASTER_USER_EMAIL=master@nephrocore.local
MASTER_USER_PASSWORD=ChangeMe123!
```

## Comandos Úteis

```bash
# Build de produção dos assets
npm run build

# Servidor local
php artisan serve

# Testes automatizados
php artisan test

# Formatação PHP
php vendor/bin/pint

# Diagnóstico interno
php artisan nephrocore:system-check

# Diagnóstico em JSON
php artisan nephrocore:system-check --json

# Preparar demo
php artisan nephrocore:demo-prepare
```

## Validação Recomendada

Antes de demonstração, entrega ou deploy controlado:

```bash
npm run build
php artisan test
php artisan nephrocore:system-check
php artisan route:list --except-vendor
```

Smoke test funcional recomendado:

- Login interno.
- Dashboard principal.
- Pacientes.
- Prontuário de paciente.
- Board de monitoramento HD.
- Dashboard da sala HD.
- Agenda operacional HD.
- Estoque.
- Financeiro.
- Painel operacional em tempo real.
- Portal do paciente.

## Rotas Operacionais Relevantes

| Área | Caminho |
| --- | --- |
| Login interno | `/login` |
| Dashboard | `/admin/dashboard` |
| Pacientes | `/admin/patients` |
| Monitoramento HD | `/admin/dialysis/monitoring/board` |
| Sala HD | `/admin/dialysis/room-dashboard` |
| Agenda HD | `/admin/dialysis/schedule` |
| Estoque | `/admin/inventory/dashboard` |
| Financeiro | `/financial/dashboard` |
| Painel operacional | `/operations/realtime-panel` |
| Portal do paciente | `/portal/login` |
| Health público | `/health` |

## Qualidade

O projeto possui suíte automatizada cobrindo os principais fluxos críticos:

- Autenticação.
- RBAC.
- Administração.
- Pacientes.
- Portal do paciente.
- Prontuário.
- Documentos.
- Exames.
- Prescrições.
- Hemodiálise.
- Monitoramento.
- Estoque.
- Rastreabilidade.
- Farmácia.
- Faturamento.
- SUS.
- Financeiro.
- Auditoria.
- Assinatura digital.
- Enfermagem.
- Protocolos clínicos.
- Painéis operacionais.

Resultado local validado:

```text
Tests: 210 passed (1070 assertions)
```

## Manutenção

Boas práticas para evoluir o sistema:

- Não alterar schema sem migration revisada.
- Não inserir regra de negócio em Blade.
- Não duplicar validações em controller.
- Não bypassar policies/RBAC.
- Não expor documentos sensíveis em disco público.
- Não registrar senhas, tokens ou payloads sensíveis em auditoria.
- Preferir services para regras reutilizáveis.
- Preferir Form Requests para validação.
- Preferir componentes Blade para UI repetida.
- Rodar testes antes de publicar alterações.

## Roadmap Técnico

Prioridades naturais para próximas etapas:

- Homologação clínica com usuários reais.
- Revisão visual por navegador em desktop e mobile.
- Observabilidade de produção.
- Pipeline CI/CD.
- Hardening LGPD.
- Backup e restore testados.
- Supervisão de filas.
- Monitoramento de jobs falhos.
- Ambiente de staging.
- Documentação de operação.
- Guia comercial de demonstração.
- Revisão de performance com dados volumosos.
- Integrações externas conforme necessidade de operação.

## Licença e Uso

Este repositório representa um sistema especializado para operação de saúde. Antes de uso em produção, valide infraestrutura, segurança, conformidade legal, LGPD, backups, logs, auditoria, responsabilidades clínicas e homologação dos fluxos assistenciais.

NephroCore: núcleo operacional para clínicas renais que precisam de organização, rastreabilidade e governança de verdade.
