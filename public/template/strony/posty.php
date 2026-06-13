<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$id_uzytkownika = (int) $_SESSION['id_uzytkownika'];
$roleStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($roleStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($roleStmt);
$roleRes = mysqli_stmt_get_result($roleStmt);
$roleRow = mysqli_fetch_assoc($roleRes) ?: [];
$role = strtolower(trim((string) ($roleRow['rola'] ?? '')));

if ($role !== 'admin' && $role !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$successMessage = '';
$errorMessage = '';
$isEditMode = false;
$editPostId = 0;
$formTitle = '';
$formDescr = '';

$postTitleMin = 3;
$postTitleMax = 50;
$postDescMin = 100;
$postDescMax = 255;
$postShortMax = 100;

function format_post_date(string $rawDate): string
{
    $rawDate = trim($rawDate);
    if ($rawDate === '' || $rawDate === '0000-00-00' || $rawDate === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime($rawDate);
    if ($timestamp === false) {
        return '-';
    }

    return date('d.m.Y', $timestamp);
}

function skroc_opis(string $tekst, int $limit = 100): string
{
    if (mb_strlen($tekst) <= $limit) {
        return $tekst;
    }
    if ($limit <= 3) {
        return mb_substr($tekst, 0, $limit);
    }

    return rtrim(mb_substr($tekst, 0, $limit - 3)) . '...';
}

$imagesDir = __DIR__ . '/../stronyimg';
if (!is_dir($imagesDir)) {
    @mkdir($imagesDir, 0775, true);
}

if (is_dir($imagesDir) && !is_writable($imagesDir)) {
    @chmod($imagesDir, 0777);
}

function can_save_post_image(string $dir, string &$message): bool
{
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
        $message = 'Brak katalogu na zdjecia posta i nie mozna go utworzyc.';
        return false;
    }

    if (!is_writable($dir)) {
        $message = 'Brak uprawnien zapisu do katalogu: ' . $dir . '. Ustaw prawa zapisu (np. chmod 777 w srodowisku lokalnym).';
        return false;
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_posts', 30, 300);
    csrf_require();

    $action = trim((string) ($_POST['action'] ?? 'create'));

    if ($action === 'delete') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        if ($postId <= 0) {
            $errorMessage = 'Nieprawidlowy identyfikator posta.';
        } else {
            $findStmt = mysqli_prepare($mysqli, 'SELECT zdjecie FROM aktualnosci WHERE id_aktualnosci = ? LIMIT 1');
            mysqli_stmt_bind_param($findStmt, 'i', $postId);
            mysqli_stmt_execute($findStmt);
            $findRes = mysqli_stmt_get_result($findStmt);
            $postRow = mysqli_fetch_assoc($findRes);

            if (!$postRow) {
                $errorMessage = 'Post nie istnieje.';
            } else {
                $deleteStmt = mysqli_prepare($mysqli, 'DELETE FROM aktualnosci WHERE id_aktualnosci = ? LIMIT 1');
                mysqli_stmt_bind_param($deleteStmt, 'i', $postId);
                mysqli_stmt_execute($deleteStmt);

                if (mysqli_stmt_affected_rows($deleteStmt) > 0) {
                    $imageName = basename((string) ($postRow['zdjecie'] ?? ''));
                    $imagePath = $imagesDir . DIRECTORY_SEPARATOR . $imageName;
                    if ($imageName !== '' && is_file($imagePath)) {
                        @unlink($imagePath);
                    }
                    $successMessage = 'Post zostal usuniety.';
                } else {
                    $errorMessage = 'Nie udalo sie usunac posta.';
                }
            }
        }
    }

    if ($action === 'update') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        $tytul = trim((string) ($_POST['title'] ?? ''));
        $opis = trim((string) ($_POST['descr'] ?? ''));
        $kopis = skroc_opis($opis, $postShortMax);
        $newImage = $_FILES['img'] ?? null;

        $editPostId = $postId;
        $isEditMode = true;
        $formTitle = $tytul;
        $formDescr = $opis;

        if ($postId <= 0) {
            $errorMessage = 'Nieprawidlowy identyfikator posta.';
        } elseif (mb_strlen($tytul) < $postTitleMin || mb_strlen($tytul) > $postTitleMax) {
            $errorMessage = 'Tytul musi zawierac od 3 do 50 znakow.';
        } elseif (mb_strlen($opis) < $postDescMin || mb_strlen($opis) > $postDescMax) {
            $errorMessage = 'Opis musi zawierac od 100 do 255 znakow.';
        } else {
            $findStmt = mysqli_prepare($mysqli, 'SELECT zdjecie FROM aktualnosci WHERE id_aktualnosci = ? LIMIT 1');
            mysqli_stmt_bind_param($findStmt, 'i', $postId);
            mysqli_stmt_execute($findStmt);
            $findRes = mysqli_stmt_get_result($findStmt);
            $postRow = mysqli_fetch_assoc($findRes);

            if (!$postRow) {
                $errorMessage = 'Nie znaleziono posta do edycji.';
            } else {
                $imageName = basename((string) ($postRow['zdjecie'] ?? ''));

                if ($newImage !== null && $newImage['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($newImage['error'] !== UPLOAD_ERR_OK) {
                        $errorMessage = 'Wystapil blad przy przesylaniu nowego zdjecia.';
                    } else {
                        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                        $ext = strtolower(pathinfo((string) $newImage['name'], PATHINFO_EXTENSION));
                        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $newImage['tmp_name']);
                        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

                        if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                            $errorMessage = 'Dozwolone formaty nowego zdjecia: JPG, PNG, WEBP.';
                        } elseif ((int) $newImage['size'] > 4 * 1024 * 1024) {
                            $errorMessage = 'Maksymalny rozmiar nowego zdjecia to 4 MB.';
                        } else {
                            $newFileName = 'post_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                            $targetPath = $imagesDir . DIRECTORY_SEPARATOR . $newFileName;
                            if (!can_save_post_image($imagesDir, $errorMessage)) {
                                // error message set in helper
                            } elseif (!is_uploaded_file((string) $newImage['tmp_name'])) {
                                $errorMessage = 'Nieprawidlowy plik tymczasowy nowego zdjecia.';
                            } elseif (move_uploaded_file((string) $newImage['tmp_name'], $targetPath)) {
                                $oldImagePath = $imagesDir . DIRECTORY_SEPARATOR . $imageName;
                                if ($imageName !== '' && is_file($oldImagePath)) {
                                    @unlink($oldImagePath);
                                }
                                $imageName = $newFileName;
                            } else {
                                $errorMessage = 'Nie udalo sie zapisac nowego zdjecia.';
                            }
                        }
                    }
                }

                if ($errorMessage === '') {
                    $updateStmt = mysqli_prepare($mysqli, 'UPDATE aktualnosci SET tytul = ?, opis = ?, krotki_opis = ?, zdjecie = ? WHERE id_aktualnosci = ? LIMIT 1');
                    mysqli_stmt_bind_param($updateStmt, 'ssssi', $tytul, $opis, $kopis, $imageName, $postId);
                    mysqli_stmt_execute($updateStmt);

                    if (mysqli_stmt_affected_rows($updateStmt) >= 0) {
                        $successMessage = 'Post zostal zaktualizowany.';
                        $isEditMode = false;
                        $editPostId = 0;
                        $formTitle = '';
                        $formDescr = '';
                    } else {
                        $errorMessage = 'Nie udalo sie zaktualizowac posta.';
                    }
                }
            }
        }
    }

    if ($action === 'create') {
        $tytul = trim((string) ($_POST['title'] ?? ''));
        $opis = trim((string) ($_POST['descr'] ?? ''));
        $kopis = skroc_opis($opis, $postShortMax);
        $data = date('Y-m-d');
        $zdj = $_FILES['img'] ?? null;

        if (mb_strlen($tytul) < $postTitleMin || mb_strlen($tytul) > $postTitleMax) {
            $errorMessage = 'Tytul musi zawierac od 3 do 50 znakow.';
        } elseif (mb_strlen($opis) < $postDescMin || mb_strlen($opis) > $postDescMax) {
            $errorMessage = 'Opis musi zawierac od 100 do 255 znakow.';
        } elseif ($zdj === null || $zdj['error'] === UPLOAD_ERR_NO_FILE) {
            $errorMessage = 'Dodaj zdjecie do posta.';
        } elseif ($zdj['error'] !== UPLOAD_ERR_OK) {
            $errorMessage = 'Wystapil blad przy przesylaniu zdjecia.';
        } else {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo((string) $zdj['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $zdj['tmp_name']);
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                $errorMessage = 'Dozwolone formaty: JPG, PNG, WEBP.';
            } elseif ((int) $zdj['size'] > 4 * 1024 * 1024) {
                $errorMessage = 'Maksymalny rozmiar zdjecia to 4 MB.';
            } else {
                $nazwaPliku = 'post_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $sciezka = $imagesDir . DIRECTORY_SEPARATOR . $nazwaPliku;

                if (!can_save_post_image($imagesDir, $errorMessage)) {
                    // error message set in helper
                } elseif (!is_uploaded_file((string) $zdj['tmp_name'])) {
                    $errorMessage = 'Nieprawidlowy plik tymczasowy zdjecia.';
                } elseif (move_uploaded_file((string) $zdj['tmp_name'], $sciezka)) {
                    $stmt = mysqli_prepare($mysqli, 'INSERT INTO aktualnosci (tytul, opis, krotki_opis, data_dodania, zdjecie) VALUES (?, ?, ?, ?, ?)');
                    mysqli_stmt_bind_param($stmt, 'sssss', $tytul, $opis, $kopis, $data, $nazwaPliku);

                    if (mysqli_stmt_execute($stmt)) {
                        $successMessage = 'Post zostal dodany.';
                    } else {
                        $errorMessage = 'Blad zapisu do bazy danych.';
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $errorMessage = 'Nie udalo sie zapisac pliku. Sprawdz uprawnienia katalogu na zdjecia.';
                }
            }
        }
    }
}

if (!$isEditMode && isset($_GET['edit'])) {
    $editPostId = (int) ($_GET['edit'] ?? 0);
    if ($editPostId > 0) {
        $editStmt = mysqli_prepare($mysqli, 'SELECT id_aktualnosci, tytul, opis FROM aktualnosci WHERE id_aktualnosci = ? LIMIT 1');
        mysqli_stmt_bind_param($editStmt, 'i', $editPostId);
        mysqli_stmt_execute($editStmt);
        $editRes = mysqli_stmt_get_result($editStmt);
        $editPost = mysqli_fetch_assoc($editRes);

        if ($editPost) {
            $isEditMode = true;
            $formTitle = (string) ($editPost['tytul'] ?? '');
            $formDescr = (string) ($editPost['opis'] ?? '');
        }
    }
}

$postsRes = mysqli_query($mysqli, 'SELECT id_aktualnosci, tytul, krotki_opis, data_dodania, zdjecie FROM aktualnosci ORDER BY data_dodania DESC LIMIT 50');
$posts = $postsRes ? mysqli_fetch_all($postsRes, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Posty blogowe | Panel Admina</title>
    <link rel="stylesheet" href="../style/admin-tools.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        thead tr th{
            font-size: 100%;
        }

        .t1{
            font-size: 100%;
        }
    </style>
</head>

<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Posty na blogu</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <?php if ($successMessage !== ''): ?>
            <p class="alert success"><?= htmlspecialchars($successMessage) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="alert error"><?= htmlspecialchars($errorMessage) ?></p>
        <?php endif; ?>

        <section class="admin-card">
            <form action="posty.php" method="POST" enctype="multipart/form-data" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEditMode ? 'update' : 'create' ?>">
                <?php if ($isEditMode): ?>
                    <input type="hidden" name="post_id" value="<?= $editPostId ?>">
                <?php endif; ?>
                <div class="full">
                    <label for="title" class="t1">Tytul posta</label>
                    <input type="text" id="title" name="title" minlength="3" maxlength="50"
                        value="<?= htmlspecialchars($formTitle) ?>" required>
                </div>
                <div class="full">
                    <label for="descr" class="t1">Opis posta</label>
                    <textarea id="descr" name="descr" minlength="100" maxlength="255"
                        required><?= htmlspecialchars($formDescr) ?></textarea>
                </div>
                <div class="full">
                    <label
                        for="img"><?= $isEditMode ? 'Nowe zdjecie (opcjonalnie)' : 'Zdjecie (JPG/PNG/WEBP, max 4MB)' ?></label>
                    <div class="file-upload-wrap">
                        <input class="file-upload-input" type="file" id="img" name="img" accept=".jpg,.jpeg,.png,.webp"
                            <?= $isEditMode ? '' : 'required' ?>>
                        <div class="file-upload-actions">
                            <button class="btn file-clear-btn" id="img-clear" type="button">Wyczysc zdjecie</button>
                        </div>
                        <p class="file-upload-hint t1">Dozwolone formaty: JPG, PNG, WEBP. Maksymalny rozmiar: 4 MB.</p>
                        <div class="file-preview" id="file-preview">
                            <img id="file-preview-image" src="" alt="Podglad" hidden>
                            <div id="file-preview-placeholder" class="file-preview-placeholder">Podglad</div>
                            <p id="file-preview-name" class="small"></p>
                        </div>
                    </div>
                </div>
                <div class="full btn-row">
                    <button class="btn btn-primary"
                        type="submit"><?= $isEditMode ? 'Zapisz zmiany' : 'Dodaj post' ?></button>
                    <?php if ($isEditMode): ?>
                        <a class="btn" href="posty.php">Anuluj edycje</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="admin-card table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tytul</th>
                        <th>Krotki opis</th>
                        <th>Data</th>
                        <th>Zdjecie</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($posts)): ?>
                        <tr>
                            <td colspan="6" class="small t1">Brak postow.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td><?= (int) $post['id_aktualnosci'] ?></td>
                                <td><?= htmlspecialchars((string) $post['tytul']) ?></td>
                                <td><?= htmlspecialchars((string) $post['krotki_opis']) ?></td>
                                <td><?= htmlspecialchars(format_post_date((string) ($post['data_dodania'] ?? ''))) ?>
                                </td>
                                <td>
                                    <span class="small"><?= htmlspecialchars((string) $post['zdjecie']) ?></span><br>
                                    <img src="../stronyimg/<?= rawurlencode(basename((string) $post['zdjecie'])) ?>"
                                        alt="miniatura"
                                        style="width:70px;height:45px;object-fit:cover;border-radius:6px;margin-top:4px;">
                                </td>
                                <td>
                                    <div class="btn-row">
                                        <a class="btn"
                                            href="posty.php?edit=<?= (int) $post['id_aktualnosci'] ?>#title">Edytuj</a>
                                        <form method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?= (int) $post['id_aktualnosci'] ?>">
                                            <button class="btn btn-danger" type="submit">Usun</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
    <script src="../js/posty-upload-preview.js" defer></script>
</body>

</html>