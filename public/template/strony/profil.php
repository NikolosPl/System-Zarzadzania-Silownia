<?php
require_once('../config/config.php');
require_once('../config/sms.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$id_uzytkownika = (int) $_SESSION['id_uzytkownika'];

$requiredColumns = [
    'avatar_path' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255) NULL",
    'notify_marketing' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_marketing TINYINT(1) NOT NULL DEFAULT 1",
    'notify_system' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_system TINYINT(1) NOT NULL DEFAULT 1",
    'notify_payment' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_payment TINYINT(1) NOT NULL DEFAULT 1",
    'notify_email' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_email TINYINT(1) NOT NULL DEFAULT 1",
    'notify_sms' => "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_sms TINYINT(1) NOT NULL DEFAULT 0",
];

foreach ($requiredColumns as $sql) {
    @mysqli_query($mysqli, $sql);
}

$successMessage = '';
$errorMessage = '';

$userStmt = mysqli_prepare($mysqli, 'SELECT * FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($userStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

if (!$user) {
    header('Location: logowanie.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_notifications') {
        $notifyMarketing = isset($_POST['notify_marketing']) ? 1 : 0;
        $notifySystem = isset($_POST['notify_system']) ? 1 : 0;
        $notifyPayment = isset($_POST['notify_payment']) ? 1 : 0;
        $notifyEmail = isset($_POST['notify_email']) ? 1 : 0;
        $notifySms = isset($_POST['notify_sms']) ? 1 : 0;
        $phoneInputRaw = trim((string) ($_POST['numer_tel'] ?? ''));
        $phoneNormalized = normalize_sms_phone($phoneInputRaw);

        if ($phoneInputRaw !== '' && $phoneNormalized === null) {
            $errorMessage = 'Podaj poprawny numer telefonu (np. +48 123 456 789).';
        } elseif ($notifySms === 1 && $phoneNormalized === null) {
            $errorMessage = 'Aby włączyć SMS, podaj poprawny numer telefonu.';
        }

        if ($errorMessage === '') {
            $phoneToSave = $phoneNormalized;

            $updatePrefsStmt = mysqli_prepare(
                $mysqli,
                'UPDATE uzytkownicy SET numer_tel = ?, notify_marketing = ?, notify_system = ?, notify_payment = ?, notify_email = ?, notify_sms = ? WHERE id_uzytkownika = ?'
            );
            mysqli_stmt_bind_param($updatePrefsStmt, 'siiiiii', $phoneToSave, $notifyMarketing, $notifySystem, $notifyPayment, $notifyEmail, $notifySms, $id_uzytkownika);

            if (mysqli_stmt_execute($updatePrefsStmt)) {
                $successMessage = 'Preferencje powiadomień zostały zapisane.';

                if ($notifySms === 1) {
                    $smsResult = maybe_send_membership_sms_notifications($mysqli, $id_uzytkownika);
                    if ((int) $smsResult['sent'] > 0) {
                        $successMessage .= ' Wysłano SMS: ' . (int) $smsResult['sent'] . '.';
                    } elseif ((int) $smsResult['failed'] > 0) {
                        $errorMessage = 'Nie udało się wysłać SMS. Sprawdź konfigurację bramki SMS i numer telefonu.';
                    }
                }
            } else {
                $errorMessage = 'Nie udało się zapisać preferencji. Spróbuj ponownie.';
            }
        }
    }

    if ($action === 'send_test_sms') {
        $testResult = send_test_sms_for_user($mysqli, $id_uzytkownika);
        if (!empty($testResult['ok'])) {
            $successMessage = (string) ($testResult['message'] ?? 'Wyslano testowy SMS.');
        } else {
            $errorMessage = (string) ($testResult['message'] ?? 'Nie udalo sie wyslac testowego SMS.');
        }
    }

    if ($action === 'update_avatar') {
        if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errorMessage = 'Nie wybrano pliku do przesłania.';
        } else {
            $file = $_FILES['avatar'];
            $maxBytes = 2 * 1024 * 1024;

            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errorMessage = 'Wystąpił błąd podczas przesyłania pliku.';
            } elseif (($file['size'] ?? 0) > $maxBytes) {
                $errorMessage = 'Plik jest za duży. Maksymalny rozmiar to 2 MB.';
            } else {
                $tmpFile = $file['tmp_name'] ?? '';
                $mimeType = @mime_content_type($tmpFile) ?: '';

                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedMimes[$mimeType])) {
                    $errorMessage = 'Dozwolone są tylko pliki JPG, PNG lub WEBP.';
                } else {
                    $extension = $allowedMimes[$mimeType];
                    $targetDirFs = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'stronyimg' . DIRECTORY_SEPARATOR . 'profile';
                    if (!is_dir($targetDirFs)) {
                        @mkdir($targetDirFs, 0775, true);
                    }

                    $newFileName = 'user_' . $id_uzytkownika . '_' . time() . '.' . $extension;
                    $targetFileFs = $targetDirFs . DIRECTORY_SEPARATOR . $newFileName;
                    $targetPathDb = '../stronyimg/profile/' . $newFileName;

                    if (move_uploaded_file($tmpFile, $targetFileFs)) {
                        $oldAvatar = trim((string) ($user['avatar_path'] ?? ''));
                        $updateAvatarStmt = mysqli_prepare($mysqli, 'UPDATE uzytkownicy SET avatar_path = ? WHERE id_uzytkownika = ?');
                        mysqli_stmt_bind_param($updateAvatarStmt, 'si', $targetPathDb, $id_uzytkownika);

                        if (mysqli_stmt_execute($updateAvatarStmt)) {
                            if ($oldAvatar !== '') {
                                $oldAvatarFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim(str_replace(['../', '/'], ['', DIRECTORY_SEPARATOR], $oldAvatar), DIRECTORY_SEPARATOR);
                                if (is_file($oldAvatarFile)) {
                                    @unlink($oldAvatarFile);
                                }
                            }
                            $successMessage = 'Zdjęcie profilowe zostało zaktualizowane.';
                        } else {
                            $errorMessage = 'Nie udało się zapisać zdjęcia profilowego.';
                        }
                    } else {
                        $errorMessage = 'Nie udało się zapisać pliku na serwerze.';
                    }
                }
            }
        }
    }

    if ($action === 'remove_avatar') {
        $currentAvatar = trim((string) ($user['avatar_path'] ?? ''));
        $removeAvatarStmt = mysqli_prepare($mysqli, 'UPDATE uzytkownicy SET avatar_path = NULL WHERE id_uzytkownika = ?');
        mysqli_stmt_bind_param($removeAvatarStmt, 'i', $id_uzytkownika);

        if (mysqli_stmt_execute($removeAvatarStmt)) {
            if ($currentAvatar !== '') {
                $avatarFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim(str_replace(['../', '/'], ['', DIRECTORY_SEPARATOR], $currentAvatar), DIRECTORY_SEPARATOR);
                if (is_file($avatarFile)) {
                    @unlink($avatarFile);
                }
            }
            $successMessage = 'Zdjęcie profilowe zostało usunięte.';
        } else {
            $errorMessage = 'Nie udało się usunąć zdjęcia profilowego.';
        }
    }

    $refreshStmt = mysqli_prepare($mysqli, 'SELECT * FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
    mysqli_stmt_bind_param($refreshStmt, 'i', $id_uzytkownika);
    mysqli_stmt_execute($refreshStmt);
    $refreshResult = mysqli_stmt_get_result($refreshStmt);
    $user = mysqli_fetch_assoc($refreshResult) ?: $user;
}

$displayName = trim((string) ($user['imie'] ?? '') . ' ' . (string) ($user['nazwisko'] ?? ''));
if ($displayName === '') {
    $displayName = (string) ($user['email'] ?? 'Użytkownik');
}

$userInitials = strtoupper(trim((($user['imie'][0] ?? '') . ($user['nazwisko'][0] ?? ''))));
if ($userInitials === '') {
    $userInitials = strtoupper(substr((string) ($user['email'] ?? 'XX'), 0, 2));
}

$avatarPath = trim((string) ($user['avatar_path'] ?? ''));
$notifyMarketing = (int) ($user['notify_marketing'] ?? 1) === 1;
$notifySystem = (int) ($user['notify_system'] ?? 1) === 1;
$notifyPayment = (int) ($user['notify_payment'] ?? 1) === 1;
$notifyEmail = (int) ($user['notify_email'] ?? 1) === 1;
$notifySms = (int) ($user['notify_sms'] ?? 0) === 1;
$phoneValue = trim((string) ($user['numer_tel'] ?? ''));
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Mój profil | Siłownia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style/panel-klienta.css">
    <link rel="stylesheet" href="../style/profil.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
</head>

<body class="profil-page">
    <main class="profil-main">
        <section class="profil-card">
            <a class="profil-back" href="panel-klienta.php">Powrót do panelu klienta</a>

            <header class="profil-header">
                <div class="avatar-box">
                    <?php if ($avatarPath !== ''): ?>
                        <img src="<?= htmlspecialchars($avatarPath) ?>" alt="Zdjęcie profilowe">
                    <?php else: ?>
                        <span><?= htmlspecialchars($userInitials) ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="profil-badge">Mój profil</p>
                    <h1><?= htmlspecialchars($displayName) ?></h1>
                    <p class="profil-subtitle"><?= htmlspecialchars((string) ($user['email'] ?? '')) ?></p>
                </div>
            </header>

            <?php if ($successMessage !== ''): ?>
                <p class="profil-alert success"><?= htmlspecialchars($successMessage) ?></p>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <p class="profil-alert error"><?= htmlspecialchars($errorMessage) ?></p>
            <?php endif; ?>

            <div class="profil-grid">
                <section class="profil-panel">
                    <h2>Zdjęcie profilowe</h2>
                    <p>Wybierz plik JPG, PNG lub WEBP. Maksymalny rozmiar: 2 MB. Po wyborze ustawisz kadr ręcznie
                        (przesunięcie + zoom).</p>

                    <div class="avatar-preview-box" id="avatar-preview-box">
                        <?php if ($avatarPath !== ''): ?>
                            <img id="avatar-preview-image" src="<?= htmlspecialchars($avatarPath) ?>"
                                alt="Podgląd zdjęcia profilowego">
                            <span id="avatar-preview-initials"
                                style="display:none;"><?= htmlspecialchars($userInitials) ?></span>
                        <?php else: ?>
                            <img id="avatar-preview-image" src="" alt="Podgląd zdjęcia profilowego" style="display:none;">
                            <span id="avatar-preview-initials"><?= htmlspecialchars($userInitials) ?></span>
                        <?php endif; ?>
                    </div>
                    <p id="avatar-file-name" class="avatar-file-name">Nie wybrano nowego pliku.</p>

                    <form method="POST" enctype="multipart/form-data" class="profil-form" id="avatar-form">
                        <input type="hidden" name="action" value="update_avatar">
                        <label class="file-input-wrap" for="avatar">Wybierz zdjęcie</label>
                        <input id="avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" required>
                        <button type="submit" class="btn btn-green">Zapisz zdjęcie</button>
                    </form>

                    <form method="POST" class="profil-form-inline"
                        onsubmit="return confirm('Czy na pewno chcesz usunąć zdjęcie profilowe?');">
                        <input type="hidden" name="action" value="remove_avatar">
                        <button type="submit" class="btn btn-danger" <?= $avatarPath === '' ? 'disabled' : '' ?>>Usuń
                            zdjęcie</button>
                    </form>
                </section>

                <section class="profil-panel">
                    <h2>Preferencje powiadomień</h2>
                    <p>Wybierz, jakie informacje chcesz otrzymywać.</p>

                    <form method="POST" class="profil-form">
                        <input type="hidden" name="action" value="update_notifications">

                        <label>
                            <span>Numer telefonu (opcjonalnie)</span>
                            <input type="tel" name="numer_tel" value="<?= htmlspecialchars($phoneValue) ?>"
                                placeholder="+48 123 456 789" autocomplete="tel">
                        </label>

                        <label class="check-row">
                            <input type="checkbox" name="notify_marketing" <?= $notifyMarketing ? 'checked' : '' ?>>
                            <span>Promocje i oferty specjalne</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="notify_system" <?= $notifySystem ? 'checked' : '' ?>>
                            <span>Komunikaty systemowe</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="notify_payment" <?= $notifyPayment ? 'checked' : '' ?>>
                            <span>Status płatności i karnetu</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="notify_email" <?= $notifyEmail ? 'checked' : '' ?>>
                            <span>Powiadomienia e-mail</span>
                        </label>

                        <label class="check-row">
                            <input type="checkbox" name="notify_sms" <?= $notifySms ? 'checked' : '' ?>>
                            <span>SMS o serii dni i o tym, że do końca karnetu zostało mniej niż 24h</span>
                        </label>

                        <button type="submit" class="btn btn-outline">Zapisz preferencje</button>
                    </form>

                    <form method="POST" class="profil-form-inline">
                        <input type="hidden" name="action" value="send_test_sms">
                        <button type="submit" class="btn btn-outline">Wyślij SMS testowy</button>
                    </form>
                </section>
            </div>
        </section>
    </main>

    <div class="cropper-modal" id="cropper-modal" hidden>
        <div class="cropper-dialog" role="dialog" aria-modal="true" aria-labelledby="cropper-title">
            <h2 id="cropper-title">Ustaw kadr zdjęcia</h2>
            <p>Przeciągnij zdjęcie i ustaw zoom, aby przygotować avatar.</p>

            <div class="cropper-canvas-wrap">
                <canvas id="cropper-canvas" width="320" height="320"></canvas>
            </div>

            <label class="cropper-zoom" for="cropper-zoom-range">
                <span>Zoom</span>
                <input type="range" id="cropper-zoom-range" min="1" max="3" step="0.01" value="1">
            </label>

            <div class="cropper-actions">
                <button type="button" class="btn btn-outline" id="cropper-reset">Resetuj kadr</button>
                <button type="button" class="btn btn-outline" id="cropper-cancel">Anuluj</button>
                <button type="button" class="btn btn-green" id="cropper-apply">Zastosuj kadr</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const avatarInput = document.getElementById('avatar');
            const previewImage = document.getElementById('avatar-preview-image');
            const previewInitials = document.getElementById('avatar-preview-initials');
            const fileNameLabel = document.getElementById('avatar-file-name');
            const headerAvatarBox = document.querySelector('.profil-header .avatar-box');
            const cropperModal = document.getElementById('cropper-modal');
            const cropperCanvas = document.getElementById('cropper-canvas');
            const cropperZoomRange = document.getElementById('cropper-zoom-range');
            const cropperApplyBtn = document.getElementById('cropper-apply');
            const cropperCancelBtn = document.getElementById('cropper-cancel');
            const cropperResetBtn = document.getElementById('cropper-reset');

            if (!avatarInput || !previewImage || !previewInitials || !fileNameLabel || !headerAvatarBox || !cropperModal || !cropperCanvas || !cropperZoomRange || !cropperApplyBtn || !cropperCancelBtn || !cropperResetBtn) {
                return;
            }

            const cropperCtx = cropperCanvas.getContext('2d');
            if (!cropperCtx) {
                return;
            }

            const cropState = {
                file: null,
                image: null,
                sourceUrl: '',
                zoom: 1,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                dragStartX: 0,
                dragStartY: 0,
                pointerId: null,
            };

            const loadImage = (url) => {
                return new Promise((resolve, reject) => {
                    const img = new Image();
                    img.onload = () => resolve(img);
                    img.onerror = () => reject(new Error('Nie można odczytać obrazu.'));
                    img.src = url;
                });
            };

            const clearSourceUrl = () => {
                if (cropState.sourceUrl) {
                    URL.revokeObjectURL(cropState.sourceUrl);
                    cropState.sourceUrl = '';
                }
            };

            const drawCropper = () => {
                if (!cropState.image) {
                    return;
                }

                const canvasWidth = cropperCanvas.width;
                const canvasHeight = cropperCanvas.height;
                cropperCtx.clearRect(0, 0, canvasWidth, canvasHeight);

                const baseScale = Math.max(canvasWidth / cropState.image.naturalWidth, canvasHeight / cropState.image.naturalHeight);
                const drawScale = baseScale * cropState.zoom;
                const drawWidth = cropState.image.naturalWidth * drawScale;
                const drawHeight = cropState.image.naturalHeight * drawScale;
                const drawX = (canvasWidth - drawWidth) / 2 + cropState.offsetX;
                const drawY = (canvasHeight - drawHeight) / 2 + cropState.offsetY;

                cropperCtx.drawImage(cropState.image, drawX, drawY, drawWidth, drawHeight);

                cropperCtx.strokeStyle = 'rgba(57, 255, 20, 0.85)';
                cropperCtx.lineWidth = 2;
                cropperCtx.strokeRect(1, 1, canvasWidth - 2, canvasHeight - 2);
            };

            const resetCropperView = () => {
                cropState.zoom = 1;
                cropState.offsetX = 0;
                cropState.offsetY = 0;
                cropperZoomRange.value = '1';
                drawCropper();
            };

            const openCropper = async (file) => {
                clearSourceUrl();
                cropState.file = file;
                cropState.sourceUrl = URL.createObjectURL(file);
                cropState.image = await loadImage(cropState.sourceUrl);
                resetCropperView();
                cropperModal.hidden = false;
            };

            const closeCropper = () => {
                cropperModal.hidden = true;
                cropState.dragging = false;
            };

            const buildCroppedFile = async () => {
                if (!cropState.file || !cropState.image) {
                    throw new Error('Brak pliku do kadrowania.');
                }

                drawCropper();

                const outputType = cropState.file.type === 'image/png' ? 'image/png' : (cropState.file.type === 'image/webp' ? 'image/webp' : 'image/jpeg');
                const blob = await new Promise((resolve) => cropperCanvas.toBlob(resolve, outputType, 0.92));
                if (!blob) {
                    throw new Error('Nie udało się przetworzyć obrazu.');
                }

                const extension = outputType === 'image/png' ? '.png' : (outputType === 'image/webp' ? '.webp' : '.jpg');
                const baseName = (cropState.file.name || 'avatar').replace(/\.[^.]+$/, '');

                return new File([blob], baseName + '_crop' + extension, {
                    type: outputType,
                    lastModified: Date.now(),
                });
            };

            const setHeaderPreview = (previewUrl) => {
                previewImage.src = previewUrl;
                previewImage.style.display = 'block';
                previewInitials.style.display = 'none';

                const headerImg = headerAvatarBox.querySelector('img');
                const headerSpan = headerAvatarBox.querySelector('span');

                if (headerImg) {
                    headerImg.src = previewUrl;
                } else {
                    if (headerSpan) {
                        headerSpan.style.display = 'none';
                    }
                    const img = document.createElement('img');
                    img.src = previewUrl;
                    img.alt = 'Podgląd zdjęcia profilowego';
                    headerAvatarBox.appendChild(img);
                }
            };

            cropperZoomRange.addEventListener('input', function () {
                cropState.zoom = Number(cropperZoomRange.value) || 1;
                drawCropper();
            });

            cropperCanvas.addEventListener('pointerdown', function (event) {
                cropState.dragging = true;
                cropState.pointerId = event.pointerId;
                cropState.dragStartX = event.clientX;
                cropState.dragStartY = event.clientY;
                cropperCanvas.setPointerCapture(event.pointerId);
            });

            cropperCanvas.addEventListener('pointermove', function (event) {
                if (!cropState.dragging || cropState.pointerId !== event.pointerId) {
                    return;
                }

                const dx = event.clientX - cropState.dragStartX;
                const dy = event.clientY - cropState.dragStartY;
                cropState.dragStartX = event.clientX;
                cropState.dragStartY = event.clientY;
                cropState.offsetX += dx;
                cropState.offsetY += dy;
                drawCropper();
            });

            const endDrag = function (event) {
                if (cropState.pointerId !== null && cropState.pointerId === event.pointerId) {
                    cropState.dragging = false;
                    cropState.pointerId = null;
                }
            };

            cropperCanvas.addEventListener('pointerup', endDrag);
            cropperCanvas.addEventListener('pointercancel', endDrag);

            cropperCancelBtn.addEventListener('click', function () {
                avatarInput.value = '';
                fileNameLabel.textContent = 'Kadrowanie anulowane.';
                closeCropper();
                clearSourceUrl();
            });

            cropperResetBtn.addEventListener('click', function () {
                resetCropperView();
            });

            cropperApplyBtn.addEventListener('click', async function () {
                try {
                    const croppedFile = await buildCroppedFile();
                    const dt = new DataTransfer();
                    dt.items.add(croppedFile);
                    avatarInput.files = dt.files;
                    fileNameLabel.textContent = 'Wybrany plik (kadr ręczny): ' + croppedFile.name;

                    const previewUrl = URL.createObjectURL(croppedFile);
                    setHeaderPreview(previewUrl);
                    closeCropper();
                } catch (error) {
                    fileNameLabel.textContent = 'Nie udało się przyciąć zdjęcia. Spróbuj ponownie.';
                    closeCropper();
                } finally {
                    clearSourceUrl();
                }
            });

            avatarInput.addEventListener('change', async function () {
                const file = avatarInput.files && avatarInput.files[0] ? avatarInput.files[0] : null;

                if (!file) {
                    fileNameLabel.textContent = 'Nie wybrano nowego pliku.';
                    return;
                }

                fileNameLabel.textContent = 'Wybrany plik: ' + file.name;

                if (!file.type.startsWith('image/')) {
                    return;
                }

                try {
                    await openCropper(file);
                    return;
                } catch (error) {
                    fileNameLabel.textContent = 'Nie udało się otworzyć kadrowania. Użyjemy oryginalnego pliku.';
                }

                const previewUrl = URL.createObjectURL(file);
                setHeaderPreview(previewUrl);
            });
        })();
    </script>
</body>

</html>