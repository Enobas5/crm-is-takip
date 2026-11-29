<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $hash = (string)$st->fetchColumn();

    if (!password_verify($current, $hash)) {
        $error = 'Mevcut şifre hatalı.';
    } elseif (strlen($new) < 6) {
        $error = 'Yeni şifre en az 6 karakter olmalı.';
    } elseif ($new !== ($_POST['confirm'] ?? '')) {
        $error = 'Yeni şifreler birbiriyle aynı değil.';
    } else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        flash('Şifreniz değiştirildi.');
        redirect('profile.php');
    }
}

$pageTitle = 'Şifremi değiştir';
require __DIR__ . '/inc/header.php';
?>
<div class="card login-box" style="margin-top:24px">
  <h1>Şifremi değiştir</h1>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Mevcut şifre</label><input type="password" name="current" required autocomplete="current-password">
    <label>Yeni şifre (en az 6 karakter)</label><input type="password" name="new" required minlength="6" autocomplete="new-password">
    <label>Yeni şifre (tekrar)</label><input type="password" name="confirm" required minlength="6" autocomplete="new-password">
    <button type="submit">Şifreyi değiştir</button>
  </form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
