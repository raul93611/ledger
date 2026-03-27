<?php
// ============================================================
// MyFinance API — Loans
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

        // --- list: all loans with payment summary ---
        if ($action === 'list') {
            $stmt = $db->query(
                'SELECT l.*,
                        COALESCE(SUM(p.amount), 0)               AS total_paid,
                        l.total_amount - COALESCE(SUM(p.amount),0) AS remaining,
                        COUNT(p.id)                              AS payment_count
                 FROM loans l
                 LEFT JOIN loan_payments p ON p.loan_id = l.id
                 GROUP BY l.id
                 ORDER BY l.created_at DESC'
            );
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- detail: single loan + payments ---
        if ($action === 'detail') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            // Loan row
            $stmt = $db->prepare(
                'SELECT l.*,
                        COALESCE(SUM(p.amount), 0)               AS total_paid,
                        l.total_amount - COALESCE(SUM(p.amount),0) AS remaining
                 FROM loans l
                 LEFT JOIN loan_payments p ON p.loan_id = l.id
                 WHERE l.id = ?
                 GROUP BY l.id'
            );
            $stmt->execute([$id]);
            $loan = $stmt->fetch();

            if (!$loan) {
                http_response_code(404);
                echo json_encode(['error' => 'Loan not found']);
                exit;
            }

            // Payments
            $stmt2 = $db->prepare(
                'SELECT * FROM loan_payments WHERE loan_id = ? ORDER BY payment_date DESC, id DESC'
            );
            $stmt2->execute([$id]);
            $loan['payments'] = $stmt2->fetchAll();

            echo json_encode($loan);
            exit;
        }

        // --- dashboard: outstanding balances per currency ---
        if ($action === 'dashboard') {
            $stmt = $db->query(
                'SELECT l.currency,
                        COUNT(l.id)                                        AS loan_count,
                        SUM(l.total_amount)                                AS total_loaned,
                        COALESCE(SUM(p.total_paid), 0)                     AS total_paid,
                        SUM(l.total_amount) - COALESCE(SUM(p.total_paid), 0) AS remaining
                 FROM loans l
                 LEFT JOIN (
                     SELECT loan_id, SUM(amount) AS total_paid
                     FROM loan_payments
                     GROUP BY loan_id
                 ) p ON p.loan_id = l.id
                 GROUP BY l.currency'
            );
            $rows = $stmt->fetchAll();
            // index by currency for easy JS access
            $out = [];
            foreach ($rows as $r) {
                $out[$r['currency']] = $r;
            }
            echo json_encode($out);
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

        // --- add loan ---
        if ($action === 'add') {
            $name     = trim($data['borrower_name'] ?? '');
            $amount   = filter_var($data['total_amount'] ?? '', FILTER_VALIDATE_FLOAT);
            $currency = in_array($data['currency'] ?? '', ['USD','Bs']) ? $data['currency'] : null;
            $date     = $data['start_date'] ?? '';
            $notes    = trim($data['notes'] ?? '');

            if (!$name) {
                http_response_code(422);
                echo json_encode(['error' => 'Borrower name is required']);
                exit;
            }
            if ($amount === false || $amount <= 0) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid amount']);
                exit;
            }
            if (!$currency) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid currency']);
                exit;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid date']);
                exit;
            }

            $stmt = $db->prepare(
                'INSERT INTO loans (borrower_name, total_amount, currency, start_date, notes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $amount, $currency, $date, $notes]);

            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            exit;
        }

        // --- add_payment ---
        if ($action === 'add_payment') {
            $loan_id = filter_var($data['loan_id'] ?? '', FILTER_VALIDATE_INT);
            $amount  = filter_var($data['amount']  ?? '', FILTER_VALIDATE_FLOAT);
            $date    = $data['payment_date'] ?? '';
            $notes   = trim($data['notes'] ?? '');

            if (!$loan_id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid loan']);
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

            // Verify loan exists
            $chk = $db->prepare('SELECT id FROM loans WHERE id = ?');
            $chk->execute([$loan_id]);
            if (!$chk->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Loan not found']);
                exit;
            }

            $stmt = $db->prepare(
                'INSERT INTO loan_payments (loan_id, amount, payment_date, notes)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$loan_id, $amount, $date, $notes]);

            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            exit;
        }

        // --- delete loan ---
        if ($action === 'delete') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare('DELETE FROM loans WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // --- delete_payment ---
        if ($action === 'delete_payment') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare('DELETE FROM loan_payments WHERE id = ?');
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
