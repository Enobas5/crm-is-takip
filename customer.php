<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$st->execute([$id]);
$c = $st->fetch();
if (!$c) { http_response_code(404); exit('Müşteri bulunamadı.'); }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete' && is_admin()) {
        $pdo->prepare('DELETE FROM customers WHERE id=?')->execute([$id]);
        flash('Müşteri silindi.');
        redirect('customers.php');
    }
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '') {
        $error = 'Müşteri adı zorunlu.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'E-posta geçersiz.';
    } else {
        $pdo->prepare('UPDATE customers SET name=?, company=?, email=?, phone=?, notes=? WHERE id=?')
            ->execute([$name, trim($_POST['company'] ?? ''), $email, trim($_POST['phone'] ?? ''), $_POST['notes'] ?? '', $id]);
        flash('Müşteri güncellendi.');
        redirect("customer.php?id=$id");
    }
}

$st = $pdo->prepare("SELECT p.*, (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) task_count,
                     (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status='tamamlandi') done_count
                     FROM projects p WHERE customer_id = ? ORDER BY p.id DESC");
$st->execute([$id]);
$projects = $st->fetchAll();

$pageTitle = $c['name'];
require __DIR__ . '/inc/header.php';
?>
<h1><?= e($c['name']) ?> <span class="muted"><?= e($c['company']) ?></span></h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<div class="two">
<div>
  <h2 style="margin-top:0">Projeler <a class="btn" style="margin:0 0 0 8px;padding:3px 10px;font-size:13px" href="projects.php?customer=<?= $id ?>">+ Proje</a></h2>
  <div class="table-wrap"><table>
    <tr><th>Proje</th><th>Durum</th><th>Görev</th></tr>
    <?php foreach ($projects as $p): ?>
      <tr><td><a href="project.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></td>
      <td><?= PROJECT_STATUSES[$p['status']] ?></td><td><?= $p['done_count'] ?>/<?= $p['task_count'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$projects): ?><tr><td colspan="3" class="muted">Proje yok.</td></tr><?php endif; ?>
  </table></div>
  <?php if ($c['notes']): ?><div class="card" style="margin-top:16px"><h2 style="margin-top:0">Notlar</h2><div class="desc"><?= e($c['notes']) ?></div></div><?php endif; ?>
</div>
<div>
  <form class="card" method="post"><?= csrf_field() ?>
    <h2 style="margin-top:0">Bilgiler</h2>
    <label>Ad Soyad</label><input type="text" name="name" required value="<?= e($c['name']) ?>">
    <label>Firma</label><input type="text" name="company" value="<?= e($c['company']) ?>">
    <label>E-posta</label><input type="email" name="email" value="<?= e($c['email']) ?>">
    <label>Telefon</label><input type="text" name="phone" value="<?= e($c['phone']) ?>">
    <label>Notlar</label><textarea name="notes"><?= e($c['notes']) ?></textarea>
    <button>Kaydet</button>
  </form>
  <?php if (is_admin()): ?>
    <form method="post" onsubmit="return confirm('Müşteri silinsin mi? Projeler müşterisiz kalır.')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><button class="danger">Müşteriyi sil</button></form>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
