<?php
declare(strict_types=1);
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
const DB_PATH = __DIR__.'/data/store.sqlite';
const UPLOAD_DIR = __DIR__.'/uploads/';
const MAX_UPLOAD_BYTES = 5242880;
foreach ([__DIR__.'/data', UPLOAD_DIR] as $dir) {
 if (!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir)) throw new RuntimeException('Cannot create storage directory.');
}
$pdo = new PDO('sqlite:'.DB_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys=ON');
$pdo->exec('PRAGMA journal_mode=WAL');
$pdo->exec("CREATE TABLE IF NOT EXISTS admins(id INTEGER PRIMARY KEY AUTOINCREMENT,username TEXT NOT NULL UNIQUE,password_hash TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS vendors(id INTEGER PRIMARY KEY AUTOINCREMENT,shop_name TEXT NOT NULL,owner_name TEXT NOT NULL,email TEXT NOT NULL UNIQUE,phone TEXT NOT NULL,username TEXT NOT NULL UNIQUE,password_hash TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL,category TEXT NOT NULL,price REAL NOT NULL CHECK(price>0),description TEXT NOT NULL,image TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$cols=$pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN,1);
if(!in_array('vendor_id',$cols,true)) $pdo->exec('ALTER TABLE products ADD COLUMN vendor_id INTEGER REFERENCES vendors(id) ON DELETE SET NULL');
$pdo->exec("CREATE TABLE IF NOT EXISTS inquiries(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,customer_name TEXT NOT NULL,email TEXT NOT NULL,phone TEXT NOT NULL,message TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$icols=$pdo->query('PRAGMA table_info(inquiries)')->fetchAll(PDO::FETCH_COLUMN,1);
if(!in_array('vendor_id',$icols,true)) $pdo->exec('ALTER TABLE inquiries ADD COLUMN vendor_id INTEGER REFERENCES vendors(id) ON DELETE SET NULL');
$pdo->exec('CREATE INDEX IF NOT EXISTS products_vendor_id_idx ON products(vendor_id)');
$pdo->exec('CREATE INDEX IF NOT EXISTS inquiries_vendor_id_idx ON inquiries(vendor_id)');
function e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf_token():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf():void{$v=(string)($_POST['csrf']??'');if(!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$v)){http_response_code(400);exit('Invalid request token. Refresh and retry.');}}
function is_admin():bool{return !empty($_SESSION['is_admin']);}
function is_vendor():bool{return !empty($_SESSION['vendor_id']);}
function require_vendor():void{if(!is_vendor()){header('Location:vendor-login.php');exit;}}
function login_is_locked(string $key):bool{$s=$_SESSION['login_limits'][$key]??['count'=>0,'until'=>0];if((int)$s['until']<=time()){unset($_SESSION['login_limits'][$key]);return false;}return (int)$s['count']>=5;}
function record_login_failure(string $key):void{$s=$_SESSION['login_limits'][$key]??['count'=>0,'until'=>0];if((int)$s['until']<=time())$s=['count'=>0,'until'=>0];$s['count']++;if($s['count']>=5)$s['until']=time()+900;$_SESSION['login_limits'][$key]=$s;}
function clear_login_failures(string $key):void{unset($_SESSION['login_limits'][$key]);}
function upload_image(string $field='photo'):string{
 $f=$_FILES[$field]??null;if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Choose a photo.');
 if(($f['size']??0)<1||$f['size']>MAX_UPLOAD_BYTES)throw new RuntimeException('Photo must be smaller than 5 MB.');
 if(!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Invalid uploaded file.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$info=@getimagesize($f['tmp_name']);$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if(!$info||!isset($types[$mime])||($info['mime']??'')!==$mime)throw new RuntimeException('Only valid JPG, PNG and WEBP images are accepted.');
 $name=bin2hex(random_bytes(16)).'.'.$types[$mime];if(!move_uploaded_file($f['tmp_name'],UPLOAD_DIR.$name))throw new RuntimeException('Unable to save image.');return $name;
}
?>