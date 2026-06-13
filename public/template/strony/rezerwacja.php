<?php
require_once('../config/config.php');
require_once('../config/sms.php');
if (!isset($_SESSION['zalogowany']) || $_SESSION['zalogowany'] !== true) {
    header("Location: logowanie.php");
    exit();
}

$id_uzytkownika = (int) ($_SESSION['id_uzytkownika'] ?? 0);
if ($id_uzytkownika <= 0) {
    cookies_destroy_session();
    header('Location: logowanie.php');
    exit;
}
$userStmt = mysqli_prepare($mysqli, 'SELECT * FROM uzytkownicy WHERE id_uzytkownika = ?');
mysqli_stmt_bind_param($userStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

if (!$user) {
    header('Location: logowanie.php');
    exit;
}

$userInitials = strtoupper(trim((mb_substr((string) ($user['imie'] ?? ''), 0, 1, 'UTF-8') . mb_substr((string) ($user['nazwisko'] ?? ''), 0, 1, 'UTF-8'))));
if ($userInitials === '') {
    $userInitials = strtoupper(substr($user['email'] ?? '', 0, 2));
}

$avatarPath = trim((string) ($user['avatar_path'] ?? ''));
$hasAvatar = $avatarPath !== '';
$userRole = strtolower(trim((string) ($user['rola'] ?? ($_SESSION['rola'] ?? ''))));
$isAdminUser = ($userRole === 'admin' || $userRole === 'administrator');
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Siłownia - Rezerwacje</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Bebas+Neue&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style/rezerwacja.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
</head>

<body>
    <nav>
        <a href="panel-klienta.php" class="nav-logo-link" aria-label="Powrót do panelu klienta">
            <img class="nav-logo" src="../img/logo.png" alt="Logo siłowni">
        </a>

        <ul class="nav-links">
            <li><a href="panel-klienta.php" class="top-nav-link">Konto</a></li>
            <li><a href="#harmonogram" class="top-nav-link">Harmonogram</a></li>
            <li><a href="kontakt.html" class="top-nav-link">Kontakt</a></li>
        </ul>
        <div class="nav-user">
            <a href="profil.php" aria-label="Przejdź do mojego profilu">
                <?php if ($hasAvatar): ?>
                    <img class="nav-user-img" src="<?= htmlspecialchars($avatarPath) ?>"
                        alt="Zdjęcie profilowe użytkownika">
                <?php else: ?>
                    <span class="nav-user-initials"><?= htmlspecialchars($userInitials) ?></span>
                <?php endif; ?>
            </a>
            <a href="profil.php"
                style="margin-left:8px; font-weight:600; color:inherit; text-decoration:none;"><?= htmlspecialchars($user['imie'] ?: $user['email']) ?></a>
        </div>
    </nav>

    <main>
        <section class="page-header">
            <p class="page-kicker">Panel klienta</p>
            <h1>Zarezerwuj <span>Trening</span></h1>
            <p class="page-subtitle">Wybierz dogodny termin i typ zajęć. System automatycznie oznacza Twoje miejsce po
                potwierdzeniu rezerwacji.</p>
        </section>

        <section class="quick-stats" aria-label="Skrót rezerwacji">
            <article class="stat-card">
                <p class="stat-label">Dostępnych slotów</p>
                <p class="stat-value">24</p>
                <p class="stat-sub">w tym tygodniu</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Twoje rezerwacje</p>
                <p class="stat-value">3</p>
                <p class="stat-sub">aktywne</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Następny trening</p>
                <p class="stat-value">18:00</p>
                <p class="stat-sub">poniedziałek</p>
            </article>
        </section>

        <section class="grafik" id="harmonogram">
            <div class="section-head">
                <?php
                $today = new DateTime();
                $dayOfWeek = (int) $today->format('N');
                $monday = (clone $today)->modify('-' . ($dayOfWeek - 1) . ' days');

                $miesiace = [
                    1 => 'Styczeń',
                    2 => 'Luty',
                    3 => 'Marzec',
                    4 => 'Kwiecień',
                    5 => 'Maj',
                    6 => 'Czerwiec',
                    7 => 'Lipiec',
                    8 => 'Sierpień',
                    9 => 'Wrzesień',
                    10 => 'Październik',
                    11 => 'Listopad',
                    12 => 'Grudzień',
                ];

                $miesiac = $miesiace[(int) $today->format('n')];
                $rok = $today->format('Y');
                ?>
                <h2 class="grafik-miesiac"><?= $miesiac ?> <?= $rok ?></h2>
                <div>

                    <?php
                    if ($isAdminUser) {
                        echo '<a href="panel-admina.php" class="btn btn-outline">Panel Admina</a>';
                    }
                    ?>
                    <a href="panel-klienta.php" class="btn btn-outline">Wróć do panelu</a>
                </div>

            </div>

            <div class="table-wrap">
                <table>
                    <?php
                    $today = new DateTime();
                    $dayOfWeek = (int) $today->format('N');
                    $monday = (clone $today)->modify('-' . ($dayOfWeek - 1) . ' days');

                    $days = ['Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];
                    ?>

                    <thead>
                        <tr>
                            <th class="corner-cell" rowspan="2" scope="col" aria-label="Godziny"></th>
                            <?php foreach ($days as $i => $name):
                                $dt = (clone $monday)->modify("+{$i} days");
                                $isToday = $dt->format('Y-m-d') === $today->format('Y-m-d'); ?>
                                <th <?= $isToday ? 'class="active"' : '' ?>>
                                    <?= htmlspecialchars($name) ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <?php foreach ($days as $i => $name):
                                $dt = (clone $monday)->modify("+{$i} days");
                                $isToday = $dt->format('Y-m-d') === $today->format('Y-m-d'); ?>
                                <th <?= $isToday ? 'class="active"' : '' ?>>
                                    <?= $dt->format('j') ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th>8:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>9:00</th>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>10:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-busy">Pełne</td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>11:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>12:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                        </tr>
                        <tr>
                            <th>13:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>14:00</th>
                            <td></td>
                            <td></td>
                            <td class="slot-busy">Pełne</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>15:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>16:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>17:00</th>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>18:00</th>
                            <td class="slot-reserved">Twoja</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>19:00</th>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>20:00</th>
                            <td></td>
                            <td class="slot-busy">Pełne</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>21:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="slot-free">Free</td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <th>22:00</th>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
                
            </div>
        </section>

        <section class="treningi" aria-label="Typy treningów">
            <article class="fitness-card">
                <h2>Fitness Grupowe</h2>
                <p>Zajęcia motoryczne i wzmacniające prowadzone przez trenera. Polecane osobom, które wolą energię
                    grupy.</p>
                <div class="card-meta">
                    <span>Limit: 16 osób</span>
                    <a href="./rezerwacja-grupowe.php" class="btn btn-green">Rezerwuj</a>
                </div>
            </article>
            <article class="fitness-card">
                <h2>Trening Indywidualny</h2>
                <p>Sesja 1:1 z trenerem personalnym, skupiona na Twoich celach i monitorowaniu postępów w planie.</p>
                <div class="card-meta">
                    <span>Limit: 1 osoba</span>
                    <a href="./rezerwacja-indywidualne.php" class="btn btn-green">Rezerwuj</a>
                </div>
            </article>
            <article class="fitness-card">
                <h2>Strefa Mobility</h2>
                <p>Regeneracja, mobilnosc i poprawa zakresu ruchu. Najlepiej po ciężkich jednostkach siłowych lub
                    cardio.</p>
                <div class="card-meta">
                    <span>Limit: 10 osób</span>
                    <a href="./rezerwacja-strefa-mobility.php" class="btn btn-green">Rezerwuj</a>
                </div>
            </article>
        </section>
    </main>
</body>

</html>