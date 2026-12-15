<?php
require 'config.php';
if((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn()>0){http_response_code(404);exit('Setup is already complete.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$u=trim((string)($_POST['username']??''));$p=(string)($_POST['password']??'');$c=(string)($_POST['confirm_password']??'');
 if(!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/',$u))$error='Username must be 4–30 characters.';
 elseif(strlen($p)<12)$error='Password must contain at least 12 characters.';
 elseif(!hash_equals($p,$c))$error='Passwords do not match.';
 else{$s=$pdo->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');$s->execute([$u,password_hash($p,PASSWORD_DEFAULT)]);session_regenerate_id(true);$_SESSION['is_admin']=true;$_SESSION['admin_id']=(int)$pdo->lastInsertId();header('Location:admin.php');exit;}
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="style.css"><title>Admin setup</title></head><body class="login"><section class="card"><a class="logo" href="index.php">WOOD<span>&</span>HOME</a><small>ONE-TIME SETUP</small><h1>Create admin account</h1><p>This page closes automatically after the first administrator is created. Choose a unique password.</p><?php if($error):?><p class="error"><?=e($error)?></p><?php endif;?><form class="form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username<input name="username" minlength="4" maxlength="30" required></label><label>Password (12+ characters)<input type="password" name="password" minlength="12" required></label><label>Confirm password<input type="password" name="confirm_password" minlength="12" required></label><button class="btn">Create administrator</button></form></section></body></html>