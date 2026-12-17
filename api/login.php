<?php
require __DIR__ . '/_lib.php';
if (is_authed()) redirect('/dashboard');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $s = db()->prepare('SELECT id FROM admins WHERE username = ? AND password = ?');
    $s->execute([trim($_POST['username'] ?? ''), hash('sha256', $_POST['password'] ?? '')]);
    if ($row = $s->fetch()) {
      set_session(make_token($row['id']), 86400);
      redirect('/dashboard');
    }
    $error = 'Invalid username or password. Please verify your admin credentials.';
  } catch (Throwable $ex) { $error = 'Database error: ' . $ex->getMessage(); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php page_head('Admin Login — TechNest'); ?></head>
<body class="bg-light">
<main class="container d-flex justify-content-center align-items-center min-vh-100 py-4">
  <section class="card shadow border w-100 rounded-3 col-md-6 col-lg-4">
    <div class="card-body p-4 p-md-5">
      <header class="text-center mb-4">
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2 bg-primary-subtle text-primary p-3">
          <i class="bi bi-shield-lock-fill fs-4"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Admin Login</h1>
        <p class="small text-secondary mb-0">Sign in to manage the TechNest product catalog</p>
      </header>
      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-start gap-2 small" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i><span><?= e($error) ?></span>
      </div>
      <?php endif; ?>
      <form method="post" action="/login" class="d-grid gap-3">
        <div><label class="form-label fw-semibold small">Username</label>
          <input name="username" class="form-control" placeholder="admin" autocomplete="username" required autofocus></div>
        <div><label class="form-label fw-semibold small">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Enter your password" autocomplete="current-password" required></div>
        <button class="btn btn-primary fw-semibold">Login</button>
      </form>
      <div class="text-center mt-4 pt-3 border-top">
        <a href="/" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to store</a>
      </div>
    </div>
  </section>
</main>
</body>
</html>
