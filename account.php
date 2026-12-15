<?php
session_start(); require 'db.php'; $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) { $message = 'Invalid request.'; }
    elseif (isset($_POST['logout'])) { $_SESSION = []; session_destroy(); header('Location: index.php'); exit; }
    else {
        $name = $_POST['username'] ?? ''; $pass = $_POST['password'] ?? '';
        if (is_string($name)) $name = trim($name);
        if (!is_string($name) || !is_string($pass) || !preg_match('/^[A-Za-z0-9_]{3,24}$/', $name) || strlen($pass) < 8 || strlen($pass) > 72) $message = 'Use 3–24 letters, numbers or underscores and an 8–72 byte password.';
        else try {
            $pdo = db();
            if (isset($_POST['register'])) {
                $q = $pdo->prepare('INSERT INTO santa_users(username,password_hash) VALUES (?,?)');
                $q->execute([$name,password_hash($pass,PASSWORD_DEFAULT)]); $id = $pdo->lastInsertId();
            } else {
                $q = $pdo->prepare('SELECT id,password_hash FROM santa_users WHERE username=?'); $q->execute([$name]); $row = $q->fetch(PDO::FETCH_ASSOC);
                $id = $row && password_verify($pass,$row['password_hash']) ? $row['id'] : null;
            }
            if ($id) { session_regenerate_id(true); $_SESSION['uid'] = (int)$id; $_SESSION['name'] = $name; header('Location: index.php'); exit; }
            $message = 'Incorrect username or password.';
        } catch (Throwable $e) { $message = 'Account request failed. Username may already exist or database may be unavailable.'; }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Account</title><link rel="stylesheet" href="style.css"></head><body><header><h1>Santa Puzzle Account</h1><a href="index.php">Back to game</a></header><main><section><p role="status"><?=esc($message)?></p><form method="post"><input type="hidden" name="csrf" value="<?=esc(csrf())?>"><?php if(isset($_SESSION['uid'])): ?><p>Logged in as <?=esc($_SESSION['name'])?></p><button name="logout">Log out</button><?php else: ?><p><label>Username <input name="username" required maxlength="24" autocomplete="username"></label></p><p><label>Password <input name="password" type="password" required minlength="8" maxlength="72"></label></p><button name="login">Login</button> <button name="register">Register</button><?php endif; ?></form></section></main></body></html>
