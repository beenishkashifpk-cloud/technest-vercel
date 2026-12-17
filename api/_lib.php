<?php
// Shared helpers: database connection, login cookie, page <head>

function db() {
  static $pdo;
  if ($pdo) return $pdo;
  $url = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL');
  $u = parse_url($url);
  $host = $u['host'];
  $endpoint = preg_replace('/-pooler$/', '', explode('.', $host)[0]);   // Neon endpoint id
  $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s;sslmode=require;options='endpoint=%s'",
                 $host, $u['port'] ?? 5432, ltrim($u['path'], '/'), $endpoint);
  $pdo = new PDO($dsn, urldecode($u['user']), urldecode($u['pass']), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }
function redirect($to) { header('Location: ' . $to, true, 302); exit; }

// --- login: signed cookie (Vercel has no shared PHP sessions) ---
function secret() { return getenv('AUTH_SECRET') ?: (getenv('DATABASE_URL') ?: 'dev-secret'); }
function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

function make_token($id) {
  $p = b64u(json_encode(['id' => $id, 'exp' => time() + 86400]));
  return $p . '.' . hash_hmac('sha256', $p, secret());
}
function is_authed() {
  $c = $_COOKIE['session'] ?? '';
  if (strpos($c, '.') === false) return false;
  [$p, $s] = explode('.', $c, 2);
  if (!hash_equals(hash_hmac('sha256', $p, secret()), $s)) return false;
  $d = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
  return ($d['exp'] ?? 0) > time();
}
function set_session($value, $seconds) {
  $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
  setcookie('session', $value, ['expires' => $seconds ? time() + $seconds : time() - 3600,
    'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

function page_head($title) { ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<?php }
