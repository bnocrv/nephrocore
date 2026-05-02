<?php
/**
 * NephroCore - Controller do m Financeiro.
 *
 * Mantém regras de negócio e segurança longe da view: validação, filtros,
 * pagamentos, cancelamentos, vínculos de convênio e auditoria.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class FinanceController
{
    private const PER_PAGE = 10;
    private PDO $pdo;
    private array $accountTypes = ['pagar' => 'A pagar', 'receber' => 'A receber'];
    private array $accountStatuses = ['aberto' => 'Aberto', 'pago' => 'Pago', 'cancelado' => 'Cancelado', 'vencido' => 'Vencido'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
    }

    public function handle(): array
    {
        $this->updateOverdueAccounts();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }
        return $this->getPageData();
    }

    private function handlePost(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!$this->isValidCsrfToken($token)) {
            $this->setFlash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ((string) ($_POST['action'] ?? '')) {
                'create_insurance' => $this->createInsurance(),
                'update_insurance' => $this->updateInsurance(),
                'inactivate_insurance' => $this->inactivateInsurance(),
                'link_patient_insurance' => $this->linkPatientInsurance(),
                'create_account' => $this->createAccount(),
                'update_account' => $this->updateAccount(),
                'pay_account' => $this->payAccount(),
                'cancel_account' => $this->cancelAccount(),
                default => $this->setFlash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro no financeiro: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível concluir a operação.');
        }
        $this->redirect();
    }

    private function getPageData(): array
    {
        $tab = (string) ($_GET['tab'] ?? 'dashboard');
        if (!in_array($tab, ['dashboard', 'insurances', 'accounts', 'links'], true)) {
            $tab = 'dashboard';
        }
        $accountFilters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'type' => (string) ($_GET['type'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
            'due_date' => trim((string) ($_GET['due_date'] ?? '')),
            'patient_id' => (int) ($_GET['patient_id'] ?? 0),
            'health_insurance_id' => (int) ($_GET['health_insurance_id'] ?? 0),
        ];
        if ($accountFilters['type'] !== '' && !array_key_exists($accountFilters['type'], $this->accountTypes)) $accountFilters['type'] = '';
        if ($accountFilters['status'] !== '' && !array_key_exists($accountFilters['status'], $this->accountStatuses)) $accountFilters['status'] = '';

        $insuranceSearch = trim((string) ($_GET['insurance_search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        return [
            'tab' => $tab,
            'cards' => $this->getCards(),
            'insurances' => $this->listInsurances($insuranceSearch),
            'patientInsuranceLinks' => $this->listPatientInsuranceLinks(),
            'accountsData' => $this->listAccounts($accountFilters, $page),
            'patients' => $this->listPatients(),
            'activeInsurances' => $this->listActiveInsurances(),
            'editingInsurance' => $this->loadEditingInsurance(),
            'editingAccount' => $this->loadEditingAccount(),
            'accountTypes' => $this->accountTypes,
            'accountStatuses' => $this->accountStatuses,
            'accountFilters' => $accountFilters,
            'insuranceSearch' => $insuranceSearch,
            'csrfToken' => $this->getCsrfToken(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function getCards(): array
    {
        $cards = [];
        $cards['receber_aberto'] = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='receber' AND status IN ('aberto','vencido')")->fetchColumn();
        $cards['pagar_aberto'] = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='pagar' AND status IN ('aberto','vencido')")->fetchColumn();
        $cards['recebido_mes'] = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='receber' AND status='pago' AND payment_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE())")->fetchColumn();
        $cards['pago_mes'] = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='pagar' AND status='pago' AND payment_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE())")->fetchColumn();
        $cards['vencidas'] = (int) $this->pdo->query("SELECT COUNT(*) FROM financial_accounts WHERE status='vencido'")->fetchColumn();
        return $cards;
    }

    private function listAccounts(array $filters, int $page): array
    {
        $where = [];
        $params = [];
        if ($filters['search'] !== '') { $where[] = 'fa.description LIKE :search'; $params['search'] = '%' . $filters['search'] . '%'; }
        if ($filters['type'] !== '') { $where[] = 'fa.type = :type'; $params['type'] = $filters['type']; }
        if ($filters['status'] !== '') { $where[] = 'fa.status = :status'; $params['status'] = $filters['status']; }
        if ($filters['due_date'] !== '') { $where[] = 'fa.due_date = :due_date'; $params['due_date'] = $filters['due_date']; }
        if ($filters['patient_id'] > 0) { $where[] = 'fa.patient_id = :patient_id'; $params['patient_id'] = $filters['patient_id']; }
        if ($filters['health_insurance_id'] > 0) { $where[] = 'fa.health_insurance_id = :health_insurance_id'; $params['health_insurance_id'] = $filters['health_insurance_id']; }
        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
        $offset = ($page - 1) * self::PER_PAGE;

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM financial_accounts fa {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * self::PER_PAGE; }

        $stmt = $this->pdo->prepare("SELECT fa.*, p.full_name AS patient_name, hi.name AS insurance_name FROM financial_accounts fa LEFT JOIN patients p ON p.id=fa.patient_id LEFT JOIN health_insurances hi ON hi.id=fa.health_insurance_id {$whereSql} ORDER BY fa.due_date DESC, fa.id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'page' => $page, 'totalPages' => $totalPages, 'total' => $total];
    }

    private function listInsurances(string $search): array
    {
        $sql = 'SELECT * FROM health_insurances';
        $params = [];
        if ($search !== '') { $sql .= ' WHERE name LIKE :search'; $params['search'] = '%' . $search . '%'; }
        $sql .= ' ORDER BY name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function listActiveInsurances(): array { $stmt = $this->pdo->prepare("SELECT id,name FROM health_insurances WHERE status='ativo' ORDER BY name"); $stmt->execute(); return $stmt->fetchAll(); }
    private function listPatients(): array { $stmt = $this->pdo->prepare('SELECT id, full_name FROM patients ORDER BY full_name LIMIT 1000'); $stmt->execute(); return $stmt->fetchAll(); }
    private function listPatientInsuranceLinks(): array { $stmt = $this->pdo->prepare('SELECT phi.*, p.full_name AS patient_name, hi.name AS insurance_name FROM patient_health_insurances phi INNER JOIN patients p ON p.id=phi.patient_id INNER JOIN health_insurances hi ON hi.id=phi.health_insurance_id ORDER BY phi.created_at DESC LIMIT 100'); $stmt->execute(); return $stmt->fetchAll(); }

    private function createInsurance(): void
    {
        $data = $this->validatedInsuranceData();
        $stmt = $this->pdo->prepare('INSERT INTO health_insurances (name,registration_code,contact_phone,contact_email,status,created_by,created_at) VALUES (:name,:registration_code,:contact_phone,:contact_email,:status,:created_by,NOW())');
        $stmt->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);
        $id = (int) $this->pdo->lastInsertId();
        $this->audit('health_insurance_created', 'health_insurances', $id, null, $data);
        $this->setFlash('success', 'Convênio cadastrado com sucesso.');
    }

    private function updateInsurance(): void
    {
        $id = (int) ($_POST['id'] ?? 0); $old = $this->findById('health_insurances', $id);
        if (!$old) throw new InvalidArgumentException('Convênio não encontrado.');
        $data = $this->validatedInsuranceData();
        $stmt = $this->pdo->prepare('UPDATE health_insurances SET name=:name, registration_code=:registration_code, contact_phone=:contact_phone, contact_email=:contact_email, status=:status, updated_by=:updated_by WHERE id=:id');
        $stmt->execute($data + ['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('health_insurance_updated', 'health_insurances', $id, $old, $this->findById('health_insurances', $id));
        $this->setFlash('success', 'Convênio atualizado com sucesso.');
    }

    private function inactivateInsurance(): void
    {
        $id = (int) ($_POST['id'] ?? 0); $old = $this->findById('health_insurances', $id);
        if (!$old) throw new InvalidArgumentException('Convênio não encontrado.');
        $stmt = $this->pdo->prepare("UPDATE health_insurances SET status='inativo', updated_by=:updated_by WHERE id=:id");
        $stmt->execute(['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('health_insurance_inactivated', 'health_insurances', $id, ['status' => $old['status']], ['status' => 'inativo']);
        $this->setFlash('success', 'Convênio inativado com sucesso.');
    }

    private function linkPatientInsurance(): void
    {
        $patientId = (int) ($_POST['patient_id'] ?? 0); $insuranceId = (int) ($_POST['health_insurance_id'] ?? 0);
        if (!$this->findById('patients', $patientId)) throw new InvalidArgumentException('Paciente inválido.');
        if (!$this->findById('health_insurances', $insuranceId)) throw new InvalidArgumentException('Convênio inválido.');
        $data = ['patient_id' => $patientId, 'health_insurance_id' => $insuranceId, 'card_number' => $this->nullableString('card_number'), 'valid_until' => $this->nullableDate('valid_until'), 'status' => (string) ($_POST['status'] ?? 'ativo')];
        if (!in_array($data['status'], ['ativo','inativo'], true)) throw new InvalidArgumentException('Status inválido.');
        $stmt = $this->pdo->prepare('INSERT INTO patient_health_insurances (patient_id,health_insurance_id,card_number,valid_until,status,created_at) VALUES (:patient_id,:health_insurance_id,:card_number,:valid_until,:status,NOW())');
        $stmt->execute($data);
        $id = (int) $this->pdo->lastInsertId();
        $this->audit('patient_health_insurance_linked', 'patient_health_insurances', $id, null, $data);
        $this->setFlash('success', 'Convênio vinculado ao paciente com sucesso.');
    }

    private function createAccount(): void
    {
        $data = $this->validatedAccountData();
        $stmt = $this->pdo->prepare('INSERT INTO financial_accounts (type,description,category,amount,due_date,payment_date,status,patient_id,health_insurance_id,created_by,created_at) VALUES (:type,:description,:category,:amount,:due_date,:payment_date,:status,:patient_id,:health_insurance_id,:created_by,NOW())');
        $stmt->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);
        $id = (int) $this->pdo->lastInsertId();
        $this->audit('financial_account_created', 'financial_accounts', $id, null, $data);
        $this->setFlash('success', 'Conta cadastrada com sucesso.');
    }

    private function updateAccount(): void
    {
        $id = (int) ($_POST['id'] ?? 0); $old = $this->findById('financial_accounts', $id);
        if (!$old) throw new InvalidArgumentException('Conta não encontrada.');
        if ($old['status'] === 'pago' && ($_SESSION['user_role'] ?? '') !== 'admin') throw new InvalidArgumentException('Conta paga só pode ser editada por admin.');
        $data = $this->validatedAccountData();
        $stmt = $this->pdo->prepare('UPDATE financial_accounts SET type=:type, description=:description, category=:category, amount=:amount, due_date=:due_date, payment_date=:payment_date, status=:status, patient_id=:patient_id, health_insurance_id=:health_insurance_id, updated_by=:updated_by WHERE id=:id');
        $stmt->execute($data + ['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('financial_account_updated', 'financial_accounts', $id, $old, $this->findById('financial_accounts', $id));
        $this->setFlash('success', 'Conta atualizada com sucesso.');
    }

    private function payAccount(): void
    {
        $id = (int) ($_POST['id'] ?? 0); $old = $this->findById('financial_accounts', $id);
        if (!$old) throw new InvalidArgumentException('Conta não encontrada.');
        if ($old['status'] === 'cancelado') throw new InvalidArgumentException('Conta cancelada não pode ser paga.');
        $paymentDate = $this->nullableDate('payment_date') ?? date('Y-m-d');
        $stmt = $this->pdo->prepare("UPDATE financial_accounts SET status='pago', payment_date=:payment_date, updated_by=:updated_by WHERE id=:id");
        $stmt->execute(['payment_date' => $paymentDate, 'updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('financial_account_paid', 'financial_accounts', $id, ['status' => $old['status']], ['status' => 'pago', 'payment_date' => $paymentDate]);
        $this->setFlash('success', 'Conta marcada como paga.');
    }

    private function cancelAccount(): void
    {
        $id = (int) ($_POST['id'] ?? 0); $old = $this->findById('financial_accounts', $id);
        if (!$old) throw new InvalidArgumentException('Conta não encontrada.');
        $stmt = $this->pdo->prepare("UPDATE financial_accounts SET status='cancelado', updated_by=:updated_by WHERE id=:id");
        $stmt->execute(['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('financial_account_cancelled', 'financial_accounts', $id, ['status' => $old['status']], ['status' => 'cancelado']);
        $this->setFlash('success', 'Conta cancelada com sucesso.');
    }

    private function validatedInsuranceData(): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = $this->nullableString('contact_email');
        $status = (string) ($_POST['status'] ?? 'ativo');
        if ($name === '') throw new InvalidArgumentException('Nome do convênio obrigatório.');
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email do convênio inválido.');
        if (!in_array($status, ['ativo','inativo'], true)) throw new InvalidArgumentException('Status inválido.');
        return ['name' => $name, 'registration_code' => $this->nullableString('registration_code'), 'contact_phone' => $this->nullableString('contact_phone'), 'contact_email' => $email, 'status' => $status];
    }

    private function validatedAccountData(): array
    {
        $type = (string) ($_POST['type'] ?? ''); $status = (string) ($_POST['status'] ?? 'aberto');
        $description = trim((string) ($_POST['description'] ?? ''));
        if (!array_key_exists($type, $this->accountTypes)) throw new InvalidArgumentException('Tipo inválido.');
        if ($description === '') throw new InvalidArgumentException('Descrição obrigatória.');
        if (!array_key_exists($status, $this->accountStatuses)) throw new InvalidArgumentException('Status inválido.');
        return ['type' => $type, 'description' => $description, 'category' => $this->nullableString('category'), 'amount' => $this->requiredMoney('amount'), 'due_date' => $this->requiredDate('due_date'), 'payment_date' => $this->nullableDate('payment_date'), 'status' => $status, 'patient_id' => $this->nullableExistingId('patient_id', 'patients'), 'health_insurance_id' => $this->nullableExistingId('health_insurance_id', 'health_insurances')];
    }

    private function requiredMoney(string $field): string { $value = str_replace(['.', ','], ['', '.'], trim((string) ($_POST[$field] ?? ''))); if ($value === '' || !is_numeric($value) || (float)$value < 0) throw new InvalidArgumentException('Valor monetário inválido.'); return number_format((float)$value, 2, '.', ''); }
    private function requiredDate(string $field): string { $date = trim((string) ($_POST[$field] ?? '')); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new InvalidArgumentException('Data obrigatória inválida.'); return $date; }
    private function nullableDate(string $field): ?string { $date = trim((string) ($_POST[$field] ?? '')); if ($date === '') return null; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new InvalidArgumentException('Data inválida.'); return $date; }
    private function nullableString(string $field): ?string { $value = trim((string) ($_POST[$field] ?? '')); return $value === '' ? null : $value; }
    private function nullableExistingId(string $field, string $table): ?int { $id = (int) ($_POST[$field] ?? 0); if ($id <= 0) return null; if (!$this->findById($table, $id)) throw new InvalidArgumentException('Referência inválida.'); return $id; }

    private function findById(string $table, int $id): ?array
    {
        if (!in_array($table, ['health_insurances','patients','financial_accounts'], true) || $id <= 0) return null;
        $stmt = $this->pdo->prepare("SELECT * FROM {$table} WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function loadEditingInsurance(): ?array { return (($_GET['action'] ?? '') === 'edit_insurance') ? $this->findById('health_insurances', (int)($_GET['id'] ?? 0)) : null; }
    private function loadEditingAccount(): ?array { return (($_GET['action'] ?? '') === 'edit_account') ? $this->findById('financial_accounts', (int)($_GET['id'] ?? 0)) : null; }
    private function updateOverdueAccounts(): void { $this->pdo->exec("UPDATE financial_accounts SET status='vencido' WHERE status='aberto' AND due_date < CURDATE()"); }

    private function audit(string $action, string $table, int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at) VALUES (:user_id,:action,:table_name,:record_id,:old_data,:new_data,:ip_address,:user_agent,NOW())');
            $stmt->execute(['user_id' => $_SESSION['user_id'] ?? null, 'action' => $action, 'table_name' => $table, 'record_id' => $recordId, 'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE), 'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE), 'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null, 'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);
        } catch (Throwable $exception) { $this->logError('Erro ao auditar financeiro: ' . $exception->getMessage()); }
    }

    private function getCsrfToken(): string { if (empty($_SESSION['finance_csrf_token'])) $_SESSION['finance_csrf_token'] = bin2hex(random_bytes(32)); return (string) $_SESSION['finance_csrf_token']; }
    private function isValidCsrfToken(string $token): bool { return !empty($_SESSION['finance_csrf_token']) && hash_equals((string)$_SESSION['finance_csrf_token'], $token); }
    private function setFlash(string $type, string $message): void { $_SESSION['finance_flash'] = ['type'=>$type,'message'=>$message]; }
    private function consumeFlash(): ?array { $flash = $_SESSION['finance_flash'] ?? null; unset($_SESSION['finance_flash']); return is_array($flash) ? $flash : null; }
    private function redirect(): void { header('Location: finance.php'); exit; }
    private function logError(string $message): void { error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/database.log'); }
}
