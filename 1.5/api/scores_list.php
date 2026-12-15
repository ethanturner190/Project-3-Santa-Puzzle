<?php
require '../db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$start = microtime(true);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok'=>false,'error'=>'GET required']);
    exit;
}
try {
    $pdo = db();
    $q = $pdo->query("SELECT u.username,g.mode,g.size,g.difficulty,g.assisted,g.moves,g.seconds_elapsed FROM santa_games g JOIN santa_users u ON u.id=g.user_id WHERE g.status='solved' ORDER BY g.mode,g.size,g.difficulty,g.assisted,g.moves,g.seconds_elapsed,g.id LIMIT 1000");
    $scores = $q->fetchAll(PDO::FETCH_ASSOC);
    $q = $pdo->query("SELECT mode, COUNT(*) AS started, SUM(status='solved') AS completed, SUM(status='abandoned') AS abandoned FROM santa_games GROUP BY mode");
    $popularity = $q->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok'=>true,'scores'=>$scores,'popularity'=>$popularity,'server_ms'=>round((microtime(true)-$start)*1000,2)]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['ok'=>false,'error'=>'Database unavailable','server_ms'=>round((microtime(true)-$start)*1000,2)]);
}
