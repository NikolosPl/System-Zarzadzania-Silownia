<?php
require_once('../config/config.php');
require_once('../config/mail.php');
require_once('../config/rate_limit.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$id_uzytkownika = (int) $_SESSION['id_uzytkownika'];
$userStmt = mysqli_prepare($mysqli, 'SELECT rola, imie, email FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($userStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($userStmt);
$userRes = mysqli_stmt_get_result($userStmt);
$currentUser = mysqli_fetch_assoc($userRes) ?: [];

$role = strtolower(trim((string) ($currentUser['rola'] ?? '')));
if ($role !== 'admin' && $role !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_mail_broadcast', 8, 300);
    csrf_require();

    $typ = trim($_POST['typ'] ?? '');
    $temat = trim($_POST['temat'] ?? '');
    $tresc = trim($_POST['tresc'] ?? '');

    if ($temat === '' || $tresc === '') {
        $errorMessage = 'Uzupełnij temat i treść wiadomości.';
    } elseif (!in_array($typ, ['marketing', 'system'])) {
        $errorMessage = 'Nie prawidłowy typ powiadomienia.';
    } else {
        $tresc_html = '<h2>' . htmlspecialchars($temat) . '</h2>
        <p>' . nl2br(htmlspecialchars($tresc)) . '</p>
        <p>W razie pytań skontaktuj się z nami.</p>
        <hr>
        <p>Pozdrawiamy,<br>Zespół Siłowni</p>';

        $result = mysqli_query($mysqli, "SELECT id_uzytkownika FROM uzytkownicy WHERE rola != 'admin' AND rola != 'administrator'");

        $wyslane = 0;
        $bledy = 0;

        while ($row = mysqli_fetch_assoc($result)) {
            $res = send_user_email($mysqli, (int) $row['id_uzytkownika'], $typ, $temat, $tresc_html);
            $res['ok'] ? $wyslane++ : $bledy++;
            usleep(100_000);
        }

        $successMessage = "Wysłano: {$wyslane}. Pominięto (brak zgody lub błąd): {$bledy}.";
    }
}
?>

<!doctype html>
<html lang="pl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Powiadomienia e-mail | Panel Admina</title>
    <link rel="stylesheet" href="../style/admin-tools.css" />
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        .t1{
            font-size: 110%;
        }
    </style>
</head>

<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Powiadomienia e-mail</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <section class="admin-card">
            <?php if ($successMessage !== ''): ?>
                <p class="alert success"><?= htmlspecialchars($successMessage) ?></p>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <p class="alert error"><?= htmlspecialchars($errorMessage) ?></p>
            <?php endif; ?>

            <form action="maile.php" method="post" class="form-grid">
                <?= csrf_field() ?>
                <div>
                    <label for="typ" class="t1">Typ wiadomosci</label>
                    <select name="typ" id="typ" required>
                        <option value="marketing">Promocja / oferta specjalna</option>
                        <option value="system">Komunikat systemowy</option>
                    </select>
                </div>

                <div>
                    <label for="temat" class="t1">Temat wiadomosci</label>
                    <input type="text" name="temat" id="temat" maxlength="140" placeholder="Temat wiadomosci" required>
                </div>

                <div class="full">
                    <label for="tresc" class="t1">Tresc e-maila</label>
                    <textarea name="tresc" id="tresc" placeholder="Tresc wiadomosci..." required></textarea>
                </div>

                <div class="full btn-row">
                    <button class="btn btn-primary" type="submit">Wyslij do wszystkich klientow</button>
                </div>
            </form>
        </section>
    </main>
</body>

</html>