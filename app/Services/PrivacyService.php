<?php
/**
 * NephroCore - Service de privacidade e LGPD.
 *
 * Centraliza logs de acesso a pacientes, termos de consentimento,
 * consentimentos e auditoria. Mantemos este codigo separado para que
 * vários módulos possam reutilizar a mesma regra.
 */

declare(strict_types=1);

class PrivacyService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function logPatientAccess(int $patientId, string $action, ?string $page = null): void
    {
        if ($patientId <= 0) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO patient_access_logs (patient_id, user_id, action, page, ip_address, user_agent, created_at)
                 VALUES (:patient_id, :user_id, :action, :page, :ip_address, :user_agent, NOW())'
            );
            $stmt->execute([
                'patient_id' => $patientId,
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'page' => $page ?? basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable) {
            // Falha de log LGPD não deve quebrar a operação clínica.
        }
    }

    public function accessLogs(array $filters): array
    {
        [$where, $params] = $this->accessLogWhere($filters);
        $stmt = $this->pdo->prepare(
            "SELECT pal.*, p.full_name AS patient_name, u.name AS user_name
             FROM patient_access_logs pal
             INNER JOIN patients p ON p.id = pal.patient_id
             LEFT JOIN users u ON u.id = pal.user_id
             {$where}
             ORDER BY pal.created_at DESC, pal.id DESC
             LIMIT 500"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function exportAccessLogsCsv(array $filters): void
    {
        $logs = $this->accessLogs($filters);
        $filename = 'lgpd_acessos_' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Data', 'Usuário', 'Paciente', 'Ação', 'IP', 'Página'], ';');
        foreach ($logs as $log) {
            fputcsv($out, [
                $log['created_at'],
                $log['user_name'] ?? 'Não informado',
                $log['patient_name'],
                $log['action'],
                $log['ip_address'] ?? '',
                $log['page'] ?? '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    public function consentTerms(): array
    {
        $stmt = $this->pdo->prepare('SELECT ct.*, u.name AS created_by_name FROM consent_terms ct LEFT JOIN users u ON u.id = ct.created_by ORDER BY ct.created_at DESC, ct.id DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function activeTerms(): array
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM consent_terms WHERE status = 'ativo' ORDER BY title ASC, version DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public function createTerm(string $title, string $content, string $version, int $createdBy): int
    {
        $title = trim($title);
        $content = trim($content);
        $version = trim($version);
        if ($title === '' || $content === '' || $version === '') {
            throw new InvalidArgumentException('Título, conteúdo e versão são obrigatórios.');
        }

        $stmt = $this->pdo->prepare('INSERT INTO consent_terms (title, content, version, status, created_by, created_at) VALUES (:title, :content, :version, "ativo", :created_by, NOW())');
        $stmt->execute([
            'title' => $title,
            'content' => $content,
            'version' => $version,
            'created_by' => $createdBy,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->audit('consent_term_created', 'consent_terms', $id, null, ['title' => $title, 'version' => $version]);
        return $id;
    }

    public function updateTermStatus(int $id, string $status): void
    {
        if (!in_array($status, ['ativo', 'inativo'], true)) {
            throw new InvalidArgumentException('Status inválido.');
        }
        $stmt = $this->pdo->prepare('UPDATE consent_terms SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
        $this->audit('consent_term_updated', 'consent_terms', $id, null, ['status' => $status]);
    }

    public function patientConsents(int $patientId): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT pc.*, ct.title, ct.version, ct.status AS term_status, u.name AS created_by_name
                 FROM patient_consents pc
                 INNER JOIN consent_terms ct ON ct.id = pc.consent_term_id
                 LEFT JOIN users u ON u.id = pc.created_by
                 WHERE pc.patient_id = :patient_id
                 ORDER BY pc.created_at DESC, pc.id DESC'
            );
            $stmt->execute(['patient_id' => $patientId]);
            return $stmt->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public function acceptConsent(int $patientId, int $termId, int $createdBy): int
    {
        if ($patientId <= 0 || $termId <= 0) {
            throw new InvalidArgumentException('Paciente e termo são obrigatórios.');
        }
        if (!$this->activeTermExists($termId)) {
            throw new InvalidArgumentException('Termo ativo não encontrado.');
        }

        $this->pdo->beginTransaction();
        try {
            // Revoga aceite anterior do mesmo termo antes de registrar novo aceite.
            $revoke = $this->pdo->prepare('UPDATE patient_consents SET accepted = 0, revoked_at = COALESCE(revoked_at, NOW()) WHERE patient_id = :patient_id AND consent_term_id = :term_id AND accepted = 1');
            $revoke->execute(['patient_id' => $patientId, 'term_id' => $termId]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO patient_consents (patient_id, consent_term_id, accepted, accepted_at, created_by, created_at)
                 VALUES (:patient_id, :term_id, 1, NOW(), :created_by, NOW())'
            );
            $stmt->execute(['patient_id' => $patientId, 'term_id' => $termId, 'created_by' => $createdBy]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $this->audit('patient_consent_accepted', 'patient_consents', $id, null, ['patient_id' => $patientId, 'consent_term_id' => $termId]);
        return $id;
    }

    public function revokeConsent(int $consentId, int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE patient_consents SET accepted = 0, revoked_at = NOW(), created_by = :user_id WHERE id = :id AND accepted = 1');
        $stmt->execute(['user_id' => $userId, 'id' => $consentId]);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Consentimento não encontrado ou já revogado.');
        }
        $this->audit('patient_consent_revoked', 'patient_consents', $consentId, null, ['revoked_by' => $userId]);
    }

    public function patientsForSelect(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, full_name, cpf FROM patients ORDER BY full_name ASC LIMIT 1000');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function usersForSelect(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, role FROM users ORDER BY name ASC LIMIT 1000');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function auditEvent(string $action, string $table, ?int $recordId = null, ?array $new = null): void
    {
        $this->audit($action, $table, $recordId, null, $new);
    }

    private function accessLogWhere(array $filters): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['patient_id'])) {
            $where[] = 'pal.patient_id = :patient_id';
            $params['patient_id'] = (int) $filters['patient_id'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'pal.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['start_date'])) {
            $where[] = 'DATE(pal.created_at) >= :start_date';
            $params['start_date'] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = 'DATE(pal.created_at) <= :end_date';
            $params['end_date'] = $filters['end_date'];
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function activeTermExists(int $termId): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM consent_terms WHERE id = :id AND status = 'ativo' LIMIT 1");
        $stmt->execute(['id' => $termId]);
        return (bool) $stmt->fetch();
    }

    private function audit(string $action, string $table, ?int $recordId, ?array $old, ?array $new): void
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
        } catch (Throwable) {
            // Auditoria falhando não deve expor erro sensível para o usuário.
        }
    }
}
