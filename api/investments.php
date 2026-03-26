<?php
// ============================================================
// MyFinance API — Investments
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $db = getDB();

    // --------------------------------------------------------
    // GET handlers
    // --------------------------------------------------------
    if ($method === 'GET') {

        // --- list: summary per investment ---
        if ($action === 'list') {
            $stmt = $db->query(
                'SELECT name,
                        SUM(CASE WHEN type = "deposit"    THEN amount ELSE 0 END) AS total_deposited,
                        SUM(CASE WHEN type = "withdrawal" THEN amount ELSE 0 END) AS total_withdrawn,
                        SUM(CASE WHEN type = "deposit"    THEN amount
                                 WHEN type = "withdrawal" THEN -amount ELSE 0 END) AS balance
                 FROM investments
                 GROUP BY name
                 ORDER BY name'
            );
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- transactions: all rows for one investment ---
        if ($action === 'transactions') {
            $name = $_GET['name'] ?? '';
            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }

            $stmt = $db->prepare(
                'SELECT * FROM investments WHERE name = ?
                 ORDER BY investment_date DESC, id DESC'
            );
            $stmt->execute([$name]);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- chart_data: cumulative balance over time for one investment ---
        if ($action === 'chart_data') {
            $name = $_GET['name'] ?? '';
            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }

            $stmt = $db->prepare(
                'SELECT investment_date, type, amount
                 FROM investments
                 WHERE name = ?
                 ORDER BY investment_date ASC, id ASC'
            );
            $stmt->execute([$name]);
            $rows = $stmt->fetchAll();

            $labels   = [];
            $balances = [];
            $running  = 0.0;

            foreach ($rows as $r) {
                $running += ($r['type'] === 'deposit') ? (float)$r['amount'] : -(float)$r['amount'];
                $labels[]   = $r['investment_date'];
                $balances[] = round($running, 2);
            }

            echo json_encode(['labels' => $labels, 'balances' => $balances]);
            exit;
        }

        // --- dashboard: summary of every investment ---
        if ($action === 'dashboard') {
            $stmt = $db->query(
                'SELECT name,
                        SUM(CASE WHEN type = "deposit"    THEN amount ELSE 0 END) AS total_deposited,
                        SUM(CASE WHEN type = "withdrawal" THEN amount ELSE 0 END) AS total_withdrawn,
                        SUM(CASE WHEN type = "deposit"    THEN  amount
                                 WHEN type = "withdrawal" THEN -amount ELSE 0 END) AS balance
                 FROM investments
                 GROUP BY name'
            );
            echo json_encode($stmt->fetchAll());
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
        exit;
    }

    // --------------------------------------------------------
    // POST handlers
    // --------------------------------------------------------
    if ($method === 'POST') {
        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $action = $data['action'] ?? $action;

        // --- add transaction ---
        if ($action === 'add') {
            $name   = $data['name'] ?? '';
            $type   = $data['type'] ?? '';
            $amount = filter_var($data['amount'] ?? '', FILTER_VALIDATE_FLOAT);
            $date   = $data['investment_date'] ?? '';
            $notes  = trim($data['notes'] ?? '');

            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }
            if (!in_array($type, ['deposit','withdrawal'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Type must be deposit or withdrawal']);
                exit;
            }
            if ($amount === false || $amount <= 0) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid amount']);
                exit;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid date']);
                exit;
            }

            $stmt = $db->prepare(
                'INSERT INTO investments (name, type, amount, investment_date, notes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $type, $amount, $date, $notes]);

            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            exit;
        }

        // --- delete transaction ---
        if ($action === 'delete') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare('DELETE FROM investments WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
