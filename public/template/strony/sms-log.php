<?php
require_once('../config/config.php');
require_once('../config/sms.php');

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

ensure_sms_log_table($mysqli);

$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
$allowedFilters = ['all', 'wyslane', 'blad'];
if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

$sql = 'SELECT l.*, u.imie, u.nazwisko, u.email FROM sms_powiadomienia_log l LEFT JOIN uzytkownicy u ON u.id_uzytkownika = l.id_uzytkownika';
$params = [];
$types = '';

if ($statusFilter !== 'all') {
    $sql .= ' WHERE l.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

$sql .= ' ORDER BY l.data_wysylki DESC LIMIT 200';

$stmt = mysqli_prepare($mysqli, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$logs = mysqli_fetch_all($res, MYSQLI_ASSOC);

$countTotal = 0;
$countSent = 0;
$countFail = 0;
$countTypeSeries = 0;
$countTypeExpiry = 0;
$countTypeTest = 0;

$countStmt = mysqli_query($mysqli, "SELECT status, typ_powiadomienia, COUNT(*) AS c FROM sms_powiadomienia_log GROUP BY status, typ_powiadomienia");
if ($countStmt) {
    while ($row = mysqli_fetch_assoc($countStmt)) {
        $c = (int) ($row['c'] ?? 0);
        $countTotal += $c;

        $status = (string) ($row['status'] ?? '');
        $type = (string) ($row['typ_powiadomienia'] ?? '');

        if ($status === 'wyslane') {
            $countSent += $c;
        } elseif ($status === 'blad') {
            $countFail += $c;
        }

        if ($type === 'seria_dni') {
            $countTypeSeries += $c;
        } elseif ($type === 'koniec_karnetu') {
            $countTypeExpiry += $c;
        } elseif ($type === 'test_sms') {
            $countTypeTest += $c;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Historia SMS | Panel Admina</title>
    <link rel="stylesheet" href="../style/sms-log.css">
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
    <main class="sms-page">
        <header class="sms-header">
            <div class="sms-header-copy">
                <h1>Historia powiadomien SMS</h1>
                <p>Ostatnie wysylki SMS oraz statusy realizacji.</p>
            </div>
            <a href="panel-admina.php" class="back-link">Powrot do panelu admina</a>
        </header>

        <section class="stats-grid">
            <article class="stat-card">
                <h2>Wszystkie wpisy</h2>
                <p><?= $countTotal ?></p>
            </article>
            <article class="stat-card success">
                <h2>Wyslane</h2>
                <p><?= $countSent ?></p>
            </article>
            <article class="stat-card error">
                <h2>Bledy</h2>
                <p><?= $countFail ?></p>
            </article>
            <article class="stat-card">
                <h2>Seria dni</h2>
                <p><?= $countTypeSeries ?></p>
            </article>
            <article class="stat-card">
                <h2>Koniec karnetu</h2>
                <p><?= $countTypeExpiry ?></p>
            </article>
            <article class="stat-card">
                <h2>Test SMS</h2>
                <p><?= $countTypeTest ?></p>
            </article>
        </section>

        <section class="filters">
            <a class="chip <?= $statusFilter === 'all' ? 'active' : '' ?> t1" href="sms-log.php?status=all">Wszystkie</a>
            <a class="chip <?= $statusFilter === 'wyslane' ? 'active' : '' ?> t1"
                href="sms-log.php?status=wyslane">Wyslane</a>
            <a class="chip <?= $statusFilter === 'blad' ? 'active' : '' ?> t1" href="sms-log.php?status=blad">Bledy</a>
        </section>

        <section class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Uzytkownik</th>
                        <th>Numer</th>
                        <th>Typ</th>
                        <th>Status</th>
                        <th>Tresc</th>
                        <th>Blad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="empty t1">Brak wpisow w historii SMS.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $fullName = trim((string) ($log['imie'] ?? '') . ' ' . (string) ($log['nazwisko'] ?? ''));
                            if ($fullName === '') {
                                $fullName = (string) ($log['email'] ?? ('ID: ' . (int) $log['id_uzytkownika']));
                            }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d.m.Y H:i', strtotime((string) $log['data_wysylki']))) ?></td>
                                <td><?= htmlspecialchars($fullName) ?></td>
                                <td><?= htmlspecialchars((string) $log['numer_tel']) ?></td>
                                <td><?= htmlspecialchars((string) $log['typ_powiadomienia']) ?></td>
                                <td><span
                                        class="badge <?= $log['status'] === 'wyslane' ? 'ok' : 'fail' ?>"><?= htmlspecialchars((string) $log['status']) ?></span>
                                </td>
                                <td><?= htmlspecialchars((string) $log['tresc']) ?></td>
                                <td><?= htmlspecialchars((string) ($log['blad_techniczny'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>

</html>