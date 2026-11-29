<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $status = $_POST['status'] ?? 'aktif';
    if ($name === '' || !isset(PROJECT_STATUSES[$status])) {
        $error = 'Proje adı zorunlu.';
    } else {
        $pdo->prepare('INSERT INTO projects (customer_id, name, description, status) VALUES (?, ?, ?, ?)')
            ->execute([($_POST['customer_id'] ?? '') !== '' ? (int)$_POST['customer_id'] : null, $name, $_POST['description'] ?? '', $status]);
        flash('Proje oluşturuldu.');
        redirect('project.php?id=' . $pdo->lastInsertId());
    }
}

$projects = $pdo->query("SELECT p.*, c.name customer_name,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) task_count,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status='tamamlandi') done_count
    FROM projects p LEFT JOIN customers c ON c.id = p.customer_id ORDER BY FIELD(p.status,'aktif','beklemede','tamamlandi'), p.id DESC")->fetchAll();
$customers = $pdo->query('SELECT id, name FROM customers ORDER BY name')->fetchAll();
$preCustomer = $_GET['customer'] ?? '';

$pageTitle = 'Projeler';
require __DIR__ . '/inc/header.php';
?>
<h1>Projeler</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<div class="two">
<div class="table-wrap"><table>
  <tr><th>Proje</th><th>Müşteri</th><th>Durum</th><th>İlerleme</th></tr>
  <?php foreach ($projects as $p): $pct = $p['task_count'] ? round($p['done_count'] * 100 / $p['task_count']) : 0; ?>
  <tr>
    <td><a href="project.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></td>
    <td><?= $p['customer_id'] ? '<a href="customer.php?id=' . $p['customer_id'] . '">' . e($p['customer_name']) . '</a>' : '—' ?></td>
    <td><?= PROJECT_STATUSES[$p['status']] ?></td>
    <td><?= $p['done_count'] ?>/<?= $p['task_count'] ?> (%<?= $pct ?>)</td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$projects): ?><tr><td colspan="4" class="muted">Proje yok.</td></tr><?php endif; ?>
</table></div>
<form class="card" method="post"><?= csrf_field() ?>
  <h2 style="margin-top:0">Yeni proje</h2>
  <label>Proje adı</label><input type="text" name="name" required>
  <label>Müşteri</label><select name="customer_id"><option value="">—</option>
    <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $preCustomer == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <label>Durum</label><select name="status"><?php foreach (PROJECT_STATUSES as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
  <label>Açıklama</label><textarea name="description"></textarea>
  <button>Oluştur</button>
</form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
