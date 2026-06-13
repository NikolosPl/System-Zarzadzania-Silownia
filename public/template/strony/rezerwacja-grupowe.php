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

// Handle group reservation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['data']) && isset($_POST['godzina'])) {
    $data = trim($_POST['data'] ?? '');
    $godzina = trim($_POST['godzina'] ?? '');
    
    if ($data && $godzina) {
      // Convert date format DD-MM to YYYY-MM-DD HH:MM:SS
      $today = new DateTime();
      $rok = $today->format('Y');
      $parts = explode('-', $data);
      
      if (count($parts) === 2) {
        $dzien = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
        $miesiac = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
        $termin = "$rok-$miesiac-$dzien $godzina:00";
        
        // Insert into database
        $nazwa = 'Rezerwacja Grupowa';
        $liczba_miejsc = 1;
        $stmt = mysqli_prepare($mysqli, "INSERT INTO rezerwacje (id_uzytkownika, nazwa_rezerwacji, termin, liczba_miejsc, status, data_utworzenia) VALUES (?, ?, ?, ?, 'aktywna', NOW())");
        
        if ($stmt) {
          mysqli_stmt_bind_param($stmt, 'issi', $id_uzytkownika, $nazwa, $termin, $liczba_miejsc);
          if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: sukces.php?type=rezerwacja_grupowa');
            exit;
          }
          mysqli_stmt_close($stmt);
        }
      }
    }
  }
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Bebas+Neue&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style/rezerwacja-grupowe.css">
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
            <img class="nav-user-img" src="<?= htmlspecialchars($avatarPath) ?>" alt="Zdjęcie profilowe użytkownika">
            <?php else: ?>
            <span class="nav-user-initials"><?= htmlspecialchars($userInitials) ?></span>
            <?php endif; ?>
        </a>
        <a href="profil.php"
            style="margin-left:8px; font-weight:600; color:inherit; text-decoration:none;"><?= htmlspecialchars($user['imie'] ?: $user['email']) ?></a>
        </div>
    </nav>
    <main>
            <section class="grafik" id="harmonogram">
            <div class="section-head">
                <?php
                $today     = new DateTime();
                $dayOfWeek = (int) $today->format('N');
                $monday    = (clone $today)->modify('-' . ($dayOfWeek - 1) . ' days');

                $miesiace = [
                    1  => 'Styczeń',   2  => 'Luty',      3  => 'Marzec',
                    4  => 'Kwiecień',  5  => 'Maj',        6  => 'Czerwiec',
                    7  => 'Lipiec',    8  => 'Sierpień',   9  => 'Wrzesień',
                    10 => 'Październik', 11 => 'Listopad', 12 => 'Grudzień',
                ];

                $miesiac = $miesiace[(int) $today->format('n')];
                $rok     = $today->format('Y');
                ?>
                <h2 class="grafik-miesiac"><?= $miesiac ?> <?= $rok ?></h2>
                <h2 class="grafik-tytul">Wybierz dzień i godzinę</h2>
                <div>

                    <?php
                if($isAdminUser){
                    echo '<a href="panel-admina.php" class="btn btn-outline">Panel Admina</a>';
                    }
                    ?>
                <a href="panel-klienta.php" class="btn btn-outline">Wróć do panelu</a>
            </div>

            </div>

            <div class="table-wrap">
                <table>
                    <?php
                    $today     = new DateTime();
                    $dayOfWeek = (int) $today->format('N');
                    $monday    = (clone $today)->modify('-' . ($dayOfWeek - 1) . ' days');

                    $days = ['Poniedziałek','Wtorek','Środa','Czwartek','Piątek','Sobota','Niedziela'];
                    ?>

                    <thead>
                    <tr>
                        <th class="corner-cell" rowspan="2" scope="col" aria-label="Godziny"></th>
                        <?php foreach ($days as $i => $name):
                        $dt      = (clone $monday)->modify("+{$i} days");
                        $isToday = $dt->format('Y-m-d') === $today->format('Y-m-d'); ?>
                        <th <?= $isToday ? 'class="active"' : '' ?>>
                            <?= htmlspecialchars($name) ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <?php foreach ($days as $i => $name):
                        $dt      = (clone $monday)->modify("+{$i} days");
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
            <div class="section-foot">
                <div class="section-foot-content">
                    <h3 id="date-display">Rezerwacja Grupowa</h3>
                </div>
                <div class="section-foot-content">
                    <h3 id="time-display">Wybrano godzinę: -</h3>
                </div>
                <div class="section-foot-content">
                    <button class="btn btn-outline btn-rezerwacja" type="button">Zatwierdź rezerwację</button>
                </div>
            </div>
        </section>
    </main>
    <script src="../js/rezerwacja-grupowe.js"></script>
</body>
</html>