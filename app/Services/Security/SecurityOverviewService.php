<?php

namespace App\Services\Security;

use App\Models\Security\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SecurityOverviewService
{
    public function __construct(
        private readonly MasterProtectionService $masterProtectionService,
        private readonly SessionManagementService $sessionManagementService,
    ) {}

    public function overview(): array
    {
        return [
            'cards' => [
                ['label' => 'Usuarios ativos', 'value' => User::query()->active()->count(), 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Usuarios inativos', 'value' => User::query()->where('active', false)->orWhere('is_active', false)->count(), 'icon' => 'lock', 'tone' => 'amber'],
                ['label' => 'Masters ativos', 'value' => $this->masterProtectionService->activeMasterCount(), 'icon' => 'shield-check', 'tone' => 'primary'],
                ['label' => 'Sessoes ativas', 'value' => $this->sessionManagementService->countActiveSessions(), 'icon' => 'activity', 'tone' => 'blue'],
                ['label' => 'Permissoes criticas', 'value' => Permission::query()->whereIn('name', config('nephrocore.security.protected_permissions'))->count(), 'icon' => 'key-round', 'tone' => 'red'],
                ['label' => 'Ambiente', 'value' => strtoupper(app()->environment()), 'icon' => 'database', 'tone' => 'slate'],
            ],
            'checks' => [
                ['label' => 'RBAC', 'status' => Permission::query()->where('name', 'master.protect')->exists(), 'detail' => 'Matriz granular carregada e cache gerenciado pelo Spatie.'],
                ['label' => 'Autenticacao', 'status' => config('auth.defaults.guard') === 'web', 'detail' => 'Breeze customizado com login enterprise e sessoes em database.'],
                ['label' => 'Sessoes', 'status' => config('session.driver') === 'database', 'detail' => 'Monitoramento operacional ativo via tabela sessions.'],
                ['label' => 'Banco', 'status' => $this->databaseIsConnected(), 'detail' => 'Conexao principal validada para operacao administrativa.'],
            ],
            'recommendations' => [
                'Manter pelo menos dois usuários master ativos em ambientes produtivos.',
                'Ativar confirmação de senha para todas as ações sensíveis.',
                'Revisar sessões administrativas regularmente.',
                'Preparar auditoria completa antes de liberar edição visual da matriz RBAC.',
            ],
        ];
    }

    private function databaseIsConnected(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
