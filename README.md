# NephroCore

Plataforma web para gestao clinica, operacional, administrativa, financeira e regulatoria de clinicas renais e unidades de hemodialise.

O NephroCore centraliza em uma unica plataforma aquilo que, em muitas clinicas, fica dividido entre prontuario, agenda, sala de hemodialise, planilhas, estoque, faturamento, financeiro, documentos, relatorios e comunicacao interna. A proposta e entregar uma operacao mais rastreavel, segura e governavel para cada perfil profissional envolvido no cuidado renal.

Este README apresenta o produto, os principais fluxos, os modulos implementados, a arquitetura tecnica, os requisitos de instalacao, os cuidados de producao, os limites de homologacao e a estrategia recomendada para demonstracao e evolucao comercial.

## Status executivo

| Area | Situacao |
| --- | --- |
| Aplicacao Laravel | Estrutura carregando corretamente, com rotas, comandos, migrations, seeders, services, policies, views e testes feature organizados por dominio |
| Painel interno | Implementado com dashboard, RBAC, notificacoes, auditoria, contexto de unidade e navegacao por permissoes |
| Portal do paciente | Implementado em rota e autenticacao separadas, com acesso controlado a dados liberados |
| Hemodialise | Implementada como dominio operacional amplo: estrutura fisica, maquinas, agenda HD, sessoes, monitoramento, prescricoes, intercorrencias e indicadores |
| Estoque e suprimentos | Implementado com itens, lotes, validade, rastreabilidade, consumo, compras, alertas e recall |
| Faturamento e financeiro | Implementado com SUS, convenios/TISS, glosas, transacoes, DRE, KPIs e relatorios estrategicos |
| Seguranca e compliance | Implementado com RBAC, policies, auditoria, storage privado, confirmacao de acoes sensiveis e checks de producao |
| Homologacoes externas | SUS, TISS, TDMS/equipamentos e assinatura ICP-Brasil devem ser tratados como prontos para piloto/integracao ate validacao formal com terceiros |

Validacao local recente:

```bash
php artisan nephrocore:system-check
php artisan nephrocore:production-check
php artisan test --filter=EnterpriseFinalValidationTest
```

Resultado observado: checks internos de sistema e producao aprovados, com a suite `EnterpriseFinalValidationTest` passando.

## Sumario

- [Visao rapida](#visao-rapida)
- [Status executivo](#status-executivo)
- [Problema que o sistema resolve](#problema-que-o-sistema-resolve)
- [Como pensar o NephroCore](#como-pensar-o-nephrocore)
- [Perfis de acesso](#perfis-de-acesso)
- [Mapa completo dos modulos](#mapa-completo-dos-modulos)
- [Funcionalidades por area](#funcionalidades-por-area)
- [Stack tecnica](#stack-tecnica)
- [Arquitetura do codigo](#arquitetura-do-codigo)
- [Seguranca, auditoria e LGPD](#seguranca-auditoria-e-lgpd)
- [Design e experiencia de uso](#design-e-experiencia-de-uso)
- [Instalacao local](#instalacao-local)
- [Modo MVP SaaS](#modo-mvp-saas)
- [Acabamento Front-end SaaS](#acabamento-front-end-saas)
- [Ambiente de demonstracao](#ambiente-de-demonstracao)
- [Producao](#producao)
- [Backup e restore](#backup-e-restore)
- [Comandos uteis](#comandos-uteis)
- [Validacao recomendada](#validacao-recomendada)
- [Rotas principais](#rotas-principais)
- [Documentacao complementar](#documentacao-complementar)
- [Limites e homologacoes obrigatorias](#limites-e-homologacoes-obrigatorias)
- [Boas praticas de evolucao](#boas-praticas-de-evolucao)
- [Roadmap recomendado](#roadmap-recomendado)

## Visao rapida

Em uma frase:

> O NephroCore e um sistema de gestao para clinicas renais que organiza pacientes, prontuario, hemodialise, enfermagem, agenda, estoque, farmacia, compras, faturamento, financeiro, relatorios, auditoria, permissoes e portal do paciente em uma plataforma unica.

Em linguagem de operacao:

- A recepcao e a operacao acompanham agenda, pacientes, check-ins, pendencias e fluxo da unidade.
- A equipe medica acompanha prontuario, diagnosticos, prescricoes, exames, sessoes de hemodialise, intercorrencias e revisoes.
- A enfermagem executa rotina assistencial, SAE, checklists, medicoes, alertas e sessoes de hemodialise.
- O estoque controla itens, lotes, validade, rastreabilidade, dispensacao, consumo e recall.
- O faturamento trabalha com SUS, convenios, TISS, guias, lotes, glosas e competencias.
- A gestao acompanha dashboards, indicadores, financeiro, auditoria, usuarios, unidades e governanca.
- O paciente acessa um portal separado para documentos, dados liberados e preferencias.

## Problema que o sistema resolve

Clinicas renais lidam com uma operacao recorrente, sensivel e cheia de dependencias. Um paciente pode ter consulta, prontuario, exames, prescricoes, sessao de hemodialise, intercorrencias, consumo de materiais, medicamentos dispensados, documentos assinados, faturamento SUS ou convenio e registros de auditoria. Quando esses dados ficam em sistemas separados ou planilhas, a equipe perde tempo, aumenta risco operacional e dificulta a gestao.

O NephroCore resolve esse problema organizando tudo por dominios:

- **Clinico:** paciente, prontuario, evolucoes, prescricoes, exames e documentos.
- **Assistencial:** hemodialise, enfermagem, SAE, checklists, medicoes e intercorrencias.
- **Operacional:** agenda, sala HD, maquinas, estacoes, escala, painel em tempo real e pendencias.
- **Suprimentos:** estoque, lotes, validade, consumo, farmacia clinica, compras e recall.
- **Receita e financeiro:** SUS, TISS, convenios, glosas, contas, transacoes, fluxo de caixa, DRE e KPIs.
- **Governanca:** usuarios, perfis, permissoes, unidades, auditoria, seguranca, logs e configuracoes.
- **Paciente:** portal separado com acesso controlado ao que a equipe liberar.

## Como pensar o NephroCore

O sistema tem duas portas principais:

| Porta | Quem usa | Para que serve |
| --- | --- | --- |
| Painel interno | Equipe da clinica | Operacao diaria, gestao, prontuario, HD, estoque, faturamento, financeiro e administracao |
| Portal do paciente | Paciente | Acesso separado a dados e documentos liberados pela equipe |

A ideia central e que cada acao importante gere contexto e, quando necessario, rastreabilidade. Um exemplo simples:

1. O paciente e cadastrado e vinculado a uma unidade.
2. A equipe registra contatos, convenio, documentos e condicoes clinicas.
3. O medico registra diagnosticos, evolucoes, exames e prescricoes.
4. A agenda organiza consulta ou sessao de hemodialise.
5. A enfermagem executa checklist, medicoes, intercorrencias e SAE.
6. A sessao pode consumir itens de estoque e usar prescricao dialitica.
7. O faturamento transforma producao em SUS, convenio, TISS, lotes ou glosas.
8. A gestao acompanha indicadores e pendencias.
9. A auditoria registra acessos, alteracoes e acoes sensiveis.
10. O paciente ve no portal apenas o que foi liberado.

## Perfis de acesso

O NephroCore usa RBAC, ou seja, controle de acesso por papeis e permissoes. A navegacao, os botoes, as telas e as acoes disponiveis mudam conforme o perfil.

| Perfil | Uso esperado |
| --- | --- |
| Master | Governanca completa, seguranca, administracao geral e protecao de usuario principal |
| Administrador | Gestao operacional da clinica, unidades, usuarios, configuracoes e indicadores |
| Medico | Pacientes, prontuario, diagnosticos, prescricoes, exames, revisao clinica e HD |
| Enfermeiro | SAE, sala HD, sessoes, checklists, medicoes, evolucoes e rotina assistencial |
| Operador | Fluxos operacionais autorizados, agenda, cadastro e apoio ao atendimento |
| Faturamento | Convenios, SUS, TISS, guias, lotes, glosas e financeiro autorizado |
| Estoque | Itens, lotes, movimentacoes, compras, dispensacao, consumo e rastreabilidade |
| Farmaceutico | Farmacia clinica, revisoes, intervencoes e dispensacao quando habilitado |
| Auditor | Consulta, logs, compliance, indicadores e evidencias permitidas |

A matriz principal fica em `app/Shared/Support/RbacMatrix.php`. Novas permissoes devem ser registradas ali antes de aparecerem em rotas, policies, menus ou telas.

## Mapa completo dos modulos

| Modulo | Responsabilidade |
| --- | --- |
| Core | Dashboard, notificacoes, health check, suporte transversal e observabilidade |
| Administration | Organizacoes, clinicas, unidades, usuarios, profissionais, equipes, escalas e configuracoes |
| Analytics | Relatorios, indicadores e visoes gerenciais |
| Billing | Convenios, operadoras, planos, elegibilidade e vinculos de cobertura |
| Clinical | Pacientes, prontuario, SOAP, documentos, contatos, exames, prescricoes e diagnosticos |
| ClinicalProtocols | Protocolos clinicos, regras, etapas e sugestoes assistenciais |
| Compliance | Auditoria, logs, acessos negados, assinatura digital e controles de seguranca |
| Consumptions | Consumo de itens por paciente, atendimento ou sessao |
| Dialysis | Estrutura HD, maquinas, estacoes, sessoes, prescricoes dialiticas, monitoramento e indicadores |
| Financial | Contas, categorias, transacoes, fluxo de caixa, DRE, KPIs e relatorios estrategicos |
| InsuranceBilling | Guias TISS, lotes, exportacoes, glosas e recursos de convenio |
| Inventory | Itens, lotes, validade, movimentacoes, rastreabilidade, FEFO, alertas e recall |
| MedicalAppointments | Consultas, status do atendimento e fluxo medico ambulatorial |
| NursingChecklists | Checklists assistenciais, templates, execucao, assinatura e pendencias |
| NursingSAE | Historico, diagnosticos, prescricoes e evolucoes de enfermagem; NANDA, NIC e NOC |
| Operations | Painel operacional em tempo real, alertas, filas e visao da unidade |
| Pharmacy | Farmacia clinica, revisao farmaceutica, intervencoes, dispensacao e devolucao |
| Purchases | Fornecedores, qualificacao, pedidos, aprovacao, recebimento e integracao com estoque |
| Scheduling | Regras de agenda, conflitos, bloqueios, sugestoes e motor de agendamento |
| Sus | APAC, BPA, competencias, producao, faturamento e glosas SUS |

## Funcionalidades por area

### Dashboard e central de operacao

O dashboard e a primeira tela do painel interno. Ele funciona como uma central de trabalho: mostra indicadores, pendencias, alertas e atalhos conforme as permissoes do usuario.

Inclui:

- total de pacientes ativos;
- pacientes em dialise hoje;
- sessoes previstas, em andamento e finalizadas;
- alertas clinicos importantes;
- exames pendentes ou criticos;
- prescricoes vencendo ou vencidas;
- pendencias de estoque e faturamento;
- condicao tecnica do sistema;
- atalhos para fluxos de trabalho;
- visao ajustada por perfil e unidade.

### Pacientes

O cadastro de pacientes e a base do sistema. Ele conecta dados administrativos, clinicos, assistenciais, documentos, convenio, portal e faturamento.

Inclui:

- cadastro completo do paciente;
- status do paciente;
- vinculo com organizacao, clinica e unidade;
- dados pessoais e identificadores;
- contatos, responsaveis e autorizacoes;
- convenios e planos vinculados;
- condicoes clinicas, alergias e fatores de risco;
- controle de confidencialidade;
- historico e timeline;
- documentos e versoes;
- regras de visibilidade para o portal do paciente.

### Prontuario eletronico

O prontuario organiza a historia clinica e assistencial do paciente.

Inclui:

- timeline clinica;
- evolucoes SOAP;
- evolucoes multidisciplinares;
- diagnosticos e codigos de referencia;
- prescricoes medicas;
- itens de prescricao;
- solicitacoes de exames;
- resultados e anexos de exames;
- alertas clinicos;
- documentos clinicos;
- assinatura digital quando aplicavel;
- visibilidade controlada por permissao.

### Portal do paciente

O portal do paciente e separado do painel interno. Pacientes nao usam os mesmos perfis da equipe.

Inclui:

- login proprio do paciente;
- convite por token;
- recuperacao de senha;
- conta ativa ou inativa;
- perfil do paciente;
- contatos;
- convenios;
- documentos liberados pela equipe;
- timeline liberada;
- preferencias de comunicacao;
- preferencias relacionadas a LGPD;
- auditoria de acessos e downloads.

### Hemodialise

O modulo de hemodialise organiza a rotina da sala HD, desde a estrutura fisica ate a execucao e monitoramento das sessoes.

Inclui:

- setores, salas, cadeiras, leitos e estacoes;
- maquinas de hemodialise;
- status tecnico das maquinas;
- eventos e manutencoes de maquinas;
- mapa fisico-operacional da sala;
- agenda operacional HD;
- templates de agenda;
- bloqueios e ocorrencias;
- geracao de sessoes a partir da agenda;
- inicio, pausa, retomada, interrupcao, cancelamento e encerramento de sessao;
- peso pre e pos;
- pressao arterial e medicoes seriadas;
- prescricao dialitica aplicada a sessao;
- override de prescricao com justificativa;
- intercorrencias;
- revisao medica;
- dashboard da sala HD;
- monitoramento e painel de alertas;
- indicadores como Kt/V e URR quando houver dados suficientes.

### Enfermagem, SAE, NANDA, NIC e NOC

O modulo de enfermagem apoia a Sistematizacao da Assistencia de Enfermagem e a rotina pratica da equipe.

Inclui:

- historico de enfermagem;
- diagnosticos de enfermagem;
- plano de cuidados;
- evolucoes de enfermagem;
- prescricoes de enfermagem;
- catalogo NANDA;
- catalogo NIC;
- catalogo NOC;
- sugestoes assistenciais rastreaveis;
- checklists de sessao;
- templates de checklist;
- bloqueio de fechamento quando ha item obrigatorio pendente;
- assinatura ou conclusao de checklist conforme permissao;
- integracao com paciente e sessao HD.

### Agenda, consultas e operacao

A agenda organiza consultas, bloqueios, disponibilidade, conflitos e fluxo de atendimento.

Inclui:

- agenda medica;
- agenda por profissional;
- consultas;
- check-in;
- inicio do atendimento;
- conclusao;
- falta;
- cancelamento;
- reagendamento;
- bloqueios de agenda;
- regras de agendamento;
- deteccao de conflitos;
- sugestoes operacionais;
- painel operacional em tempo real;
- integracao com fluxos clinicos e de hemodialise.

### Estoque

O estoque controla materiais, medicamentos, lotes e movimentacoes com rastreabilidade.

Inclui:

- cadastro de itens;
- itens controlados;
- lotes;
- validade;
- fornecedor;
- estoque minimo;
- entradas;
- saidas;
- ajustes;
- transferencias;
- inventarios;
- alertas de estoque;
- FEFO, priorizando o lote que vence primeiro;
- bloqueio de lote vencido, quarentenado ou em recall;
- rastreabilidade por lote;
- exposicao de pacientes em caso de recall.

### Consumo por paciente e sessao

O consumo liga estoque ao atendimento real.

Inclui:

- registro de consumo por paciente;
- consumo vinculado a sessao de hemodialise quando aplicavel;
- baixa de itens;
- rastreabilidade do lote usado;
- apoio a custo assistencial;
- informacao para faturamento, auditoria e recall.

### Farmacia clinica

A farmacia clinica acompanha medicamentos, dispensacao, revisao e intervencoes.

Inclui:

- painel de farmacia;
- revisao farmaceutica;
- intervencoes;
- dispensacao por lote;
- devolucao;
- perda;
- descarte;
- integracao com estoque;
- integracao com paciente e equipe assistencial.

### Compras

Compras fecha o ciclo de suprimentos antes da entrada no estoque.

Inclui:

- fornecedores;
- qualificacao de fornecedor;
- fornecedores ativos, suspensos ou bloqueados;
- pedidos de compra;
- aprovacao;
- recebimento;
- integracao com estoque;
- rastreabilidade do recebimento;
- quarentena de item vencido recebido;
- bloqueio por fornecedor suspenso.

### Faturamento SUS

O modulo SUS organiza producao e faturamento conforme fluxos de APAC, BPA, competencias e glosas.

Inclui:

- competencias;
- APAC;
- BPA;
- producao;
- validacoes;
- faturamento;
- glosas SUS;
- recursos ou acompanhamento de glosa;
- relatorios de producao;
- integracao com pacientes, procedimentos e atendimentos.

### Convenios, TISS e faturamento privado

O faturamento de convenios cobre operadoras, planos, guias, lotes e glosas.

Inclui:

- operadoras;
- planos;
- vinculo paciente-convenio;
- validacao de cobertura;
- guias TISS;
- itens de guia;
- lotes de convenio;
- exportacoes;
- glosas;
- recursos de glosa;
- acompanhamento financeiro relacionado ao faturamento.

### Financeiro

O financeiro organiza a visao economica da clinica.

Inclui:

- contas financeiras;
- categorias;
- centros de custo;
- transacoes;
- receitas e despesas;
- fluxo de caixa;
- DRE;
- fechamento mensal;
- KPIs;
- relatorios financeiros estrategicos;
- templates de relatorio.

### Relatorios e indicadores

Relatorios e indicadores apoiam a gestao diaria, a melhoria operacional e a tomada de decisao.

Inclui:

- indicadores clinicos;
- indicadores de sessoes HD;
- indicadores de exames;
- indicadores de agenda;
- indicadores de estoque;
- indicadores de faturamento;
- indicadores financeiros;
- relatorios estrategicos;
- paineis de monitoramento;
- visoes por unidade e perfil quando aplicavel.

### Administracao

Administracao concentra a configuracao estrutural do sistema.

Inclui:

- organizacoes;
- clinicas;
- unidades;
- usuarios;
- perfis;
- permissoes;
- protecao do usuario master;
- profissionais de saude;
- especialidades;
- equipes;
- escalas;
- plantoes;
- configuracoes do sistema;
- sessoes administrativas;
- auditoria administrativa.

### Auditoria, seguranca e compliance

Compliance garante trilha de auditoria e controle sobre acoes sensiveis.

Inclui:

- logs de acoes sensiveis;
- registro de acesso negado;
- login e logout;
- alteracoes criticas;
- confirmacao de senha para acoes sensiveis;
- assinatura digital;
- documentos assinados;
- bloqueio de edicao de documento assinado;
- storage privado;
- policies por recurso;
- protecao contra exposicao de senhas, tokens e payloads sensiveis;
- estrutura para LGPD, governanca e revisao de acessos.

## Stack tecnica

| Camada | Tecnologia | Papel no sistema |
| --- | --- | --- |
| Linguagem backend | PHP 8.3+ | Base da aplicacao |
| Framework backend | Laravel 13 | Rotas, controllers, models, migrations, filas, validacao, auth e estrutura web |
| Banco de dados | MySQL 8+ | Persistencia principal |
| ORM | Eloquent | Models, relacionamentos e consultas |
| Frontend server-rendered | Blade | Views renderizadas pelo Laravel |
| Build frontend | Vite 7 | Build, assets e servidor de desenvolvimento frontend |
| CSS | CSS proprio, TailwindCSS 4, PostCSS e Autoprefixer | Design system, utilitarios e compatibilidade |
| JavaScript | JavaScript modular com `type: module` | Comportamentos de tela e componentes |
| Icones | `lucide-static` | Referencia visual de iconografia |
| Autorizacao | Spatie Laravel Permission 7 | Roles e permissions |
| Autenticacao | Laravel Auth e Laravel Breeze | Login interno, reset de senha e base de autenticacao |
| Portal do paciente | Autenticacao separada | Isola acesso do paciente do painel interno |
| Testes | PHPUnit 12 e Laravel Test Suite | Testes automatizados |
| Qualidade PHP | Laravel Pint | Padrao de formatacao |
| Debug/log local | Laravel Pail | Leitura de logs em desenvolvimento |
| Sessao, cache e filas | Drivers configuraveis, com suporte a database | Infraestrutura operacional |
| Storage | Disco privado | Documentos sensiveis e arquivos protegidos |
| Scripts | Bash | Backup, restore e apoio operacional |

Dependencias principais:

- `laravel/framework`
- `spatie/laravel-permission`
- `laravel/breeze`
- `phpunit/phpunit`
- `laravel/pint`
- `vite`
- `tailwindcss`
- `laravel-vite-plugin`
- `axios`
- `lucide-static`
- `concurrently`

## Arquitetura do codigo

O sistema e modular. Cada dominio vive dentro de `app/Modules`, e recursos compartilhados ficam em `app/Shared`.

Estrutura resumida:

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
    Operations/
    Pharmacy/
    Purchases/
    Scheduling/
    Sus/
  Shared/
resources/
  views/
    components/
    pages/
  js/
  css/
routes/
  modules/
tests/
  Feature/
  Unit/
docs/
scripts/
database/
  migrations/
  seeders/
```

Padrao interno:

- **Routes** definem os caminhos HTTP.
- **Controllers** recebem a requisicao, chamam services e retornam views ou redirects.
- **Form Requests** validam entrada.
- **Services** concentram regra de negocio.
- **Models** representam tabelas e relacionamentos.
- **Enums** padronizam estados e classificacoes.
- **Policies** controlam autorizacao por entidade.
- **Middlewares** aplicam regras de acesso, autenticacao, unidade e seguranca.
- **Seeders** criam dados base, permissoes, roles, catalogos e dados de demonstracao quando chamado.
- **Migrations** criam e evoluem o banco.
- **Views Blade** montam as telas.
- **Componentes `x-ui`** padronizam botoes, cards, tabelas, inputs, alertas e estados vazios.
- **Tests** validam fluxos criticos por modulo.

### Fluxo tecnico de uma funcionalidade

Exemplo: cadastro de um item de estoque.

1. A rota fica em `routes/modules/inventory.php`.
2. O controller fica em `app/Modules/Inventory/Http/Controllers`.
3. A validacao fica em `app/Modules/Inventory/Http/Requests`.
4. A regra de negocio fica em `app/Modules/Inventory/Services`.
5. O model fica em `app/Modules/Inventory/Models`.
6. A permissao vem da matriz RBAC.
7. A tela fica em `resources/views/pages/inventory`.
8. O teste fica em `tests/Feature/Inventory`.

Esse padrao se repete nos outros dominios.

## Banco de dados e dados base

O banco e evoluido por migrations. Os seeders populam dados estruturais e catalogos iniciais.

Exemplos de dados criados por seeders:

- roles e permissoes;
- usuario master;
- configuracoes do sistema;
- estruturas base de administracao;
- catalogos clinicos;
- NANDA, NIC e NOC;
- estruturas de dialise;
- maquinas;
- agenda HD demonstrativa;
- itens e rastreabilidade de estoque;
- farmacia;
- compras;
- financeiro;
- SUS;
- convenios;
- dados ficticios de demonstracao quando o comando de demo e executado.

Importante: dados demo devem ficar fora do fluxo padrao de producao. Use apenas dados ficticios em demonstracoes.

## Seguranca, auditoria e LGPD

Camadas presentes:

- autenticacao no painel interno;
- autenticacao separada no portal do paciente;
- middleware de usuario ativo;
- middleware de acesso ao painel;
- middleware de contexto de unidade;
- middleware de troca obrigatoria de senha;
- throttle em rotas sensiveis;
- RBAC por permissao;
- policies por entidade;
- confirmacao de senha para acoes criticas;
- auditoria de acoes importantes;
- auditoria de acessos negados;
- validacao com Form Requests;
- storage privado para documentos sensiveis;
- downloads por controllers autorizados;
- cookies seguros em producao;
- headers HTTP de hardening;
- seeders protegidos contra senha padrao em producao;
- dados demo fora do fluxo padrao de producao;
- cuidado para nao registrar senha, token ou payload sensivel em logs.

Regras praticas:

- Nunca exponha documento sensivel em disco publico.
- Nunca faca download direto sem controller autorizado.
- Nunca registre senha, token, documento sensivel ou payload clinico em log comum.
- Revise periodicamente permissoes, acessos excepcionais e trilhas auditaveis.
- Use ambiente, contrato, politica de seguranca e base legal adequados antes de dados reais.

## Design e experiencia de uso

A interface foi organizada para parecer sistema de trabalho, nao landing page.

Principios:

- navegacao lateral agrupada por area;
- dashboard como central operacional;
- layout responsivo;
- componentes `x-ui` para cards, botoes, inputs, selects, alertas, modais, badges e tabelas;
- tipografia e espacamentos consistentes;
- estados vazios claros;
- feedbacks de sucesso e erro;
- acoes principais visiveis;
- menos decoracao visual;
- mais clareza para uso repetido em ambiente clinico;
- densidade adequada para operacao real.

Arquivos principais:

- `resources/css/app.css`
- `resources/css/variables.css`
- `resources/views/components/ui`
- `resources/views/components/navigation/sidebar.blade.php`
- `resources/views/components/layouts/app.blade.php`
- `resources/views/pages`
- `resources/js`

A rota `/ui-preview` pode ser usada para revisar os componentes visuais.

## Instalacao local

### Requisitos

- PHP 8.3+.
- Composer.
- Node.js LTS.
- npm.
- MySQL 8+.
- Extensoes PHP exigidas pelo Laravel.

### Passo a passo

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Configure o banco no `.env`:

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
DB_PASSWORD=
```

Usuario master:

```env
MASTER_USER_NAME="NephroCore Master"
MASTER_USER_EMAIL=master@nephrocore.local
MASTER_USER_PASSWORD=
```

Em producao, `MASTER_USER_PASSWORD` deve ser definido com senha forte antes de executar seeders.

## Modo MVP SaaS

Para primeira venda ou demonstracao guiada, ative no `.env`:

```env
NEPHROCORE_MVP_MODE=true
```

Esse modo reduz a navegacao, destaca o guia da demo em `/demo-guide` e foca o dashboard no fluxo essencial: administracao, pacientes, agenda, sala HD, estoque, relatorios e auditoria. Os modulos avancados continuam no codigo e voltam a aparecer quando a flag e desligada.

## Acabamento Front-end SaaS

A camada visual foi ajustada para uma primeira apresentacao comercial mais forte, mantendo o sistema como ferramenta de trabalho:

- paleta global mais clinica e profissional;
- shell interno com superfícies mais leves;
- login com posicionamento SaaS e mensagem de seguranca;
- sidebar e topbar mais polidas;
- cards, badges, tabelas e metric cards padronizados;
- dashboard MVP com checklist de primeira demo;
- guia `/demo-guide` com roteiro de apresentacao;
- modo MVP indicado visualmente quando ativo.

Arquivos centrais dessa experiencia:

- `resources/css/variables.css`
- `resources/css/app.css`
- `resources/css/utilities.css`
- `resources/views/components/layouts/app.blade.php`
- `resources/views/components/layouts/auth.blade.php`
- `resources/views/components/navigation/sidebar.blade.php`
- `resources/views/components/navigation/topbar.blade.php`
- `resources/views/pages/dashboard/index.blade.php`
- `resources/views/pages/demo-guide.blade.php`

## Ambiente de demonstracao

Para preparar um ambiente demonstrativo com dados ficticios:

```bash
php artisan nephrocore:demo-prepare
```

Credenciais demonstrativas:

| Perfil | E-mail |
| --- | --- |
| Administrador | `admin.demo@nephrocore.local` |
| Medico | `medico.demo@nephrocore.local` |
| Enfermagem | `enfermagem.demo@nephrocore.local` |
| Faturamento | `faturamento.demo@nephrocore.local` |
| Auditoria | `auditoria.demo@nephrocore.local` |

Senha da demonstracao:

```text
DemoNephroCore123!
```

Use dados ficticios em demonstracoes. Nao carregue dados reais de pacientes em ambiente local, tunel temporario ou apresentacao sem contrato, infraestrutura, politica de seguranca, responsabilidade tecnica e base legal definidos.

## Producao

Use `.env.production.example` como base e mantenha segredos fora do repositorio.

Fluxo tecnico recomendado:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
php artisan nephrocore:system-check
php artisan nephrocore:production-check
```

Requisitos minimos de producao:

- HTTPS definitivo.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- `APP_KEY` exclusivo.
- Banco MySQL com backup.
- Usuario master com senha forte.
- Cookie seguro.
- Sessao criptografada.
- Cache persistente.
- Fila supervisionada.
- Scheduler no cron.
- SMTP real se houver envio externo.
- Storage privado protegido.
- Logs com retencao.
- Monitoramento de jobs falhos, HTTP 5xx, disco, CPU e memoria.
- Politica de backup e restore testada.
- Controle de acesso revisado.
- Homologacao dos fluxos assistenciais, financeiros e regulatorios.

Documentos relacionados:

- [Deploy Ubuntu](docs/DEPLOYMENT.md)
- [Runbook de entrada em producao](docs/GO_LIVE_RUNBOOK.md)
- [Checklist de producao](docs/PRODUCTION_CHECKLIST.md)
- [Checklist de piloto](docs/PILOT_OPERATION_CHECKLIST.md)

## Backup e restore

Backup:

```bash
BACKUP_DIR=/var/backups/nephrocore BACKUP_RETENTION_DAYS=14 scripts/backup.sh
```

Restore:

```bash
scripts/restore.sh /caminho/database-YYYYmmdd-HHMMSS.sql.gz /caminho/private-storage-YYYYmmdd-HHMMSS.tar.gz
```

Regras importantes:

- Nunca teste restore no banco de producao.
- Use banco isolado para homologacao.
- Valide dump, storage privado, login, documento privado e `nephrocore:system-check`.
- Copie backups para storage externo criptografado.
- Backup so e confiavel depois de restore testado.

## Comandos uteis

```bash
# Servidor local
php artisan serve

# Desenvolvimento completo via Composer, quando configurado
composer run dev

# Build dos assets
npm run build

# Vite em desenvolvimento
npm run dev

# Testes
php artisan test

# Testes compactos
php artisan test --compact

# Formatacao PHP
php vendor/bin/pint

# Checar formatacao sem alterar arquivos
php vendor/bin/pint --test

# Diagnostico interno
php artisan nephrocore:system-check

# Diagnostico de producao
php artisan nephrocore:production-check

# Listar rotas
php artisan route:list --except-vendor

# Preparar demonstracao
php artisan nephrocore:demo-prepare

# Limpar caches
php artisan optimize:clear
```

## Validacao recomendada

Antes de demonstracao, homologacao ou entrega:

```bash
composer audit --format=plain
npm audit --audit-level=high
npm run build
php ./vendor/bin/pint --test
php artisan test
php artisan nephrocore:system-check
php artisan nephrocore:production-check
git diff --check
```

Smoke test funcional:

- login interno;
- dashboard principal;
- menu lateral por perfil;
- cadastro e consulta de paciente;
- perfil do paciente;
- prontuario;
- documento privado e download autorizado;
- portal do paciente;
- sala HD;
- sessao de hemodialise;
- prescricao aplicada a sessao;
- SAE e checklist;
- agenda;
- estoque e rastreabilidade;
- farmacia clinica;
- compras;
- consumo por paciente;
- faturamento SUS;
- convenios e TISS;
- financeiro;
- relatorios;
- auditoria;
- backup e restore em ambiente isolado.

## Rotas principais

| Area | Caminho |
| --- | --- |
| Login interno | `/login` |
| Dashboard | `/admin/dashboard` |
| Pacientes | `/admin/patients` ou `/clinical/patients` |
| Sala HD | `/admin/dialysis/room-dashboard` ou `/dialysis/room-dashboard` |
| Monitoramento HD | `/admin/dialysis/monitoring/board` ou `/dialysis/monitoring/board` |
| Agenda HD | `/admin/dialysis/schedule` ou `/dialysis/schedule` |
| Estoque | `/admin/inventory/dashboard` ou `/inventory/dashboard` |
| Compras | `/purchases/dashboard` |
| Faturamento SUS | `/sus/dashboard` |
| Convenios/TISS | `/insurance-billing/dashboard` |
| Financeiro | `/financial/dashboard` |
| Painel operacional | `/operations/realtime-panel` |
| Auditoria/compliance | `/compliance` |
| Portal do paciente | `/portal/login` |
| Health publico | `/health` |
| Preview de UI | `/ui-preview` |

Algumas rotas podem variar conforme prefixos, permissoes, ambiente e versao de deploy. Use `php artisan route:list --except-vendor` para confirmar no ambiente atual.

## Documentacao complementar

Documentos uteis em `docs/`:

| Tema | Documento |
| --- | --- |
| Arquitetura | `docs/ARCHITECTURE.md`, `docs/FINAL_ARCHITECTURE.md` |
| Indice de modulos | `docs/MODULE_INDEX.md` |
| Convencoes | `docs/CONVENTIONS.md` |
| Frontend | `docs/FRONTEND.md` |
| Autenticacao | `docs/AUTHENTICATION.md` |
| RBAC | `docs/RBAC.md` |
| Seguranca | `docs/SECURITY.md` |
| Auditoria | `docs/AUDIT.md` |
| Administracao | `docs/ADMINISTRATION.md`, `docs/MULTIUNIT.md` |
| Profissionais | `docs/HEALTHCARE_PROFESSIONALS.md`, `docs/PROFESSIONAL_ROSTERS.md` |
| Dashboard | `docs/DASHBOARD.md` |
| Painel operacional | `docs/OPERATIONAL_REALTIME_PANEL.md` |
| Pacientes | `docs/PATIENTS.md`, `docs/PATIENT_CONTACTS.md` |
| Portal do paciente | `docs/PATIENT_PORTAL.md` |
| Documentos | `docs/PATIENT_DOCUMENTS.md` |
| Prontuario | `docs/MEDICAL_RECORDS.md` |
| Timeline | `docs/ADVANCED_PATIENT_TIMELINE.md` |
| SOAP | `docs/SOAP_NOTES.md` |
| Evolucoes multidisciplinares | `docs/MULTIDISCIPLINARY_NOTES.md` |
| Diagnosticos | `docs/DIAGNOSES.md` |
| Condicoes clinicas | `docs/CLINICAL_CONDITIONS.md` |
| Prescricoes medicas | `docs/MEDICAL_PRESCRIPTIONS.md` |
| Exames | `docs/EXAMS.md` |
| Assinatura digital | `docs/DIGITAL_SIGNATURES.md` |
| Hemodialise | `docs/HEMODIALYSIS_SESSIONS.md` |
| Estrutura HD | `docs/DIALYSIS_FACILITY.md` |
| Maquinas HD | `docs/DIALYSIS_MACHINES.md` |
| Agenda operacional HD | `docs/HEMODIALYSIS_OPERATIONAL_SCHEDULE.md` |
| Prescricao dialitica | `docs/DIALYSIS_PRESCRIPTIONS.md` |
| Monitoramento HD | `docs/HEMODIALYSIS_MONITORING.md` |
| Dashboard Sala HD | `docs/DIALYSIS_ROOM_DASHBOARD.md` |
| Indicadores HD | `docs/DIALYSIS_INDICATORS.md` |
| Enfermagem / SAE | `docs/NURSING_SAE.md` |
| Checklists | `docs/NURSING_CHECKLISTS.md` |
| NANDA/NIC/NOC | `docs/NANDA_DIAGNOSES.md`, `docs/NIC_PRESCRIPTIONS.md`, `docs/NOC_OUTCOMES.md` |
| Agenda | `docs/MEDICAL_APPOINTMENTS.md`, `docs/SCHEDULING_ENGINE.md` |
| Protocolos clinicos | `docs/CLINICAL_PROTOCOLS.md` |
| Estoque | `docs/INVENTORY.md` |
| Rastreabilidade | `docs/INVENTORY_TRACEABILITY.md` |
| Recall e seguranca | `docs/INVENTORY_SAFETY_RECALL.md` |
| Consumo | `docs/PATIENT_CONSUMPTIONS.md` |
| Farmacia clinica | `docs/CLINICAL_PHARMACY.md` |
| Compras | `docs/PURCHASES.md` |
| Convenios | `docs/INSURANCE.md` |
| Convenios/TISS | `docs/INSURANCE_TISS_BILLING.md` |
| SUS | `docs/SUS_BILLING.md` |
| Financeiro | `docs/FINANCIAL.md` |
| Relatorios financeiros | `docs/FINANCIAL_REPORTS.md` |
| Notificacoes | `docs/NOTIFICATIONS.md` |
| Eventos criticos | `docs/CRITICAL_EVENTS.md` |
| Integracao de equipamentos | `docs/EQUIPMENT_INTEGRATION.md` |
| Performance | `docs/PERFORMANCE.md` |
| Deploy | `docs/DEPLOYMENT.md` |
| Producao | `docs/GO_LIVE_RUNBOOK.md`, `docs/PRODUCTION_CHECKLIST.md`, `docs/PRODUCTION_READINESS.md` |
| Piloto | `docs/PILOT_OPERATION_CHECKLIST.md` |
| Demonstracao | `docs/PRESENTATION_GUIDE.md`, `docs/DEMO_LOCAL_COM_CLOUDFLARE_TUNNEL.md` |
| SaaS e MVP | `docs/SAAS_MVP_AUDIT.md` |

## Limites e homologacoes obrigatorias

Antes de usar com dados reais, ainda e obrigatorio homologar:

- SUS/APAC/BPA com regras e operacao local;
- TISS com operadoras reais;
- TDMS com equipamentos e token real;
- importacao de laboratorio com formato real;
- assinatura digital com provedor ICP-Brasil quando exigido;
- backup e restore em ambiente isolado;
- perfis de acesso com a clinica piloto;
- fluxo diario da equipe com dados controlados;
- responsabilidade tecnica;
- LGPD;
- termos de uso;
- politica de privacidade;
- infraestrutura;
- contratos;
- monitoramento;
- plano de contingencia.

O sistema possui estrutura tecnica para esses fluxos, mas homologacao operacional e regulatoria depende do ambiente, contratos, integracoes, regras da clinica e validacao profissional.

## Boas praticas de evolucao

- Nao inserir regra de negocio em Blade.
- Nao duplicar validacao em controller.
- Nao bypassar policies ou middleware.
- Nao expor documento sensivel em disco publico.
- Nao registrar senha, token ou payload sensivel em logs.
- Nao usar seeders de demonstracao em producao.
- Preferir services para regra de dominio.
- Preferir Form Requests para validacao.
- Preferir components `x-ui` para telas novas.
- Adicionar permissao nova na matriz RBAC antes de usar.
- Criar testes para fluxos criticos.
- Rodar testes antes de publicar alteracao.
- Testar restore antes de considerar backup confiavel.
- Documentar decisoes importantes em `docs/`.

## Roadmap recomendado

Proximos passos naturais:

- revisao visual manual em desktop, notebook, tablet e celular;
- homologacao com uma clinica piloto;
- checklist diario com equipe real;
- pipeline CI/CD;
- ambiente de staging;
- monitoramento centralizado;
- teste de carga com volume realista;
- revisao LGPD e termos de operacao;
- integracao de laboratorio conforme fornecedor;
- integracao TDMS com equipamento real;
- homologacao TISS por operadora;
- homologacao SUS por competencia e retorno;
- revisao de backup e restore recorrente;
- treinamento por perfil profissional.

## Licenca e uso

Este repositorio representa um sistema especializado para operacao de saude. Antes de uso em producao, valide infraestrutura, seguranca, conformidade legal, LGPD, backups, logs, auditoria, responsabilidades clinicas e homologacao dos fluxos assistenciais.

NephroCore: nucleo operacional para clinicas renais que precisam de organizacao, rastreabilidade e governanca de verdade.
