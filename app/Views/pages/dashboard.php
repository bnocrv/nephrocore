<?php
/**
 * NephroCore - Dashboard inicial.
 *
 * Esta é uma tela simples de apresentação dos módulos principais.
 * Os números são apenas exemplos visuais e serão conectados ao banco futuramente.
 */

declare(strict_types=1);

$cards = [
    ['title' => 'Pacientes', 'description' => 'Cadastro e acompanhamento clínico.', 'total' => '0'],
    ['title' => 'Sessões de Diálise', 'description' => 'Controle das sessões realizadas.', 'total' => '0'],
    ['title' => 'Profissionais', 'description' => 'Equipe médica e administrativa.', 'total' => '0'],
    ['title' => 'Estoque', 'description' => 'Materiais, insumos e medicamentos.', 'total' => '0'],
    ['title' => 'Financeiro', 'description' => 'Receitas, despesas e convênios.', 'total' => 'R$ 0,00'],
    ['title' => 'Relatórios', 'description' => 'Indicadores e documentos gerenciais.', 'total' => '0'],
];
?>
<section class="page-hero">
    <span class="eyebrow">Dashboard</span>
    <h2>Bem-vindo ao NephroCore</h2>
    <p>
        Estrutura inicial do sistema para gestão de clínicas de nefrologia e diálise.
        Os módulos abaixo são pontos de partida e serão evoluídos nas próximas etapas.
    </p>
</section>

<section class="dashboard-grid" aria-label="Módulos do sistema">
    <?php foreach ($cards as $card): ?>
        <article class="dashboard-card">
            <div class="card-topline">
                <h3><?= e($card['title']); ?></h3>
                <span><?= e($card['total']); ?></span>
            </div>
            <p><?= e($card['description']); ?></p>
            <a href="#" aria-label="Acessar módulo <?= e($card['title']); ?>">Acessar módulo</a>
        </article>
    <?php endforeach; ?>
</section>
