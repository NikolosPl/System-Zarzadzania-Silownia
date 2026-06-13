<?php
require_once('../config/config.php');

if (!isset($_SESSION['zalogowany']) || $_SESSION['zalogowany'] !== true) {
    header('Location: logowanie.php');
    exit;
}

$id_uzytkownika = (int) ($_SESSION['id_uzytkownika'] ?? 0);
$roleStmt = mysqli_prepare($mysqli, 'SELECT rola FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
mysqli_stmt_bind_param($roleStmt, 'i', $id_uzytkownika);
mysqli_stmt_execute($roleStmt);
$roleRes = mysqli_stmt_get_result($roleStmt);
$roleRow = mysqli_fetch_assoc($roleRes) ?: [];
$role = strtolower(trim((string) ($roleRow['rola'] ?? '')));

$_SESSION['rola'] = $role;

if ($role !== 'admin' && $role !== 'administrator') {
    header('Location: panel-klienta.php');
    exit;
}

$usersCount = 0;
$karnetyCount = 0;
$paymentsCount = 0;

$usersCountRes = mysqli_query($mysqli, 'SELECT COUNT(*) AS c FROM uzytkownicy');
if ($usersCountRes) {
    $usersCount = (int) ((mysqli_fetch_assoc($usersCountRes)['c'] ?? 0));
}

$karnetyCountRes = mysqli_query($mysqli, 'SELECT COUNT(*) AS c FROM karnety');
if ($karnetyCountRes) {
    $karnetyCount = (int) ((mysqli_fetch_assoc($karnetyCountRes)['c'] ?? 0));
}

$paymentsCountRes = mysqli_query($mysqli, 'SELECT COUNT(*) AS c FROM platnosci');
if ($paymentsCountRes) {
    $paymentsCount = (int) ((mysqli_fetch_assoc($paymentsCountRes)['c'] ?? 0));
}
?>
<!doctype html>
<html lang="pl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Panel Admina</title>
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="../style/panel-admina.css" />
    <link rel="stylesheet" href="../style/light-theme.css">
    <script>(function(){var t=localStorage.getItem("theme");if(t==="light")document.documentElement.setAttribute("data-theme","light");})();</script>
</head>

<body>
    <section class="left">
        <h2>Statystyki</h2>
        <div class="stats">
            <div class="stat">
                <h3>Użytkownicy</h3>
                <p><?= $usersCount ?></p>
            </div>

            <div class="stat">
                <h3>Karnety</h3>
                <p><?= $karnetyCount ?></p>
            </div>

            <div class="stat">
                <h3>Płatności</h3>
                <p><?= $paymentsCount ?></p>
            </div>
        </div>

        <div class="admin-side-actions">
            <h3>Szybkie akcje</h3>
            <a href="./panel-klienta.php" class="admin-side-btn">
                <i class="fa-solid fa-user"></i>
                <span>Panel klienta</span>
            </a>
            <a href="./wyloguj.php" class="admin-side-btn admin-side-btn-danger">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Wyloguj</span>
            </a>
            <button class="theme-toggle" id="themeToggle" title="Zmień motyw" style="width:100%;margin-top:8px;">🌙 Motyw</button>
        </div>
    </section>
    <section class="right">
        <div class="titles">
            <h2>Panel Admina</h2>
            <h2>Zarządzanie</h2>
        </div>

        <div class="options-grid">
            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <div class="card-content">
                    <h3>Posty na Blogu</h3>
                    <p>Twórz i edytuj aktualności wyświetlane na stronie głównej.</p>
                </div>
                <a href="./posty.php" class="card-btn">ZARZĄDZAJ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="card-content">
                    <h3>Użytkownicy</h3>
                    <p>Przeglądaj bazę członków, zmieniaj uprawnienia i statusy.</p>
                </div>
                <a href="./admin-users.php" class="card-btn">ZARZĄDZAJ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <div class="card-content">
                    <h3>Płatności</h3>
                    <p>Kontroluj wpłaty za karnety i generuj raporty finansowe.</p>
                </div>
                <a href="./admin-payments.php" class="card-btn">SPRAWDZ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-images"></i>
                </div>
                <div class="card-content">
                    <h3>Galeria Zdjęć</h3>
                    <p>Zarządzaj zdjęciami w galerii. Dodawaj nowe i usuwaj stare.</p>
                </div>
                <a href="./admin-gallery.php" class="card-btn">EDYTUJ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-message"></i>
                </div>
                <div class="card-content">
                    <h3>Historia SMS</h3>
                    <p>
                        Przegladaj logi wyslanych i nieudanych powiadomien SMS dla
                        klientow.
                    </p>
                </div>
                <a href="./sms-log.php" class="card-btn">SPRAWDZ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <img src="../img/logo.png" alt="Logo powiadomien" />
                </div>
                <div class="card-content">
                    <h3>Powiadomienia online</h3>
                    <p>
                        Zarzadzaj i wysylaj szybkie powiadomienia online oraz e-mail do klientow.
                    </p>
                </div>
                <a href="./maile.php" class="card-btn">ZARZĄDZAJ</a>
            </div>

            <div class="option-card">
                <div class="card-icon">
                    <i class="fa-solid fa-database"></i>
                </div>
                <div class="card-content">
                    <h3>Diagnostyka bazy</h3>
                    <p>Sprawdzaj i naprawiaj PRIMARY KEY oraz AUTO_INCREMENT w tabelach systemowych.</p>
                </div>
                <a href="./admin-db-health.php" class="card-btn">SPRAWDZ</a>
            </div>
        </div>
    </section>
    <script>
        (function(){
            var btn=document.getElementById("themeToggle");
            var html=document.documentElement;
            if(!btn)return;
            btn.textContent=html.getAttribute("data-theme")==="light"?"☀️ Motyw":"🌙 Motyw";
            btn.addEventListener("click",function(){
                if(html.getAttribute("data-theme")==="light"){
                    html.removeAttribute("data-theme");
                    localStorage.setItem("theme","dark");
                    btn.textContent="🌙 Motyw";
                }else{
                    html.setAttribute("data-theme","light");
                    localStorage.setItem("theme","light");
                    btn.textContent="☀️ Motyw";
                }
            });
        })();
    </script>
</body>

</html>