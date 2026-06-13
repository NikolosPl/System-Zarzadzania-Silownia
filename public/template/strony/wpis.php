<?php
require_once('../config/config.php');

$id = (int) ($_GET['id'] ?? 0);
$post = null;

if ($id > 0) {
    $stmt = mysqli_prepare($mysqli, 'SELECT tytul, opis, data_dodania, zdjecie FROM aktualnosci WHERE id_aktualnosci = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            if ($res !== false) {
                $post = mysqli_fetch_assoc($res) ?: null;
            } else {
                // Fallback for environments without mysqlnd: bind results
                mysqli_stmt_bind_result($stmt, $f_tytul, $f_opis, $f_data, $f_zdjecie);
                if (mysqli_stmt_fetch($stmt)) {
                    $post = [
                        'tytul' => $f_tytul,
                        'opis' => $f_opis,
                        'data_dodania' => $f_data,
                        'zdjecie' => $f_zdjecie,
                    ];
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Extra fallback: direct query (shouldn't be necessary but helps debugging)
    if ($post === null) {
        $idEsc = (int) $id;
        $res2 = mysqli_query($mysqli, "SELECT tytul, opis, data_dodania, zdjecie FROM aktualnosci WHERE id_aktualnosci = $idEsc LIMIT 1");
        if ($res2) {
            $post = mysqli_fetch_assoc($res2) ?: null;
        }
    }
}

if (!$post) {
    http_response_code(404);
    die('Nie znaleziono wpisu.');
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Aktualności | Siło - Wnia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../style/aktualnosci-style.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
</head>

<body>
    <nav class="navbar">
        <div class="container nav-flex">
            <a href="menu.html" class="logo">
                SIŁO -<span> WNIA</span>
                <img src="../img/logo.png" alt="logo-hantel">
            </a>
            <ul class="nav-links">
                <li><a href="menu.html">START</a></li>
                <li><a href="aktualnosci.php">AKTUALNOŚCI</a></li>
                <li><a href="galeria.html">GALERIA</a></li>
                <li><a href="kontakt.html">KONTAKT</a></li>
            </ul>
            <div class="nav-icons">
                <a href="logowanie.php"><i class="fa-solid fa-user"></i></a>
            </div>
        </div>
    </nav>

    <main>
        <header class="page-header">
            <div class="container">
                <h2><?= htmlspecialchars($post['tytul']) ?></h2>
                <div class="divider"></div>
                <h3><?= htmlspecialchars($post['data_dodania']) ?></h3>
            </div>
        </header>

        <section class="post-container container">
            <?php if (!empty($post['zdjecie'])): ?>
                <div class="post-image">
                    <img src="../stronyimg/<?= htmlspecialchars(basename($post['zdjecie'])) ?>" alt="<?= htmlspecialchars($post['tytul']) ?>" style="max-width:100%;border-radius:8px;margin-bottom:16px;">
                </div>
            <?php endif; ?>
            <div class="post-text">
                <p><?= htmlspecialchars($post['opis']) ?></p>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer-grid">
            <div class="footer-info">
                <h3>SIŁO -<span> WNIA</span></h3>
                <p>Najlepszy sprzęt i profesjonalna kadra w Poznaniu.</p>
            </div>
            <div class="footer-social">
                <h4>OBSERWUJ NAS</h4>
                <div class="social-icons">
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-tiktok"></i></a>
                </div>
            </div>
        </div>
        <div class="copyright">
            <p>© Siło -<span> Wnia</span></p>
        </div>
    </footer>
    <?php mysqli_close($mysqli); ?>
</body>

</html>