<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '') {
        $error = 'Müşteri adı zorunlu.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'E-posta geçersiz.';
    } else {
        $pdo->prepare('INSERT INTO customers (name, company, email, phone, notes) VALUES (?, ?, ?, ?, ?)')
            ->execute([$name, trim($_POST['company'] ?? ''), $email, trim($_POST['phone'] ?? ''), $_POST['notes'] ?? '']);
        flash('Müşteri eklendi.');
        redirect('customer.php?id=' . $pdo->lastInsertId());
    }
}

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.customer_id = c.id) project_count
                     FROM customers c WHERE c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ? ORDER BY c.name");
$st->execute(["%$q%", "%$q%", "%$q%"]);
$customers = $st->fetchAll();

$pageTitle = 'Müşteriler';
require __DIR__ . '/inc/header.php';
?>
<h1>Müşteriler</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<div class="two">
<div>
  <form method="get" class="row" style="margin-bottom:12px"><input type="text" name="q" placeholder="Ara..." value="<?= e($q) ?>"><button style="flex:0;margin:0">Ara</button></form>
  <div class="table-wrap"><table>
    <tr><th>Ad</th><th>Firma</th><th>E-posta</th><th>Telefon</th><th>Proje</th></tr>
    <?php foreach ($customers as $c): ?>
    <tr>
      <td><a href="customer.php?id=<?= $c['id'] ?>"><?= e($c['name']) ?></a></td>
      <td><?= e($c['company']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['phone']) ?></td><td><?= $c['project_count'] ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$customers): ?><tr><td colspan="5" class="muted">Kayıt yok.</td></tr><?php endif; ?>
  </table></div>
</div>
<form class="card" method="post">
  <h2 style="margin-top:0">Yeni müşteri</h2>
  <?= csrf_field() ?>
  <label>Ad Soyad</label><input type="text" name="name" required>
  <label>Firma</label><input type="text" name="company">
  <label>E-posta</label><input type="email" name="email">
  <label>Telefon</label><input type="text" name="phone">
  <label>Notlar</label><textarea name="notes"></textarea>
  <button>Ekle</button>
</form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
