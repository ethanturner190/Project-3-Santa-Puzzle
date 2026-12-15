<?php
session_start();
require 'db.php';
$mine = [];
$error = '';
$loggedIn = isset($_SESSION['uid']);
if ($loggedIn) {
    try {
        $q = db()->prepare('SELECT mode,size,difficulty,moves,seconds_elapsed,assisted,status FROM santa_games WHERE user_id=? ORDER BY id DESC');
        $q->execute([$_SESSION['uid']]);
        $mine = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $error = 'Database unavailable. Personal statistics could not load.';
    }
}
function scores($rows, $headers) {
    echo '<div class="table-wrap" tabindex="0" role="region" aria-label="Statistics table"><table><thead><tr>';
    foreach ($headers as $h) echo '<th scope="col">'.esc($h).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $v) echo '<td>'.esc($v).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function summary($games) {
    $completed = 0; $moves = 0; $seconds = 0; $abandoned = 0;
    foreach ($games as $g) {
        if ($g['status'] === 'solved') {
            $completed++; $moves += $g['moves']; $seconds += $g['seconds_elapsed'];
        } elseif ($g['status'] === 'abandoned') $abandoned++;
    }
    $ended = $completed + $abandoned;
    return [count($games), $completed, $abandoned, $ended ? round(100*$completed/$ended,1).'%' : 'N/A', $completed ? round($moves/$completed,1) : 'N/A', $completed ? round($seconds/$completed,1) : 'N/A'];
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Leaderboard</title><link rel="stylesheet" href="style.css"></head>
<body><header><h1>Leaderboard and Stats</h1><a href="index.php">Back to game</a></header><main><section>
<h2>Leaderboard</h2>
<p>Grouped by picture, board size, difficulty and assisted status. Fewest moves first, then fastest time, then oldest game.</p>
<button id="refresh">Refresh scores</button>
<p id="scoreStatus" role="status">Loading scores...</p>
<div class="table-wrap" tabindex="0" role="region" aria-label="Leaderboard"><table><thead><tr><th>Player</th><th>Picture</th><th>Size</th><th>Difficulty</th><th>Assisted</th><th>Moves</th><th>Seconds</th></tr></thead><tbody id="scores"></tbody></table></div>
<h3>Puzzle popularity</h3><p>All saved games, including active and abandoned games.</p>
<div class="table-wrap" tabindex="0" role="region" aria-label="Puzzle popularity"><table><thead><tr><th>Picture</th><th>Started</th><th>Completed</th><th>Abandoned</th><th>Completion rate</th></tr></thead><tbody id="popularity"></tbody></table></div>
<h3>System performance</h3><p id="performance" role="status">Waiting for API response.</p>
<h2>My Games</h2>
<?php if (!$loggedIn): ?><p>Log in to see personal statistics.</p>
<?php elseif ($error): ?><p role="status"><?=esc($error)?></p>
<?php else:
$headers = ['Started','Completed','Abandoned','Completion rate','Average moves','Average seconds'];
scores([summary($mine)], $headers);
$bySize = [];
foreach ([3,4,6,8,10] as $size) {
    $games = [];
    foreach ($mine as $g) if ((int)$g['size'] === $size) $games[] = $g;
    $bySize[] = array_merge([$size.'x'.$size], summary($games));
}
echo '<h3>Stats by board size</h3>';
scores($bySize, array_merge(['Size'], $headers));
echo '<h3>Game history and difficulty progression</h3><p>Newest games first. Active games are excluded from completion rates.</p>';
$pictures = ['mode1' => 'Workshop', 'mode2' => 'Village', 'mode3' => 'Sleigh'];
$history = [];
foreach ($mine as $g) {
    $g['mode'] = $pictures[$g['mode']] ?? $g['mode'];
    $g['size'] = $g['size'].'x'.$g['size'];
    $g['assisted'] = $g['assisted'] ? 'Yes' : 'No';
    $history[] = $g;
}
scores($history,['Picture','Size','Difficulty','Moves','Seconds','Assisted','Status']);
endif; ?>
</section></main><script src="leaderboard.js"></script></body></html>
