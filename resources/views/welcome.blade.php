<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NephroCore</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #14213d;
            --muted: #5d6b82;
            --line: #d9e2ef;
            --panel: #ffffff;
            --wash: #f5f8fb;
            --aqua: #0f9f9a;
            --blue: #2463eb;
            --gold: #b7791f;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                linear-gradient(135deg, rgba(15, 159, 154, .11), transparent 34%),
                linear-gradient(315deg, rgba(36, 99, 235, .10), transparent 30%),
                var(--wash);
        }

        main {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;
            padding: 56px 0;
        }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(320px, .9fr);
            gap: 40px;
            align-items: center;
            min-height: 54vh;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            padding: 8px 12px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: rgba(255, 255, 255, .72);
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 999px;
            background: var(--aqua);
            box-shadow: 0 0 0 5px rgba(15, 159, 154, .13);
        }

        h1 {
            margin: 0;
            font-size: clamp(48px, 8vw, 96px);
            line-height: .92;
            letter-spacing: 0;
        }

        .subtitle {
            margin: 22px 0 0;
            font-size: clamp(22px, 3vw, 34px);
            line-height: 1.16;
            color: #203b68;
            font-weight: 750;
        }

        .description {
            margin: 22px 0 0;
            max-width: 760px;
            color: var(--muted);
            font-size: 18px;
            line-height: 1.7;
        }

        .command-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 30px;
        }

        .chip {
            border: 1px solid var(--line);
            border-radius: 999px;
            background: rgba(255, 255, 255, .8);
            padding: 10px 14px;
            color: #2f4666;
            font-size: 14px;
            font-weight: 700;
        }

        .status-panel {
            border: 1px solid rgba(20, 33, 61, .12);
            border-radius: 8px;
            background: rgba(255, 255, 255, .78);
            box-shadow: 0 24px 80px rgba(25, 53, 93, .12);
            padding: 24px;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 0;
            border-bottom: 1px solid var(--line);
            color: var(--muted);
            font-size: 15px;
        }

        .status-row:last-child { border-bottom: 0; }

        .status-row strong {
            color: var(--ink);
            font-size: 16px;
        }

        .modules {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-top: 34px;
        }

        .module-card {
            min-height: 168px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
            padding: 22px;
            box-shadow: 0 14px 32px rgba(25, 53, 93, .07);
        }

        .module-card span {
            display: block;
            width: 34px;
            height: 4px;
            margin-bottom: 18px;
            border-radius: 999px;
            background: var(--aqua);
        }

        .module-card:nth-child(2n) span { background: var(--blue); }
        .module-card:nth-child(3n) span { background: var(--gold); }

        .module-card h2 {
            margin: 0;
            font-size: 18px;
            line-height: 1.25;
        }

        .module-card p {
            margin: 12px 0 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.55;
        }

        @media (max-width: 920px) {
            .hero { grid-template-columns: 1fr; }
            .modules { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 560px) {
            main {
                width: min(100% - 28px, 1180px);
                padding: 34px 0;
            }

            .modules { grid-template-columns: 1fr; }
            .status-panel { padding: 18px; }
        }
    </style>
</head>
<body>
<main>
    <section class="hero" aria-labelledby="page-title">
        <div>
            <div class="eyebrow">Fundação Enterprise</div>
            <h1 id="page-title">NephroCore</h1>
            <p class="subtitle">Plataforma Enterprise para Gestão Nefrológica e Hemodiálise</p>
            <p class="description">
                Uma base modular para conectar operação clínica, sessões dialíticas, administração,
                faturamento, estoque, compliance e indicadores em um ambiente preparado para escala,
                rastreabilidade e governança.
            </p>
            <div class="command-strip" aria-label="Características técnicas">
                <span class="chip">Laravel 13</span>
                <span class="chip">MySQL 8</span>
                <span class="chip">Arquitetura modular</span>
                <span class="chip">Ambiente local</span>
            </div>
        </div>

        <aside class="status-panel" aria-label="Estado da plataforma">
            <div class="status-row">
                <span>Aplicação</span>
                <strong>NephroCore</strong>
            </div>
            <div class="status-row">
                <span>Arquitetura</span>
                <strong>Modular</strong>
            </div>
            <div class="status-row">
                <span>Camada inicial</span>
                <strong>Blade / Vite</strong>
            </div>
            <div class="status-row">
                <span>Monitoramento</span>
                <strong>/health</strong>
            </div>
        </aside>
    </section>

    <section class="modules" aria-label="Módulos planejados">
        <article class="module-card">
            <span></span>
            <h2>Gestão Clínica</h2>
            <p>Base para pacientes, jornada assistencial, registros clínicos e continuidade do cuidado.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Hemodiálise</h2>
            <p>Preparada para sessões, agendas, recursos dialíticos, máquinas e acompanhamento operacional.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Prontuário Eletrônico</h2>
            <p>Estrutura para evoluções, prescrições, exames, documentos e histórico assistencial.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Faturamento</h2>
            <p>Fundação para SUS, convênios, TISS, guias, contas, glosas e ciclos de receita.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Estoque e Farmácia</h2>
            <p>Organização para produtos, lotes, movimentações, rastreio e insumos críticos.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Compliance e LGPD</h2>
            <p>Governança para auditoria, privacidade, consentimento, retenção e evidências regulatórias.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Analytics</h2>
            <p>Preparado para indicadores clínicos, administrativos, financeiros e executivos.</p>
        </article>
        <article class="module-card">
            <span></span>
            <h2>Multiunidade</h2>
            <p>Arquitetura pensada para expansão por unidades, perfis de acesso e governança operacional.</p>
        </article>
    </section>
</main>
</body>
</html>
