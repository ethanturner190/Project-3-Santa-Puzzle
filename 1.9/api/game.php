<?php
session_start(); require '../db.php'; header('Content-Type: application/json');
function reply($data, $code=200) { http_response_code($code); echo json_encode($data); exit; }
function fail($message,$code=400) { reply(['ok'=>false,'error'=>$message],$code); }
function solved($n) { return array_merge(range(1,$n*$n-1),[0]); }
function slide(&$b,$n,$i) {
    $z=array_search(0,$b,true);
    if (!is_int($i)||$i<0||$i>=count($b)||$i===$z) return false;
    if (intdiv($i,$n)===intdiv($z,$n)) $step=1;
    elseif ($i%$n===$z%$n) $step=$n; else return false;
    if ($i<$z) $step=-$step;
    while ($z!==$i) { $b[$z]=$b[$z+$step]; $z+=$step; } $b[$i]=0; return true;
}
function history($pdo,$uid) {
    $q=$pdo->prepare("SELECT size,moves,seconds_elapsed,assisted,difficulty FROM santa_games WHERE user_id=? AND status='solved' ORDER BY id DESC LIMIT 3"); $q->execute([$uid]); return $q->fetchAll(PDO::FETCH_ASSOC);
}
function profile($pdo,$uid) {
    $q=$pdo->prepare('SELECT username,magic,story,theme FROM santa_users WHERE id=?'); $q->execute([$uid]); $p=$q->fetch(PDO::FETCH_ASSOC);
    $q=$pdo->prepare('SELECT gift FROM santa_gifts WHERE user_id=? ORDER BY gift'); $q->execute([$uid]); $p['gifts']=$q->fetchAll(PDO::FETCH_COLUMN); $p['history']=history($pdo,$uid); return $p;
}
function level($rows) {
    if (count($rows) < 3) return 'easy';
    $sum = 0;
    foreach ($rows as $row) {
        $sum += ($row['moves'] + $row['seconds_elapsed'] / 5) / $row['size'];
        if ($row['assisted']) $sum += 5;
    }
    $average = $sum / 3;
    if ($average <= 5) return 'hard';
    if ($average <= 12) return 'normal';
    return 'easy';
}
$method=$_SERVER['REQUEST_METHOD'];
if ($method==='GET') {
    if (!isset($_SESSION['uid'])) reply(['ok'=>true,'guest'=>true,'csrf'=>csrf()]);
    try { reply(['ok'=>true,'profile'=>profile(db(),$_SESSION['uid']),'csrf'=>csrf()]); } catch(Throwable $e) { fail('Database unavailable. Visit-only play is available.',503); }
}
if ($method!=='POST') fail('Method not allowed',405);
$d=json_decode(file_get_contents('php://input'),true);
if (!is_array($d)||!isset($d['action'])||!is_string($d['action'])) fail('Invalid JSON or action');
if (!isset($_SESSION['uid'])) fail('Login required',401);
if (!is_string($d['csrf']??null)||!hash_equals(csrf(),$d['csrf'])) fail('Invalid request token',403);
$uid=$_SESSION['uid'];
try {
    $pdo=db(); $pdo->beginTransaction();
    $q=$pdo->prepare('SELECT * FROM santa_users WHERE id=? FOR UPDATE'); $q->execute([$uid]); $user=$q->fetch(PDO::FETCH_ASSOC);
    if (!$user) fail('Account not found',401);
    $action=$d['action'];
    if ($action==='start') {
        $size=$d['size']??null; $mode=$d['mode']??null; $difficulty=$d['difficulty']??null;
        if(!in_array($size,[3,4,6,8,10],true)||!in_array($mode,['mode1','mode2','mode3'],true)||!in_array($difficulty,['easy','normal','hard','adaptive'],true)) fail('Invalid settings');
        if($difficulty==='adaptive') $difficulty=level(history($pdo,$uid));
        // Generate by legal row/column moves and keep the reverse path.
        $b = solved($size);
        $undo = [];
        $count = 5;

        if ($difficulty === 'normal') {
            $count = 12;
        }
        else if ($difficulty === 'hard') {
            $count = 24;
        }

        // Larger boards need more shuffling
        if ($size === 6) {
            $count = $count * 3;
        }
        else if ($size === 8) {
            $count = $count * 5;
        }
        else if ($size === 10) {
            $count = $count * 8;
        }
        for($k=0;$k<$count;$k++) { $z=array_search(0,$b,true); $choices=[]; for($i=0;$i<count($b);$i++) if($i!==$z&&$i!==($undo[0]??-1)&&(intdiv($i,$size)===intdiv($z,$size)||$i%$size===$z%$size)) $choices[]=$i; slide($b,$size,$choices[array_rand($choices)]); array_unshift($undo,$z); }
        if($b===solved($size)) { $z=count($b)-1; slide($b,$size,$z-1); array_unshift($undo,$z); }
        $q=$pdo->prepare("UPDATE santa_games SET status='abandoned',finished_at=NOW() WHERE user_id=? AND status='active'"); $q->execute([$uid]);
        $q=$pdo->prepare('INSERT INTO santa_games(user_id,mode,size,difficulty,initial_board,solution_path,move_log) VALUES(?,?,?,?,?,?,?)'); $q->execute([$uid,$mode,$size,$difficulty,json_encode($b),json_encode($undo),'[]']); $id=(int)$pdo->lastInsertId();
        $pdo->commit(); reply(['ok'=>true,'id'=>$id,'board'=>$b,'undo'=>$undo,'difficulty'=>$difficulty,'profile'=>profile($pdo,$uid)]);
    }
    if($action==='theme') { if(!in_array($d['theme']??null,['day','night'],true)) fail('Invalid theme'); $q=$pdo->prepare('UPDATE santa_users SET theme=? WHERE id=?'); $q->execute([$d['theme'],$uid]); $pdo->commit(); reply(['ok'=>true]); }
    if(!is_int($d['id']??null)) fail('Invalid game id');
    $q=$pdo->prepare('SELECT * FROM santa_games WHERE id=? AND user_id=? FOR UPDATE'); $q->execute([$d['id'],$uid]); $g=$q->fetch(PDO::FETCH_ASSOC);
    if(!$g||$g['status']!=='active') fail('Game is not active',409);
    $id=$g['id']; $size=(int)$g['size']; $limits=['easy'=>3,'normal'=>2,'hard'=>1]; $limit=$limits[$g['difficulty']];
    if($action==='reset') { $q=$pdo->prepare("UPDATE santa_games SET move_log='[]',moves=0,seconds_elapsed=0,hints=0,previews=0,assisted=0,started_at=NOW() WHERE id=?"); $q->execute([$id]); $pdo->commit(); reply(['ok'=>true]); }
    if(in_array($action,['hint','preview','magic'],true)) {
        if($action==='magic') { if((int)$user['magic']<1) fail('No magic left',409); $q=$pdo->prepare('UPDATE santa_users SET magic=magic-1 WHERE id=?'); $q->execute([$uid]); $q=$pdo->prepare('UPDATE santa_games SET assisted=1 WHERE id=?'); }
        else { $column=$action==='hint'?'hints':'previews'; if((int)$g[$column]>=$limit) fail('No assists left',409); $q=$pdo->prepare("UPDATE santa_games SET $column=$column+1,assisted=1 WHERE id=?"); }
        $q->execute([$id]); $pdo->commit(); reply(['ok'=>true,'profile'=>profile($pdo,$uid)]);
    }
    if(!in_array($action,['move','save'],true)) fail('Unknown action');
    $log=json_decode($g['move_log'],true); $b=json_decode($g['initial_board'],true);
    foreach($log as $i) slide($b,$size,$i);
    if($action==='move') {
        if(count($log)>=10000||!slide($b,$size,$d['index']??null)||is_int($d['count']??null)===false||$d['count']!==count($log)) fail('Invalid or stale move',409);
        $log[]=$d['index']; $q=$pdo->prepare('UPDATE santa_games SET move_log=?,moves=? WHERE id=?'); $q->execute([json_encode($log),count($log),$id]); $pdo->commit(); reply(['ok'=>true]);
    }
    $seconds=$d['seconds_elapsed']??null;
    if(!is_int($seconds)||$seconds<0||$seconds>86400||!count($log)||$b!==solved($size)||!is_int($d['moves']??null)||$d['moves']!==count($log)) fail('Invalid or unsolved result');
    $q = $pdo->prepare("SELECT TIMESTAMPDIFF(SECOND, started_at, NOW()) FROM santa_games WHERE id=?");
    $q->execute([$id]);
    $serverSeconds = (int)$q->fetchColumn();
    $seconds = max($seconds, $serverSeconds);
    $q=$pdo->prepare("UPDATE santa_games SET status='solved',seconds_elapsed=?,finished_at=NOW() WHERE id=?"); $q->execute([$seconds,$id]);
    $theme=$seconds<=60?'day':'night'; $story=(int)$user['story']; if($g['mode']==='mode'.($story+1)&&$story<3) $story++;
    $q=$pdo->prepare('UPDATE santa_users SET magic=magic+1,story=?,theme=? WHERE id=?'); $q->execute([$story,$theme,$uid]);
    $gifts=['First Puzzle']; if($seconds<=60) $gifts[]='Fastest Reindeer'; if(!$g['assisted']) $gifts[]='No Help';
    $q=$pdo->prepare('INSERT IGNORE INTO santa_gifts(user_id,gift) VALUES(?,?)'); foreach($gifts as $gift) $q->execute([$uid,$gift]);
    $pdo->commit(); reply(['ok'=>true,'profile'=>profile($pdo,$uid)]);
} catch(Throwable $e) { if(isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack(); fail('Database request failed. No successful save confirmed.',503); }
