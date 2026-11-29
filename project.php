<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, c.name customer_name FROM projects p LEFT JOIN customers c ON c.id = p.customer_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); exit('Proje bulunamadı.'); }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete' && is_admin()) {
        $pdo->prepare('DELETE FROM projects WHERE id=?')->execute([$id]);
        flash('Proje silindi.');
        redirect('projects.php');
    }
    $name = trim($_POST['name'] ?? '');
    $status = $_POST['status'] ?? '';
    if ($name === '' || !isset(PROJECT_STATUSES[$status])) {
        $error = 'Proje adı zorunlu.';
    } else {
        $pdo->prepare('UPDATE projects SET name=?, customer_id=?, status=?, description=? WHERE id=?')
            ->execute([$name, ($_POST['customer_id'] ?? '') !== '' ? (int)$_POST['customer_id'] : null, $status, $_POST['description'] ?? '', $id]);
        flash('Proje güncellendi.');
        redirect("project.php?id=$id");
    }
}

$st = $pdo->prepare('SELECT t.*, u.name assignee FROM tasks t LEFT JOIN users u ON u.id = t.assigned_to WHERE t.project_id = ? ORDER BY t.id DESC');
$st->execute([$id]);
$tasks = $st->fetchAll();
$customers = $pdo->query('SELECT id, name FROM customers ORDER BY name')->fetchAll();

$pageTitle = $p['name'];
require __DIR__ . '/inc/header.php';
?>
<h1><?= e($p['name']) ?> <span class="muted"><?= PROJECT_STATUSES[$p['status']] ?><?= $p['customer_name'] ? ' · ' . e($p['customer_name']) : '' ?></span></h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<div class="two">
<div>
  <?php if ($p['description']): ?><div class="card desc"><?= e($p['description']) ?></div><?php endif; ?>
  <h2>Görevler <a class="btn" style="margin:0 0 0 8px;padding:3px 10px;font-size:13px" href="task_new.php?project=<?= $id ?>">+ Görev</a></h2>
  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Başlık</th><th>Atanan</th><th>Durum</th><th>Puan</th></tr>
    <?php foreach ($tasks as $t): ?>
      <tr><td class="code"><a href="task.php?id=<?= $t['id'] ?>"><?= task_code((int)$t['id']) ?></a></td>
      <td><a href="task.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a></td>
      <td><?= e($t['assignee'] ?? '—') ?></td>
      <td><span class="badge <?= $t['status'] ?>"><?= STATUSES[$t['status']] ?></span></td>
      <td><?= stars($t['rating'] !== null ? (int)$t['rating'] : null) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tasks): ?><tr><td colspan="5" class="muted">Görev yok.</td></tr><?php endif; ?>
  </table></div>
</div>
<div>
  <form class="card" method="post"><?= csrf_field() ?>
    <h2 style="margin-top:0">Düzenle</h2>
    <label>Proje adı</label><input type="text" name="name" required value="<?= e($p['name']) ?>">
    <label>Müşteri</label><select name="customer_id"><option value="">—</option>
      <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $p['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <label>Durum</label><select name="status"><?php foreach (PROJECT_STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $p['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
    <label>Açıklama</label><textarea name="description"><?= e($p['description']) ?></textarea>
    <button>Kaydet</button>
  </form>
  <?php if (is_admin()): ?>
    <form method="post" onsubmit="return confirm('Proje silinsin mi? Görevler projesiz kalır.')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><button class="danger">Projeyi sil</button></form>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
