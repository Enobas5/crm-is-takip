<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_admin();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $error = 'Ad, geçerli e-posta ve en az 6 karakterli şifre gerekli.';
        } else {
            try {
                $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                flash('Kullanıcı eklendi.');
                redirect('users.php');
            } catch (PDOException $e) {
                $error = 'Bu e-posta zaten kayıtlı.';
            }
        }
    } elseif ($action === 'password') {
        $pass = $_POST['password'] ?? '';
        if (strlen($pass) < 6) {
            $error = 'Şifre en az 6 karakter olmalı.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$_POST['id']]);
            flash('Şifre değiştirildi.');
            redirect('users.php');
        }
    } elseif ($action === 'delete') {
        if ((int)$_POST['id'] === $me['id']) {
            $error = 'Kendi hesabınızı silemezsiniz.';
        } else {
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([(int)$_POST['id']]);
            flash('Kullanıcı silindi.');
            redirect('users.php');
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY name')->fetchAll();

$pageTitle = 'Kullanıcılar';
require __DIR__ . '/inc/header.php';
?>
<h1>Kullanıcılar</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<div class="two">
<div class="table-wrap"><table>
  <tr><th>Ad</th><th>E-posta</th><th>Rol</th><th>Şifre değiştir</th><th></th></tr>
  <?php foreach ($users as $x): ?>
  <tr>
    <td><?= e($x['name']) ?></td><td><?= e($x['email']) ?></td><td><?= $x['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı' ?></td>
    <td><form method="post" class="row" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= $x['id'] ?>">
      <input type="password" name="password" placeholder="Yeni şifre" style="min-width:110px"><button class="secondary" style="flex:0;margin:0">Değiştir</button></form></td>
    <td><?php if ($x['id'] != $me['id']): ?>
      <form method="post" onsubmit="return confirm('Kullanıcı silinsin mi?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="danger" style="margin:0">Sil</button></form>
    <?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
  <h2 style="margin-top:0">Yeni kullanıcı</h2>
  <label>Ad Soyad</label><input type="text" name="name" required>
  <label>E-posta</label><input type="email" name="email" required>
  <label>Şifre</label><input type="password" name="password" required>
  <label>Rol</label><select name="role"><option value="user">Kullanıcı</option><option value="admin">Yönetici</option></select>
  <button>Ekle</button>
</form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
