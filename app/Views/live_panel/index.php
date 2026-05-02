<?php declare(strict_types=1); ?>
<div class="live-panel-page">
    <div class="live-hero mb-4">
        <div>
            <span class="eyebrow">Centro de Monitoramento</span>
            <h2>Painel em Tempo Real</h2>
            <p>Sessões de hoje em andamento e agendadas, com alertas clínicos visuais.</p>
        </div>
        <div class="live-actions">
            <button class="btn btn-light" id="fullscreenButton" type="button">Tela cheia</button>
            <button class="btn btn-success" id="refreshLivePanel" type="button">Atualizar agora</button>
            <span class="last-update">Última atualização: <strong id="lastUpdate">--:--:--</strong></span>
        </div>
    </div>

    <div id="livePanelGrid" class="live-grid" aria-live="polite">
        <div class="text-secondary">Carregando sessões...</div>
    </div>
</div>