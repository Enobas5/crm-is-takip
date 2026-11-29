<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

$id = (int)($_GET['id'] ?? 0);
$load = function () use ($pdo, $id) {
    $st = $pdo->prepare("SELECT t.*, a.name assignee, c.name creator, r.name rater, p.name project_name
                         FROM tasks t
                         LEFT JOIN users a ON a.id = t.assigned_to
                         LEFT JOIN users c ON c.id = t.created_by
                         LEFT JOIN users r ON r.id = t.rated_by
                         LEFT JOIN projects p ON p.id = t.project_id
                         WHERE t.id = ?");
    $st->execute([$id]);
    return $st->fetch();
};
$task = $load();
if (!$task) { http_response_code(404); exit('Görev bulunamadı.'); }

$canRate = is_admin() || (int)$task['created_by'] === $me['id'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $status = $_POST['status'] ?? $task['status'];
        $priority = $_POST['priority'] ?? $task['priority'];
        $assigned = ($_POST['assigned_to'] ?? '') !== '' ? (int)$_POST['assigned_to'] : null;
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || !isset(STATUSES[$status]) || !isset(PRIORITIES[$priority])) {
            $error = 'Başlık zorunlu ve durum/öncelik geçerli olmalı.';
        } else {
            $pdo->prepare('UPDATE tasks SET title=?, description=?, status=?, priority=?, assigned_to=?, project_id=?, due_date=? WHERE id=?')
                ->execute([
                    $title, $_POST['description'] ?? '', $status, $priority, $assigned,
                    ($_POST['project_id'] ?? '') !== '' ? (int)$_POST['project_id'] : null,
                    ($_POST['due_date'] ?? '') !== '' ? $_POST['due_date'] : null,
                    $id,
                ]);
            if ($status !== $task['status']) {
                log_activity($pdo, $id, 'Durumu değiştirdi: ' . STATUSES[$task['status']] . ' → ' . STATUSES[$status]);
            }
            if ($assigned !== ($task['assigned_to'] !== null ? (int)$task['assigned_to'] : null)) {
                $name = '—';
                if ($assigned) {
                    $s = $pdo->prepare('SELECT name FROM users WHERE id=?'); $s->execute([$assigned]);
                    $name = $s->fetchColumn() ?: '—';
                }
                log_activity($pdo, $id, 'Görevi atadı: ' . $name);
            }
            if ($title !== $task['title'] || ($_POST['description'] ?? '') !== (string)$task['description']) {
                log_activity($pdo, $id, 'Başlık/açıklamayı düzenledi');
            }
            flash('Görev güncellendi.');
            redirect("task.php?id=$id");
        }
    } elseif ($action === 'comment') {
        $body = trim($_POST['body'] ?? '');
        if ($body === '') {
            $error = 'Yorum boş olamaz.';
        } else {
            $pdo->prepare('INSERT INTO task_comments (task_id, user_id, body) VALUES (?, ?, ?)')->execute([$id, $me['id'], $body]);
            $pdo->prepare('UPDATE tasks SET updated_at = NOW() WHERE id = ?')->execute([$id]);
            flash('Yorum eklendi.');
            redirect("task.php?id=$id#yorumlar");
        }
    } elseif ($action === 'commit') {
        $hash = trim($_POST['commit_hash'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $url = trim($_POST['url'] ?? '');
        if (!preg_match('/^[0-9a-fA-F]{7,64}$/', $hash) || $message === '') {
            $error = 'Commit hash (7-64 karakter, hex) ve mesaj zorunlu.';
        } elseif ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
            $error = 'Commit bağlantısı http(s) ile başlayan geçerli bir adres olmalı.';
        } else {
            $pdo->prepare('INSERT INTO task_commits (task_id, user_id, commit_hash, message, url) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $me['id'], strtolower($hash), $message, $url ?: null]);
            $pdo->prepare('UPDATE tasks SET updated_at = NOW() WHERE id = ?')->execute([$id]);
            flash('Commit eklendi.');
            redirect("task.php?id=$id#yorumlar");
        }
    } elseif ($action === 'rate') {
        $rating = (int)($_POST['rating'] ?? 0);
        if (!$canRate) {
            $error = 'Puanlamayı yalnızca yönetici veya görevi açan kişi yapabilir.';
        } elseif (!$task['assigned_to']) {
            $error = 'Puanlamak için önce görevi birine atayın.';
        } elseif ((int)$task['assigned_to'] === $me['id']) {
            $error = 'Kendinize atanmış görevi puanlayamazsınız.';
        } elseif ($rating < 1 || $rating > 5) {
            $error = 'Puan 1 ile 5 arasında olmalı.';
        } else {
            $pdo->prepare('UPDATE tasks SET rating=?, rating_note=?, rated_by=?, rated_at=NOW() WHERE id=?')
                ->execute([$rating, mb_substr(trim($_POST['rating_note'] ?? ''), 0, 255), $me['id'], $id]);
            log_activity($pdo, $id, "{$task['assignee']} için $rating/5 puan verdi");
            flash('Puan kaydedildi.');
            redirect("task.php?id=$id");
        }
    } elseif ($action === 'delete_comment') {
        $st = $pdo->prepare('SELECT user_id FROM task_comments WHERE id=? AND task_id=?');
        $st->execute([(int)$_POST['comment_id'], $id]);
        $owner = $st->fetchColumn();
        if ($owner !== false && (is_admin() || (int)$owner === $me['id'])) {
            $pdo->prepare('DELETE FROM task_comments WHERE id=?')->execute([(int)$_POST['comment_id']]);
            flash('Yorum silindi.');
        }
        redirect("task.php?id=$id#yorumlar");
    } elseif ($action === 'delete_task' && is_admin()) {
        $pdo->prepare('DELETE FROM tasks WHERE id=?')->execute([$id]);
        flash(task_code($id) . ' silindi.');
        redirect('tasks.php');
    }
}

// Yorum, commit ve geçmişi tek zaman çizelgesinde birleştir
$timeline = [];
$st = $pdo->prepare('SELECT c.*, u.name FROM task_comments c LEFT JOIN users u ON u.id=c.user_id WHERE task_id=?');
$st->execute([$id]);
foreach ($st as $r) $timeline[] = ['type' => 'comment'] + $r;
$st = $pdo->prepare('SELECT c.*, u.name FROM task_commits c LEFT JOIN users u ON u.id=c.user_id WHERE task_id=?');
$st->execute([$id]);
foreach ($st as $r) $timeline[] = ['type' => 'commit'] + $r;
usort($timeline, fn($a, $b) => [$a['created_at'], $a['id']] <=> [$b['created_at'], $b['id']]);

$st = $pdo->prepare('SELECT a.*, u.name FROM task_activity a LEFT JOIN users u ON u.id=a.user_id WHERE task_id=? ORDER BY a.id DESC');
$st->execute([$id]);
$activity = $st->fetchAll();

$users = users_list($pdo);
$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$v = $error ? array_merge($task, $_POST) : $task;

$pageTitle = task_code($id);
require __DIR__ . '/inc/header.php';
?>
<h1><span class="code"><?= task_code($id) ?></span> · <?= e($task['title']) ?></h1>
<p class="muted">
  <?= e($task['creator'] ?? '—') ?> tarafından <?= e($task['created_at']) ?> tarihinde açıldı
  · <span class="badge <?= $task['status'] ?>"><?= STATUSES[$task['status']] ?></span>
  <span class="badge <?= $task['priority'] ?>"><?= PRIORITIES[$task['priority']] ?></span>
  · Atanan: <strong><?= e($task['assignee'] ?? '—') ?></strong>
  <?php if ($task['project_name']): ?>· Proje: <a href="project.php?id=<?= $task['project_id'] ?>"><?= e($task['project_name']) ?></a><?php endif; ?>
</p>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

<div class="two">
<div>
  <div class="card">
    <h2 style="margin-top:0">Açıklama</h2>
    <div class="desc"><?= $task['description'] !== '' && $task['description'] !== null ? e($task['description']) : '<span class="muted">Açıklama yok.</span>' ?></div>
  </div>

  <h2 id="yorumlar">Yorumlar ve commitler</h2>
  <?php if (!$timeline): ?><p class="muted">Henüz yorum veya commit yok.</p><?php endif; ?>
  <?php foreach ($timeline as $item): ?>
    <?php if ($item['type'] === 'comment'): ?>
      <div class="timeline-item">
        <div class="muted"><strong><?= e($item['name'] ?? 'Silinmiş kullanıcı') ?></strong> yorum yaptı · <?= e($item['created_at']) ?>
          <?php if (is_admin() || (int)$item['user_id'] === $me['id']): ?>
            <form class="inline" method="post" onsubmit="return confirm('Yorum silinsin mi?')"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_comment"><input type="hidden" name="comment_id" value="<?= $item['id'] ?>">
              <button class="secondary" style="padding:1px 6px;margin:0 0 0 6px;font-size:11px">sil</button></form>
          <?php endif; ?>
        </div>
        <div class="desc"><?= e($item['body']) ?></div>
      </div>
    <?php else: ?>
      <div class="timeline-item commit">
        <div class="muted"><strong><?= e($item['name'] ?? 'Silinmiş kullanıcı') ?></strong> commit ekledi · <?= e($item['created_at']) ?></div>
        <div><span class="code">
          <?php if ($item['url']): ?><a href="<?= e($item['url']) ?>" target="_blank" rel="noopener"><?= e(substr($item['commit_hash'], 0, 7)) ?></a>
          <?php else: ?><?= e(substr($item['commit_hash'], 0, 7)) ?><?php endif; ?>
        </span> <span class="desc"><?= e($item['message']) ?></span></div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <div class="card">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="comment">
      <label>Yorum yaz</label><textarea name="body" required></textarea>
      <button type="submit">Yorum ekle</button>
    </form>
  </div>
  <div class="card">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="commit">
      <div class="row">
        <div><label>Commit hash</label><input type="text" name="commit_hash" placeholder="a1b2c3d" required></div>
        <div style="flex:2"><label>Commit bağlantısı (isteğe bağlı)</label><input type="url" name="url" placeholder="https://github.com/kullanici/repo/commit/..."></div>
      </div>
      <label>Commit mesajı</label><input type="text" name="message" required>
      <button type="submit">Commit ekle</button>
    </form>
  </div>
</div>

<div>
  <div class="card">
    <h2 style="margin-top:0">Puanlama</h2>
    <p>Atanan: <strong><?= e($task['assignee'] ?? '—') ?></strong><br><?= stars($task['rating'] !== null ? (int)$task['rating'] : null) ?></p>
    <?php if ($task['rating']): ?>
      <p class="muted"><?= e($task['rater']) ?> · <?= e($task['rated_at']) ?><?= $task['rating_note'] ? '<br>“' . e($task['rating_note']) . '”' : '' ?></p>
    <?php endif; ?>
    <?php if ($canRate && $task['assigned_to'] && (int)$task['assigned_to'] !== $me['id']): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="rate">
        <label>Puan</label><select name="rating">
          <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)$task['rating'] === $i ? 'selected' : '' ?>><?= $i ?> - <?= str_repeat('★', $i) ?></option><?php endfor; ?>
        </select>
        <label>Not</label><input type="text" name="rating_note" maxlength="255" value="<?= e($task['rating_note']) ?>">
        <button type="submit"><?= $task['rating'] ? 'Puanı güncelle' : 'Puan ver' ?></button>
      </form>
    <?php elseif (!$task['assigned_to']): ?>
      <p class="muted">Puan vermek için önce görevi birine atayın.</p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Düzenle / Ata</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update">
      <label>Başlık</label><input type="text" name="title" value="<?= e($v['title']) ?>" required>
      <label>Durum</label><select name="status">
        <?php foreach (STATUSES as $k => $x): ?><option value="<?= $k ?>" <?= $v['status'] === $k ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?>
      </select>
      <label>Atanan kişi</label><select name="assigned_to"><option value="">—</option>
        <?php foreach ($users as $x): ?><option value="<?= $x['id'] ?>" <?= $v['assigned_to'] == $x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Öncelik</label><select name="priority">
        <?php foreach (PRIORITIES as $k => $x): ?><option value="<?= $k ?>" <?= $v['priority'] === $k ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?>
      </select>
      <label>Proje</label><select name="project_id"><option value="">—</option>
        <?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>" <?= $v['project_id'] == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Bitiş tarihi</label><input type="date" name="due_date" value="<?= e($v['due_date']) ?>">
      <label>Açıklama</label><textarea class="big" name="description"><?= e($v['description']) ?></textarea>
      <button type="submit">Kaydet</button>
    </form>
    <?php if (is_admin()): ?>
      <form method="post" onsubmit="return confirm('Görev kalıcı olarak silinsin mi?')"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_task"><button class="danger">Görevi sil</button></form>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Geçmiş</h2>
    <?php foreach ($activity as $a): ?>
      <div class="muted" style="margin-bottom:6px"><strong><?= e($a['name'] ?? '—') ?></strong> <?= e($a['action']) ?><br><?= e($a['created_at']) ?></div>
    <?php endforeach; ?>
  </div>
</div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
