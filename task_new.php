<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $priority = $_POST['priority'] ?? 'orta';
    if ($title === '') {
        $error = 'Başlık zorunlu.';
    } elseif (!isset(PRIORITIES[$priority])) {
        $error = 'Geçersiz öncelik.';
    } else {
        $pdo->prepare('INSERT INTO tasks (project_id, title, description, priority, assigned_to, created_by, due_date) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                ($_POST['project_id'] ?? '') !== '' ? (int)$_POST['project_id'] : null,
                $title,
                $_POST['description'] ?? '',
                $priority,
                ($_POST['assigned_to'] ?? '') !== '' ? (int)$_POST['assigned_to'] : null,
                $me['id'],
                ($_POST['due_date'] ?? '') !== '' ? $_POST['due_date'] : null,
            ]);
        $id = (int)$pdo->lastInsertId();
        log_activity($pdo, $id, 'Görevi oluşturdu');
        flash('Görev açıldı: ' . task_code($id));
        redirect('task.php?id=' . $id);
    }
}

$users = users_list($pdo);
$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$preProject = $_POST['project_id'] ?? ($_GET['project'] ?? '');

$pageTitle = 'Yeni görev';
require __DIR__ . '/inc/header.php';
?>
<h1>Yeni görev</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form class="card" method="post">
  <?= csrf_field() ?>
  <label>Başlık</label><input type="text" name="title" required value="<?= e($_POST['title'] ?? '') ?>">
  <label>Detaylı açıklama</label>
  <textarea class="big" name="description" placeholder="Görevin detaylarını, adımları, kabul kriterlerini yazın..."><?= e($_POST['description'] ?? '') ?></textarea>
  <div class="row">
    <div><label>Proje</label><select name="project_id"><option value="">—</option>
      <?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>" <?= $preProject == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Atanan kişi</label><select name="assigned_to"><option value="">—</option>
      <?php foreach ($users as $x): ?><option value="<?= $x['id'] ?>"><?= e($x['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Öncelik</label><select name="priority">
      <?php foreach (PRIORITIES as $k => $v): ?><option value="<?= $k ?>" <?= $k === 'orta' ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Bitiş tarihi</label><input type="date" name="due_date"></div>
  </div>
  <button type="submit">Görevi aç</button>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
