<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');
require_once('../config/audit_log.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: panel-klienta.php');
    exit;
}

$currentUserId = (int) ($_SESSION['id_uzytkownika'] ?? 0);
$roleStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($roleStmt, 'i', $currentUserId);
mysqli_stmt_execute($roleStmt);
$roleRes = mysqli_stmt_get_result($roleStmt);
$roleRow = mysqli_fetch_assoc($roleRes) ?: [];
$currentRole = strtolower(trim((string) ($roleRow['rola'] ?? '')));

if ($currentRole !== 'admin' && $currentRole !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$blad = '';
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_add_karnet', 12, 300);
    csrf_require();

    $typ = trim($_POST['typ'] ?? '');
    $cenaRaw = trim((string) ($_POST['cena'] ?? '0'));
    $cena = (float) $cenaRaw;

    if ($typ === '' || !is_numeric($cenaRaw) || $cena <= 0 || $cena > 10000) {
        $blad = 'Wypełnij wszystkie pola i podaj poprawną cenę.';
    } else {
        $insertStmt = mysqli_prepare($mysqli, 'INSERT INTO karnety (typ, cena, data_poczatkowa, data_koncowa) VALUES (?, ?, NULL, NULL)');
        mysqli_stmt_bind_param($insertStmt, 'sd', $typ, $cena);

        if (mysqli_stmt_execute($insertStmt)) {
            $newKarnetId = (int) mysqli_insert_id($mysqli);
            app_audit_log(
                $mysqli,
                $currentUserId,
                'create',
                'karnety',
                $newKarnetId > 0 ? (string) $newKarnetId : null,
                null,
                json_encode(['typ' => $typ, 'cena' => $cena], JSON_UNESCAPED_UNICODE)
            );
            $sukces = true;
        } else {
            error_log('dodaj-karnet DB error: ' . mysqli_error($mysqli));
            $blad = 'Wystapil blad zapisu do bazy danych. Sprobuj ponownie.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Dodaj karnet</title>
    <link rel="stylesheet" href="../style/admin-tools.css" />
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        label{
            font-size: 100%;
        }
    </style>
</head>

<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Dodaj nowy karnet</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <?php if ($sukces): ?>
            <p class="alert success">Karnet zapisany.</p>
        <?php endif; ?>
        <?php if ($blad): ?>
            <p class="alert error"><?= htmlspecialchars($blad) ?></p>
        <?php endif; ?>

        <section class="admin-card">
            <form method="POST" class="form-grid">
                <?= csrf_field() ?>
                <div class="full">
                    <label for="typ">Typ karnetu</label>
                    <input type="text" id="typ" name="typ" required maxlength="120"
                        value="<?= htmlspecialchars($_POST['typ'] ?? '') ?>" />
                </div>

                <div class="full">
                    <label for="cena">Cena (PLN)</label>
                    <input type="number" id="cena" step="0.01" min="0.01" max="10000" name="cena" required
                        value="<?= htmlspecialchars($_POST['cena'] ?? '') ?>" />
                </div>

                <div class="full btn-row">
                    <button type="submit" class="btn btn-primary">Zapisz</button>
                    <a href="panel-admina.php" class="btn">Anuluj</a>
                </div>
            </form>
        </section>
    </main>
</body>

</html>