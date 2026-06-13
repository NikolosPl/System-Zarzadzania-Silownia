<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');

if (isset($_SESSION['zalogowany']) && $_SESSION['zalogowany'] === true) {
    $sessionRole = strtolower(trim((string) ($_SESSION['rola'] ?? '')));
    if ($sessionRole === 'admin' || $sessionRole === 'administrator') {
        header('Location: panel-admina.php');
    } else {
        header('Location: panel-klienta.php');
    }
    exit;
}

$blad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('login', 8, 600);
    csrf_require();

    $email = trim($_POST['email'] ?? '');
    $haslo = $_POST['haslo'] ?? '';

    if ($email === '' || $haslo === '') {
        $blad = 'Email lub hasło niepoprawne';
    } else {
        $zapytanie = mysqli_prepare($mysqli, 'SELECT id_uzytkownika, imie, nazwisko, email, haslo, rola FROM uzytkownicy WHERE email = ? LIMIT 1');

        if ($zapytanie) {
            mysqli_stmt_bind_param($zapytanie, 's', $email);
            mysqli_stmt_execute($zapytanie);
            $wynik = mysqli_stmt_get_result($zapytanie);
            $user = mysqli_fetch_assoc($wynik);

            if ($user && password_verify($haslo, $user['haslo'])) {
                cookies_regenerate_after_login();
                $_SESSION['zalogowany'] = true;
                $_SESSION['id_uzytkownika'] = (int) $user['id_uzytkownika'];
                $_SESSION['user_id'] = (int) $user['id_uzytkownika'];
                $_SESSION['imie'] = $user['imie'];
                $role = strtolower(trim((string) ($user['rola'] ?? '')));
                $_SESSION['rola'] = $role;

                if ($role === 'admin' || $role === 'administrator') {
                    header('Location: panel-admina.php');
                } else {
                    header('Location: panel-klienta.php');
                }
                exit;
            }

            $blad = 'Email lub hasło niepoprawne';
        } else {
            $blad = 'Wystąpił błąd podczas logowania';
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
    <title>Logowanie | Siłownia</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style/logowanie.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script>(function(){var t=localStorage.getItem("theme");if(t==="light")document.documentElement.setAttribute("data-theme","light");})();</script>
    <style>
        .t1{
            font-size: 100%;
        }
    </style>
</head>

<body>
    <main class="auth-page">
        <section class="auth-card">
            <a class="brand" href="menu.html" aria-label="Wróć do strony głównej">
                <img class="logo" src="../img/logo.png" alt="Logo siłowni">
                <h1 class="nazwa">SIŁO - <span>WNIA</span></h1>
            </a>

            <header class="auth-header">
                <p class="badge">Panel klienta</p>
                <h2>Zaloguj się</h2>
                <p class="subtitle t1">Wpisz swoje dane, aby przejść do karnetów i płatności.</p>
            </header>

            <form action="" method="POST" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <label for="email">
                    <span>Email</span>
                    <input type="email" id="email" name="email" placeholder="jan.nowak@email.com"
                        value="<?= htmlspecialchars($email ?? '') ?>" autocomplete="email" required>
                </label>
                <label for="haslo">
                    <span>Hasło</span>
                    <input type="password" id="haslo" name="haslo" placeholder="Wpisz hasło"
                        autocomplete="current-password" required>
                </label>

                <?php if ($blad !== ''): ?>
                    <p class="alert error"><?= htmlspecialchars($blad) ?></p>
                <?php endif; ?>

                <button type="submit" class="subbtn">Zaloguj się</button>
            </form>

            <div class="konto">
                <p class="t1">Nie masz jeszcze konta?</p>
                <a class="logbtn" href="rejestracja.php">Stwórz konto</a>
            </div>

            <a class="back-link t1" href="menu.html">Powrót do strony głównej</a>
            <div style="text-align:center;margin-top:12px;">
                <button class="theme-toggle" id="themeToggle" title="Zmień motyw">🌙</button>
            </div>
        </section>
    </main>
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


