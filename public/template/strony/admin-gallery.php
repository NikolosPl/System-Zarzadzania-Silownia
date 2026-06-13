<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$currentUserId = (int) $_SESSION['id_uzytkownika'];
$currentStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($currentStmt, 'i', $currentUserId);
mysqli_stmt_execute($currentStmt);
$currentRes = mysqli_stmt_get_result($currentStmt);
$currentUser = mysqli_fetch_assoc($currentRes) ?: [];
$currentRole = strtolower(trim((string) ($currentUser['rola'] ?? '')));
if ($currentRole !== 'admin' && $currentRole !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$galleryDir = realpath(__DIR__ . '/../img/img-galeria');
if ($galleryDir === false) {
    $galleryDir = __DIR__ . '/../img/img-galeria';
    @mkdir($galleryDir, 0775, true);
}

$successMessage = '';
$errorMessage = '';

$query = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_gallery', 40, 300);
    csrf_require();

    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'upload') {
        $file = $_FILES['img'] ?? null;
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $errorMessage = 'Wybierz plik do przeslania.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessage = 'Wystapil blad podczas przesylania pliku.';
        } else {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                $errorMessage = 'Dozwolone formaty: JPG, PNG, WEBP.';
            } elseif ((int) $file['size'] > 4 * 1024 * 1024) {
                $errorMessage = 'Maksymalny rozmiar pliku to 4 MB.';
            } else {
                $newName = 'gal_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetPath = rtrim($galleryDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $newName;
                if (@move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
                    $targetImageInfo = @getimagesize($targetPath);
                    if ($targetImageInfo === false) {
                        @unlink($targetPath);
                        $errorMessage = 'Przeslany plik nie jest prawidlowym obrazem.';
                    } else {
                        $successMessage = 'Zdjecie zostalo dodane do galerii.';
                    }
                } else {
                    $errorMessage = 'Nie udalo sie zapisac pliku na serwerze.';
                }
            }
        }
    }

    if ($action === 'delete') {
        $fileName = basename((string) ($_POST['file_name'] ?? ''));
        if ($fileName === '') {
            $errorMessage = 'Nieprawidlowy plik.';
        } else {
            $filePath = rtrim($galleryDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($filePath)) {
                if (@unlink($filePath)) {
                    $successMessage = 'Zdjecie zostalo usuniete.';
                } else {
                    $errorMessage = 'Nie udalo sie usunac pliku.';
                }
            } else {
                $errorMessage = 'Plik nie istnieje.';
            }
        }
    }
}

$files = [];
$items = @scandir($galleryDir) ?: [];
foreach ($items as $item) {
    if ($item === '.' || $item === '..') {
        continue;
    }
    $path = rtrim($galleryDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $item;
    if (!is_file($path)) {
        continue;
    }
    $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        continue;
    }
    $files[] = [
        'name' => $item,
        'size' => filesize($path) ?: 0,
        'mtime' => filemtime($path) ?: time(),
    ];
}

usort($files, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

if ($query !== '') {
    $files = array_values(array_filter($files, static function (array $file) use ($query): bool {
        return mb_stripos((string) $file['name'], $query) !== false;
    }));
}

$totalRows = count($files);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$filesPage = array_slice($files, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Galeria zdjec | Panel Admina</title>
    <link rel="stylesheet" href="../style/admin-tools.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
</head>

<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Galeria zdjec</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <?php if ($successMessage !== ''): ?>
            <p class="alert success"><?= htmlspecialchars($successMessage) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="alert error"><?= htmlspecialchars($errorMessage) ?></p>
        <?php endif; ?>

        <section class="admin-card">
            <form method="GET" class="form-grid" style="margin-bottom:12px;">
                <div class="full">
                    <label for="q">Szukaj po nazwie pliku</label>
                    <input type="text" name="q" id="q" value="<?= htmlspecialchars($query) ?>"
                        placeholder="np. gal_2026...">
                </div>
                <div class="full btn-row">
                    <button class="btn btn-primary" type="submit">Szukaj</button>
                    <a class="btn" href="admin-gallery.php">Reset</a>
                </div>
            </form>

            <form method="POST" enctype="multipart/form-data" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">
                <div class="full">
                    <label for="img">Dodaj zdjecie do galerii (JPG/PNG/WEBP, max 4MB)</label>
                    <input type="file" name="img" id="img" accept=".jpg,.jpeg,.png,.webp" required>
                </div>
                <div class="full btn-row">
                    <button class="btn btn-primary" type="submit">Dodaj zdjecie</button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <p class="small">Liczba zdjec: <?= $totalRows ?> | Strona <?= $page ?> / <?= $totalPages ?></p>
            <div class="thumb-grid">
                <?php if (empty($filesPage)): ?>
                    <p class="small">Galeria jest pusta.</p>
                <?php else: ?>
                    <?php foreach ($filesPage as $file): ?>
                        <article class="thumb-card">
                            <img src="../img/img-galeria/<?= rawurlencode($file['name']) ?>"
                                alt="<?= htmlspecialchars($file['name']) ?>">
                            <div class="meta">
                                <div class="small"><?= htmlspecialchars($file['name']) ?></div>
                                <div class="small"><?= number_format((float) $file['size'] / 1024, 1, ',', ' ') ?> KB</div>
                                <form method="POST" class="btn-row" style="margin-top:8px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="file_name" value="<?= htmlspecialchars($file['name']) ?>">
                                    <button class="btn btn-danger" type="submit">Usun</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($totalPages > 1): ?>
            <section class="admin-card">
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-link <?= $i === $page ? 'active' : '' ?>"
                            href="admin-gallery.php?q=<?= urlencode($query) ?>&page=<?= $i ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>

</html>