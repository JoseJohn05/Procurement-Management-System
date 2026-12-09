<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use PDO;

final class ReportController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('reports.view');
        $db = App::db();

        $data = [
            'expenditure' => $db->query(
                "SELECT d.name, COUNT(pr.id) AS requests, SUM(pr.total_amount) AS amount
                 FROM departments d LEFT JOIN procurement_requests pr
                 ON pr.department_id = d.id AND pr.status IN ('approved','completed')
                 GROUP BY d.id ORDER BY amount DESC"
            )->fetchAll(),
            'budgets' => $db->query(
                'SELECT d.name, b.financial_year, b.total_amount, b.committed_amount,
                        ROUND(b.committed_amount / NULLIF(b.total_amount,0) * 100, 1) AS utilisation
                 FROM budgets b JOIN departments d ON d.id = b.department_id ORDER BY utilisation DESC'
            )->fetchAll(),
            'tenderStats' => $db->query(
                "SELECT SUM(status = 'published') AS active, SUM(status = 'awarded') AS completed, SUM(status = 'closed') AS closed FROM tenders"
            )->fetch(),
            'suppliers' => $db->query(
                'SELECT s.company_name, COUNT(e.id) AS evaluations, ROUND(AVG(e.total_score),2) AS avg_score
                 FROM suppliers s LEFT JOIN evaluations e ON e.supplier_id = s.id
                 GROUP BY s.id ORDER BY avg_score DESC'
            )->fetchAll(),
            'pending' => (int)$db->query("SELECT COUNT(*) FROM approvals WHERE status IN ('pending','escalated')")->fetchColumn(),
            'monthly' => $db->query(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS requests, SUM(total_amount) AS amount
                 FROM procurement_requests GROUP BY month ORDER BY month DESC LIMIT 6"
            )->fetchAll(),
            'alerts' => $db->query(
                "SELECT d.name, b.financial_year, b.total_amount, b.committed_amount,
                        ROUND(b.committed_amount / NULLIF(b.total_amount,0) * 100, 1) AS utilisation
                 FROM budgets b JOIN departments d ON d.id = b.department_id
                 WHERE b.status = 'open' AND b.committed_amount >= b.total_amount * 0.9
                 ORDER BY utilisation DESC"
            )->fetchAll(),
        ];

        // Pass report values at the top level: Controller::view() extracts keys into
        // the view, and EXTR_SKIP would keep a nested 'data' key inaccessible.
        $this->view('report/index', array_merge($data, ['csrf' => $this->csrfToken()]));
    }

    public function download(): void
    {
        $this->requirePermission('reports.view');
        $type = (string)$this->input('type', '');
        $reports = [
            'suppliers' => "SELECT s.company_name, s.registration_no, s.email, s.status, s.created_at FROM suppliers s",
            'requests'  => "SELECT pr.reference, pr.title, d.name AS department, pr.status, pr.total_amount, pr.created_at FROM procurement_requests pr JOIN departments d ON d.id = pr.department_id",
            'budget'    => "SELECT d.name AS department, b.financial_year, b.total_amount, b.committed_amount FROM budgets b JOIN departments d ON d.id = b.department_id",
            'bidding'   => "SELECT t.reference, t.title, s.company_name, b.total_price, b.lead_time_days, b.status FROM bids b JOIN tenders t ON t.id = b.tender_id JOIN suppliers s ON s.id = b.supplier_id",
            'monthly'   => "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS requests, SUM(total_amount) AS amount FROM procurement_requests GROUP BY month ORDER BY month DESC",
            'finance'   => "SELECT pr.reference, pr.title, d.name AS department, pr.total_amount, pr.status,
                                   b.financial_year, b.total_amount AS budget_total, b.committed_amount
                            FROM procurement_requests pr JOIN departments d ON d.id = pr.department_id
                            LEFT JOIN budgets b ON b.id = pr.budget_id
                            ORDER BY pr.id DESC",
        ];
        if (!isset($reports[$type])) {
            $this->notFound('Unknown report.');
        }

        $rows = App::db()->query($reports[$type])->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $type . '-report.csv"');
        $out = fopen('php://output', 'w');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
        } else {
            fputcsv($out, ['No data']);
        }
        fclose($out);
        exit;
    }
}
