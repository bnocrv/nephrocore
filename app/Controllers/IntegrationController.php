<?php
/**
 * NephroCore - Controller de integrações entre módulos.
 *
 * Este controller conecta agenda, sessões, estoque, prontuário e financeiro
 * usando tabelas de vínculo. Operações que mexem em mais de uma tabela usam
 * transação para manter tudo consistente.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class IntegrationController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
    }

    public function handle(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->handlePost();
        }

        return $this->getPageData();
    }

    public function getSessionIntegrationData(int $sessionId): array
    {
        return [
            'stockItems' => $this->stockItems(),
            'stockUsages' => $this->sessionStockUsages($sessionId),
            'hasGeneratedMedicalRecord' => $this->hasGeneratedMedicalRecord($sessionId),
            'financialCharges' => $this->sessionFinancialCharges($sessionId),
            'csrfToken' => $this->csrf(),
        ];
    }

    private function handlePost(): void
    {
        if (!$this->validCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            $this->flash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirectBack();
        }

        try {
            match ((string) ($_POST['action'] ?? '')) {
                'convert_schedule' => $this->convertScheduleToSession(),
                'create_stock_usage' => $this->createStockUsage(),
                'generate_medical_record' => $this->generateMedicalRecord(),
                'generate_financial_charge' => $this->generateFinancialCharge(),
                default => throw new InvalidArgumentException('Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->flash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->log('Erro nas integrações: ' . $exception->getMessage());
            $this->flash('danger', 'Não foi possível concluir a integração.');
        }

        $this->redirectBack();
    }

    private function getPageData(): array
    {
        return [
            'cards' => $this->cards(),
            'pendingSchedules' => $this->pendingSchedules(),
            'pendingMedicalRecords' => $this->pendingMedicalRecords(),
            'pendingCharges' => $this->pendingCharges(),
            'sessionsWithStock' => $this->sessionsWithStock(),
            'stockUsedThisMonth' => $this->stockUsedThisMonth(),
            'csrfToken' => $this->csrf(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function convertScheduleToSession(): void
    {
        $this->requireAnyRole(['admin', 'medico', 'enfermeiro']);
        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);
        $schedule = $this->findSchedule($scheduleId);
        if (!$schedule) {
            throw new InvalidArgumentException('Agendamento não encontrado.');
        }
        if ($schedule['status'] !== 'realizado') {
            throw new InvalidArgumentException('Somente agendamentos realizados podem virar sessão.');
        }
        if ($this->scheduleHasSession($scheduleId)) {
            throw new InvalidArgumentException('Este agendamento já possui sessão vinculada.');
        }

        $this->pdo->beginTransaction();
        try {
            $insertSession = $this->pdo->prepare(
                'INSERT INTO dialysis_sessions (patient_id, session_date, shift, status, machine_number, chair_number, created_by, created_at)
                 VALUES (:patient_id, :session_date, :shift, :status, :machine_number, :chair_number, :created_by, NOW())'
            );
            $insertSession->execute([
                'patient_id' => $schedule['patient_id'],
                'session_date' => $schedule['session_date'],
                'shift' => $schedule['shift'],
                'status' => 'agendada',
                'machine_number' => $schedule['machine_number'],
                'chair_number' => $schedule['chair_number'],
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            $sessionId = (int) $this->pdo->lastInsertId();

            $link = $this->pdo->prepare('INSERT INTO schedule_session_links (schedule_id, dialysis_session_id, created_at) VALUES (:schedule_id, :session_id, NOW())');
            $link->execute(['schedule_id' => $scheduleId, 'session_id' => $sessionId]);

            $this->audit('schedule_converted_to_session', 'schedule_session_links', $sessionId, ['schedule_id' => $scheduleId], ['dialysis_session_id' => $sessionId]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->flash('success', 'Sessão criada e vinculada ao agendamento com sucesso.');
    }

    private function createStockUsage(): void
    {
        $this->requireAnyRole(['admin', 'medico', 'enfermeiro', 'estoque']);
        $sessionId = (int) ($_POST['dialysis_session_id'] ?? 0);
        $stockItemId = (int) ($_POST['stock_item_id'] ?? 0);
        $quantity = $this->positiveDecimal('quantity');
        $notes = $this->nullableString('notes');
        $session = $this->findSession($sessionId);
        if (!$session) {
            throw new InvalidArgumentException('Sessão não encontrada.');
        }

        $this->pdo->beginTransaction();
        try {
            $item = $this->findStockItemForUpdate($stockItemId);
            if (!$item) {
                throw new InvalidArgumentException('Item de estoque não encontrado.');
            }
            if ($item['status'] === 'inativo' && ($_SESSION['user_role'] ?? '') !== 'admin') {
                throw new InvalidArgumentException('Item inativo s pode ser movimentado por admin.');
            }
            $newQuantity = (float) $item['current_quantity'] - (float) $quantity;
            if ($newQuantity < 0) {
                throw new InvalidArgumentException('Estoque insuficiente para registrar este consumo.');
            }

            $movement = $this->pdo->prepare(
                'INSERT INTO stock_movements (stock_item_id, movement_type, quantity, reason, reference_type, reference_id, created_by, created_at)
                 VALUES (:stock_item_id, :movement_type, :quantity, :reason, :reference_type, :reference_id, :created_by, NOW())'
            );
            $movement->execute([
                'stock_item_id' => $stockItemId,
                'movement_type' => 'saida',
                'quantity' => $quantity,
                'reason' => 'Uso em sessão de diálise #' . $sessionId,
                'reference_type' => 'dialysis_session',
                'reference_id' => $sessionId,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);

            $update = $this->pdo->prepare('UPDATE stock_items SET current_quantity = :quantity, updated_by = :updated_by WHERE id = :id');
            $update->execute([
                'quantity' => number_format($newQuantity, 2, '.', ''),
                'updated_by' => $_SESSION['user_id'] ?? null,
                'id' => $stockItemId,
            ]);

            $usage = $this->pdo->prepare(
                'INSERT INTO session_stock_usages (dialysis_session_id, stock_item_id, quantity, notes, created_by, created_at)
                 VALUES (:session_id, :stock_item_id, :quantity, :notes, :created_by, NOW())'
            );
            $usage->execute([
                'session_id' => $sessionId,
                'stock_item_id' => $stockItemId,
                'quantity' => $quantity,
                'notes' => $notes,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            $usageId = (int) $this->pdo->lastInsertId();

            $this->audit('session_stock_usage_created', 'session_stock_usages', $usageId, ['current_quantity' => $item['current_quantity']], [
                'dialysis_session_id' => $sessionId,
                'stock_item_id' => $stockItemId,
                'quantity' => $quantity,
                'new_quantity' => number_format($newQuantity, 2, '.', ''),
            ]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->flash('success', 'Insumo registrado e estoque atualizado com sucesso.');
    }

    private function generateMedicalRecord(): void
    {
        $this->requireAnyRole(['admin', 'medico', 'enfermeiro']);
        $sessionId = (int) ($_POST['dialysis_session_id'] ?? 0);
        $recordType = (string) ($_POST['record_type'] ?? 'evolucao_enfermagem');
        if (!in_array($recordType, ['evolucao_enfermagem', 'observacao'], true)) {
            throw new InvalidArgumentException('Tipo de registro inválido.');
        }
        $session = $this->findSession($sessionId);
        if (!$session) {
            throw new InvalidArgumentException('Sessão não encontrada.');
        }
        if ($session['status'] !== 'concluida') {
            throw new InvalidArgumentException('Somente sessões concluídas podem gerar prontuário automático.');
        }
        if ($this->hasGeneratedMedicalRecord($sessionId)) {
            throw new InvalidArgumentException('Esta sessão já gerou registro automático no prontuário.');
        }

        $description = $this->medicalRecordDescription($session);
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO medical_records (patient_id, record_type, description, created_by, created_at)
                 VALUES (:patient_id, :record_type, :description, :created_by, NOW())'
            );
            $stmt->execute([
                'patient_id' => $session['patient_id'],
                'record_type' => $recordType,
                'description' => $description,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            $recordId = (int) $this->pdo->lastInsertId();
            $this->audit('session_medical_record_generated', 'dialysis_sessions', $sessionId, null, ['medical_record_id' => $recordId]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->flash('success', 'Registro automático criado no prontuário.');
    }

    private function generateFinancialCharge(): void
    {
        $this->requireAnyRole(['admin', 'financeiro']);
        $sessionId = (int) ($_POST['dialysis_session_id'] ?? 0);
        $amount = $this->positiveDecimal('amount');
        $dueDate = $this->date('due_date');
        if ($dueDate === null) {
            throw new InvalidArgumentException('Vencimento obrigatório.');
        }
        $session = $this->findSession($sessionId);
        if (!$session) {
            throw new InvalidArgumentException('Sessão não encontrada.');
        }
        if ($session['status'] !== 'concluida') {
            throw new InvalidArgumentException('Somente sessões concluídas podem gerar cobrança.');
        }
        $duplicates = $this->countCharges($sessionId);
        if ($duplicates > 0 && (($_SESSION['user_role'] ?? '') !== 'admin' || ($_POST['confirm_duplicate'] ?? '') !== '1')) {
            throw new InvalidArgumentException('Esta sessão já possui cobrança. Admin pode confirmar duplicidade quando necessário.');
        }

        $insurance = $this->activeInsuranceForPatient((int) $session['patient_id']);
        $description = 'Sessão de hemodiálise - ' . $session['patient_name'] . ' - ' . date('d/m/Y', strtotime((string) $session['session_date']));

        $this->pdo->beginTransaction();
        try {
            $account = $this->pdo->prepare(
                'INSERT INTO financial_accounts (type, description, category, amount, due_date, status, patient_id, health_insurance_id, created_by, created_at)
                 VALUES (:type, :description, :category, :amount, :due_date, :status, :patient_id, :health_insurance_id, :created_by, NOW())'
            );
            $account->execute([
                'type' => 'receber',
                'description' => $description,
                'category' => 'Hemodialise',
                'amount' => $amount,
                'due_date' => $dueDate,
                'status' => 'aberto',
                'patient_id' => $session['patient_id'],
                'health_insurance_id' => $insurance['health_insurance_id'] ?? null,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            $accountId = (int) $this->pdo->lastInsertId();

            $link = $this->pdo->prepare('INSERT INTO session_financial_charges (dialysis_session_id, financial_account_id, created_at) VALUES (:session_id, :account_id, NOW())');
            $link->execute(['session_id' => $sessionId, 'account_id' => $accountId]);

            $this->audit('session_financial_charge_generated', 'session_financial_charges', $accountId, null, [
                'dialysis_session_id' => $sessionId,
                'financial_account_id' => $accountId,
                'amount' => $amount,
            ]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->flash('success', 'Cobrança financeira criada e vinculada à sessão.');
    }

    private function cards(): array
    {
        return [
            'pending_schedules' => $this->scalar("SELECT COUNT(*) FROM schedules s LEFT JOIN schedule_session_links l ON l.schedule_id=s.id WHERE s.status='realizado' AND l.id IS NULL"),
            'pending_records' => $this->scalar("SELECT COUNT(*) FROM dialysis_sessions ds LEFT JOIN audit_logs al ON al.action='session_medical_record_generated' AND al.table_name='dialysis_sessions' AND al.record_id=ds.id WHERE ds.status='concluida' AND al.id IS NULL"),
            'pending_charges' => $this->scalar("SELECT COUNT(*) FROM dialysis_sessions ds LEFT JOIN session_financial_charges c ON c.dialysis_session_id=ds.id WHERE ds.status='concluida' AND c.id IS NULL"),
            'sessions_with_stock' => $this->scalar('SELECT COUNT(DISTINCT dialysis_session_id) FROM session_stock_usages'),
            'stock_items_month' => $this->scalar('SELECT COUNT(DISTINCT stock_item_id) FROM session_stock_usages WHERE created_at >= DATE_FORMAT(CURDATE(), "%Y-%m-01")'),
        ];
    }

    private function pendingSchedules(): array
    {
        return $this->fetch("SELECT s.*, p.full_name AS patient_name FROM schedules s INNER JOIN patients p ON p.id=s.patient_id LEFT JOIN schedule_session_links l ON l.schedule_id=s.id WHERE s.status='realizado' AND l.id IS NULL ORDER BY s.session_date DESC LIMIT 20", []);
    }

    private function pendingMedicalRecords(): array
    {
        return $this->fetch("SELECT ds.*, p.full_name AS patient_name FROM dialysis_sessions ds INNER JOIN patients p ON p.id=ds.patient_id LEFT JOIN audit_logs al ON al.action='session_medical_record_generated' AND al.table_name='dialysis_sessions' AND al.record_id=ds.id WHERE ds.status='concluida' AND al.id IS NULL ORDER BY ds.session_date DESC LIMIT 20", []);
    }

    private function pendingCharges(): array
    {
        return $this->fetch("SELECT ds.*, p.full_name AS patient_name FROM dialysis_sessions ds INNER JOIN patients p ON p.id=ds.patient_id LEFT JOIN session_financial_charges c ON c.dialysis_session_id=ds.id WHERE ds.status='concluida' AND c.id IS NULL ORDER BY ds.session_date DESC LIMIT 20", []);
    }

    private function sessionsWithStock(): array
    {
        return $this->fetch("SELECT ds.id, ds.session_date, p.full_name AS patient_name, COUNT(u.id) AS total_usages, SUM(u.quantity) AS total_quantity FROM session_stock_usages u INNER JOIN dialysis_sessions ds ON ds.id=u.dialysis_session_id INNER JOIN patients p ON p.id=ds.patient_id GROUP BY ds.id, ds.session_date, p.full_name ORDER BY MAX(u.created_at) DESC LIMIT 20", []);
    }

    private function stockUsedThisMonth(): array
    {
        return $this->fetch("SELECT si.name, si.unit, SUM(u.quantity) AS total_quantity FROM session_stock_usages u INNER JOIN stock_items si ON si.id=u.stock_item_id WHERE u.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') GROUP BY si.id, si.name, si.unit ORDER BY total_quantity DESC LIMIT 20", []);
    }

    private function findSchedule(int $id): ?array
    {
        $rows = $this->fetch('SELECT s.*, p.full_name AS patient_name FROM schedules s INNER JOIN patients p ON p.id=s.patient_id WHERE s.id=:id LIMIT 1', ['id' => $id]);
        return $rows[0] ?? null;
    }

    private function findSession(int $id): ?array
    {
        $rows = $this->fetch('SELECT ds.*, p.full_name AS patient_name FROM dialysis_sessions ds INNER JOIN patients p ON p.id=ds.patient_id WHERE ds.id=:id LIMIT 1', ['id' => $id]);
        return $rows[0] ?? null;
    }

    private function findStockItemForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM stock_items WHERE id=:id LIMIT 1 FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        return $item ?: null;
    }

    private function scheduleHasSession(int $scheduleId): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM schedule_session_links WHERE schedule_id=:id', ['id' => $scheduleId]) > 0;
    }

    private function hasGeneratedMedicalRecord(int $sessionId): bool
    {
        return $this->scalar("SELECT COUNT(*) FROM audit_logs WHERE action='session_medical_record_generated' AND table_name='dialysis_sessions' AND record_id=:id", ['id' => $sessionId]) > 0;
    }

    private function countCharges(int $sessionId): int
    {
        return $this->scalar('SELECT COUNT(*) FROM session_financial_charges WHERE dialysis_session_id=:id', ['id' => $sessionId]);
    }

    private function activeInsuranceForPatient(int $patientId): ?array
    {
        $rows = $this->fetch("SELECT phi.health_insurance_id FROM patient_health_insurances phi INNER JOIN health_insurances hi ON hi.id=phi.health_insurance_id WHERE phi.patient_id=:patient_id AND phi.status='ativo' AND hi.status='ativo' ORDER BY phi.id DESC LIMIT 1", ['patient_id' => $patientId]);
        return $rows[0] ?? null;
    }

    private function stockItems(): array
    {
        return $this->fetch("SELECT id, name, unit, current_quantity, status FROM stock_items WHERE status='ativo' OR :role='admin' ORDER BY name ASC LIMIT 500", ['role' => $_SESSION['user_role'] ?? '']);
    }

    private function sessionStockUsages(int $sessionId): array
    {
        return $this->fetch('SELECT u.*, si.name, si.unit, user.name AS created_by_name FROM session_stock_usages u INNER JOIN stock_items si ON si.id=u.stock_item_id LEFT JOIN users user ON user.id=u.created_by WHERE u.dialysis_session_id=:id ORDER BY u.created_at DESC', ['id' => $sessionId]);
    }

    private function sessionFinancialCharges(int $sessionId): array
    {
        return $this->fetch('SELECT c.*, fa.description, fa.amount, fa.due_date, fa.status FROM session_financial_charges c INNER JOIN financial_accounts fa ON fa.id=c.financial_account_id WHERE c.dialysis_session_id=:id ORDER BY c.created_at DESC', ['id' => $sessionId]);
    }

    private function medicalRecordDescription(array $session): string
    {
        $lines = [
            'Registro automático gerado a partir da sessão de hemodiálise.',
            'Data: ' . date('d/m/Y', strtotime((string) $session['session_date'])),
            'Turno: ' . (string) $session['shift'],
            'Peso pré: ' . ($session['pre_weight'] ?? 'não informado') . ' kg',
            'Peso pós: ' . ($session['post_weight'] ?? 'não informado') . ' kg',
            'Pressão inicial: ' . ($session['systolic_pressure_start'] ?? '-') . '/' . ($session['diastolic_pressure_start'] ?? '-'),
            'Pressão final: ' . ($session['systolic_pressure_end'] ?? '-') . '/' . ($session['diastolic_pressure_end'] ?? '-'),
            'Intercorrências: ' . (($session['complications'] ?? '') !== '' ? $session['complications'] : 'sem intercorrências registradas'),
            'Observações de enfermagem: ' . (($session['nursing_notes'] ?? '') !== '' ? $session['nursing_notes'] : 'sem observações registradas'),
        ];
        return implode(PHP_EOL, $lines);
    }

    private function positiveDecimal(string $field): string
    {
        $value = str_replace(',', '.', trim((string) ($_POST[$field] ?? '')));
        if ($value === '' || !is_numeric($value) || (float) $value <= 0) {
            throw new InvalidArgumentException('Informe uma quantidade/valor maior que zero.');
        }
        return number_format((float) $value, 2, '.', '');
    }

    private function nullableString(string $field): ?string
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        return $value === '' ? null : $value;
    }

    private function date(string $field): ?string
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    private function requireAnyRole(array $roles): void
    {
        if (!in_array((string) ($_SESSION['user_role'] ?? ''), $roles, true)) {
            throw new InvalidArgumentException('Você não tem permissão para esta integração.');
        }
    }

    private function fetch(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function audit(string $action, string $table, int $recordId, ?array $old, ?array $new): void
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
                'old_data' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
                'new_data' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->log('Erro ao registrar auditoria de integração: ' . $exception->getMessage());
        }
    }

    private function csrf(): string
    {
        if (empty($_SESSION['integrations_csrf_token'])) {
            $_SESSION['integrations_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['integrations_csrf_token'];
    }

    private function validCsrf(string $token): bool
    {
        return !empty($_SESSION['integrations_csrf_token']) && hash_equals((string) $_SESSION['integrations_csrf_token'], $token);
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['integrations_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['integrations_flash'] ?? null;
        unset($_SESSION['integrations_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirectBack(): void
    {
        $target = (string) ($_POST['redirect_to'] ?? 'integrations.php');
        if (preg_match('/^[a-z0-9\-]+\.php(\?[a-zA-Z0-9_=&%\-.]+)?$/', $target) !== 1) {
            $target = 'integrations.php';
        }
        header('Location: ' . $target);
        exit;
    }

    private function log(string $message): void
    {
        error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/app.log');
    }
}
