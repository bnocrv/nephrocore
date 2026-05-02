<?php
/**
 * NephroCore - Controller de Relatórios.
 *
 * Este controller monta indicadores, relatórios e exportações CSV usando
 * prepared statements e permissões por perfil.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class ReportController
{
    private PDO $pdo;
    private string $role;
    private int $userId;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
        $this->role = (string) ($_SESSION['user_role'] ?? '');
        $this->userId = (int) ($_SESSION['user_id'] ?? 0);
    }

    public function handle(): array
    {
        $tab = $this->allowedTab((string) ($_GET['tab'] ?? 'dashboard'));
        $this->audit('report_viewed', ['tab' => $tab]);

        return [
            'tab' => $tab,
            'allowedTabs' => $this->allowedTabs(),
            'cards' => $this->dashboardCards(),
            'patientsReport' => $this->can('patients') ? $this->patientsReport() : [],
            'sessionsReport' => $this->can('sessions') ? $this->sessionsReport() : [],
            'stockReport' => $this->can('stock') ? $this->stockReport() : [],
            'financeReport' => $this->can('finance') ? $this->financeReport() : [],
            'patients' => $this->listPatients(),
            'insurances' => $this->listInsurances(),
            'filters' => $_GET,
        ];
    }

    public function exportCsv(string $report): void
    {
        if (!$this->can($report)) {
            http_response_code(403);
            exit('Acesso negado.');
        }

        $map = [
            'patients' => ['relatorio_pacientes', ['Nome','CPF','CNS','Nascimento','Telefone','Cidade','Estado','Status'], $this->patientsReport()],
            'sessions' => ['relatorio_sessoes', ['Paciente','Data','Turno','Status','Maquina','Cadeira','Peso pre','Peso pos','UF prevista','UF atingida'], $this->sessionsReport()],
            'stock' => ['relatorio_estoque', ['Item','Categoria','Unidade','Quantidade atual','Quantidade minima','Lote','Vencimento','Fornecedor','Status'], $this->stockReport()],
            'finance' => ['relatorio_financeiro', ['Tipo','Descrição','Categoria','Valor','Vencimento','Pagamento','Status','Paciente','Convênio'], $this->financeReport()],
        ];

        if (!isset($map[$report])) {
            http_response_code(404);
            exit('Relatório não encontrado.');
        }

        [$prefix, $headers, $rows] = $map[$report];
        $this->audit('report_exported', ['report' => $report]);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $prefix . '_' . date('Y-m-d') . '.csv"');

        echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel.
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($out, array_values($row), ';');
        }
        fclose($out);
        exit;
    }

    private function allowedTabs(): array
    {
        $tabs = ['dashboard' => 'Dashboard'];
        if ($this->can('patients')) $tabs['patients'] = 'Pacientes';
        if ($this->can('sessions')) $tabs['sessions'] = 'Sessões';
        if ($this->can('stock')) $tabs['stock'] = 'Estoque';
        if ($this->can('finance')) $tabs['finance'] = 'Financeiro';
        return $tabs;
    }

    private function allowedTab(string $tab): string
    {
        return array_key_exists($tab, $this->allowedTabs()) ? $tab : 'dashboard';
    }

    private function can(string $report): bool
    {
        return match ($report) {
            'patients', 'sessions' => in_array($this->role, ['admin','medico','enfermeiro'], true),
            'stock' => in_array($this->role, ['admin','estoque'], true),
            'finance' => in_array($this->role, ['admin','financeiro'], true),
            default => false,
        };
    }

    private function dashboardCards(): array
    {
        $cards = [];
        if ($this->can('patients')) {
            $cards['Pacientes ativos'] = $this->scalar("SELECT COUNT(*) FROM patients WHERE status='ativo'");
            $cards['Pacientes transferidos'] = $this->scalar("SELECT COUNT(*) FROM patients WHERE status='transferido'");
            $cards['Pacientes em óbito'] = $this->scalar("SELECT COUNT(*) FROM patients WHERE status='obito'");
        }
        if ($this->can('sessions')) {
            $cards['Sessões hoje'] = $this->scalar("SELECT COUNT(*) FROM dialysis_sessions WHERE session_date=CURDATE()");
            $cards['Sessões concluídas no mês'] = $this->scalar("SELECT COUNT(*) FROM dialysis_sessions WHERE status='concluida' AND session_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE())");
        }
        if ($this->can('stock')) {
            $cards['Itens abaixo do mínimo'] = $this->scalar('SELECT COUNT(*) FROM stock_items WHERE current_quantity < minimum_quantity');
            $cards['Itens vencidos'] = $this->scalar('SELECT COUNT(*) FROM stock_items WHERE expiration_date IS NOT NULL AND expiration_date < CURDATE()');
        }
        if ($this->can('finance')) {
            $cards['A receber em aberto'] = $this->moneyScalar("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='receber' AND status IN ('aberto','vencido')");
            $cards['A pagar em aberto'] = $this->moneyScalar("SELECT COALESCE(SUM(amount),0) FROM financial_accounts WHERE type='pagar' AND status IN ('aberto','vencido')");
            $cards['Contas vencidas'] = $this->scalar("SELECT COUNT(*) FROM financial_accounts WHERE status='vencido' OR (status='aberto' AND due_date < CURDATE())");
        }
        return $cards;
    }

    private function patientsReport(): array
    {
        $where=[]; $p=[];
        if ($this->in('patient_status', ['ativo','inativo','obito','transferido'])) { $where[]='status=:status'; $p['status']=$_GET['patient_status']; }
        if ($v=$this->text('city')) { $where[]='city LIKE :city'; $p['city']='%'.$v.'%'; }
        if ($v=$this->state('state')) { $where[]='state=:state'; $p['state']=$v; }
        if ($v=$this->date('created_from')) { $where[]='DATE(created_at)>=:from'; $p['from']=$v; }
        if ($v=$this->date('created_to')) { $where[]='DATE(created_at)<=:to'; $p['to']=$v; }
        $sql='SELECT full_name, cpf, cns, birth_date, phone, city, state, status FROM patients '.$this->where($where).' ORDER BY full_name';
        return $this->fetch($sql,$p);
    }

    private function sessionsReport(): array
    {
        $where=[]; $p=[];
        if ($id=$this->id('session_patient_id')) { $where[]='ds.patient_id=:pid'; $p['pid']=$id; }
        if ($v=$this->date('session_from')) { $where[]='ds.session_date>=:from'; $p['from']=$v; }
        if ($v=$this->date('session_to')) { $where[]='ds.session_date<=:to'; $p['to']=$v; }
        if ($this->in('shift', ['manha','tarde','noite'])) { $where[]='ds.shift=:shift'; $p['shift']=$_GET['shift']; }
        if ($this->in('session_status', ['agendada','em_andamento','concluida','cancelada'])) { $where[]='ds.status=:status'; $p['status']=$_GET['session_status']; }
        $sql='SELECT p.full_name, ds.session_date, ds.shift, ds.status, ds.machine_number, ds.chair_number, ds.pre_weight, ds.post_weight, ds.ultrafiltration_goal, ds.ultrafiltration_achieved FROM dialysis_sessions ds INNER JOIN patients p ON p.id=ds.patient_id '.$this->where($where).' ORDER BY ds.session_date DESC';
        return $this->fetch($sql,$p);
    }

    private function stockReport(): array
    {
        $where=[]; $p=[];
        if ($this->in('stock_category', ['medicamento','material','insumo','equipamento','outro'])) { $where[]='category=:category'; $p['category']=$_GET['stock_category']; }
        if ($this->in('stock_status', ['ativo','inativo'])) { $where[]='status=:status'; $p['status']=$_GET['stock_status']; }
        if (($sp=$_GET['stock_special'] ?? '')==='expired') $where[]='expiration_date IS NOT NULL AND expiration_date < CURDATE()';
        if ($sp==='expiring') $where[]='expiration_date IS NOT NULL AND expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
        if ($sp==='below_minimum') $where[]='current_quantity < minimum_quantity';
        $sql='SELECT name, category, unit, current_quantity, minimum_quantity, batch_number, expiration_date, supplier, status FROM stock_items '.$this->where($where).' ORDER BY name';
        return $this->fetch($sql,$p);
    }

    private function financeReport(): array
    {
        $where=[]; $p=[];
        if ($this->in('finance_type', ['pagar','receber'])) { $where[]='fa.type=:type'; $p['type']=$_GET['finance_type']; }
        if ($this->in('finance_status', ['aberto','pago','cancelado','vencido'])) { $where[]='fa.status=:status'; $p['status']=$_GET['finance_status']; }
        if ($v=$this->date('finance_from')) { $where[]='fa.due_date>=:from'; $p['from']=$v; }
        if ($v=$this->date('finance_to')) { $where[]='fa.due_date<=:to'; $p['to']=$v; }
        if ($id=$this->id('finance_patient_id')) { $where[]='fa.patient_id=:pid'; $p['pid']=$id; }
        if ($id=$this->id('finance_insurance_id')) { $where[]='fa.health_insurance_id=:hid'; $p['hid']=$id; }
        $sql='SELECT fa.type, fa.description, fa.category, fa.amount, fa.due_date, fa.payment_date, fa.status, p.full_name, hi.name FROM financial_accounts fa LEFT JOIN patients p ON p.id=fa.patient_id LEFT JOIN health_insurances hi ON hi.id=fa.health_insurance_id '.$this->where($where).' ORDER BY fa.due_date DESC';
        return $this->fetch($sql,$p);
    }

    private function listPatients(): array { return $this->fetch('SELECT id, full_name FROM patients ORDER BY full_name', []); }
    private function listInsurances(): array { return $this->fetch('SELECT id, name FROM health_insurances ORDER BY name', []); }
    private function fetch(string $sql, array $params): array { $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetchAll(); }
    private function scalar(string $sql): string { return (string) $this->pdo->query($sql)->fetchColumn(); }
    private function moneyScalar(string $sql): string { return 'R$ '.number_format((float)$this->pdo->query($sql)->fetchColumn(),2,',','.'); }
    private function where(array $w): string { return $w ? ' WHERE '.implode(' AND ', $w) : ''; }
    private function text(string $k): string { return trim(substr((string)($_GET[$k] ?? ''),0,100)); }
    private function id(string $k): int { return max(0,(int)($_GET[$k] ?? 0)); }
    private function date(string $k): ?string { $v=(string)($_GET[$k] ?? ''); return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)?$v:null; }
    private function state(string $k): string { $v=strtoupper((string)($_GET[$k] ?? '')); return preg_match('/^[A-Z]{2}$/',$v)?$v:''; }
    private function in(string $k, array $allowed): bool { return in_array((string)($_GET[$k] ?? ''), $allowed, true); }

    private function audit(string $action, array $data): void
    {
        try { $s=$this->pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, new_data, ip_address, user_agent, created_at) VALUES (:uid,:a,:t,:d,:ip,:ua,NOW())'); $s->execute(['uid'=>$this->userId,'a'=>$action,'t'=>'reports','d'=>json_encode($data,JSON_UNESCAPED_UNICODE),'ip'=>$_SERVER['REMOTE_ADDR']??null,'ua'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]); }
        catch (Throwable $e) { error_log('['.date('Y-m-d H:i:s').'] Erro auditoria relatório: '.$e->getMessage().PHP_EOL,3,dirname(__DIR__,2).'/logs/database.log'); }
    }
}
