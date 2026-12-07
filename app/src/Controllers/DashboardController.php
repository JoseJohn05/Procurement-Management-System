<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $db = App::db();

        $stats = [
            'requests'        => (int)$db->query('SELECT COUNT(*) FROM procurement_requests')->fetchColumn(),
            'pending_approvals'=> (int)$db->query("SELECT COUNT(*) FROM approvals WHERE status = 'pending'")->fetchColumn(),
            'suppliers'       => (int)$db->query('SELECT COUNT(*) FROM suppliers')->fetchColumn(),
            'pending_suppliers'=> (int)$db->query("SELECT COUNT(*) FROM suppliers WHERE status = 'pending'")->fetchColumn(),
            'open_tenders'    => (int)$db->query("SELECT COUNT(*) FROM tenders WHERE status = 'published'")->fetchColumn(),
            'purchase_orders' => (int)$db->query('SELECT COUNT(*) FROM purchase_orders')->fetchColumn(),
        ];

        $this->view('dashboard/index', [
            'user'  => App::auth()->user(),
            'stats' => $stats,
        ]);
    }
}
