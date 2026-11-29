<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

$counts = $pdo->query("SELECT status, COUNT(*) c FROM tasks GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$customerCount = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$projectCount = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'aktif'")->fetchColumn();

$st = $pdo->prepare("SELECT t.*, p.name project_name FROM tasks t LEFT JOIN projects p ON p.id = t.project_id
                     WHERE t.assigned_to = ? AND t.status <> 'tamamlandi' ORDER BY FIELD(t.priority,'acil','yuksek','orta','dusuk'), t.id DESC");
$st->execute([$me['id']]);
$myTasks = $st->fetchAll();

$recent = $pdo->query("SELECT t.*, u.name assignee FROM tasks t LEFT JOIN users u ON u.id = t.assigned_to ORDER BY t.updated_at DESC LIMIT 8")->fetchAll();

$pageTitle = 'Panel';
require __DIR__ . '/inc/header.php';
?>
<h1>Panel</h1>
<div class="grid">
  <?php foreach (STATUSES as $k => $label): ?>
    <a class="card" href="tasks.php?status=<?= $k ?>"><div class="muted"><?= $label ?></div><div class="stat"><?= (int)($counts[$k] ?? 0) ?></div></a>
  <?php endforeach; ?>
  <a class="card" href="projects.php"><div class="muted">Aktif projeler</div><div class="stat"><?= $projectCount ?></div></a>
  <a class="card" href="customers.php"><div class="muted">Müşteriler</div><div class="stat"><?= $customerCount ?></div></a>
</div>

<h2>Bana atanan açık görevler</h2>
<?php if (!$myTasks): ?><p class="muted">Üzerinizde açık görev yok.</p><?php else: ?>
<div class="table-wrap"><table>
  <tr><th>ID</th><th>Başlık</th><th>Proje</th><th>Öncelik</th><th>Durum</th><th>Bitiş</th></tr>
  <?php foreach ($myTasks as $t): ?>
  <tr>
    <td class="code"><a href="task.php?id=<?= $t['id'] ?>"><?= task_code((int)$t['id']) ?></a></td>
    <td><a href="task.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a></td>
    <td><?= e($t['project_name']) ?></td>
    <td><span class="badge <?= $t['priority'] ?>"><?= PRIORITIES[$t['priority']] ?></span></td>
    <td><span class="badge <?= $t['status'] ?>"><?= STATUSES[$t['status']] ?></span></td>
    <td><?= e($t['due_date']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>

<h2>Son güncellenen görevler</h2>
<div class="table-wrap"><table>
  <tr><th>ID</th><th>Başlık</th><th>Atanan</th><th>Durum</th><th>Güncelleme</th></tr>
  <?php foreach ($recent as $t): ?>
  <tr>
    <td class="code"><a href="task.php?id=<?= $t['id'] ?>"><?= task_code((int)$t['id']) ?></a></td>
    <td><a href="task.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a></td>
    <td><?= e($t['assignee'] ?? '—') ?></td>
    <td><span class="badge <?= $t['status'] ?>"><?= STATUSES[$t['status']] ?></span></td>
    <td class="muted"><?= e($t['updated_at']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/inc/footer.php'; ?>
