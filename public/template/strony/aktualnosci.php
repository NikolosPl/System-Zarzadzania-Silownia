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
    <script>(function(){var t=localStorage.getItem("theme");if(t==="light")document.documentElement.setAttribute("data-theme","light");})();</script>
    <style>
        .mess1{
            font-size: 135%;
        }
    </style>
</head>
<body>
    <?php
    require_once('../config/config.php');
    


    //zdobycie wszystkich 4 postów
    $result = mysqli_query($mysqli, "SELECT id_aktualnosci, tytul, opis, krotki_opis, data_dodania, zdjecie FROM aktualnosci ORDER BY data_dodania DESC LIMIT 4;");
    $posts = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

    //najnowszy post
    $top = $posts[0] ?? null;
    

    //reszta postów
    $rest = array_slice($posts, 1);
    ?>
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
            <div class="nav-icons" style="display:flex;align-items:center;gap:10px;">
                <button class="theme-toggle" id="themeToggle" title="Zmień motyw">🌙</button>
                <a href="logowanie.php"><i class="fa-solid fa-user"></i></a>
            </div>
        </div>
    </nav>

    <main>
        <header class="page-header">
            <div class="container">
                <span class="accent-text">CO NOWEGO?</span>
                <h2>AKTUALNOŚCI</h2>
                <div class="divider"></div>
            </div>
        </header>

        <section class="top-aktualnosci">
            <div class="container">
                <?php if ($top): ?>
                <div class="feature-card">
                    <div class="feature-img">
                        <img src="../stronyimg/<?= htmlspecialchars(basename($top['zdjecie']))?>" alt="Najnowsza aktualność">
                    </div>
                    <div class="feature-text">
                        <span class="accent-text">NAJNOWSZY WPIS</span>
                        <h2><?= htmlspecialchars($top['tytul'])?></h2>
                        <div class="divider"></div>
                        <p><?= htmlspecialchars($top['krotki_opis'])?></p>
                        <a href="wpis.php?id=<?= $top['id_aktualnosci'] ?>" class="btn btn-primary">CZYTAJ WIĘCEJ</a>
                    </div>
                </div>
                <?php else: ?>
                    <p class="message mess1">Brak aktualności do wyświetlenia.</p>
                <?php endif; ?>
            </div>
        </section>
        <?php if (!empty($rest)): ?>
        <section class="bottom-aktualnosci">
            <div class="container">
                <div class="akt-grid">
                    <?php foreach ($rest as $post): ?>
                    <article class="akt-card">
                        <div class="card-img">
                            <img src="../stronyimg/<?= htmlspecialchars(basename($post['zdjecie']))?>" alt="aktualności">
                        </div>
                        <div class="card-content">
                            <h3><?= htmlspecialchars($post['tytul'])?></h3>
                            <p><?= htmlspecialchars($post['krotki_opis'])?></p> 
                            <a href="wpis.php?id=<?= $post['id_aktualnosci'] ?>" class="btn-text">SPRAWDŹ <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </article>
                    <?php endforeach;?>
                </div>
            </div>
        </section>
        <?php endif; ?>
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


