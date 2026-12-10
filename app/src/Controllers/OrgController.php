<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;

final class OrgController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $rows = App::db()->query(
            'SELECT u.id, u.name, u.email, u.supervisor_id, d.name AS designation_name
             FROM users u LEFT JOIN designations d ON d.id = u.designation_id
             ORDER BY u.id'
        )->fetchAll();

        $children = [];
        foreach ($rows as $row) {
            $children[(int)($row['supervisor_id'] ?? 0)][] = $row;
        }

        $this->view('org/index', [
            'children' => $children,
            'base'     => rtrim(App::config()['app']['url'], '/') . '/',
        ]);
    }
}
