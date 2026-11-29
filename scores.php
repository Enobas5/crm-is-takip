<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

// Atanan kişiye göre puan tablosu
$rows = $pdo->query("SELECT u.id, u.name,
    COUNT(t.id) total,
    SUM(t.status = 'tamamlandi') done,
    COUNT(t.rating) rated,
    ROUND(AVG(t.rating), 2) avg_rating
  FROM users u LEFT JOIN tasks t ON t.assigned_to = u.id
  GROUP BY u.id, u.name
  ORDER BY AVG(t.rating) IS NULL, AVG(t.rating) DESC, SUM(t.status = 'tamamlandi') DESC")->fetchAll();

$recent = $pdo->query("SELECT t.id, t.title, t.rating, t.rating_note, t.rated_at, a.name assignee, r.name rater
  FROM tasks t JOIN users a ON a.id = t.assigned_to LEFT JOIN users r ON r.id = t.rated_by
  WHERE t.rating IS NOT NULL ORDER BY t.rated_at DESC LIMIT 20")->fetchAll();

$pageTitle = 'Puanlar';
require __DIR__ . '/inc/header.php';
?>
<h1>Puan tablosu</h1>
<div class="table-wrap"><table>
  <tr><th>Kişi</th><th>Atanan görev</th><th>Tamamlanan</th><th>Puanlanan</th><th>Ortalama puan</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><a href="tasks.php?assigned=<?= $r['id'] ?>"><?= e($r['name']) ?></a></td>
    <td><?= (int)$r['total'] ?></td><td><?= (int)$r['done'] ?></td><td><?= (int)$r['rated'] ?></td>
    <td><?= $r['avg_rating'] !== null ? stars((int)round((float)$r['avg_rating'])) . ' ' . e((string)$r['avg_rating']) : '<span class="muted">—</span>' ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>

<h2>Son verilen puanlar</h2>
<div class="table-wrap"><table>
  <tr><th>Görev</th><th>Atanan</th><th>Puan</th><th>Not</th><th>Veren</th><th>Tarih</th></tr>
  <?php foreach ($recent as $r): ?>
  <tr>
    <td><a href="task.php?id=<?= $r['id'] ?>"><span class="code"><?= task_code((int)$r['id']) ?></span> <?= e($r['title']) ?></a></td>
    <td><?= e($r['assignee']) ?></td><td><?= stars((int)$r['rating']) ?></td>
    <td><?= e($r['rating_note']) ?></td><td><?= e($r['rater']) ?></td><td class="muted"><?= e($r['rated_at']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6" class="muted">Henüz puan verilmedi.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/inc/footer.php'; ?>
