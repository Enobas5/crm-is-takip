<?php
declare(strict_types=1);

session_start();

$root = dirname(__DIR__);
$configFile = file_exists($root . '/config.local.php') ? $root . '/config.local.php' : $root . '/config.sample.php';
$config = require $configFile;

try {
    $pdo = new PDO(
        "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Veritabanına bağlanılamadı. config.local.php ayarlarını kontrol edin.');
}

// Tablolar yoksa şemayı otomatik kur (canlıda inc/schema.sql, yerelde database.sql)
if (!$pdo->query("SHOW TABLES LIKE 'users'")->fetch()) {
    $schemaFile = file_exists(__DIR__ . '/schema.sql') ? __DIR__ . '/schema.sql' : $root . '/database.sql';
    $sql = preg_replace('/^--.*$/m', '', (string)file_get_contents($schemaFile));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}

const STATUSES = ['acik' => 'Açık', 'devam' => 'Devam ediyor', 'incelemede' => 'İncelemede', 'tamamlandi' => 'Tamamlandı'];
const PRIORITIES = ['dusuk' => 'Düşük', 'orta' => 'Orta', 'yuksek' => 'Yüksek', 'acil' => 'Acil'];
const PROJECT_STATUSES = ['aktif' => 'Aktif', 'beklemede' => 'Beklemede', 'tamamlandi' => 'Tamamlandı'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function task_code(int $id): string
{
    return 'TSK-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function redirect(string $url): never
{
    // İşlem başarıyla bitti: anahtarı sonucuyla birlikte kaydet (tekrar gelirse aynı yere yönlendirilir)
    if (!empty($GLOBALS['idem_key'])) {
        $GLOBALS['pdo']->prepare('UPDATE idempotency_keys SET result_url = ? WHERE idem_key = ?')
            ->execute([$url, $GLOBALS['idem_key']]);
        $GLOBALS['idem_key'] = null;
    }
    header('Location: ' . $url);
    exit;
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    // Her form gösterimine tek kullanımlık bir idempotency anahtarı eklenir
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'
        . '<input type="hidden" name="idem" value="' . bin2hex(random_bytes(16)) . '">';
}

/**
 * Aynı form birden çok kez gönderilirse (çift tıklama, yenileme, ağ tekrarı)
 * işlem yalnızca bir kez yapılır. Anahtar PRIMARY KEY olduğu için eşzamanlı
 * isteklerde bile yalnızca biri INSERT edebilir.
 */
function check_idempotency(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    $key = (string)($_POST['idem'] ?? '');
    if (!preg_match('/^[0-9a-f]{32}$/', $key)) {
        http_response_code(400);
        exit('Geçersiz form isteği. Sayfayı yenileyip tekrar deneyin.');
    }

    $insert = function () use ($pdo, $key) {
        $st = $pdo->prepare('INSERT IGNORE INTO idempotency_keys (idem_key) VALUES (?)');
        $st->execute([$key]);
        return $st;
    };
    try {
        $st = $insert();
    } catch (PDOException $e) {
        // Eski kurulumlarda tablo yoksa oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS idempotency_keys (
            idem_key CHAR(32) PRIMARY KEY,
            result_url VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $st = $insert();
    }

    if ($st->rowCount() === 0) {
        // Bu anahtar zaten kullanılmış: işlemi tekrar yapma, ilk sonucun sayfasına dön
        $r = $pdo->prepare('SELECT result_url FROM idempotency_keys WHERE idem_key = ?');
        $r->execute([$key]);
        $url = $r->fetchColumn() ?: ($_SERVER['REQUEST_URI'] ?? 'index.php');
        if (empty($_SESSION['flash'])) {
            flash('Bu form zaten gönderildi; işlem tekrar yapılmadı.');
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    $GLOBALS['idem_key'] = $key;

    // İstek başarıyla yönlendirmeyle bitmediyse (ör. doğrulama hatası) anahtarı serbest bırak,
    // böylece kullanıcı formu düzeltip aynı sayfadan tekrar gönderebilir.
    register_shutdown_function(function () use ($pdo, $key) {
        if (($GLOBALS['idem_key'] ?? null) === $key) {
            $pdo->prepare('DELETE FROM idempotency_keys WHERE idem_key = ? AND result_url IS NULL')->execute([$key]);
        }
    });

    // Ara sıra 1 günden eski anahtarları temizle
    if (random_int(1, 100) === 1) {
        $pdo->exec('DELETE FROM idempotency_keys WHERE created_at < NOW() - INTERVAL 1 DAY');
    }
}

function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Geçersiz form isteği (CSRF). Sayfayı yenileyip tekrar deneyin.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Bu sayfa için yönetici yetkisi gerekir.');
    }
    return $u;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function log_activity(PDO $pdo, int $taskId, string $action): void
{
    $pdo->prepare('INSERT INTO task_activity (task_id, user_id, action) VALUES (?, ?, ?)')
        ->execute([$taskId, current_user()['id'] ?? null, $action]);
}

function users_list(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
}

function stars(?int $n): string
{
    if (!$n) return '<span class="muted">—</span>';
    return '<span class="stars">' . str_repeat('★', $n) . str_repeat('☆', 5 - $n) . '</span>';
}

check_csrf();
check_idempotency($pdo);
