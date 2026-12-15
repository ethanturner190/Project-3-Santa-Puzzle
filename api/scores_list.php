<?php
require '../db.php'; header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);echo json_encode(['ok'=>false,'error'=>'GET required']);exit;}
try { $q=db()->query("SELECT u.username,g.mode,g.size,g.difficulty,g.assisted,g.moves,g.seconds_elapsed FROM santa_games g JOIN santa_users u ON u.id=g.user_id WHERE g.status='solved' ORDER BY g.mode,g.size,g.difficulty,g.assisted,g.moves,g.seconds_elapsed,g.id LIMIT 1000"); echo json_encode(['ok'=>true,'scores'=>$q->fetchAll(PDO::FETCH_ASSOC)]); } catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Database unavailable']);}
