<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');

$sukces = false;
$blad = '';
$imie = '';
$nazwisko = '';
$email = '';

if (isset($_GET['sukces']) && $_GET['sukces'] === '1') {
    $sukces = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_rate_limit_enforce('register', 5, 900);
    csrf_require();

    $imie = trim($_POST['imie'] ?? '');
    $nazwisko = trim($_POST['nazwisko'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $haslo = $_POST['haslo'] ?? '';
    $phaslo = $_POST['phaslo'] ?? '';
    $data_rejestracji = date('Y-m-d');

    if (!preg_match('/^[a-zA-ZąćęłńóśźżĄĆĘŁŃÓŚŹŻ]+$/u', $imie)) {
        $blad = 'Imię może zawierać tylko litery!';
    } elseif (strlen($imie) < 2 || strlen($imie) > 50) {
        $blad = 'Imię musi mieć od 2 do 50 znaków!';
    } elseif (!preg_match('/^[a-zA-ZąćęłńóśźżĄĆĘŁŃÓŚŹŻ]+$/u', $nazwisko)) {
        $blad = 'Nazwisko może zawierać tylko litery!';
    } elseif (strlen($nazwisko) < 2 || strlen($nazwisko) > 50) {
        $blad = 'Nazwisko musi mieć od 2 do 50 znaków!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $blad = 'Podaj poprawny adres email!';
    } elseif (strlen($haslo) < 8) {
        $blad = 'Hasło musi mieć co najmniej 8 znaków!';
    } elseif ($haslo !== $phaslo) {
        $blad = 'Hasła nie są identyczne!';
    } else {
        $zapytanie = mysqli_prepare($mysqli, 'SELECT id_uzytkownika FROM uzytkownicy WHERE email = ?');
        mysqli_stmt_bind_param($zapytanie, 's', $email);
        mysqli_stmt_execute($zapytanie);
        $result = mysqli_stmt_get_result($zapytanie);

        if (mysqli_num_rows($result) > 0) {
            $blad = 'Email już istnieje';
        } else {
            $hasloszyfr = password_hash($haslo, PASSWORD_BCRYPT);
            $zapytanie2 = mysqli_prepare($mysqli, 'INSERT INTO uzytkownicy (imie, nazwisko, email, haslo, data_utworzenia) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($zapytanie2, 'sssss', $imie, $nazwisko, $email, $hasloszyfr, $data_rejestracji);

            if (mysqli_stmt_execute($zapytanie2)) {
                $newUserId = (int) mysqli_insert_id($mysqli);

                if ($newUserId > 0) {
                    require_once __DIR__ . '/../config/audit_log.php';
                    app_audit_log(
                        $mysqli,
                        $newUserId,
                        'create',
                        'uzytkownicy',
                        (string) $newUserId,
                        null,
                        json_encode(['imie' => $imie, 'nazwisko' => $nazwisko, 'email' => $email], JSON_UNESCAPED_UNICODE)
                    );
                }

                header('Location: rejestracja.php?sukces=1');
                exit();
            }

            $blad = 'Rejestracja nieudana. Proszę spróbować ponownie';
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
    <title>Rejestracja | Siłownia</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style/rejestracja.css" />
    <link rel="stylesheet" href="../style/light-theme.css">
    <script>(function(){var t=localStorage.getItem("theme");if(t==="light")document.documentElement.setAttribute("data-theme","light");})();</script>
</head>

<body>
    <main class="auth-page">
        <section class="auth-card">
            <a class="brand" href="menu.html" aria-label="Wróć do strony głównej">
                <img class="logo" src="../img/logo.png" alt="Logo siłowni">
                <h1 class="nazwa">SIŁO - <span>WNIA</span></h1>
            </a>

            <header class="auth-header">
                <p class="badge">Nowe konto</p>
                <h2>Utwórz konto</h2>
                <p class="subtitle">Dołącz do klubu i zyskaj szybki dostęp do karnetów online.</p>
            </header>

            <form action="" method="POST" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <label for="imie">
                    <span>Imię</span>
                    <input type="text" id="imie" name="imie" placeholder="Jan"
                        value="<?= htmlspecialchars($imie ?? '') ?>" autocomplete="given-name" required>
                </label>
                <label for="nazwisko">
                    <span>Nazwisko</span>
                    <input type="text" id="nazwisko" name="nazwisko" placeholder="Nowak"
                        value="<?= htmlspecialchars($nazwisko ?? '') ?>" autocomplete="family-name" required>
                </label>
                <label for="email">
                    <span>Email</span>
                    <input type="email" id="email" name="email" placeholder="jan.nowak@email.com"
                        value="<?= htmlspecialchars($email ?? '') ?>" autocomplete="email" required>
                </label>
                <label for="haslo">
                    <span>Hasło</span>
                    <input type="password" id="haslo" name="haslo" placeholder="Minimum 8 znaków"
                        autocomplete="new-password" required>
                </label>
                <label for="phaslo">
                    <span>Powtórz hasło</span>
                    <input type="password" id="phaslo" name="phaslo" placeholder="Wpisz hasło ponownie"
                        autocomplete="new-password" required>
                </label>

                <?php if ($blad): ?>
                    <p class="alert error"><?= htmlspecialchars($blad) ?></p>
                <?php endif; ?>

                <?php if ($sukces): ?>
                    <p class="alert success">Konto zostało utworzone. Możesz się teraz zalogować.</p>
                <?php endif; ?>

                <button type="submit" class="subbtn">Stwórz konto</button>
            </form>

            <div class="konto">
                <p>Masz już konto?</p>
                <a class="logbtn" href="logowanie.php">Zaloguj się</a>
            </div>

            <a class="back-link" href="menu.html">Powrót do strony głównej</a>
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


