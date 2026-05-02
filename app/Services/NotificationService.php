<?php
/**
 * NephroCore - Serviço de Notificações Internas.
 *
 * Services sao classes reutilizaveis. Aqui ficam as regras para criar,
 * listar, contar, marcar como lida e gerar alertas automáticos.
 */

declare(strict_types=1);

class NotificationService
{
    private PDO $pdo;
    private array $types = ['info', 'success', 'warning', 'danger'];
    private array $roles = ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function notifyUser(int $userId, string $title, string $message, string $type = 'info', ?string $link = null, ?int $createdBy = null): int
    {
        if (!$this->userExists($userId)) {
            throw new InvalidArgumentException('Usuário informado não existe.');
        }

        return $this->createNotification($userId, null, $title, $message, $type, $link, $createdBy);
    }

    public function notifyRole(string $role, string $title, string $message, string $type = 'info', ?string $link = null, ?int $createdBy = null): int
    {
        if (!in_array($role, $this->roles, true)) {
            throw new InvalidArgumentException('Perfil inválido para notificação.');
        }

        return $this->createNotification(null, $role, $title, $message, $type, $link, $createdBy);
    }

    public function notifyGlobal(string $title, string $message, string $type = 'info', ?string $link = null, ?int $createdBy = null): int
    {
        return $this->createNotification(null, null, $title, $message, $type, $link, $createdBy);
    }

    public function markAsRead(int $notificationId, int $userId, string $role): bool
    {
        // A condição abaixo impede que um usuário marque uma notificação direta de outro usuário.
        $stmt = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE id = :id
               AND is_read = 0
               AND (user_id = :user_id OR (user_id IS NULL AND role = :role) OR (user_id IS NULL AND role IS NULL))'
        );
        $stmt->execute(['id' => $notificationId, 'user_id' => $userId, 'role' => $role]);
        $changed = $stmt->rowCount() > 0;

        if ($changed) {
            $this->audit('notification_read', 'notifications', $notificationId, null, ['read_by' => $userId]);
        }

        return $changed;
    }

    public function markAllAsRead(int $userId, string $role): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE is_read = 0
               AND (user_id = :user_id OR (user_id IS NULL AND role = :role) OR (user_id IS NULL AND role IS NULL))'
        );
        $stmt->execute(['user_id' => $userId, 'role' => $role]);
        $count = $stmt->rowCount();

        if ($count > 0) {
            $this->audit('notification_all_read', 'notifications', $userId, null, ['total' => $count]);
        }

        return $count;
    }

    public function getUnreadCount(int $userId, string $role): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM notifications
             WHERE is_read = 0
               AND (user_id = :user_id OR (user_id IS NULL AND role = :role) OR (user_id IS NULL AND role IS NULL))'
        );
        $stmt->execute(['user_id' => $userId, 'role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function getUserNotifications(int $userId, string $role, int $limit = 80): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT n.*, creator.name AS created_by_name
             FROM notifications n
             LEFT JOIN users creator ON creator.id = n.created_by
             WHERE n.user_id = :user_id OR (n.user_id IS NULL AND n.role = :role) OR (n.user_id IS NULL AND n.role IS NULL)
             ORDER BY n.is_read ASC, n.created_at DESC, n.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function generateAutomaticAlerts(): int
    {
        $created = 0;
        $created += $this->generateStockLowAlerts();
        $created += $this->generateExpiredStockAlerts();
        $created += $this->generateOverdueAccountAlerts();
        $created += $this->generateCriticalSessionAlerts();
        $created += $this->generateTodayScheduleAlerts();
        return $created;
    }

    private function createNotification(?int $userId, ?string $role, string $title, string $message, string $type, ?string $link, ?int $createdBy): int
    {
        $title = trim($title);
        $message = trim($message);
        $link = $this->safeLink($link);

        if ($title === '' || $message === '') {
            throw new InvalidArgumentException('Título e mensagem são obrigatórios.');
        }
        if (!in_array($type, $this->types, true)) {
            throw new InvalidArgumentException('Tipo de notificação inválido.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, role, title, message, type, link, created_by, created_at)
             VALUES (:user_id, :role, :title, :message, :type, :link, :created_by, NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'role' => $role,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
            'created_by' => $createdBy,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $this->audit('notification_created', 'notifications', $id, null, [
            'user_id' => $userId,
            'role' => $role,
            'title' => $title,
            'type' => $type,
            'link' => $link,
        ]);

        return $id;
    }

    private function notifyRolesOnceToday(array $roles, string $title, string $message, string $type, ?string $link): int
    {
        $created = 0;
        foreach ($roles as $role) {
            if (!$this->automaticExistsToday($role, $title, $link)) {
                $this->notifyRole($role, $title, $message, $type, $link, null);
                $created++;
            }
        }
        return $created;
    }

    private function automaticExistsToday(string $role, string $title, ?string $link): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM notifications
             WHERE role = :role AND title = :title AND COALESCE(link, "") = COALESCE(:link, "") AND DATE(created_at) = CURDATE()
             LIMIT 1'
        );
        $stmt->execute(['role' => $role, 'title' => $title, 'link' => $link]);
        return (bool) $stmt->fetch();
    }

    private function generateStockLowAlerts(): int
    {
        $items = $this->fetch(
            'SELECT id, name, current_quantity, minimum_quantity, unit
             FROM stock_items
             WHERE status = "ativo" AND current_quantity < minimum_quantity
             ORDER BY name ASC
             LIMIT 50'
        );
        $created = 0;
        foreach ($items as $item) {
            $message = sprintf('O item %s esta abaixo do estoque minimo. Atual: %s %s. Minimo: %s %s.', $item['name'], $item['current_quantity'], $item['unit'], $item['minimum_quantity'], $item['unit']);
            $created += $this->notifyRolesOnceToday(['admin', 'estoque'], 'Estoque baixo', $message, 'warning', 'stock.php?action=view&id=' . $item['id']);
        }
        return $created;
    }

    private function generateExpiredStockAlerts(): int
    {
        $items = $this->fetch(
            'SELECT id, name, expiration_date
             FROM stock_items
             WHERE status = "ativo" AND expiration_date IS NOT NULL AND expiration_date < CURDATE()
             ORDER BY expiration_date ASC
             LIMIT 50'
        );
        $created = 0;
        foreach ($items as $item) {
            $message = sprintf('O item %s venceu em %s.', $item['name'], date('d/m/Y', strtotime((string) $item['expiration_date'])));
            $created += $this->notifyRolesOnceToday(['admin', 'estoque'], 'Item vencido no estoque', $message, 'danger', 'stock.php?action=view&id=' . $item['id']);
        }
        return $created;
    }

    private function generateOverdueAccountAlerts(): int
    {
        $accounts = $this->fetch(
            'SELECT id, description, amount, due_date
             FROM financial_accounts
             WHERE status IN ("aberto", "vencido") AND due_date < CURDATE()
             ORDER BY due_date ASC
             LIMIT 50'
        );
        $created = 0;
        foreach ($accounts as $account) {
            $amount = 'R$ ' . number_format((float) $account['amount'], 2, ',', '.');
            $message = sprintf('A conta %s esta vencida desde %s. Valor: %s.', $account['description'], date('d/m/Y', strtotime((string) $account['due_date'])), $amount);
            $created += $this->notifyRolesOnceToday(['admin', 'financeiro'], 'Conta vencida', $message, 'warning', 'finance.php?tab=accounts&account_id=' . $account['id']);
        }
        return $created;
    }

    private function generateCriticalSessionAlerts(): int
    {
        $sessions = $this->fetch(
            'SELECT ds.id, ds.session_date, ds.systolic_pressure_start, ds.systolic_pressure_end, ds.temperature_start, ds.temperature_end, ds.heart_rate_start, ds.heart_rate_end, p.full_name
             FROM dialysis_sessions ds
             INNER JOIN patients p ON p.id = ds.patient_id
             WHERE ds.session_date = CURDATE()
               AND ds.status IN ("agendada", "em_andamento", "concluida")
               AND (
                    COALESCE(ds.systolic_pressure_end, ds.systolic_pressure_start) > 180
                    OR COALESCE(ds.temperature_end, ds.temperature_start) > 37.8
                    OR COALESCE(ds.heart_rate_end, ds.heart_rate_start) > 120
               )
             ORDER BY ds.id DESC
             LIMIT 50'
        );
        $created = 0;
        foreach ($sessions as $session) {
            $message = 'Sessão crítica identificada para ' . $session['full_name'] . '. Verifique sinais vitais no painel clínico.';
            $created += $this->notifyRolesOnceToday(['admin', 'medico', 'enfermeiro'], 'Sessão crítica', $message, 'danger', 'dialysis-sessions.php?action=view&id=' . $session['id']);
        }
        return $created;
    }

    private function generateTodayScheduleAlerts(): int
    {
        $count = (int) $this->pdo->query("SELECT COUNT(*) FROM schedules WHERE session_date = CURDATE() AND status IN ('agendado', 'confirmado')")->fetchColumn();
        if ($count === 0) {
            return 0;
        }

        $message = 'Existem ' . $count . ' agendamento(s) de diálise para hoje. Confira a agenda antes do início dos turnos.';
        return $this->notifyRolesOnceToday(['recepcao', 'enfermeiro', 'admin'], 'Agendamento do dia', $message, 'info', 'schedule.php?date=' . date('Y-m-d'));
    }

    private function safeLink(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }

        // Aceita apenas links internos simples, evitando javascript: e URLs externas inesperadas.
        if (preg_match('/^[a-z0-9\-\/]+\.php(\?[a-zA-Z0-9_=&%\-.]+)?$/', $link) !== 1) {
            return null;
        }
        return $link;
    }

    private function fetch(string $sql): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function userExists(int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        return (bool) $stmt->fetch();
    }

    private function audit(string $action, string $table, int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent, NOW())'
            );
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => $table,
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable) {
            // Auditoria não pode derrubar a tela do usuário. O erro técnico fica silencioso aqui.
        }
    }
}
