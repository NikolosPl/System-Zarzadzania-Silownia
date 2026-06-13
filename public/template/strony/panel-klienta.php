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

@mysqli_query($mysqli, "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_sms TINYINT(1) NOT NULL DEFAULT 0");
maybe_send_membership_sms_notifications($mysqli, (int) $id_uzytkownika);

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

// aktywny karnet (ostatni wygasający) - próbujemy użyć dat przechowywanych per użytkownik, ale obsługujemy brak kolumn
$karnet = null;
$colsExist = false;
$colCheck = mysqli_query($mysqli, "SHOW COLUMNS FROM `uzytkownicy_karnety` LIKE 'data_poczatkowa'");
if ($colCheck && mysqli_num_rows($colCheck) > 0) {
  $colsExist = true;
}

if ($colsExist) {
  $karnetStmt = mysqli_prepare($mysqli, 'SELECT k.*, uk.data_poczatkowa, uk.data_koncowa FROM karnety k JOIN uzytkownicy_karnety uk ON uk.id_karnety = k.id_karnetu WHERE uk.id_uzytkownicy = ? ORDER BY uk.data_koncowa DESC LIMIT 1');
  mysqli_stmt_bind_param($karnetStmt, 'i', $id_uzytkownika);
  mysqli_stmt_execute($karnetStmt);
  $karnetResult = mysqli_stmt_get_result($karnetStmt);
  $karnet = mysqli_fetch_assoc($karnetResult);
} else {
  // fallback do wcześniejszego zapytania (jeżeli kolumny nie istnieją)
  $karnetStmt = mysqli_prepare($mysqli, 'SELECT k.* FROM karnety k JOIN uzytkownicy_karnety uk ON uk.id_karnety = k.id_karnetu WHERE uk.id_uzytkownicy = ? ORDER BY k.data_koncowa DESC LIMIT 1');
  mysqli_stmt_bind_param($karnetStmt, 'i', $id_uzytkownika);
  mysqli_stmt_execute($karnetStmt);
  $karnetResult = mysqli_stmt_get_result($karnetStmt);
  $karnet = mysqli_fetch_assoc($karnetResult);
}

// Jeżeli nadal brak karnetu, sprawdź ostatnią pomyślną płatność i utwórz wpis (fallback gdy webhook nie zadziałał)
if (!$karnet) {
  $payStmt = mysqli_prepare($mysqli, "SELECT id_karnetu FROM platnosci WHERE id_uzytkownika = ? AND status = 'sukces' ORDER BY data_platnosci DESC LIMIT 1");
  if ($payStmt) {
    mysqli_stmt_bind_param($payStmt, 'i', $id_uzytkownika);
    mysqli_stmt_execute($payStmt);
    $payRes = mysqli_stmt_get_result($payStmt);
    $payRow = mysqli_fetch_assoc($payRes);
    if ($payRow && !empty($payRow['id_karnetu'])) {
      $foundKarnetId = (int) $payRow['id_karnetu'];

      // ensure columns exist
      $colCheck2 = mysqli_query($mysqli, "SHOW COLUMNS FROM `uzytkownicy_karnety` LIKE 'data_poczatkowa'");
      if (!($colCheck2 && mysqli_num_rows($colCheck2) > 0)) {
        @mysqli_query($mysqli, "ALTER TABLE uzytkownicy_karnety ADD COLUMN data_poczatkowa DATETIME NULL, ADD COLUMN data_koncowa DATETIME NULL");
      }

      $kStmt = mysqli_prepare($mysqli, "SELECT typ FROM karnety WHERE id_karnetu = ?");
      mysqli_stmt_bind_param($kStmt, 'i', $foundKarnetId);
      mysqli_stmt_execute($kStmt);
      $kRes = mysqli_stmt_get_result($kStmt);
      $krow = mysqli_fetch_assoc($kRes);
      $typ = mb_strtolower($krow['typ'] ?? '', 'UTF-8');

      $startDate = new DateTime('now');
      $endDate = clone $startDate;
      if (preg_match('/(\d+)\s*miesi(?:ąc|ace)/u', $typ, $m)) {
        $months = (int) $m[1];
        $endDate->modify("+{$months} months");
      } elseif (strpos($typ, 'weekend') !== false) {
        $endDate->modify('+2 days');
      } else {
        $endDate->modify('+30 days');
      }

      $startStr = $startDate->format('Y-m-d H:i:s');
      $endStr = $endDate->format('Y-m-d H:i:s');

      $ins = mysqli_prepare($mysqli, "INSERT INTO uzytkownicy_karnety (id_uzytkownicy, id_karnety, data_poczatkowa, data_koncowa) VALUES (?, ?, ?, ?)");
      mysqli_stmt_bind_param($ins, 'iiss', $id_uzytkownika, $foundKarnetId, $startStr, $endStr);
      mysqli_stmt_execute($ins);

      // re-fetch karnet
      $karnetStmt = mysqli_prepare($mysqli, 'SELECT k.*, uk.data_poczatkowa, uk.data_koncowa FROM karnety k JOIN uzytkownicy_karnety uk ON uk.id_karnety = k.id_karnetu WHERE uk.id_uzytkownicy = ? ORDER BY uk.data_koncowa DESC LIMIT 1');
      mysqli_stmt_bind_param($karnetStmt, 'i', $id_uzytkownika);
      mysqli_stmt_execute($karnetStmt);
      $karnetResult = mysqli_stmt_get_result($karnetStmt);
      $karnet = mysqli_fetch_assoc($karnetResult);
    }
  }
}

$daysLeft = null;
$passProgress = 0;
$totalDays = null;
if ($karnet && $karnet['data_poczatkowa'] && $karnet['data_koncowa']) {
  $now = new DateTime('today');
  $start = new DateTime($karnet['data_poczatkowa']);
  $end = new DateTime($karnet['data_koncowa']);

  if ($end < $now) {
    $daysLeft = 0;
  } else {
    $daysLeft = (int) $now->diff($end)->days;
  }

  $totalDays = (int) $start->diff($end)->days;
  $usedDays = max(0, min($totalDays, (int) $start->diff($now)->days));
  $passProgress = $totalDays > 0 ? min(100, (int) (($usedDays / $totalDays) * 100)) : 0;
}

// historia płatności
$paymentsStmt = mysqli_prepare($mysqli, 'SELECT p.*, k.typ FROM platnosci p JOIN karnety k ON k.id_karnetu = p.id_karnetu WHERE p.id_uzytkownika = ? ORDER BY p.data_platnosci DESC LIMIT 10');
mysqli_stmt_bind_param($paymentsStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($paymentsStmt);
$paymentsResult = mysqli_stmt_get_result($paymentsStmt);
$payments = mysqli_fetch_all($paymentsResult, MYSQLI_ASSOC);

// dostępne karnety do kupienia
$allKarnetyResult = mysqli_query($mysqli, 'SELECT * FROM karnety ORDER BY cena ASC');
$availableKarnety = mysqli_fetch_all($allKarnetyResult, MYSQLI_ASSOC);

// wydajność płatności z bazy
$currentYear = date('Y');
$currentMonth = date('m');
$visitCountStmt = mysqli_prepare($mysqli, 'SELECT COUNT(*) AS c FROM platnosci WHERE id_uzytkownika = ? AND status = "sukces" AND YEAR(data_platnosci) = ? AND MONTH(data_platnosci) = ?');
mysqli_stmt_bind_param($visitCountStmt, 'iss', $id_uzytkownika, $currentYear, $currentMonth);
mysqli_stmt_execute($visitCountStmt);
$visitCountResult = mysqli_stmt_get_result($visitCountStmt);
$row = mysqli_fetch_assoc($visitCountResult);
$visitedThisMonth = (int) $row['c'];

// średnia długość wizyty w min (brak tabeli wizyty -> przybliżenie z opisu karnetu)
$averageVisitLength = $karnet ? 75 : 0;

// historia aktywności na bazie płatności
$activityLog = [];
$activityStmt = mysqli_prepare($mysqli, 'SELECT p.*, k.typ FROM platnosci p JOIN karnety k ON k.id_karnetu = p.id_karnetu WHERE p.id_uzytkownika = ? ORDER BY p.data_platnosci DESC LIMIT 5');
mysqli_stmt_bind_param($activityStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($activityStmt);
$activityResult = mysqli_stmt_get_result($activityStmt);
foreach (mysqli_fetch_all($activityResult, MYSQLI_ASSOC) as $act) {
  $activityLog[] = [
    'text' => 'Płatność: ' . $act['typ'],
    'area' => ucfirst($act['status']),
    'when' => date('d.m.Y', strtotime($act['data_platnosci'])),
    'time' => date('H:i', strtotime($act['data_platnosci'])),
  ];
}

// Powiadomienia (globalne + użytkownika)
$notifications = [];
$notificationStmt = mysqli_prepare($mysqli, 'SELECT * FROM powiadomienia WHERE id_uzytkownika = ? OR id_uzytkownika IS NULL ORDER BY data_dodania DESC LIMIT 5');
mysqli_stmt_bind_param($notificationStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($notificationStmt);
$notifResult = mysqli_stmt_get_result($notificationStmt);
$notifications = mysqli_fetch_all($notifResult, MYSQLI_ASSOC);

$activeDays = $daysLeft !== null ? ($totalDays - $daysLeft) : 0;
$notificationCount = count($notifications);
$displayName = trim((string) ($user['imie'] ?? '')) !== '' ? $user['imie'] : ($user['email'] ?? 'Użytkownik');

$monthsPl = [1 => 'stycznia', 2 => 'lutego', 3 => 'marca', 4 => 'kwietnia', 5 => 'maja', 6 => 'czerwca', 7 => 'lipca', 8 => 'sierpnia', 9 => 'września', 10 => 'października', 11 => 'listopada', 12 => 'grudnia'];
$daysPl = ['Niedziela', 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota'];
$dayName = $daysPl[(int) date('w')];
$monthName = $monthsPl[(int) date('n')] ?? '';
$todayLabel = $dayName . ', ' . date('j') . ' ' . $monthName . ' ' . date('Y');

$karnetTitle = $karnet['typ'] ?? 'Brak aktywnego karnetu';
$karnetDescription = $karnet ? 'Karnet aktywny i gotowy do użycia' : 'Kup karnet, aby aktywować dostęp';
$statusBadge = ($daysLeft !== null && $daysLeft > 0) ? 'Aktywny' : (($karnet && $daysLeft === 0) ? 'Wygasł' : 'Brak');
$statusClass = ($daysLeft !== null && $daysLeft > 0) ? 'paid' : (($karnet && $daysLeft === 0) ? 'pending' : 'pending');

$periodStart = !empty($karnet['data_poczatkowa']) ? date('d.m.Y', strtotime((string) $karnet['data_poczatkowa'])) : '-';
$periodEnd = !empty($karnet['data_koncowa']) ? date('d.m.Y', strtotime((string) $karnet['data_koncowa'])) : '-';

?>
<!DOCTYPE html>
<html lang="pl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="../img/logo.png" />
  <title>Siłownia – Panel Klienta</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="../style/light-theme.css">
  <link rel="stylesheet" href="../style/panel-klienta.css">
  <script>(function(){var t=localStorage.getItem("theme");if(t==="light")document.documentElement.setAttribute("data-theme","light");})();</script>
  <style>
    .t1{
        font-size: 120%;
    }
  </style>
</head>

<body>

  <nav>
    <img class="nav-logo" src="../img/logo.png" alt="Logo siłowni">

    <ul class="nav-links">
      <li><a href="#powiadomienia" class="top-nav-link" data-section="powiadomienia">Aktualności</a></li>
      <li><a href="#profil" class="top-nav-link" data-section="profil">Informacje</a></li>
      <li><a href="kontakt.html" class="top-nav-link">Kontakt</a></li>
    </ul>

    <div class="nav-user">
      <button class="theme-toggle" id="themeToggle" title="Zmień motyw">🌙</button>
      <a href="profil.php" aria-label="Przejdź do mojego profilu">
        <?php if ($hasAvatar): ?>
          <img class="nav-user-img" src="<?= htmlspecialchars($avatarPath) ?>" alt="Zdjęcie profilowe użytkownika">
        <?php else: ?>
          <span class="nav-user-initials"><?= htmlspecialchars($userInitials) ?></span>
        <?php endif; ?>
      </a>
      <a href="profil.php"
        style="font-weight:600; color:inherit; text-decoration:none;"><?= htmlspecialchars($user['imie'] ?: $user['email']) ?></a>
    </div>
  </nav>


  <div class="page">


    <sidebar>
      <div class="sidebar-section">
        <p class="sidebar-label">Panel Klienta</p>

        <a href="#pulpit" class="sidebar-item active" data-section="pulpit">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
          </svg>
          Pulpit
        </a>

        <a href="#moj-karnet" class="sidebar-item" data-section="moj-karnet">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 12V22H4V12" />
            <path d="M22 7H2v5h20V7z" />
            <path d="M12 22V7" />
            <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z" />
            <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" />
          </svg>
          Mój Karnet
        </a>

        <a href="#platnosci" class="sidebar-item" data-section="platnosci">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="2" y="7" width="20" height="14" rx="2" />
            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
          </svg>
          Płatności
        </a>

        <a href="#aktywnosc" class="sidebar-item" data-section="aktywnosc">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 20V10" />
            <path d="M12 20V4" />
            <path d="M6 20v-6" />
          </svg>
          Aktywność
        </a>

        <a href="#powiadomienia" class="sidebar-item" data-section="powiadomienia">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
          </svg>
          Powiadomienia
          <span
            style="margin-left:auto;background:var(--green);color:#000;font-size:10px;font-weight:800;padding:2px 7px;border-radius:99px;"><?= $notificationCount ?></span>
        </a>

        <a href="rezerwacja-grupowe.php" class="sidebar-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 9l6 6 6-6" />
            <rect x="3" y="4" width="18" height="15" rx="2" ry="2" />
          </svg>
          Rezerwacja Grupowa
        </a>
      </div>

      <a href="#profil" class="sidebar-item" data-section="profil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
          <circle cx="12" cy="7" r="4" />
        </svg>
        Mój Profil
      </a>
      <?php if ($isAdminUser): ?>
        <a href="panel-admina.php" class="sidebar-item sidebar-item-admin">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 21h18" />
            <path d="M5 21V7l7-4 7 4v14" />
            <path d="M9 12h6" />
          </svg>
          Panel Admina
        </a>
      <?php endif; ?>
      <a href="wyloguj.php" class="sidebar-item" style="color:#e55;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
          <polyline points="16 17 21 12 16 7" />
          <line x1="21" y1="12" x2="9" y2="12" />
        </svg>
        Wyloguj
      </a>
    </sidebar>


    <main>

      <div id="pulpit" class="page-header anchor-section">
        <h1>Witaj, <span><?= htmlspecialchars($displayName) ?></span></h1>
        <p><?= htmlspecialchars($todayLabel) ?> - Czas na trening!</p>
      </div>


      <div class="stats-row">
        <div class="stat-card">
          <p class="stat-label">Dni z karnetem</p>
          <div class="stat-value"><?= max(0, (int) $activeDays) ?></div>
          <p class="stat-sub"><?= $karnet ? 'Aktywny karnet' : 'Brak aktywnego karnetu' ?></p>
        </div>
        <div class="stat-card">
          <p class="stat-label">Wizyty w miesiącu</p>
          <div class="stat-value"><?= (int) $visitedThisMonth ?></div>
          <p class="stat-sub">Na podstawie udanych płatności</p>
        </div>
        <div class="stat-card">
          <p class="stat-label">Śr. długość wizyty</p>
          <div class="stat-value"><?= (int) $averageVisitLength ?><span
              style="font-size:32px;color:var(--muted)">min</span></div>
          <p class="stat-sub">Szacowana wartość</p>
        </div>
      </div>


      <p id="moj-karnet" class="section-title anchor-section">Mój Karnet</p>
      <div class="karnet-card">
        <div class="karnet-info">
          <h3><?= htmlspecialchars($karnetTitle) ?></h3>
          <p><?= htmlspecialchars($karnetDescription) ?></p>
          <div class="karnet-badge"><?= htmlspecialchars($statusBadge) ?></div>
        </div>

        <div class="progress-bar-wrap">
          <div class="pb-label">
            <span>Postęp karnetu</span>
            <span><?= $daysLeft !== null ? (int) $daysLeft . ' dni zostało' : 'Brak danych' ?></span>
          </div>
          <div class="pb">
            <div class="pb-inner" style="width: <?= max(0, min(100, (int) $passProgress)) ?>%;"></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--muted);margin-top:6px;">
            <span><?= htmlspecialchars($periodStart) ?></span><span><?= htmlspecialchars($periodEnd) ?></span>
          </div>
          <a class="btn btn-green"
            href="platnosc.php<?= !empty($karnet['id_karnetu']) ? '?id_karnetu=' . (int) $karnet['id_karnetu'] : '' ?>"
            style="margin-top:16px;font-size:12px;padding:9px 20px;display:inline-flex;">Odnów karnet</a>
        </div>

        <div class="karnet-days">
          <div class="big"><?= $daysLeft !== null ? (int) $daysLeft : '-' ?></div>
          <div class="label">Dni pozostało</div>
        </div>
      </div>


      <div class="two-col">

        <div id="aktywnosc" class="info-card anchor-section">
          <h4>Ostatnia Aktywność</h4>
          <div class="activity-list">
            <?php if (empty($activityLog)): ?>
              <div class="activity-item">
                <div class="activity-dot old"></div>
                <div class="activity-text t1">Brak aktywności<small>Brak ostatnich wpisów</small></div>
                <span class="activity-time">--:--</span>
              </div>
            <?php else: ?>
              <?php foreach ($activityLog as $idx => $act): ?>
                <div class="activity-item">
                  <div class="activity-dot <?= $idx > 1 ? 'old' : '' ?>"></div>
                  <div class="activity-text">
                    <?= htmlspecialchars($act['text']) ?><small><?= htmlspecialchars($act['area']) ?> ·
                      <?= htmlspecialchars($act['when']) ?></small>
                  </div>
                  <span class="activity-time"><?= htmlspecialchars($act['time']) ?></span>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div id="platnosci" class="info-card anchor-section">
          <h4>Historia Płatności</h4>
          <?php if (empty($payments)): ?>
            <div class="payment-row">
              <div>
                <div class="name t1">Brak płatności</div>
                <div class="date">--</div>
              </div>
              <span class="status-badge pending">Brak</span>
              <div class="amount">0 zł</div>
            </div>
          <?php else: ?>
            <?php foreach ($payments as $payment): ?>
              <?php
              $pStatus = (string) ($payment['status'] ?? 'oczekujaca');
              $badgeClass = $pStatus === 'sukces' ? 'paid' : ($pStatus === 'odrzucona' ? 'pending' : 'pending');
              $badgeText = $pStatus === 'sukces' ? 'Opłacony' : ($pStatus === 'odrzucona' ? 'Odrzucony' : 'Oczekujący');
              ?>
              <div class="payment-row">
                <div>
                  <div class="name"><?= htmlspecialchars($payment['typ'] ?? 'Karnet') ?></div>
                  <div class="date">
                    <?= htmlspecialchars(date('d.m.Y H:i', strtotime((string) $payment['data_platnosci']))) ?>
                  </div>
                </div>
                <span class="status-badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                <div class="amount"><?= number_format((float) ($payment['kwota'] ?? 0), 2, ',', ' ') ?> zł</div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
          <div style="margin-top:16px;">
            <a class="btn btn-outline" href="platnosc.php" style="width:100%;justify-content:center;display:flex;">Kup
              kolejny karnet</a>
          </div>
        </div>

      </div>


      <div id="powiadomienia" class="info-card anchor-section" style="margin-bottom:40px;">
        <h4>Powiadomienia</h4>
        <?php if (empty($notifications)): ?>
          <div class="notif-item">
            <div class="notif-icon">
              <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke-width="2" />
                <line x1="12" y1="8" x2="12" y2="12" stroke-width="2" stroke-linecap="round" />
                <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2" stroke-linecap="round" />
              </svg>
            </div>
            <div class="notif-body">
              <div class="title">Brak powiadomień</div>
              <div class="desc">Gdy pojawią się nowe informacje, zobaczysz je tutaj.</div>
            </div>
            <span class="notif-time">--</span>
          </div>
        <?php else: ?>
          <?php foreach ($notifications as $notif): ?>
            <div class="notif-item">
              <div class="notif-icon">
                <svg viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="10" stroke-width="2" />
                  <line x1="12" y1="8" x2="12" y2="12" stroke-width="2" stroke-linecap="round" />
                  <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2" stroke-linecap="round" />
                </svg>
              </div>
              <div class="notif-body">
                <div class="title"><?= htmlspecialchars($notif['tytul'] ?? 'Powiadomienie') ?></div>
                <div class="desc"><?= htmlspecialchars($notif['tresc'] ?? '') ?></div>
              </div>
              <span
                class="notif-time"><?= htmlspecialchars(date('d.m.Y', strtotime((string) ($notif['data_dodania'] ?? 'now')))) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

      </div>

      <div id="profil" class="info-card anchor-section" style="margin-bottom:40px;">
        <h4>Mój Profil</h4>
        <div class="payment-row">
          <div>
            <div class="name">Imię i nazwisko</div>
            <div class="date">
              <?= htmlspecialchars(trim((string) ($user['imie'] ?? '') . ' ' . (string) ($user['nazwisko'] ?? ''))) ?: 'Brak danych' ?>
            </div>
          </div>
          <div class="amount" style="font-size:16px;"><?= htmlspecialchars($userInitials) ?></div>
        </div>
        <div class="payment-row">
          <div>
            <div class="name">E-mail</div>
            <div class="date"><?= htmlspecialchars((string) ($user['email'] ?? 'Brak danych')) ?></div>
          </div>
          <a class="btn btn-outline" href="kontakt.html" style="text-decoration:none;">Kontakt</a>
        </div>
      </div>

    </main>
  </div>

  <script src="../js/panel-klienta.js"></script>
  <script>
    (function(){
        var btn=document.getElementById("themeToggle");
        var html=document.documentElement;
        if(!btn)return;
        btn.textContent=html.getAttribute("data-theme")==="light"?"☀️":"🌙";
        btn.addEventListener("click",function(){
            if(html.getAttribute("data-theme")==="light"){
                html.removeAttribute("data-theme");
                localStorage.setItem("theme","dark");
                btn.textContent="🌙";
            }else{
                html.setAttribute("data-theme","light");
                localStorage.setItem("theme","light");
                btn.textContent="☀️";
            }
        });
    })();
  </script>
</body>

</html>