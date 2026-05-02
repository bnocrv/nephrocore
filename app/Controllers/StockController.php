<?php
/**
 * NephroCore - Controller do modulo de Estoque.
 *
 * Centraliza as regras de negocio: cadastro, filtros, movimentacoes,
 * atualizacao automatica de quantidade e auditoria.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class StockController
{
    private const PER_PAGE = 10;

    private array $categories = [
        'medicamento' => 'Medicamento',
        'material' => 'Material',
        'insumo' => 'Insumo',
        'equipamento' => 'Equipamento',
        'outro' => 'Outro',
    ];

    private array $statuses = ['ativo' => 'Ativo', 'inativo' => 'Inativo'];
    private array $movementTypes = ['entrada' => 'Entrada', 'saida' => 'Saída', 'ajuste' => 'Ajuste'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
    }

    public function handle(): array
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }

        return $this->getPageData();
    }

    private function handlePost(): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');

        if (!$this->isValidCsrfToken($csrfToken)) {
            $this->setFlash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ($action) {
                'create' => $this->createItem(),
                'update' => $this->updateItem(),
                'inactivate' => $this->inactivateItem(),
                'movement' => $this->createMovement(),
                default => $this->setFlash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro no modulo de estoque: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect();
    }

    private function getPageData(): array
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category' => (string) ($_GET['category'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
            'special' => (string) ($_GET['special'] ?? ''),
        ];

        if ($filters['category'] !== '' && !array_key_exists($filters['category'], $this->categories)) {
            $filters['category'] = '';
        }
        if ($filters['status'] !== '' && !array_key_exists($filters['status'], $this->statuses)) {
            $filters['status'] = '';
        }
        if (!in_array($filters['special'], ['', 'expired', 'expiring', 'below_minimum'], true)) {
            $filters['special'] = '';
        }

        [$whereSql, $params] = $this->buildFilters($filters);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM stock_items {$whereSql}");
        foreach ($params as $key => $value) {
            $count->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $count->execute();
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * self::PER_PAGE;
        }

        $list = $this->pdo->prepare(
            "SELECT * FROM stock_items {$whereSql}
             ORDER BY status ASC, name ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $list->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $list->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $list->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list->execute();

        $editingItem = null;
        $viewingItem = null;
        $movementItem = null;
        $movements = [];
        $action = (string) ($_GET['action'] ?? '');
        $id = (int) ($_GET['id'] ?? 0);

        if ($action === 'edit' && $id > 0) {
            $editingItem = $this->findItemById($id);
        }
        if ($action === 'view' && $id > 0) {
            $viewingItem = $this->findItemById($id);
            $movements = $viewingItem ? $this->getMovements($id) : [];
        }
        if ($action === 'movement' && $id > 0) {
            $movementItem = $this->findItemById($id);
        }

        return [
            'items' => $list->fetchAll(),
            'editingItem' => $editingItem,
            'viewingItem' => $viewingItem,
            'movementItem' => $movementItem,
            'movements' => $movements,
            'categories' => $this->categories,
            'statuses' => $this->statuses,
            'movementTypes' => $this->movementTypes,
            'filters' => $filters,
            'cards' => $this->getCards(),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->getCsrfToken(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function buildFilters(array $filters): array
    {
        $where = [];
        $params = [];

        if ($filters['search'] !== '') {
            $where[] = '(name LIKE :search OR category LIKE :search OR batch_number LIKE :search OR supplier LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['category'] !== '') {
            $where[] = 'category = :category';
            $params['category'] = $filters['category'];
        }
        if ($filters['status'] !== '') {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        if ($filters['special'] === 'expired') {
            $where[] = 'expiration_date IS NOT NULL AND expiration_date < CURDATE()';
        }
        if ($filters['special'] === 'expiring') {
            $where[] = 'expiration_date IS NOT NULL AND expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
        }
        if ($filters['special'] === 'below_minimum') {
            $where[] = 'current_quantity < minimum_quantity';
        }

        return [empty($where) ? '' : 'WHERE ' . implode(' AND ', $where), $params];
    }

    private function getCards(): array
    {
        return [
            'active' => (int) $this->pdo->query("SELECT COUNT(*) FROM stock_items WHERE status = 'ativo'")->fetchColumn(),
            'below_minimum' => (int) $this->pdo->query('SELECT COUNT(*) FROM stock_items WHERE current_quantity < minimum_quantity')->fetchColumn(),
            'expired' => (int) $this->pdo->query('SELECT COUNT(*) FROM stock_items WHERE expiration_date IS NOT NULL AND expiration_date < CURDATE()')->fetchColumn(),
            'expiring' => (int) $this->pdo->query('SELECT COUNT(*) FROM stock_items WHERE expiration_date IS NOT NULL AND expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)')->fetchColumn(),
        ];
    }

    private function createItem(): void
    {
        $data = $this->validatedItemData();
        $stmt = $this->pdo->prepare(
            'INSERT INTO stock_items (name, category, unit, minimum_quantity, current_quantity, batch_number, expiration_date, supplier, status, created_by, created_at)
             VALUES (:name, :category, :unit, :minimum_quantity, :current_quantity, :batch_number, :expiration_date, :supplier, :status, :created_by, NOW())'
        );
        $stmt->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);
        $id = (int) $this->pdo->lastInsertId();
        $this->audit('stock_item_created', $id, null, $data);
        $this->setFlash('success', 'Item cadastrado com sucesso.');
    }

    private function updateItem(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $this->findItemById($id);
        if (!$old) {
            $this->setFlash('danger', 'Item não encontrado.');
            return;
        }
        $data = $this->validatedItemData();
        // Depois do cadastro, a quantidade atual deve mudar apenas por movimentacao.
        $data['current_quantity'] = $old['current_quantity'];
        $stmt = $this->pdo->prepare(
            'UPDATE stock_items SET name = :name, category = :category, unit = :unit, minimum_quantity = :minimum_quantity,
             current_quantity = :current_quantity, batch_number = :batch_number, expiration_date = :expiration_date,
             supplier = :supplier, status = :status, updated_by = :updated_by WHERE id = :id'
        );
        $stmt->execute($data + ['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $new = $this->findItemById($id);
        $this->audit('stock_item_updated', $id, $old, $new);
        $this->setFlash('success', 'Item atualizado com sucesso.');
    }

    private function inactivateItem(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $this->findItemById($id);
        if (!$old) {
            $this->setFlash('danger', 'Item não encontrado.');
            return;
        }
        $stmt = $this->pdo->prepare("UPDATE stock_items SET status = 'inativo', updated_by = :updated_by WHERE id = :id");
        $stmt->execute(['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('stock_item_inactivated', $id, ['status' => $old['status']], ['status' => 'inativo']);
        $this->setFlash('success', 'Item inativado com sucesso.');
    }

    private function createMovement(): void
    {
        $itemId = (int) ($_POST['stock_item_id'] ?? 0);
        $item = $this->findItemById($itemId);
        if (!$item) {
            throw new InvalidArgumentException('Item não encontrado.');
        }
        if ($item['status'] === 'inativo' && ($_SESSION['user_role'] ?? '') !== 'admin') {
            throw new InvalidArgumentException('Item inativo só pode ser movimentado por admin.');
        }

        $type = (string) ($_POST['movement_type'] ?? '');
        $quantity = $this->requiredDecimal('quantity');
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $referenceType = $this->nullableString('reference_type');
        $referenceId = $this->nullableInt('reference_id');

        if (!array_key_exists($type, $this->movementTypes)) {
            throw new InvalidArgumentException('Tipo de movimentação inválido.');
        }
        if ($reason === '') {
            throw new InvalidArgumentException('Motivo obrigatório.');
        }

        $current = (float) $item['current_quantity'];
        $newQuantity = match ($type) {
            'entrada' => $current + (float) $quantity,
            'saida' => $current - (float) $quantity,
            'ajuste' => (float) $quantity,
        };

        if ($type === 'saida' && $newQuantity < 0) {
            throw new InvalidArgumentException('Não é permitido registrar saída maior que o estoque disponível.');
        }
        if ($newQuantity < 0) {
            throw new InvalidArgumentException('Quantidade final não pode ser negativa.');
        }

        $this->pdo->beginTransaction();
        try {
            $movement = $this->pdo->prepare(
                'INSERT INTO stock_movements (stock_item_id, movement_type, quantity, reason, reference_type, reference_id, created_by, created_at)
                 VALUES (:stock_item_id, :movement_type, :quantity, :reason, :reference_type, :reference_id, :created_by, NOW())'
            );
            $movement->execute([
                'stock_item_id' => $itemId,
                'movement_type' => $type,
                'quantity' => $quantity,
                'reason' => $reason,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            $movementId = (int) $this->pdo->lastInsertId();

            $update = $this->pdo->prepare('UPDATE stock_items SET current_quantity = :current_quantity, updated_by = :updated_by WHERE id = :id');
            $update->execute([
                'current_quantity' => number_format($newQuantity, 2, '.', ''),
                'updated_by' => $_SESSION['user_id'] ?? null,
                'id' => $itemId,
            ]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->audit('stock_movement_created', $movementId, ['current_quantity' => $item['current_quantity']], [
            'stock_item_id' => $itemId,
            'movement_type' => $type,
            'quantity' => $quantity,
            'new_quantity' => number_format($newQuantity, 2, '.', ''),
            'reason' => $reason,
        ]);
        $this->setFlash('success', 'Movimentação registrada com sucesso.');
    }

    private function validatedItemData(): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = (string) ($_POST['category'] ?? '');
        $unit = trim((string) ($_POST['unit'] ?? ''));
        $minimum = $this->requiredDecimal('minimum_quantity');
        $current = $this->requiredDecimal('current_quantity');
        $expiration = $this->nullableString('expiration_date');
        $status = (string) ($_POST['status'] ?? 'ativo');

        if ($name === '') {
            throw new InvalidArgumentException('Nome obrigatório.');
        }
        if (!array_key_exists($category, $this->categories)) {
            throw new InvalidArgumentException('Categoria obrigatória.');
        }
        if ($unit === '') {
            throw new InvalidArgumentException('Unidade obrigatória.');
        }
        if ($expiration !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiration)) {
            throw new InvalidArgumentException('Data de vencimento inválida.');
        }
        if (!array_key_exists($status, $this->statuses)) {
            throw new InvalidArgumentException('Status inválido.');
        }

        return [
            'name' => $name,
            'category' => $category,
            'unit' => $unit,
            'minimum_quantity' => $minimum,
            'current_quantity' => $current,
            'batch_number' => $this->nullableString('batch_number'),
            'expiration_date' => $expiration,
            'supplier' => $this->nullableString('supplier'),
            'status' => $status,
        ];
    }

    private function requiredDecimal(string $field): string
    {
        $value = str_replace(',', '.', trim((string) ($_POST[$field] ?? '')));
        if ($value === '' || !is_numeric($value)) {
            throw new InvalidArgumentException('Quantidade decimal inválida.');
        }
        if ((float) $value < 0) {
            throw new InvalidArgumentException('Quantidade não pode ser negativa.');
        }
        return number_format((float) $value, 2, '.', '');
    }

    private function nullableString(string $field): ?string
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        return $value === '' ? null : $value;
    }

    private function nullableInt(string $field): ?int
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        if ($value === '') {
            return null;
        }
        if (!filter_var($value, FILTER_VALIDATE_INT) && $value !== '0') {
            throw new InvalidArgumentException('Referência inválida.');
        }
        return (int) $value;
    }

    private function findItemById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT si.*, creator.name AS created_by_name, updater.name AS updated_by_name
             FROM stock_items si
             LEFT JOIN users creator ON creator.id = si.created_by
             LEFT JOIN users updater ON updater.id = si.updated_by
             WHERE si.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        return $item ?: null;
    }

    private function getMovements(int $itemId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT sm.*, u.name AS created_by_name
             FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE sm.stock_item_id = :id
             ORDER BY sm.created_at DESC, sm.id DESC'
        );
        $stmt->execute(['id' => $itemId]);
        return $stmt->fetchAll();
    }

    private function audit(string $action, int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent, NOW())'
            );
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => strpos($action, 'stock_movement') === 0 ? 'stock_movements' : 'stock_items',
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar auditoria de estoque: ' . $exception->getMessage());
        }
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['stock_csrf_token'])) {
            $_SESSION['stock_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['stock_csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['stock_csrf_token']) && hash_equals((string) $_SESSION['stock_csrf_token'], $token);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['stock_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['stock_flash'] ?? null;
        unset($_SESSION['stock_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(): void
    {
        header('Location: stock.php');
        exit;
    }

    private function logError(string $message): void
    {
        error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/database.log');
    }
}