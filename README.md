# NephroCore

ERP médico enterprise para nefrologia, hemodiálise e gestão integrada de clínicas renais.

Este documento descreve o estado atual do sistema na primeira entrega, o que já foi construído, como a solução está organizada tecnicamente e qual é o plano para a segunda etapa, prevista para concluir o produto no próximo mês.

O objetivo estratégico é construir um sistema tão bom quanto ou melhor que o NephroSys, referência nacional em gestão clínica e administrativa para unidades de diálise, com foco em prontuário, sala de diálise, SAE, faturamento, rastreabilidade, segurança, acesso remoto, assinatura digital e integração operacional.

## Resumo executivo

O NephroCore é uma plataforma web modular para operação completa de uma clínica de nefrologia/hemodiálise. A primeira entrega já cobre os principais fluxos clínicos, assistenciais, administrativos, financeiros e de governança.

Em termos simples: o sistema não é apenas um cadastro de pacientes. Ele já possui base para funcionar como núcleo operacional de uma unidade renal, conectando atendimento, prontuário, sessões de hemodiálise, enfermagem, estoque, farmácia, faturamento, auditoria, relatórios e permissões de acesso.

Em termos técnicos: o projeto é uma aplicação Laravel 13 com arquitetura modular por domínio, autenticação enterprise, RBAC, multiunidade, auditoria centralizada, policies, Form Requests, services de regra de negócio, dashboards operacionais, storage privado, filas, notificações, seeders de demonstração e suíte automatizada de testes.

## Estado atual da primeira entrega

Data de validação local deste README: 31/05/2026.

O sistema está em ambiente local, com `APP_NAME=NephroCore`, `APP_ENV=local`, timezone `America/Sao_Paulo`, locale `pt_BR`, banco MySQL, cache/fila/sessão preparados em banco de dados e storage público linkado.

Verificações executadas:

| Verificação | Resultado |
| --- | --- |
| `php artisan about` | Aplicação reconhecida como NephroCore, Laravel 13.9.0, PHP 8.5.4 |
| `php artisan route:list --except-vendor` | 1191 rotas registradas |
| `npm run build` | Build Vite concluído com sucesso |
| `php artisan nephrocore:system-check` | Banco, cache, storage privado, fila e tabelas centrais OK |
| `composer audit` | Nenhum advisory de vulnerabilidade encontrado |
| `php artisan test` | 209 testes passando, 1061 assertions |

Resultado do `system-check`:

| Item | Situação |
| --- | --- |
| Database | ok |
| Cache | ok |
| Private storage | ok |
| Queue | prepared |
| Usuários ativos | 12 |
| Sessões ativas | 1 |
| Jobs falhos | 0 |

Tabelas centrais verificadas pelo diagnóstico interno:

- `users`
- `audit_logs`
- `units`
- `patients`
- `hemodialysis_sessions`
- `inventory_items`
- `pharmacy_dispensations`
- `financial_transactions`
- `sus_billings`
- `insurance_billing_batches`
- `financial_report_runs`

## O que já foi feito

### 1. Núcleo enterprise

O sistema já possui uma base corporativa para operação real:

- Autenticação de usuários internos.
- Controle de usuários ativos/inativos.
- Perfis operacionais por função.
- Controle de permissões por RBAC.
- Proteção de usuário master.
- Auditoria de login, logout, alterações e acessos negados.
- Multiunidade, permitindo separar dados por unidade clínica.
- Notificações internas.
- Preferências de notificação.
- Painel administrativo.
- Health check público em `/health`.
- Diagnóstico autenticado em `/system/health`.
- Métricas protegidas em `/system/metrics`.

RBAC significa Role-Based Access Control. Na prática, cada usuário recebe papéis e permissões, e o sistema decide o que ele pode ver ou executar. Isso reduz risco operacional e ajuda em conformidade, porque médico, enfermagem, faturamento, auditoria e administração não precisam ter o mesmo nível de acesso.

### 2. Segurança e conformidade

A primeira entrega já inclui mecanismos importantes de governança:

- Middleware de usuário ativo.
- Middleware de acesso ao painel.
- Middleware de senha alterada.
- Middleware de confirmação para ações sensíveis.
- Middleware de contexto de unidade.
- Policies para autorização por recurso.
- Form Requests para validação de entrada.
- Storage privado para documentos sensíveis.
- Auditoria com valores antigos e novos quando aplicável.
- Proteção para não expor senha em trilhas de auditoria.
- Assinatura digital de documentos clínicos.
- Bloqueio de edição de registros assinados/finalizados.

Em linguagem clara: o sistema foi desenhado para registrar quem fez o quê, quando fez, em qual unidade, e com qual permissão. Esse tipo de trilha é essencial em software de saúde.

### 3. Pacientes e prontuário

O módulo clínico já cobre uma parte ampla do prontuário eletrônico:

- Cadastro e gestão de pacientes.
- Prontuário médico.
- Linha do tempo clínica.
- Eventos manuais e automáticos.
- Timeline avançada com filtros, agrupamentos e revisão.
- Notas SOAP.
- Evoluções multidisciplinares.
- Prescrições médicas.
- Exames, solicitações, resultados e anexos.
- Diagnósticos do paciente.
- Condições clínicas.
- Alergias e alertas clínicos.
- Contatos do paciente.
- Documentos do paciente.
- Controle de documentos sensíveis.
- Portal do paciente.

SOAP é um modelo de registro clínico dividido em Subjetivo, Objetivo, Avaliação e Plano. Ele organiza a consulta e facilita continuidade assistencial.

A timeline clínica centraliza eventos relevantes do paciente para que a equipe não precise procurar informações espalhadas. Isso é especialmente importante em nefrologia, onde o cuidado envolve consultas, exames, sessões, intercorrências, prescrições, documentos e condutas de múltiplos profissionais.

### 4. Portal do paciente

O projeto já possui um painel separado para pacientes:

- Login próprio do paciente.
- Convite de acesso por token.
- Perfil do paciente.
- Preferências.
- Documentos liberados.
- Download auditado.
- Timeline liberada ao paciente.
- Informações de convênio/seguro.
- Contatos.
- Notificações.
- Bloqueio de conta desativada.
- Separação entre painel interno e portal do paciente.

Esse ponto aproxima o produto de uma experiência moderna de acesso remoto, além de preparar terreno para recursos de teleatendimento, comunicação assistencial e transparência com o paciente.

### 5. Hemodiálise e operação da sala

O sistema já tem módulos fortes para hemodiálise:

- Estrutura física de diálise.
- Setores.
- Salas.
- Estações.
- Máquinas.
- Vínculo de máquina com estação.
- Bloqueio, manutenção, movimentação e aposentadoria de máquinas.
- Mapa operacional.
- Agenda operacional de hemodiálise.
- Templates de agenda.
- Bloqueios de agenda.
- Ocorrências.
- Confirmação, cancelamento e reagendamento.
- Geração de sessão a partir da agenda.
- Sessões de hemodiálise.
- Início e encerramento de sessão.
- Aplicação de prescrição à sessão.
- Override de prescrição com justificativa.
- Medições durante sessão.
- Incidentes.
- Solicitação de revisão.
- Monitoramento.
- Alertas assistenciais.
- Indicadores de adequação.
- Tendências por paciente.
- Painel da sala de diálise.
- Quick view por sessão/estação.

O painel de sala de diálise é um dos pontos mais estratégicos do produto, porque traduz dados clínicos e operacionais em uma visão de acompanhamento em tempo quase real. Esse tipo de recurso é central para competir com sistemas especializados em nefrologia.

### 6. Indicadores de diálise

A primeira entrega inclui calculadoras e indicadores:

- URR.
- Kt/V por Daugirdas.
- Ultrafiltração.
- Score de adequação.
- Alertas para inadequação severa.
- Persistência de indicadores.
- Relatórios e exportação de adequação.
- Tendências clínicas por paciente.

URR e Kt/V são indicadores usados para avaliar a adequação da hemodiálise. O sistema já traz esse raciocínio para dentro do fluxo operacional, em vez de tratar os cálculos como planilhas externas.

### 7. Enfermagem, SAE, NANDA, NIC e NOC

O NephroCore já possui base avançada para enfermagem:

- SAE.
- Histórico de enfermagem.
- Diagnósticos de enfermagem.
- Riscos.
- Plano de cuidados.
- Evoluções.
- Prescrições de enfermagem.
- Catálogo NANDA.
- Sugestões NANDA baseadas em contexto clínico.
- Catálogo NIC.
- Sugestões NIC vinculadas a diagnósticos.
- Prescrição NIC.
- NOC como base de resultados.
- Checklists de enfermagem.
- Checklists por sessão.
- Itens obrigatórios.
- Bloqueio de conclusão quando exigências não são cumpridas.
- Assinatura/registro de conclusão.
- Geração de alerta a partir de falha crítica.

SAE significa Sistematização da Assistência de Enfermagem. NANDA, NIC e NOC são classificações utilizadas para estruturar diagnóstico, intervenção e resultado de enfermagem. Esse conjunto é importante porque aproxima o sistema de uma operação assistencial padronizada, auditável e tecnicamente defensável.

### 8. Protocolos clínicos

O módulo de protocolos clínicos já tem:

- Cadastro de protocolos.
- Categorias clínicas.
- Motor de execução.
- Recomendações.
- Tarefas geradas por protocolo.
- Aprovação médica.
- Rejeição com auditoria.
- RBAC específico.
- Regras e serviços separados.

O motor de protocolos permite transformar conhecimento clínico em fluxo operacional. Em vez de depender apenas de memória ou comunicação informal, o sistema pode sugerir condutas, tarefas e revisões conforme contexto do paciente.

### 9. Agenda médica e conflitos

A primeira entrega inclui agenda assistencial:

- Agenda médica.
- Disponibilidade.
- Bloqueios.
- Calendário.
- Criação de atendimento.
- Check-in.
- Confirmação.
- Início.
- Finalização.
- No-show.
- Cancelamento.
- Reagendamento.
- Encaixe urgente.
- Validação de conflitos.
- Regras de agendamento.
- Sugestões de agenda.

O sistema já tem um embrião de motor de agenda, não apenas uma tabela de horários. Isso permite evoluir para otimização de ocupação, prevenção de conflitos e sugestões inteligentes.

### 10. Profissionais, escalas e administração

O módulo administrativo cobre:

- Organizações.
- Unidades.
- Profissionais de saúde.
- Especialidades.
- Vínculo profissional-unidade.
- Times profissionais.
- Tipos de turno.
- Escalas.
- Troca de plantão.
- Presença/ausência.
- Carga de trabalho.
- Painéis de escala.
- Regras para impedir alocação indevida.
- Controle por multiunidade.

Isso é importante porque uma clínica de diálise não depende apenas do médico. A operação exige coordenação entre enfermagem, técnicos, administração, faturamento, estoque e auditoria.

### 11. Estoque, rastreabilidade e recall

O módulo de inventário já está bastante completo:

- Itens de estoque.
- Lotes.
- Validade.
- Entrada e saída.
- Ajustes.
- Transferências.
- Contagens.
- FEFO.
- Bloqueio de lote vencido.
- Impedimento de estoque negativo.
- Rastreabilidade por lote.
- Consumo vinculado à sessão/paciente.
- Alertas de validade.
- Recall.
- Quarentena.
- Descarte.
- Impacto de recall por paciente e sessão.
- Relatórios de rastreabilidade.
- Dashboard de estoque.

FEFO significa First Expire, First Out. Em saúde, esse controle é essencial porque materiais e medicamentos com validade menor devem sair primeiro, reduzindo desperdício e risco assistencial.

O recurso de recall é especialmente relevante: quando um lote precisa ser bloqueado ou investigado, o sistema consegue rastrear onde ele foi usado, quais pacientes foram impactados e quais sessões consumiram o item.

### 12. Farmácia clínica

O módulo de farmácia inclui:

- Painel de farmácia.
- Dispensações.
- Separação.
- Entrega.
- Devolução.
- Perda/desperdício.
- Revisões farmacêuticas.
- Aprovação/rejeição de revisão.
- Intervenções farmacêuticas.
- Reconciliação medicamentosa.
- Integração com consumo e estoque.

Esse módulo conecta medicamento, paciente, prescrição, estoque e auditoria. É uma parte importante para reduzir erro de medicação e melhorar rastreabilidade.

### 13. Consumo por paciente e sessão

O sistema já registra consumo assistencial:

- Consumo por paciente.
- Consumo por sessão.
- Protocolos de consumo.
- Confirmação de consumo.
- Retorno.
- Perda.
- Validação FEFO.
- Bloqueio por lote inválido.
- Integração com movimentação de estoque.
- Registro em timeline.
- Auditoria.
- Dashboard.

Essa camada transforma estoque em custo assistencial rastreável. Para clínicas de diálise, isso é relevante porque sessões consomem insumos padronizados e também itens variáveis por paciente, intercorrência e prescrição.

### 14. Compras

O módulo de compras cobre:

- Solicitações/pedidos.
- Itens de pedido.
- Aprovação.
- Cancelamento.
- Fechamento.
- Recebimento.
- Sugestões de compra.
- Qualificação de fornecedores.
- Integração com estoque.

Esse fluxo fecha o ciclo operacional entre consumo, nível de estoque, necessidade de reposição, compra e recebimento.

### 15. Financeiro

O sistema já contempla gestão financeira:

- Contas a pagar.
- Contas a receber.
- Transações financeiras.
- Fluxo de caixa.
- Saldo.
- DRE.
- Fechamento financeiro.
- Snapshots de fechamento.
- Relatórios estratégicos.
- Templates de relatório.
- Geração de relatório.
- Download controlado.
- Auditoria.
- Dashboard financeiro.
- Controle por unidade.

DRE significa Demonstração do Resultado do Exercício. No contexto do sistema, o objetivo é oferecer visão gerencial de receitas, despesas e resultado, ajudando a clínica a tomar decisões administrativas.

### 16. Faturamento SUS

O módulo SUS já possui:

- Competências.
- APAC.
- Itens de APAC.
- BPA.
- Faturamentos.
- Validação.
- Exportação.
- Glosas.
- Resolução de glosas.
- Dashboard SUS.
- Auditoria.
- Controle por permissão.

APAC e BPA são componentes importantes do faturamento ambulatorial no SUS. A presença desses módulos indica que o sistema já está preparado para tratar regras específicas do faturamento público.

### 17. Convênios, TISS e glosas

O sistema já cobre faturamento privado:

- Operadoras.
- Planos.
- Convênios do paciente.
- Elegibilidade/cobertura.
- Guias.
- Itens de guia.
- Validação de autorização.
- Lotes.
- Envio/submissão.
- Exportação XML.
- Versões TISS.
- Glosas.
- Recurso de glosa.
- Resposta de recurso.
- Dashboard.
- Auditoria.

TISS é o padrão de Troca de Informações na Saúde Suplementar. Na segunda etapa, este ponto deve passar por homologação externa e aderência mais rigorosa às versões exigidas por operadoras e ANS.

### 18. Dashboards, relatórios e observabilidade

O NephroCore já possui múltiplos painéis:

- Dashboard enterprise por perfil.
- Dashboard clínico.
- Dashboard de sala de diálise.
- Dashboard de monitoramento.
- Dashboard de estoque.
- Dashboard de farmácia.
- Dashboard financeiro.
- Dashboard SUS.
- Dashboard TISS/convênios.
- Dashboard de profissionais/escalas.
- Dashboard de notificações.
- Relatórios estratégicos.
- Health check e métricas técnicas.

O objetivo desses dashboards é entregar visão operacional e gerencial sem depender de extrações manuais. Isso é um diferencial competitivo importante para gestores clínicos e administrativos.

## Comparação estratégica com NephroSys

O NephroSys se posiciona como sistema de gestão clínica e administrativa para unidades de diálise, com controle desde cadastro/prontuário até faturamento e estoque, rastreabilidade da informação, acesso remoto, telemedicina, assinatura digital, SAE e integração TDMS.

O NephroCore já caminha na mesma direção e, em alguns pontos arquiteturais, já nasce com uma base moderna:

| Área | NephroCore na primeira entrega |
| --- | --- |
| Prontuário | Paciente, timeline, SOAP, documentos, prescrições, exames, diagnósticos e condições clínicas |
| Sala de diálise | Sessões, máquinas, estações, agenda operacional, monitoramento, painel e indicadores |
| Enfermagem | SAE, NANDA, NIC, NOC e checklists |
| Faturamento | SUS, convênios, TISS, guias, lotes, glosas e dashboards |
| Estoque | Lote, validade, FEFO, rastreabilidade, consumo por sessão e recall |
| Segurança | RBAC, multiunidade, auditoria, policies, middlewares e storage privado |
| Telemedicina/assinatura | Assinatura digital e portal do paciente como base para evolução |
| Gestão | Dashboards, relatórios, financeiro, compras, escalas e administração |
| Integração TDMS | Ainda planejada para etapa futura |

O objetivo não é copiar a experiência de outro produto. O objetivo é entregar uma plataforma própria, moderna, auditável e adaptada à realidade operacional de clínicas renais, usando o NephroSys como referência de abrangência de mercado.

## Arquitetura técnica

### Stack principal

- PHP 8.5+.
- Laravel 13.
- MySQL 8+.
- Blade.
- Tailwind CSS.
- Vite.
- JavaScript modular.
- Spatie Laravel Permission.
- PHPUnit 12.
- Laravel Breeze como base de autenticação.
- Sessões, cache e filas preparados para database ou Redis.

### Organização do código

| Caminho | Função |
| --- | --- |
| `app/Modules` | Domínios principais do sistema |
| `app/Models` | Models legados/base compartilhada |
| `app/Policies` | Regras de autorização |
| `app/Http/Middleware` | Proteções transversais de request |
| `app/Services` | Serviços compartilhados |
| `app/Shared` | Suporte comum, DTOs, enums e helpers |
| `routes/modules` | Rotas separadas por domínio |
| `resources/views` | Telas Blade |
| `resources/js` | JavaScript da interface |
| `resources/css` | Estilos globais, variáveis e utilitários |
| `database/migrations` | Estrutura do banco |
| `database/seeders` | Dados iniciais e cenários de demonstração |
| `tests` | Testes unitários e funcionais |
| `docs` | Documentação complementar por módulo |

### Números do projeto

| Métrica | Valor local observado |
| --- | --- |
| Arquivos em `app/Modules` | 1151 |
| Migrations | 63 |
| Arquivos de teste | 64 |
| Documentos em `docs` | 67 |
| Rotas registradas | 1191 |

Esses números mostram que a primeira entrega já é extensa e modularizada. O principal desafio da segunda etapa será consolidar qualidade, acabamento, homologação e integrações, e não começar a arquitetura do zero.

### Padrões adotados

- Controllers finos, deixando regra de negócio em services.
- Form Requests para validação.
- Policies para autorização.
- Enums para estados e categorias.
- DTOs para transporte estruturado de dados em módulos mais complexos.
- Jobs para processamento assíncrono.
- Observers para efeitos automáticos de domínio.
- Seeders para cenários coerentes.
- Testes funcionais cobrindo fluxos de ponta a ponta.
- Migrations versionadas por domínio.

## Instalação local

Pré-requisitos:

- PHP 8.5 ou superior.
- Composer 2.
- Node.js compatível com Vite 7.
- NPM.
- MySQL 8 ou compatível.
- Extensões PHP usuais do Laravel.

Passos:

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=EnterpriseFinalSeeder --force
npm run build
php artisan nephrocore:system-check
```

Para preparar uma demonstração comercial:

```bash
php artisan nephrocore:demo-prepare
php artisan nephrocore:system-check
```

O comando de demonstração prepara usuários e dados institucionais coerentes para apresentação. Ao final, ele mostra os perfis de acesso disponíveis no terminal.

## Execução em desenvolvimento

Servidor Laravel:

```bash
php artisan serve
```

Vite em modo desenvolvimento:

```bash
npm run dev
```

Fila:

```bash
php artisan queue:work --tries=3
```

Scheduler:

```bash
php artisan schedule:work
```

Comando integrado definido no Composer:

```bash
composer run dev
```

Esse comando sobe servidor, fila, logs e Vite em paralelo.

## Validação e qualidade

Comandos recomendados antes de demonstração, entrega ou deploy:

```bash
php artisan optimize:clear
php artisan nephrocore:system-check
php artisan test
npm run build
composer audit
```

Validações opcionais:

```bash
./vendor/bin/pint
php artisan route:list --except-vendor
php artisan about
```

O teste automatizado é uma parte importante do projeto. Ele cobre fluxos de administração, autenticação, pacientes, portal, prontuário, diálise, SAE, faturamento, estoque, farmácia, financeiro, compras, permissões e dashboards.

## Melhorias aplicadas nesta revisão

Durante o pente fino desta etapa, foram feitos ajustes pequenos e seguros:

- Correção de rótulos do enum `ClinicalAlertType` para português acentuado: `Exame crítico`, `Falta em sessão`, `Infecção` e `Medicação`.
- Correção de texto de seed/demo para `Exame crítico aguardando revisão médica`.

Essas alterações não mudam regra de negócio. Elas melhoram a apresentação da interface e deixam os textos clínicos consistentes com outros módulos que já usam acentuação.

## Pontos fortes da primeira entrega

- Cobertura funcional muito ampla para uma primeira fase.
- Arquitetura modular em domínios.
- Forte preocupação com RBAC, auditoria e multiunidade.
- Boa base para rastreabilidade clínica, operacional e financeira.
- Presença de testes automatizados para fluxos críticos.
- Módulos de hemodiálise, SAE, estoque e faturamento já avançados.
- Portal do paciente já iniciado.
- Diagnóstico interno do sistema via comando e rotas de health.
- Documentação complementar extensa em `docs`.

## Pontos de atenção antes de produção

Alguns pontos ainda precisam ser tratados ou homologados antes de considerar o sistema 100% finalizado:

- Configurar produção com `APP_ENV=production` e `APP_DEBUG=false`.
- Habilitar HTTPS e cookies seguros.
- Revisar segredos e variáveis sensíveis fora do repositório.
- Testar backup e restauração do banco.
- Definir worker supervisionado para filas.
- Definir cron real para scheduler.
- Rodar `php artisan optimize` em produção.
- Homologar faturamento TISS com operadoras reais.
- Homologar SUS conforme cenário real da clínica.
- Revisar LGPD, termos de acesso e política de retenção.
- Validar assinatura digital conforme exigências jurídicas do uso real.
- Concluir integrações externas planejadas.
- Criar pipeline CI/CD.
- Adicionar análise estática e cobertura de testes se necessário.
- Revisar performance com volume real de pacientes, sessões e documentos.

## Segunda etapa: plano para finalizar 100%

A segunda etapa deve transformar a base funcional em produto final pronto para operação real, apresentação comercial robusta e possível implantação em produção.

### 1. Acabamento funcional

- Revisar fluxos de ponta a ponta com usuários reais.
- Ajustar mensagens de erro, textos e microcopy.
- Padronizar estados, badges e ações em telas.
- Completar telas que ainda estejam mais técnicas do que comerciais.
- Melhorar experiência em dashboards.
- Refinar filtros, paginação e exportações.
- Garantir que os principais fluxos possam ser demonstrados sem intervenção técnica.

### 2. Homologação clínica

- Revisar prontuário, SOAP, prescrições, exames e diagnósticos com profissionais de saúde.
- Validar indicadores de hemodiálise e limites de alerta.
- Revisar protocolos clínicos.
- Validar SAE, NANDA, NIC e NOC com enfermagem.
- Revisar checklists de sessão.
- Confirmar bloqueios clínicos necessários.
- Documentar responsabilidades de cada perfil profissional.

### 3. Homologação de faturamento

- Revisar APAC, BPA, competências e glosas SUS.
- Validar geração e exportação conforme exigências reais.
- Homologar TISS com operadoras.
- Revisar XML, lotes, guias, autorizações e recursos de glosa.
- Tratar particularidades de convênios locais.
- Validar relatórios de receita e perdas por glosa.

### 4. Integrações

- Planejar integração com laboratórios para importação de exames.
- Planejar integração com equipamentos/sistemas de diálise, incluindo caminho para TDMS ou alternativa equivalente.
- Definir integração com assinatura digital conforme padrão desejado.
- Avaliar envio de e-mail transacional.
- Avaliar SMS/WhatsApp para comunicação operacional, se fizer sentido.
- Planejar APIs externas com autenticação segura.

### 5. Produção, DevOps e observabilidade

- Criar pipeline CI/CD.
- Executar testes automaticamente a cada alteração.
- Adicionar análise estática.
- Configurar ambiente de staging.
- Configurar logs estruturados.
- Configurar alertas externos.
- Avaliar Redis e Horizon para filas.
- Configurar backup automatizado.
- Testar restauração de backup.
- Monitorar `/health`.
- Proteger `/system/health` e `/system/metrics`.
- Documentar runbook de incidentes.

### 6. Performance e escala

- Testar listagens com volume realista.
- Revisar índices de banco.
- Medir queries lentas.
- Garantir eager loading onde necessário.
- Avaliar cache para dashboards.
- Otimizar relatórios pesados.
- Separar jobs demorados para fila.
- Avaliar storage externo para documentos.

### 7. Segurança e LGPD

- Revisar papéis e permissões.
- Revisar logs de auditoria.
- Definir política de retenção de dados.
- Garantir mínimo privilégio por perfil.
- Validar acesso multiunidade.
- Revisar exposição de dados sensíveis.
- Criar termos e políticas do portal do paciente.
- Validar trilhas de acesso a documentos.
- Executar revisão de segurança antes do deploy.

### 8. Demonstração comercial

- Preparar cenário de demonstração com dados realistas.
- Criar roteiro por perfil: gestor, médico, enfermagem, faturamento, estoque, auditoria e paciente.
- Adicionar screenshots em `docs/screenshots`.
- Preparar apresentação curta com diferenciais.
- Comparar módulos com dores reais de clínicas de diálise.
- Mostrar rastreabilidade de ponta a ponta: paciente, sessão, lote, consumo, faturamento e auditoria.

## Roadmap resumido

| Etapa | Status | Observação |
| --- | --- | --- |
| Base Laravel enterprise | Concluída | Laravel 13, autenticação, RBAC, multiunidade |
| Núcleo clínico | Concluído na primeira entrega | Pacientes, prontuário, SOAP, exames, prescrições, documentos |
| Hemodiálise | Concluído na primeira entrega | Sessões, sala, agenda, máquinas, indicadores e monitoramento |
| SAE/enfermagem | Concluído na primeira entrega | SAE, NANDA, NIC, NOC e checklists |
| Estoque/rastreabilidade | Concluído na primeira entrega | Lotes, FEFO, recall, consumo por sessão |
| Farmácia | Concluído na primeira entrega | Dispensação, revisão e intervenção |
| Financeiro | Concluído na primeira entrega | Caixa, DRE, relatórios e dashboards |
| SUS/TISS | Funcional, pendente homologação externa | Precisa validar regras reais e integrações |
| Portal do paciente | Base entregue | Pode evoluir para experiência mais completa |
| Assinatura digital | Base entregue | Precisa validação jurídica/ICP quando aplicável |
| TDMS/equipamentos | Planejado | Integração fica para etapa futura |
| Produção/DevOps | Parcial | Precisa CI/CD, staging, monitoramento e hardening |
| Produto final | Próximo mês | Foco em acabamento, homologação, segurança e performance |

## Documentação complementar

O diretório `docs` possui documentação por tema. Leituras principais:

- `docs/FINAL_ARCHITECTURE.md`
- `docs/PRODUCTION_CHECKLIST.md`
- `docs/PRESENTATION_GUIDE.md`
- `docs/SECURITY.md`
- `docs/RBAC.md`
- `docs/MULTIUNIT.md`
- `docs/DASHBOARD.md`
- `docs/DIALYSIS_ROOM_DASHBOARD.md`
- `docs/HEMODIALYSIS_SESSIONS.md`
- `docs/DIALYSIS_INDICATORS.md`
- `docs/NURSING_SAE.md`
- `docs/SUS_BILLING.md`
- `docs/INSURANCE_TISS_BILLING.md`
- `docs/INVENTORY_TRACEABILITY.md`
- `docs/FINANCIAL_REPORTS.md`

## Como explicar o projeto para o ChatGPT Plus

Use este resumo como prompt inicial se quiser continuar a evolução em outro chat:

```text
Estou construindo o NephroCore, um ERP médico enterprise para nefrologia e hemodiálise, inspirado na abrangência de mercado do NephroSys, mas com arquitetura moderna em Laravel 13.

A primeira entrega já possui módulos de pacientes, prontuário, SOAP, timeline clínica, documentos, portal do paciente, prescrições, exames, diagnósticos, condições clínicas, hemodiálise, sala de diálise, máquinas, estações, agenda operacional, monitoramento, indicadores URR/Kt/V/UF, SAE, NANDA, NIC, NOC, checklists, protocolos clínicos, profissionais, escalas, estoque, lotes, FEFO, rastreabilidade, recall, farmácia clínica, consumo por sessão, compras, financeiro, SUS, TISS/convênios, glosas, auditoria, RBAC, multiunidade, notificações, dashboards, health check e métricas.

Tecnicamente o sistema usa Laravel 13, PHP 8.5+, MySQL, Blade, Tailwind, Vite, Spatie Permission, arquitetura modular em app/Modules, policies, Form Requests, services, DTOs, jobs, observers, migrations, seeders e testes automatizados.

O objetivo da segunda etapa é finalizar o produto no próximo mês, com foco em acabamento de UX, homologação clínica, homologação SUS/TISS, segurança/LGPD, performance, integrações externas, ambiente de produção, CI/CD, observabilidade, documentação comercial e roteiro de demonstração.
```

## Status final desta entrega

A primeira entrega está tecnicamente robusta para demonstração e evolução controlada. O sistema já possui muita funcionalidade real implementada e validada por testes, mas ainda deve ser tratado como uma versão de primeira entrega, não como produção final homologada.

O próximo passo do projeto é consolidar a segunda etapa: acabamento, homologação, integrações, segurança de produção, performance e validação com usuários reais.
