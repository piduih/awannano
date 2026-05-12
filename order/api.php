<?php
// ── CONFIG ──
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── DATABASE ──
$dbDir  = __DIR__ . '/db';
$dbFile = $dbDir  . '/orders.db';

// Auto-buat folder dan set permissions
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
    chmod($dbDir, 0777);
} elseif (!is_writable($dbDir)) {
    chmod($dbDir, 0777);
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA journal_mode=WAL;");

    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id          TEXT PRIMARY KEY,
            table_no    TEXT NOT NULL,
            items       TEXT NOT NULL,
            note        TEXT DEFAULT '',
            total       REAL NOT NULL DEFAULT 0,
            status      TEXT NOT NULL DEFAULT 'new',
            created_at  TEXT NOT NULL,
            updated_at  TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS events (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            type       TEXT NOT NULL,
            payload    TEXT NOT NULL,
            created_at TEXT NOT NULL
        );
    ");
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB error: ' . $e->getMessage()]);
    exit;
}

// ── ROUTER ──
$action = $_GET['action'] ?? 'list';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// Helper
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function pushEvent($pdo, $type, $payload) {
    $pdo->prepare("INSERT INTO events (type, payload, created_at) VALUES (?, ?, ?)")
        ->execute([$type, json_encode($payload), date('c')]);
}

switch ($action) {

    // ── LIST ORDERS ──
    case 'list':
        $status = $_GET['status'] ?? null;
        $today  = date('Y-m-d');
        if ($status && $status !== 'all') {
            $rows = $pdo->prepare("SELECT * FROM orders WHERE status = ? ORDER BY created_at ASC");
            $rows->execute([$status]);
        } else {
            $rows = $pdo->prepare("SELECT * FROM orders WHERE date(created_at) = ? ORDER BY created_at ASC");
            $rows->execute([$today]);
        }
        $orders = array_map(function($r) {
            $r['items'] = json_decode($r['items'], true);
            return $r;
        }, $rows->fetchAll(PDO::FETCH_ASSOC));
        respond(['orders' => $orders]);

    // ── CREATE ORDER ──
    case 'create':
        $id       = 'AN' . substr(time(), -6) . rand(10,99);
        $tableNo  = $body['table']    ?? '1';
        $items    = json_encode($body['items']   ?? []);
        $note     = $body['note']     ?? '';
        $total    = $body['total']    ?? 0;
        $now      = date('c');

        $pdo->prepare("
            INSERT INTO orders (id, table_no, items, note, total, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 'new', ?, ?)
        ")->execute([$id, $tableNo, $items, $note, $total, $now, $now]);

        pushEvent($pdo, 'new_order', ['id' => $id, 'table' => $tableNo, 'total' => $total]);
        respond(['success' => true, 'id' => $id]);

    // ── UPDATE STATUS ──
    case 'update':
        $id     = $_GET['id'] ?? ($body['id'] ?? '');
        $status = $body['status'] ?? '';
        $allowed = ['new','process','ready','done'];
        if (!$id || !in_array($status, $allowed)) respond(['error' => 'Invalid'], 400);

        $pdo->prepare("UPDATE orders SET status = ?, updated_at = ? WHERE id = ?")
            ->execute([$status, date('c'), $id]);

        pushEvent($pdo, 'status_change', ['id' => $id, 'status' => $status]);
        respond(['success' => true]);

    // ── DELETE ORDER ──
    case 'delete':
        $id = $_GET['id'] ?? '';
        if (!$id) respond(['error' => 'No ID'], 400);
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$id]);
        respond(['success' => true]);

    // ── CLEAR DONE (today) ──
    case 'clear_done':
        $today = date('Y-m-d');
        $pdo->prepare("DELETE FROM orders WHERE status = 'done' AND date(created_at) = ?")
            ->execute([$today]);
        respond(['success' => true]);

    // ── STATS ──
    case 'stats':
        $today = date('Y-m-d');
        $row = $pdo->prepare("
            SELECT
                SUM(CASE WHEN status='new'     THEN 1 ELSE 0 END) AS cnt_new,
                SUM(CASE WHEN status='process' THEN 1 ELSE 0 END) AS cnt_process,
                SUM(CASE WHEN status='ready'   THEN 1 ELSE 0 END) AS cnt_ready,
                SUM(CASE WHEN status='done'    THEN 1 ELSE 0 END) AS cnt_done,
                SUM(CASE WHEN status='done'    THEN total ELSE 0 END) AS revenue
            FROM orders WHERE date(created_at) = ?
        ");
        $row->execute([$today]);
        respond($row->fetch(PDO::FETCH_ASSOC));

    // ── POLL EVENTS (for real-time) ──
    case 'poll':
        $since = $_GET['since'] ?? 0;
        $rows  = $pdo->prepare("SELECT * FROM events WHERE id > ? ORDER BY id ASC LIMIT 20");
        $rows->execute([$since]);
        $events = $rows->fetchAll(PDO::FETCH_ASSOC);
        $lastId = $since;
        if ($events) $lastId = end($events)['id'];
        respond(['events' => $events, 'last_id' => $lastId]);

    // ── GET SINGLE ORDER ──
    case 'get':
        $id  = $_GET['id'] ?? '';
        if (!$id) respond(['error' => 'No ID'], 400);
        $row = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $row->execute([$id]);
        $order = $row->fetch(PDO::FETCH_ASSOC);
        if (!$order) respond(['error' => 'Not found'], 404);
        $order['items'] = json_decode($order['items'], true);
        respond(['order' => $order]);

    default:
        respond(['error' => 'Unknown action'], 400);
}
