<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');
require_once('../config/db_health.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$currentUserId = (int) ($_SESSION['id_uzytkownika'] ?? 0);
$roleStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($roleStmt, 'i', $currentUserId);
mysqli_stmt_execute($roleStmt);
$roleRes = mysqli_stmt_get_result($roleStmt);
$roleRow = mysqli_fetch_assoc($roleRes) ?: [];
$role = strtolower(trim((string) ($roleRow['rola'] ?? '')));

if ($role !== 'admin' && $role !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_db_health_fix', 6, 300);
    csrf_require();
    db_health_repair($mysqli);
    header('Location: admin-db-health.php?fixed=1');
    exit;
}

[$rows, $allHealthy] = db_health_collect($mysqli);
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Diagnostyka bazy | Panel Admina</title>
    <link rel="stylesheet" href="../style/admin-tools.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        thead tr th{
            font-size: 76%;
        }

        .tekst1{
            font-size: 100%;
        }
    </style>
</head>

<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Diagnostyka bazy danych</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <?php if (isset($_GET['fixed']) && $_GET['fixed'] === '1'): ?>
            <p class="alert success">Kompletna naprawa bazy została wykonana.</p>
        <?php endif; ?>

        <?php if ($allHealthy): ?>
            <p class="alert success">Wszystkie sprawdzone tabele są spójne: kolumny, indeksy, klucze obce i podstawowe
                reguły danych są zgodne ze schematem.</p>
        <?php else: ?>
            <p class="alert error">Wykryto niespójności schematu lub danych. Uruchom naprawę, aby domknąć wszystkie możliwe
                poprawki.</p>
        <?php endif; ?>

        <section class="admin-card table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tabela</th>
                        <th>Istnieje</th>
                        <th>Brakujące kolumny</th>
                        <th>Nieprawidłowe kolumny</th>
                        <th>Brakujące indeksy</th>
                        <th>Brakujące FK</th>
                        <th>Uwagi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['table']) ?></td>
                            <td><?= $row['exists'] ? 'TAK' : 'NIE' ?></td>
                            <td><?= htmlspecialchars($row['missingColumns'] !== '' ? $row['missingColumns'] : '-') ?></td>
                            <td><?= htmlspecialchars($row['wrongColumns'] !== '' ? $row['wrongColumns'] : '-') ?></td>
                            <td><?= htmlspecialchars($row['missingIndexes'] !== '' ? $row['missingIndexes'] : '-') ?></td>
                            <td><?= htmlspecialchars($row['missingForeignKeys'] !== '' ? $row['missingForeignKeys'] : '-') ?>
                            </td>
                            <td><?= htmlspecialchars($row['notes'] !== '' ? $row['notes'] : '-') ?></td>
                            <td><?= $row['healthy'] ? 'OK' : 'PROBLEM' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="admin-card">
            <form method="POST" class="btn-row">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit">Uruchom pełną naprawę bazy</button>
            </form>
            <p class="small tekst1" style="margin-top:10px;">Naprawa obejmuje: tworzenie brakujących tabel, uzupełnianie i
                poprawianie kolumn, indeksów, kluczy obcych, czyszczenie osieroconych rekordów oraz przywracanie
                integralności ID.</p>
        </section>
    </main>
</body>

</html>