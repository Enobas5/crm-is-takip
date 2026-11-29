<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$where = [];
$params = [];
$f = [
    'status' => $_GET['status'] ?? '',
    'assigned' => $_GET['assigned'] ?? '',
    'project' => $_GET['project'] ?? '',
    'q' => trim($_GET['q'] ?? ''),
];
if (isset(STATUSES[$f['status']])) { $where[] = 't.status = ?'; $params[] = $f['status']; }
if ($f['assigned'] !== '') { $where[] = 't.assigned_to = ?'; $params[] = (int)$f['assigned']; }
if ($f['project'] !== '') { $where[] = 't.project_id = ?'; $params[] = (int)$f['project']; }
if ($f['q'] !== '') {
    // "TSK-0012" veya "12" yazılarak ID ile de aranabilir
    $idq = (int)preg_replace('/\D/', '', $f['q']);
    $where[] = '(t.title LIKE ? OR t.description LIKE ? OR t.id = ?)';
    array_push($params, "%{$f['q']}%", "%{$f['q']}%", $idq);
}

$sql = "SELECT t.*, u.name assignee, p.name project_name FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        LEFT JOIN projects p ON p.id = t.project_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY t.id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$tasks = $st->fetchAll();

$users = users_list($pdo);
$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();

$pageTitle = 'Görevler';
require __DIR__ . '/inc/header.php';
?>
<h1>Görevler <a class="btn" style="float:right;margin:0" href="task_new.php">+ Yeni görev</a></h1>

<form class="card row" method="get">
  <div><label>Ara (başlık, metin, ID)</label><input type="text" name="q" value="<?= e($f['q']) ?>"></div>
  <div><label>Durum</label><select name="status"><option value="">Tümü</option>
    <?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
  </select></div>
  <div><label>Atanan</label><select name="assigned"><option value="">Herkes</option>
    <?php foreach ($users as $x): ?><option value="<?= $x['id'] ?>" <?= $f['assigned'] == $x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div><label>Proje</label><select name="project"><option value="">Tümü</option>
    <?php foreach ($projects as $x): ?><option value="<?= $x['id'] ?>" <?= $f['project'] == $x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div style="flex:0"><label>&nbsp;</label><button type="submit" style="margin:0">Filtrele</button></div>
</form>

<div class="table-wrap"><table>
  <tr><th>ID</th><th>Başlık</th><th>Proje</th><th>Atanan</th><th>Öncelik</th><th>Durum</th><th>Puan</th></tr>
  <?php foreach ($tasks as $t): ?>
  <tr>
    <td class="code"><a href="task.php?id=<?= $t['id'] ?>"><?= task_code((int)$t['id']) ?></a></td>
    <td><a href="task.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a></td>
    <td><?= e($t['project_name'] ?? '—') ?></td>
    <td><?= e($t['assignee'] ?? '—') ?></td>
    <td><span class="badge <?= $t['priority'] ?>"><?= PRIORITIES[$t['priority']] ?></span></td>
    <td><span class="badge <?= $t['status'] ?>"><?= STATUSES[$t['status']] ?></span></td>
    <td><?= stars($t['rating'] !== null ? (int)$t['rating'] : null) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$tasks): ?><tr><td colspan="7" class="muted">Görev bulunamadı.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/inc/footer.php'; ?>
