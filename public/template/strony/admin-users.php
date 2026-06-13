<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');
require_once('../config/audit_log.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$currentUserId = (int) $_SESSION['id_uzytkownika'];
$currentStmt = mysqli_prepare($mysqli, 'SELECT rola, imie, nazwisko, email FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($currentStmt, 'i', $currentUserId);
mysqli_stmt_execute($currentStmt);
$currentRes = mysqli_stmt_get_result($currentStmt);
$currentUser = mysqli_fetch_assoc($currentRes) ?: [];

$currentRole = strtolower(trim((string) ($currentUser['rola'] ?? '')));
if ($currentRole !== 'admin' && $currentRole !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

@mysqli_query($mysqli, "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS rola VARCHAR(30) NOT NULL DEFAULT 'klient'");

$komunikat = '';
$blad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('admin_roles', 30, 300);
    csrf_require();

    $targetUserId = (int) ($_POST['target_user_id'] ?? 0);
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($targetUserId <= 0 || !in_array($action, ['promote_admin', 'demote_admin'], true)) {
        $blad = 'Nieprawidlowe dane formularza.';
    } else {
        $targetStmt = mysqli_prepare($mysqli, 'SELECT id_uzytkownika, rola, email FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
        mysqli_stmt_bind_param($targetStmt, 'i', $targetUserId);
        mysqli_stmt_execute($targetStmt);
        $targetRes = mysqli_stmt_get_result($targetStmt);
        $targetUser = mysqli_fetch_assoc($targetRes);

        if (!$targetUser) {
            $blad = 'Nie znaleziono uzytkownika.';
        } elseif ($action === 'demote_admin' && $targetUserId === $currentUserId) {
            $blad = 'Nie mozesz odebrac roli administratora samemu sobie.';
        } else {
            $targetRole = strtolower(trim((string) ($targetUser['rola'] ?? '')));
            $isTargetAdmin = $targetRole === 'admin' || $targetRole === 'administrator';

            if ($action === 'promote_admin') {
                if ($isTargetAdmin) {
                    $blad = 'Ten uzytkownik juz ma role administratora.';
                } else {
                    $newRole = 'admin';
                    $updateStmt = mysqli_prepare($mysqli, 'UPDATE uzytkownicy SET rola = ? WHERE id_uzytkownika = ?');
                    mysqli_stmt_bind_param($updateStmt, 'si', $newRole, $targetUserId);
                    mysqli_stmt_execute($updateStmt);
                    app_audit_log(
                        $mysqli,
                        $currentUserId,
                        'update',
                        'uzytkownicy',
                        (string) $targetUserId,
                        json_encode(['rola' => $targetRole], JSON_UNESCAPED_UNICODE),
                        json_encode(['rola' => $newRole], JSON_UNESCAPED_UNICODE)
                    );
                    $komunikat = 'Nadano role administratora uzytkownikowi: ' . (string) ($targetUser['email'] ?? ('ID ' . $targetUserId));
                }
            }

            if ($action === 'demote_admin') {
                if (!$isTargetAdmin) {
                    $blad = 'Ten uzytkownik nie ma roli administratora.';
                } else {
                    $countAdminsRes = mysqli_query($mysqli, "SELECT COUNT(*) AS c FROM uzytkownicy WHERE LOWER(rola) IN ('admin', 'administrator')");
                    $countAdminsRow = $countAdminsRes ? mysqli_fetch_assoc($countAdminsRes) : ['c' => 0];
                    $adminCount = (int) ($countAdminsRow['c'] ?? 0);

                    if ($adminCount <= 1) {
                        $blad = 'Nie mozna odebrac roli ostatniemu administratorowi.';
                    } else {
                        $newRole = 'klient';
                        $updateStmt = mysqli_prepare($mysqli, 'UPDATE uzytkownicy SET rola = ? WHERE id_uzytkownika = ?');
                        mysqli_stmt_bind_param($updateStmt, 'si', $newRole, $targetUserId);
                        mysqli_stmt_execute($updateStmt);
                        app_audit_log(
                            $mysqli,
                            $currentUserId,
                            'update',
                            'uzytkownicy',
                            (string) $targetUserId,
                            json_encode(['rola' => $targetRole], JSON_UNESCAPED_UNICODE),
                            json_encode(['rola' => $newRole], JSON_UNESCAPED_UNICODE)
                        );
                        $komunikat = 'Odebrano role administratora uzytkownikowi: ' . (string) ($targetUser['email'] ?? ('ID ' . $targetUserId));
                    }
                }
            }
        }
    }
}

$users = [];
$usersResult = mysqli_query(
    $mysqli,
    'SELECT id_uzytkownika, imie, nazwisko, email, rola, data_utworzenia FROM uzytkownicy ORDER BY data_utworzenia DESC, id_uzytkownika DESC LIMIT 300'
);
if ($usersResult) {
    $users = mysqli_fetch_all($usersResult, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Zarzadzanie rolami | Panel Admina</title>
    <link rel="stylesheet" href="../style/sms-log.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        .admin-users-wrap {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 12px;
        }

        .admin-users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            gap: 10px;
        }

        .admin-users-header a {
            color: #8aff8a;
            text-decoration: none;
            font-weight: 700;
        }

        .role-chip {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
        }

        .role-admin {
            background: rgba(57, 255, 20, .12);
            color: #6cff6c;
            border: 1px solid rgba(57, 255, 20, .4);
        }

        .role-user {
            background: rgba(255, 255, 255, .08);
            color: #ddd;
            border: 1px solid rgba(255, 255, 255, .18);
        }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #2e2e2e;
            background: #1a1a1a;
            color: #fff;
            cursor: pointer;
        }

        .btn-action:hover {
            border-color: #39ff14;
            color: #39ff14;
        }

        .btn-danger {
            border-color: #5d1b1b;
            color: #ff9d9d;
        }

        .flash-ok {
            margin: 8px 0 14px;
            color: #7dff7d;
        }

        .flash-err {
            margin: 8px 0 14px;
            color: #ff9d9d;
        }

        html[data-theme="light"] .admin-users-header a {
            color: #0b5e0b;
        }

        html[data-theme="light"] .admin-users-wrap {
            color: #111111;
        }

        html[data-theme="light"] .table-wrap {
            background: #ffffff;
            border: 1px solid #d8d8d8;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.08);
        }

        html[data-theme="light"] table {
            color: #111111;
        }

        html[data-theme="light"] th {
            background: #f7f7f7;
            color: #444444;
            border-bottom: 1px solid #d9d9d9;
        }

        html[data-theme="light"] td {
            color: #111111;
            border-bottom: 1px solid #e7e7e7;
        }

        html[data-theme="light"] .empty {
            color: #666666;
        }

        html[data-theme="light"] .role-admin {
            background: rgba(0, 136, 0, 0.12);
            color: #005500;
            border-color: rgba(0, 136, 0, 0.35);
        }

        html[data-theme="light"] .role-user {
            background: #f1f1f1;
            color: #444444;
            border-color: #cccccc;
        }

        html[data-theme="light"] .btn-action {
            background: #ffffff;
            color: #111111;
            border-color: #bdbdbd;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        html[data-theme="light"] .btn-action:hover {
            border-color: #008800;
            color: #006600;
            background: #f2faf2;
        }

        html[data-theme="light"] .btn-danger {
            color: #b42323;
            border-color: #d99;
            background: #fff6f6;
        }

        html[data-theme="light"] .flash-ok {
            color: #0b6b0b;
        }

        html[data-theme="light"] .flash-err {
            color: #b42323;
        }

        thead tr th{
            font-size: 90%;
        }

        .t1{
            font-size: 90%;
        }
    </style>
</head>

<body>
    <main class="admin-users-wrap">
        <div class="admin-users-header">
            <h1>Zarzadzanie uzytkownikami i rolami</h1>
            <a href="panel-admina.php">Powrot do panelu admina</a>
        </div>

        <?php if ($komunikat !== ''): ?>
            <p class="flash-ok"><?= htmlspecialchars($komunikat) ?></p>
        <?php endif; ?>

        <?php if ($blad !== ''): ?>
            <p class="flash-err"><?= htmlspecialchars($blad) ?></p>
        <?php endif; ?>

        <section class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Uzytkownik</th>
                        <th>Email</th>
                        <th>Rola</th>
                        <th>Data utworzenia</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="empty t1">Brak uzytkownikow.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php
                            $rowRole = strtolower(trim((string) ($u['rola'] ?? '')));
                            $isAdmin = $rowRole === 'admin' || $rowRole === 'administrator';
                            $fullName = trim((string) ($u['imie'] ?? '') . ' ' . (string) ($u['nazwisko'] ?? ''));
                            if ($fullName === '') {
                                $fullName = 'Brak imienia i nazwiska';
                            }
                            ?>
                            <tr>
                                <td><?= (int) $u['id_uzytkownika'] ?></td>
                                <td><?= htmlspecialchars($fullName) ?></td>
                                <td><?= htmlspecialchars((string) ($u['email'] ?? '')) ?></td>
                                <td>
                                    <span class="role-chip <?= $isAdmin ? 'role-admin' : 'role-user' ?>">
                                        <?= $isAdmin ? 'admin' : htmlspecialchars((string) ($u['rola'] ?? 'klient')) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars((string) ($u['data_utworzenia'] ?? '-')) ?></td>
                                <td>
                                    <form method="POST" class="actions">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="target_user_id" value="<?= (int) $u['id_uzytkownika'] ?>">
                                        <?php if ($isAdmin): ?>
                                            <input type="hidden" name="action" value="demote_admin">
                                            <button class="btn-action btn-danger" type="submit">Odbierz admina</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="promote_admin">
                                            <button class="btn-action" type="submit">Nadaj admina</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>

</html>