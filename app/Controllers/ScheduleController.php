<?php
/**
 * NephroCore - Controller da Agenda Inteligente.
 *
 * Controla agendamentos e impede conflitos de cadeira, maquina e paciente.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class ScheduleController
{
    private const PER_PAGE = 10;
    private PDO $pdo;
    private array $shifts = ['manha' => 'Manhã', 'tarde' => 'Tarde', 'noite' => 'Noite'];
    private array $statuses = ['agendado' => 'Agendado', 'confirmado' => 'Confirmado', 'cancelado' => 'Cancelado', 'realizado' => 'Realizado'];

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

    private function handlePost(): void
    {
        if (!$this->validCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            $this->flash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ((string) ($_POST['action'] ?? '')) {
                'create' => $this->create(),
                'update' => $this->update(),
                'cancel' => $this->changeStatus('cancelado'),
                'complete' => $this->changeStatus('realizado'),
                default => $this->flash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $e) {
            $this->flash('danger', $e->getMessage());
        } catch (Throwable $e) {
            $this->log('Erro na agenda: ' . $e->getMessage());
            $this->flash('danger', 'Não foi possível concluir a operação.');
        }
        $this->redirect();
    }

    private function getPageData(): array
    {
        $filters = [
            'date' => $this->date('date') ?: date('Y-m-d'),
            'shift' => (string) ($_GET['shift'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
            'patient_id' => max(0, (int) ($_GET['patient_id'] ?? 0)),
        ];
        if ($filters['shift'] !== '' && !array_key_exists($filters['shift'], $this->shifts)) $filters['shift'] = '';
        if ($filters['status'] !== '' && !array_key_exists($filters['status'], $this->statuses)) $filters['status'] = '';

        [$where, $params] = $this->buildFilters($filters);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM schedules s INNER JOIN patients p ON p.id=s.patient_id {$where}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));

        $stmt = $this->pdo->prepare("SELECT s.*, p.full_name AS patient_name FROM schedules s INNER JOIN patients p ON p.id=s.patient_id {$where} ORDER BY s.session_date DESC, FIELD(s.shift,'manha','tarde','noite'), s.chair_number LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $editing = null;
        if (($_GET['action'] ?? '') === 'edit') $editing = $this->find((int) ($_GET['id'] ?? 0));

        return [
            'schedules' => $stmt->fetchAll(),
            'grid' => $this->grid($filters['date']),
            'patients' => $this->patients(),
            'editing' => $editing,
            'filters' => $filters,
            'shifts' => $this->shifts,
            'statuses' => $this->statuses,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->csrf(),
            'flash' => $this->getFlash(),
        ];
    }

    private function buildFilters(array $f): array
    {
        $where = ['s.session_date = :date'];
        $params = ['date' => $f['date']];
        if ($f['shift'] !== '') { $where[] = 's.shift = :shift'; $params['shift'] = $f['shift']; }
        if ($f['status'] !== '') { $where[] = 's.status = :status'; $params['status'] = $f['status']; }
        if ($f['patient_id'] > 0) { $where[] = 's.patient_id = :patient_id'; $params['patient_id'] = $f['patient_id']; }
        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    private function create(): void
    {
        $data = $this->validated();
        $data['status'] = 'agendado';
        $this->assertNoConflicts($data);
        $stmt = $this->pdo->prepare('INSERT INTO schedules (patient_id,session_date,shift,chair_number,machine_number,status,notes,created_by,created_at) VALUES (:patient_id,:session_date,:shift,:chair_number,:machine_number,:status,:notes,:created_by,NOW())');
        $stmt->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);
        $this->audit('schedule_created', (int) $this->pdo->lastInsertId(), null, $data);
        $this->flash('success', 'Agendamento criado com sucesso.');
    }

    private function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $this->find($id);
        if (!$old) throw new InvalidArgumentException('Agendamento não encontrado.');
        if ($old['status'] === 'cancelado' && ($_SESSION['user_role'] ?? '') !== 'admin') throw new InvalidArgumentException('Cancelado não pode ser editado, exceto admin.');
        $data = $this->validated();
        $data['status'] = $this->nextValidStatus((string) ($_POST['status'] ?? $old['status']), $old['status']);
        $this->assertNoConflicts($data, $id);
        $stmt = $this->pdo->prepare('UPDATE schedules SET patient_id=:patient_id, session_date=:session_date, shift=:shift, chair_number=:chair_number, machine_number=:machine_number, status=:status, notes=:notes, updated_by=:updated_by WHERE id=:id');
        $stmt->execute($data + ['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit('schedule_updated', $id, $old, $this->find($id));
        $this->flash('success', 'Agendamento atualizado com sucesso.');
    }

    private function changeStatus(string $status): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $this->find($id);
        if (!$old) throw new InvalidArgumentException('Agendamento não encontrado.');
        if ($status === 'realizado' && !in_array($old['status'], ['agendado','confirmado'], true)) throw new InvalidArgumentException('Somente agendado ou confirmado pode ser marcado como realizado.');
        $stmt = $this->pdo->prepare('UPDATE schedules SET status=:status, updated_by=:updated_by WHERE id=:id');
        $stmt->execute(['status' => $status, 'updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);
        $this->audit($status === 'cancelado' ? 'schedule_cancelled' : 'schedule_completed', $id, ['status' => $old['status']], ['status' => $status]);
        $this->flash('success', $status === 'realizado' ? 'Agendamento realizado. Você pode criar uma sessão de diálise a partir deste paciente.' : 'Agendamento cancelado.');
    }

    private function nextValidStatus(string $new, string $old): string
    {
        if ($new === 'cancelado') return 'cancelado';
        if (!array_key_exists($new, $this->statuses)) throw new InvalidArgumentException('Status inválido.');
        $order = ['agendado' => 1, 'confirmado' => 2, 'realizado' => 3];
        if (($order[$new] ?? 0) < ($order[$old] ?? 0)) throw new InvalidArgumentException('Fluxo de status inválido. Use agendado → confirmado → realizado.');
        return $new;
    }

    private function validated(): array
    {
        $data = [
            'patient_id' => (int) ($_POST['patient_id'] ?? 0),
            'session_date' => $this->date('session_date') ?: '',
            'shift' => (string) ($_POST['shift'] ?? ''),
            'chair_number' => trim((string) ($_POST['chair_number'] ?? '')),
            'machine_number' => $this->nullable('machine_number'),
            'status' => (string) ($_POST['status'] ?? 'agendado'),
            'notes' => $this->nullable('notes'),
        ];
        if ($data['patient_id'] <= 0 || !$this->patientExists($data['patient_id'])) throw new InvalidArgumentException('Paciente obrigatório.');
        if ($data['session_date'] === '') throw new InvalidArgumentException('Data obrigatória.');
        if (!array_key_exists($data['shift'], $this->shifts)) throw new InvalidArgumentException('Turno obrigatório.');
        if ($data['chair_number'] === '') throw new InvalidArgumentException('Cadeira obrigatória.');
        return $data;
    }

    private function assertNoConflicts(array $data, ?int $ignoreId = null): void
    {
        $base = 'session_date=:date AND shift=:shift AND status<>\'cancelado\'';
        $ignore = $ignoreId ? ' AND id<>:id' : '';
        $params = ['date'=>$data['session_date'],'shift'=>$data['shift']] + ($ignoreId ? ['id'=>$ignoreId] : []);

        $this->conflict("SELECT id FROM schedules WHERE {$base} AND chair_number=:chair {$ignore} LIMIT 1", $params + ['chair'=>$data['chair_number']], 'Já existe agendamento para essa cadeira neste horário');
        if (!empty($data['machine_number'])) $this->conflict("SELECT id FROM schedules WHERE {$base} AND machine_number=:machine {$ignore} LIMIT 1", $params + ['machine'=>$data['machine_number']], 'Já existe agendamento para essa máquina neste horário');
        $this->conflict("SELECT id FROM schedules WHERE {$base} AND patient_id=:patient {$ignore} LIMIT 1", $params + ['patient'=>$data['patient_id']], 'Paciente já possui sessão nesse dia e turno');
    }

    private function conflict(string $sql, array $params, string $message): void
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) throw new InvalidArgumentException($message);
    }

    private function grid(string $date): array
    {
        $rows = $this->fetch('SELECT s.*, p.full_name AS patient_name FROM schedules s INNER JOIN patients p ON p.id=s.patient_id WHERE s.session_date=:date AND s.status<>\'cancelado\' ORDER BY chair_number, shift', ['date'=>$date]);
        $grid = [];
        foreach ($rows as $r) $grid[$r['chair_number']][$r['shift']][] = $r;
        return $grid;
    }

    private function find(int $id): ?array { $r = $this->fetch('SELECT s.*, p.full_name AS patient_name FROM schedules s INNER JOIN patients p ON p.id=s.patient_id WHERE s.id=:id LIMIT 1', ['id'=>$id]); return $r[0] ?? null; }
    private function patients(): array { return $this->fetch('SELECT id, full_name FROM patients ORDER BY full_name', []); }
    private function patientExists(int $id): bool { return (bool) $this->fetch('SELECT id FROM patients WHERE id=:id LIMIT 1', ['id'=>$id]); }
    private function fetch(string $sql, array $params): array { $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetchAll(); }
    private function nullable(string $k): ?string { $v=trim((string)($_POST[$k] ?? '')); return $v===''?null:$v; }
    private function date(string $k): ?string { $v=(string)($_REQUEST[$k] ?? ''); return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)?$v:null; }

    private function audit(string $action, int $id, ?array $old, ?array $new): void
    {
        try { $s=$this->pdo->prepare('INSERT INTO audit_logs (user_id,action,table_name,record_id,old_data,new_data,ip_address,user_agent,created_at) VALUES (:uid,:a,\'schedules\',:rid,:old,:new,:ip,:ua,NOW())'); $s->execute(['uid'=>$_SESSION['user_id']??null,'a'=>$action,'rid'=>$id,'old'=>$old?json_encode($old,JSON_UNESCAPED_UNICODE):null,'new'=>$new?json_encode($new,JSON_UNESCAPED_UNICODE):null,'ip'=>$_SERVER['REMOTE_ADDR']??null,'ua'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]); }
        catch (Throwable $e) { $this->log('Erro auditoria agenda: '.$e->getMessage()); }
    }

    private function csrf(): string { if(empty($_SESSION['schedule_csrf'])) $_SESSION['schedule_csrf']=bin2hex(random_bytes(32)); return (string)$_SESSION['schedule_csrf']; }
    private function validCsrf(string $t): bool { return !empty($_SESSION['schedule_csrf']) && hash_equals((string)$_SESSION['schedule_csrf'],$t); }
    private function flash(string $type,string $msg): void { $_SESSION['schedule_flash']=['type'=>$type,'message'=>$msg]; }
    private function getFlash(): ?array { $f=$_SESSION['schedule_flash']??null; unset($_SESSION['schedule_flash']); return is_array($f)?$f:null; }
    private function redirect(): void { header('Location: schedule.php'); exit; }
    private function log(string $m): void { error_log('['.date('Y-m-d H:i:s').'] '.$m.PHP_EOL,3,dirname(__DIR__,2).'/logs/app.log'); }
}