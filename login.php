<?php
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) redirect('index.php');

// Hiç kullanıcı yoksa ilk yönetici hesabı oluşturma ekranı gösterilir.
$hasUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$hasUsers) {
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $error = 'Ad, geçerli e-posta ve en az 6 karakterli şifre gerekli.';
        } else {
            $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, \'admin\')')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Yönetici hesabı oluşturuldu, giriş yapabilirsiniz.');
            redirect('login.php');
        }
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
            redirect('index.php');
        }
        $error = 'E-posta veya şifre hatalı.';
    }
}

$pageTitle = $hasUsers ? 'Giriş' : 'Kurulum';
require __DIR__ . '/inc/header.php';
?>
<div class="card login-box">
  <h1><?= $hasUsers ? 'Giriş yap' : 'İlk yönetici hesabını oluştur' ?></h1>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <?php if (!$hasUsers): ?>
      <label>Ad Soyad</label><input type="text" name="name" required>
    <?php endif; ?>
    <label>E-posta</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>Şifre</label><input type="password" name="password" required>
    <button type="submit"><?= $hasUsers ? 'Giriş' : 'Oluştur' ?></button>
  </form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
