<?php
/**
 * NephroCore - Controller de Notificações.
 *
 * Recebe os POSTs da tela, chama o service e prepara dados para a view.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/NotificationService.php';

class NotificationController
{
    private NotificationService $service;
    private array $roles = ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque'];
    private array $types = ['info' => 'Informação', 'success' => 'Sucesso', 'warning' => 'Alerta', 'danger' => 'Crítico'];

    public function __construct(PDO $pdo)
    {
        startSecureSession();
        $this->service = new NotificationService($pdo);
    }

    public function handle(): array
    {
        // Ao abrir a tela, geramos alertas automáticos. Como o service evita duplicar no mesmo dia, isso é seguro.
        $created = $this->service->generateAutomaticAlerts();
        if ($created > 0 && empty($_SESSION['notifications_auto_notice'])) {
            $_SESSION['notifications_auto_notice'] = true;
            $this->flash('info', $created . ' alerta(s) automático(s) atualizado(s).');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->handlePost();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $role = (string) ($_SESSION['user_role'] ?? '');

        return [
            'notifications' => $this->service->getUserNotifications($userId, $role),
            'unreadCount' => $this->service->getUnreadCount($userId, $role),
            'roles' => $this->roles,
            'types' => $this->types,
            'csrfToken' => $this->csrf(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function handlePost(): void
    {
        if (!$this->validCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            $this->flash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ((string) ($_POST['action'] ?? '')) {
                'mark_read' => $this->markRead(),
                'mark_all_read' => $this->markAllRead(),
                'create_manual' => $this->createManual(),
                'generate_alerts' => $this->generateAlerts(),
                default => $this->flash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->flash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[' . date('Y-m-d H:i:s') . '] Erro em notificações: ' . $exception->getMessage() . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/app.log');
            $this->flash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect();
    }

    private function markRead(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->service->markAsRead($id, (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['user_role'] ?? ''));
        $this->flash($ok ? 'success' : 'warning', $ok ? 'Notificação marcada como lida.' : 'Notificação não encontrada ou sem permissão.');
    }

    private function markAllRead(): void
    {
        $count = $this->service->markAllAsRead((int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['user_role'] ?? ''));
        $this->flash('success', $count . ' notificação(ões) marcada(s) como lida(s).');
    }

    private function createManual(): void
    {
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            throw new InvalidArgumentException('Apenas admin pode criar notificação manual.');
        }

        $target = (string) ($_POST['target'] ?? 'global');
        $title = trim((string) ($_POST['title'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'info');
        $link = trim((string) ($_POST['link'] ?? '')) ?: null;
        $createdBy = (int) ($_SESSION['user_id'] ?? 0) ?: null;

        if ($title === '' || $message === '') {
            throw new InvalidArgumentException('Título e mensagem são obrigatórios.');
        }

        if ($target === 'user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId <= 0) {
                throw new InvalidArgumentException('Informe o ID do usuário.');
            }
            $this->service->notifyUser($userId, $title, $message, $type, $link, $createdBy);
        } elseif ($target === 'role') {
            $role = (string) ($_POST['role'] ?? '');
            $this->service->notifyRole($role, $title, $message, $type, $link, $createdBy);
        } else {
            $this->service->notifyGlobal($title, $message, $type, $link, $createdBy);
        }

        $this->flash('success', 'Notificação manual criada com sucesso.');
    }

    private function generateAlerts(): void
    {
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            throw new InvalidArgumentException('Apenas admin pode atualizar alertas automáticos manualmente.');
        }

        $count = $this->service->generateAutomaticAlerts();
        $this->flash('success', $count . ' alerta(s) automático(s) gerado(s).');
    }

    private function csrf(): string
    {
        if (empty($_SESSION['notifications_csrf_token'])) {
            $_SESSION['notifications_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['notifications_csrf_token'];
    }

    private function validCsrf(string $token): bool
    {
        return !empty($_SESSION['notifications_csrf_token']) && hash_equals((string) $_SESSION['notifications_csrf_token'], $token);
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['notifications_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['notifications_flash'] ?? null;
        unset($_SESSION['notifications_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(): void
    {
        header('Location: notifications.php');
        exit;
    }
}
