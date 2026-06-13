<?php
require_once('../config/config.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$currentUserId = (int)$_SESSION['id_uzytkownika'];
$currentStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($currentStmt, 'i', $currentUserId);
mysqli_stmt_execute($currentStmt);
$currentRes = mysqli_stmt_get_result($currentStmt);
$currentUser = mysqli_fetch_assoc($currentRes) ?: [];
$currentRole = strtolower(trim((string)($currentUser['rola'] ?? '')));
if ($currentRole !== 'admin' && $currentRole !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$bindDynamicParams = static function (mysqli_stmt $stmt, string $types, array $params): void {
    if ($types === '') {
        return;
    }

    $bindArgs = [$stmt, $types];
    foreach ($params as $index => &$value) {
        $bindArgs[] = &$value;
    }

    call_user_func_array('mysqli_stmt_bind_param', $bindArgs);
};

$status = trim((string)($_GET['status'] ?? 'all'));
$allowedStatuses = ['all', 'oczekujaca', 'sukces', 'odrzucona'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$query = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$whereClauses = [];
$whereParams = [];
$whereTypes = '';

if ($status !== 'all') {
    $whereClauses[] = 'p.status = ?';
    $whereParams[] = $status;
    $whereTypes .= 's';
}

if ($query !== '') {
    $likeQuery = '%' . $query . '%';
    $whereClauses[] = '(u.email LIKE ? OR u.imie LIKE ? OR u.nazwisko LIKE ? OR k.typ LIKE ? OR p.stripe_payment_id LIKE ?)';
    array_push($whereParams, $likeQuery, $likeQuery, $likeQuery, $likeQuery, $likeQuery);
    $whereTypes .= 'sssss';
}

$whereSql = !empty($whereClauses) ? (' WHERE ' . implode(' AND ', $whereClauses)) : '';

$countSql = 'SELECT COUNT(*) AS c
            FROM platnosci p
            JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika
            JOIN karnety k ON k.id_karnetu = p.id_karnetu'
            . $whereSql;
$countStmt = mysqli_prepare($mysqli, $countSql);
if ($countStmt) {
    $bindDynamicParams($countStmt, $whereTypes, $whereParams);
    mysqli_stmt_execute($countStmt);
    $countRes = mysqli_stmt_get_result($countStmt);
} else {
    $countRes = false;
}
$totalRows = (int) ((($countRes ? mysqli_fetch_assoc($countRes) : [])['c'] ?? 0));
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listSql = 'SELECT p.id_platnosci, p.id_uzytkownika, p.id_karnetu, p.stripe_payment_id, p.kwota, p.waluta, p.status, p.data_platnosci, u.email, u.imie, u.nazwisko, k.typ
            FROM platnosci p
            JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika
            JOIN karnety k ON k.id_karnetu = p.id_karnetu'
            . $whereSql .
            ' ORDER BY p.data_platnosci DESC LIMIT ' . (int)$offset . ', ' . (int)$perPage;

$listStmt = mysqli_prepare($mysqli, $listSql);
if ($listStmt) {
    $bindDynamicParams($listStmt, $whereTypes, $whereParams);
    mysqli_stmt_execute($listStmt);
    $listRes = mysqli_stmt_get_result($listStmt);
} else {
    $listRes = false;
}
$payments = $listRes ? mysqli_fetch_all($listRes, MYSQLI_ASSOC) : [];

$stats = [
    'all' => 0,
    'sukces' => 0,
    'oczekujaca' => 0,
    'odrzucona' => 0,
    'revenue' => 0.0,
];
$statsRes = mysqli_query($mysqli, 'SELECT status, COUNT(*) AS c, SUM(CASE WHEN status = "sukces" THEN kwota ELSE 0 END) AS revenue_success FROM platnosci GROUP BY status');
if ($statsRes) {
    while ($row = mysqli_fetch_assoc($statsRes)) {
        $st = (string)($row['status'] ?? '');
        $c = (int)($row['c'] ?? 0);
        $stats['all'] += $c;
        if (isset($stats[$st])) {
            $stats[$st] = $c;
        }
        $stats['revenue'] += (float)($row['revenue_success'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Platnosci | Panel Admina</title>
    <link rel="stylesheet" href="../style/admin-tools.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        thead tr th{
            font-size: 90%;
        }

        .t1{
            font-size: 90%;
        }
    </style>
</head>
<body>
    <main class="admin-tools-page">
        <header class="admin-tools-header">
            <h1>Platnosci</h1>
            <a class="back-link" href="panel-admina.php">Powrot do panelu admina</a>
        </header>

        <section class="admin-card">
            <form method="GET" class="form-grid" style="margin-bottom:12px;">
                <div>
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Wszystkie</option>
                        <option value="sukces" <?= $status === 'sukces' ? 'selected' : '' ?>>Sukces</option>
                        <option value="oczekujaca" <?= $status === 'oczekujaca' ? 'selected' : '' ?>>Oczekujace</option>
                        <option value="odrzucona" <?= $status === 'odrzucona' ? 'selected' : '' ?>>Odrzucone</option>
                    </select>
                </div>
                <div>
                    <label for="q">Szukaj</label>
                    <input type="text" name="q" id="q" value="<?= htmlspecialchars($query) ?>" placeholder="Email, karnet, stripe id...">
                </div>
                <div class="full btn-row">
                    <button class="btn btn-primary" type="submit">Filtruj</button>
                    <a class="btn" href="admin-payments.php">Reset</a>
                </div>
            </form>

            <div class="stats-mini">
                <div class="stat-mini"><div class="name">Wszystkie</div><div class="value"><?= (int)$stats['all'] ?></div></div>
                <div class="stat-mini"><div class="name">Sukces</div><div class="value"><?= (int)$stats['sukces'] ?></div></div>
                <div class="stat-mini"><div class="name">Oczekujace</div><div class="value"><?= (int)$stats['oczekujaca'] ?></div></div>
                <div class="stat-mini"><div class="name">Odrzucone</div><div class="value"><?= (int)$stats['odrzucona'] ?></div></div>
                <div class="stat-mini"><div class="name">Przychod (sukces)</div><div class="value"><?= number_format((float)$stats['revenue'], 2, ',', ' ') ?> zl</div></div>
            </div>
            <p class="small">Wyniki: <?= $totalRows ?> | Strona <?= $page ?> / <?= $totalPages ?></p>
        </section>

        <section class="admin-card table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Uzytkownik</th>
                        <th>Karnet</th>
                        <th>Kwota</th>
                        <th>Status</th>
                        <th>Stripe ID</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="7" class="small t1">Brak platnosci dla wybranego filtra.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <?php $full = trim((string)($p['imie'] ?? '') . ' ' . (string)($p['nazwisko'] ?? '')); ?>
                            <tr>
                                <td><?= (int)$p['id_platnosci'] ?></td>
                                <td>
                                    <?= htmlspecialchars($full !== '' ? $full : (string)$p['email']) ?><br>
                                    <span class="small"><?= htmlspecialchars((string)$p['email']) ?></span>
                                </td>
                                <td><?= htmlspecialchars((string)($p['typ'] ?? '')) ?></td>
                                <td><?= number_format((float)($p['kwota'] ?? 0), 2, ',', ' ') ?> <?= htmlspecialchars((string)($p['waluta'] ?? 'PLN')) ?></td>
                                <td><?= htmlspecialchars((string)($p['status'] ?? '')) ?></td>
                                <td><span class="small"><?= htmlspecialchars((string)($p['stripe_payment_id'] ?? '-')) ?></span></td>
                                <td><?= htmlspecialchars((string)date('d.m.Y H:i', strtotime((string)($p['data_platnosci'] ?? 'now')))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <?php if ($totalPages > 1): ?>
            <section class="admin-card">
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-link <?= $i === $page ? 'active' : '' ?>" href="admin-payments.php?status=<?= urlencode($status) ?>&q=<?= urlencode($query) ?>&page=<?= $i ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>



