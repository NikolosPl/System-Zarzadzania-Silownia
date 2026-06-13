<?php
require_once('../config/config.php');

if (!isset($_SESSION['zalogowany']) || $_SESSION['zalogowany'] !== true || !isset($_SESSION['id_uzytkownika'])) {
  header('Location: logowanie.php');
  exit;
}

$id_karnetu = isset($_GET['id_karnetu']) ? (int) $_GET['id_karnetu'] : 0;

if ($id_karnetu <= 0) {
  $karnetyResult = mysqli_query($mysqli, 'SELECT * FROM karnety ORDER BY cena ASC');
  $karnety = mysqli_fetch_all($karnetyResult, MYSQLI_ASSOC);

  echo '<!DOCTYPE html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Wybierz karnet</title><link rel="stylesheet" href="../style/panel-klienta.css"><link rel="stylesheet" href="../style/light-theme.css"><script src="../js/theme.js"></script></head><body><div class="page select-karnet-page">';
  echo '<h1 class="select-karnet-title">Wybierz karnet do kupienia</h1>';
  if (empty($karnety)) {
    echo '<p class="select-karnet-subtitle">Aktualnie brak oferty karnetów. Skontaktuj się z administratorem.</p>';
    echo '<div class="select-karnet-actions"><a class="btn btn-outline" href="panel-klienta.php">Wróć do panelu</a></div>';
  } else {
    echo '<div class="karnety-list select-karnety-list">';
    foreach ($karnety as $p) {
      echo '<div class="karnet-card select-karnet-card">';
      echo '<h3>' . htmlspecialchars($p['typ']) . '</h3>';
      echo '<p>' . number_format($p['cena'], 2, ',', ' ') . ' zł</p>';
      echo '<a class="btn btn-green" href="platnosc.php?id_karnetu=' . (int) $p['id_karnetu'] . '">Kup teraz</a>';
      echo '</div>';
    }
    echo '</div>';
    echo '<div class="select-karnet-actions"><a class="btn btn-outline" href="panel-klienta.php">Wróć do panelu</a></div>';
  }
  echo '</div></body></html>';
  exit;
}

$stmt = mysqli_prepare($mysqli, "SELECT * FROM karnety WHERE id_karnetu = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_karnetu);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$karnet = mysqli_fetch_assoc($result);

if (!$karnet) {
  die("Karnet nie istnieje.");
}

if (!defined('STRIPE_IS_CONFIGURED') || !STRIPE_IS_CONFIGURED) {
  $stripeConfigError = defined('STRIPE_CONFIG_ERROR') && STRIPE_CONFIG_ERROR !== '' ? STRIPE_CONFIG_ERROR : 'Błąd konfiguracji Stripe.';
  echo '<!DOCTYPE html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Brak konfiguracji Stripe</title><link rel="stylesheet" href="../style/panel-klienta.css"><link rel="stylesheet" href="../style/light-theme.css"><script src="../js/theme.js"></script><style>.warning-box{max-width:620px;margin:60px auto;padding:30px;border:2px solid #ff4444;border-radius:16px;background:#1b0000;color:#fff;font-size:16px;line-height:1.5} .warning-box a{color:#6eff6e;text-decoration:underline;}</style></head><body><div class="warning-box"><h2>Błąd konfiguracji Stripe</h2><p>' . htmlspecialchars($stripeConfigError) . '</p><p><a href="panel-klienta.php">Powrót do panelu</a></p></div></body></html>';
  exit;
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?= csrf_meta() ?>
  <title>Płatność - Siłownia</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style/panel-klienta.css">
  <link rel="stylesheet" href="../style/platnosc.css">
  <link rel="stylesheet" href="../style/light-theme.css">
  <script src="../js/theme.js"></script>
  <script src="https://js.stripe.com/v3/"></script>
  <style>
    .t1{
        font-size: 105%;
    }
  </style>
</head>

<body class="platnosc-page">
  <div class="page platnosc-page">
    <main class="payment-main">
      <div class="payment-container">
        <div class="payment-summary">
          <h3><?php echo htmlspecialchars($karnet['typ']); ?></h3>
          <p class="karnet-duration">
            <?php echo !empty($karnet['data_poczatkowa']) && !empty($karnet['data_koncowa']) ? 'Okres: ' . htmlspecialchars($karnet['data_poczatkowa']) . ' – ' . htmlspecialchars($karnet['data_koncowa']) : 'Elastyczny okres aktywacji'; ?>
          </p>
          <div class="price"><?php echo number_format($karnet['cena'], 2, '.', ''); ?> PLN</div>
          <p class="payment-note t1">Wybierasz bilet/karnet, płatność zabezpieczona Stripe. Po sukcesie otrzymasz e-mail i
            karnet zostanie aktywowany w panelu.</p>
        </div>

        <form id="payment-form" aria-describedby="payment-message payment-warning">
          <div id="payment-element"></div>
          <button id="submit-button" type="submit" aria-busy="false">
            <span class="spinner" aria-hidden="true"></span>
            <span class="button-text">Zapłać teraz</span>
          </button>
          <div id="payment-message" role="status" aria-live="polite" aria-atomic="true"></div>
          <div id="payment-warning" role="note" style="margin-top:0.75rem;color:#b58a06;"></div>
          <div class="payment-bottom">
            <a href="panel-klienta.php" class="payment-back t1">« Wróć do panelu klientów</a>
            <span>Produkt: <strong><?php echo htmlspecialchars($karnet['typ']); ?></strong></span>
          </div>
        </form>
      </div>
    </main>
  </div>

  <script>
    const publishableKey = '<?php echo htmlspecialchars(STRIPE_PUBLISHABLE_KEY); ?>';
    const stripeError = <?php echo json_encode(!defined('STRIPE_IS_CONFIGURED') || !STRIPE_IS_CONFIGURED); ?>;
    const stripe = (typeof Stripe === 'function' && publishableKey) ? Stripe(publishableKey) : null;
    let elements = null;
    const idKarnetu = <?php echo json_encode($id_karnetu); ?>;

    function showMessage(messageText, type) {
      const msg = document.querySelector('#payment-message');
      if (!msg) return;
      msg.className = type;
      msg.textContent = messageText;
    }

    function setLoading(isLoading) {
      const btn = document.querySelector('#submit-button');
      if (!btn) return;
      isLoading ? btn.classList.add('loading') : btn.classList.remove('loading');
      btn.disabled = isLoading;
      btn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    }

    if (window.location.protocol === 'http:' && publishableKey.startsWith('pk_live')) {
      showMessage('Używasz live Stripe na HTTP. BLIK i inne metody mogą nie działać. Przełącz na HTTPS lub użyj kluczy testowych.', 'error');
      document.querySelector('#submit-button').disabled = true;
    }

    async function initialize() {
      if (!stripe) {
        throw new Error('Stripe.js nie załadował się poprawnie.');
      }

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
      const response = await fetch('./create-payment-intent.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({ id_karnetu: idKarnetu })
      });

      const text = await response.text();
      let data;

      try {
        data = JSON.parse(text);
      } catch (error) {
        throw new Error('Błąd serwera: ' + text);
      }

      if (!response.ok) {
        throw new Error(data.error || 'Wystąpił błąd podczas inicjalizacji płatności.');
      }

      if (data.fallback) {
        showMessage(data.message || 'Płatność zakończona w trybie testowym', 'success');
        setLoading(false);
        setTimeout(() => window.location.href = 'panel-klienta.php', 1400);
        return;
      }

      const paymentIntentId = data.paymentIntentId || (data.clientSecret ? data.clientSecret.split('_secret')[0] : null);
      window.paymentIntentId = paymentIntentId;

      if (!paymentIntentId) {
        throw new Error('Brak ID transakcji przesłanego z serwera. Spróbuj odświeżyć stronę.');
      }

      window.__paymentIntentId = paymentIntentId;

      const appearance = {
        theme: 'night',
        variables: {
          colorPrimary: '#4ade80',
          colorBackground: '#2a2a2a',
          colorText: '#ffffff'
        }
      };

      elements = stripe.elements({ appearance, clientSecret: data.clientSecret });
      const paymentElement = elements.create('payment');
      paymentElement.mount('#payment-element');
    }

    async function handleSubmit(e) {
      console.log('handleSubmit() called', e);
      if (e && typeof e.preventDefault === 'function') {
        e.preventDefault();
      }

      if (!elements || !stripe) {
        showMessage('Błąd: Stripe Elements nie zostały zainicjowane.', 'error');
        return;
      }

      setLoading(true);

      try {
        const returnUrl = new URL('sukces.php', window.location.href);
        if (window.paymentIntentId) {
          returnUrl.searchParams.set('payment_intent', window.paymentIntentId);
        }

        const result = await stripe.confirmPayment({
          elements,
          confirmParams: {
            return_url: returnUrl.href,
          },
          redirect: 'if_required'
        });

        if (result.error) {
          if (result.error.type === 'card_error' || result.error.type === 'validation_error') {
            showMessage(result.error.message, 'error');
          } else {
            showMessage('Wystąpił nieoczekiwany błąd.', 'error');
          }
          return;
        }

        if (result.paymentIntent) {
          const status = result.paymentIntent.status;

          if (status === 'succeeded') {
            showMessage('Płatność została potwierdzona. Przekierowuję...', 'success');
            window.location.href = returnUrl.href;
            return;
          }

          if (status === 'requires_action' || status === 'requires_confirmation') {
            showMessage('Wymagana dodatkowa akcja. Dokończ potwierdzenie płatności w Stripe.', 'info');
            return;
          }

          if (status === 'requires_payment_method') {
            showMessage('Płatność nie została przyjęta. Spróbuj ponownie lub wybierz inną metodę.', 'error');
            return;
          }

          showMessage('Płatność w toku, proszę poczekać. Jeśli zostaniesz przekierowany do banku, dokończ potwierdzenie.', 'info');
          return;
        }

        showMessage('Płatność nie została zakończona. Nie otrzymano potwierdzenia od Stripe.', 'error');
      } catch (error) {
        showMessage(error.message || String(error), 'error');
      } finally {
        setLoading(false);
      }
    }

    const start = async () => {
      const form = document.querySelector('#payment-form');
      const button = document.querySelector('#submit-button');

      if (!form || !button) {
        return;
      }

      button.addEventListener('click', handleSubmit);
      form.addEventListener('submit', handleSubmit);

      if (stripeError || !stripe) {
        showMessage('Błąd: Stripe nie ma poprawnie ustawionego klucza API. Skontaktuj się z administratorem.', 'error');
        button.disabled = true;
        return;
      }

      try {
        await initialize();
      } catch (error) {
        showMessage(error.message || String(error), 'error');
        button.disabled = true;
      }
    };

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', start);
    } else {
      start();
    }
  </script>
</body>

</html>