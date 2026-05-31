# Frontend do NephroCore

## Objetivo

A camada frontend do NephroCore foi preparada para sustentar uma experiência SaaS enterprise voltada a operação médica, nefrologia e hemodiálise. O foco inicial é design system, navegação, responsividade e componentes reutilizáveis, sem implementar funcionalidades clínicas incompletas.

## Stack

- Blade como camada server-rendered inicial.
- Vite para build e hot reload.
- TailwindCSS 4 via `@tailwindcss/vite`.
- PostCSS com Autoprefixer.
- Ícones em estilo Lucide, com `lucide-static` instalado como biblioteca de referência visual.

## Organização

```text
resources/css/
├── app.css
├── variables.css
├── utilities.css
├── components/
└── layouts/

resources/js/
├── app.js
├── bootstrap.js
├── core/
├── services/
├── utils/
└── components/

resources/views/
├── layouts/
├── components/
│   ├── ui/
│   ├── navigation/
│   ├── dashboard/
│   ├── forms/
│   ├── feedback/
│   └── tables/
└── pages/
```

## Design System

Os tokens globais ficam em `resources/css/variables.css`. Eles definem cores semânticas, superfícies, bordas, sombras e raios. O tema atual é light, com variáveis preparadas para `data-theme="dark"` em evolução futura.

Componentes Blade reutilizáveis ficam em `resources/views/components/ui`:

- `button`
- `badge`
- `input`
- `textarea`
- `select`
- `table`
- `alert`
- `modal`
- `empty-state`
- `section-header`
- `stat-card`
- `icon`

## Layout

O shell enterprise principal fica em `resources/views/components/layouts/app.blade.php` e é usado por `resources/views/layouts/app.blade.php` para manter compatibilidade com páginas que preferem `@extends`.

O layout inclui:

- sidebar responsiva;
- topbar com busca global preparada;
- ambiente atual;
- avatar/dropdown;
- breadcrumbs;
- área modular de conteúdo.

## Convenções

- Usar componentes Blade antes de repetir markup visual.
- Usar tokens CSS em vez de cores soltas quando o estilo representar conceito global.
- Manter cards com raio moderado e bordas discretas.
- Não criar páginas vazias.
- Não implementar fluxo clínico parcial sem regra de negócio, autorização, validação e persistência.
- Telas autenticadas devem priorizar densidade, legibilidade e ação operacional.

## Validação Visual

A rota `/ui-preview` reúne os componentes do design system e deve ser usada para revisar consistência visual após alterações.

## Build

```bash
npm run dev
npm run build
```
