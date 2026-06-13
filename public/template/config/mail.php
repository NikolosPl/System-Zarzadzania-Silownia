<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/env.php';
app_load_env();
require_once __DIR__ . '/../../../vendor/autoload.php';

function send_user_email(mysqli $mysqli, int $id_uzytkownika, string $typ, string $temat, string $tresc_html) : array{
    //pobieranie użytkownika i preferencji
    $stmt = mysqli_prepare($mysqli, 'SELECT email, imie, nazwisko, notify_email, notify_marketing, notify_system, notify_payment
        FROM uzytkownicy
        WHERE id_uzytkownika = ?
        LIMIT 1');

    mysqli_stmt_bind_param($stmt, 'i', $id_uzytkownika);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if(!$user){
        return ['ok' => false, 'message' => 'Użytkownik nie istnieje.'];
    }

    //sprawdzanie czy email jest włączony
    if((int)($user['notify_email'] ?? 1) === 0){
        return ['ok' => false, 'message' => 'Użytkownik wyłączył powiadomienia e-mail.'];
    }

    //sprawdzanie konkretnego typu powiadomienia
    $kolumna = match($typ){
        'marketing' => 'notify_marketing',
        'system'    => 'notify_system',
        'payment'   => 'notify_payment',
        default     => null,
    };

    if($kolumna !== null && (int)($user[$kolumna] ?? 1) === 0){
        return ['ok' => false, 'message' => "Użytkownik wyłączył powiadomienia typu: {$typ}."];
    }

    //zapisywanie powiadomień do tabeli powiadomienia
    $tresc_plain = strip_tags($tresc_html);
    $insertStmt = mysqli_prepare($mysqli, '
        INSERT INTO powiadomienia (id_uzytkownika, tytul, tresc, status, data_dodania)
        VALUES (?, ?, ?, "nowe", NOW())
    ');
    mysqli_stmt_bind_param($insertStmt, 'iss', $id_uzytkownika, $temat, $tresc_plain);
    mysqli_stmt_execute($insertStmt);

    try{
        $smtpHost = app_env('SMTP_HOST', 'smtp.gmail.com');
        $smtpPort = (int) app_env('SMTP_PORT', '587');
        $smtpUsername = app_env('SMTP_USERNAME', '');
        $smtpPassword = app_env('SMTP_PASSWORD', '');
        $smtpSecure = app_env('SMTP_SECURE', 'tls');
        $smtpFromEmail = app_env('SMTP_FROM_EMAIL', $smtpUsername);
        $smtpFromName = app_env('SMTP_FROM_NAME', 'Silownia');

        if ($smtpUsername === '' || $smtpPassword === '' || $smtpFromEmail === '') {
            return ['ok' => false, 'message' => 'Brak konfiguracji SMTP w pliku .env.'];
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host         = $smtpHost;
        $mail->SMTPAuth     = true;
        $mail->Username     = $smtpUsername;
        $mail->Password     = $smtpPassword;
        $mail->SMTPSecure   = $smtpSecure;
        $mail->Port         = $smtpPort;
        $mail->CharSet      = "UTF-8";

        $mail->setFrom($smtpFromEmail, $smtpFromName);
        $mail->addAddress($user['email'], trim($user['imie'] . ' ' . $user['nazwisko']));
        $mail->Subject = $temat;
        $mail->isHTML(true);
        $mail->Body     = $tresc_html;
        $mail->AltBody  = $tresc_plain;

        $mail->send();
        return ['ok' => true, 'message' => 'E-mail wysłany.'];

    } catch (Exception $e){
        return ['ok' => false, 'message' => 'Błąd wysyłki: ' . $mail->ErrorInfo];
    }
}



?>