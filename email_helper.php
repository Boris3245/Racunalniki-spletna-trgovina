<?php

/**
 * Email Helper funkcije
 * Za production: koristi PHPMailer ili Symfony Mailer
 * Za development: koristi mail() funkciju
 */

/**
 * Pošalji email
 */
function posalji_email($to, $subject, $html_body)
{
    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Računalniki.si <noreply@racunalniki.si>" . "\r\n";
    $headers .= "Reply-To: info@racunalniki.si" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Za development - logiraj u fajl umjesto slanja
    if (getenv('APP_ENV') !== 'production') {
        $log_file = __DIR__ . '/logs/emails.log';
        $log_dir = dirname($log_file);

        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0777, true);
        }

        $log_entry = "\n\n" . str_repeat("=", 80) . "\n";
        $log_entry .= "DATUM: " . date('Y-m-d H:i:s') . "\n";
        $log_entry .= "TO: " . $to . "\n";
        $log_entry .= "SUBJECT: " . $subject . "\n";
        $log_entry .= str_repeat("-", 80) . "\n";
        $log_entry .= $html_body . "\n";
        $log_entry .= str_repeat("=", 80) . "\n";

        file_put_contents($log_file, $log_entry, FILE_APPEND);

        return true; // Simuliraj uspeh
    }

    // Za production - pošalji pravi email
    return mail($to, $subject, $html_body, $headers);
}

/**
 * Email po registraciji
 */
function posalji_registracijski_email($uporabnik)
{
    $subject = "Dobrodošli na Računalniki.si!";

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: white; padding: 30px; border: 1px solid #e2e8f0; }
            .button { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Dobrodošli na Računalniki.si!</h1>
            </div>
            <div class='content'>
                <p>Pozdravljeni <strong>" . htmlspecialchars($uporabnik['ime']) . "</strong>,</p>
                
                <p>Hvala, da ste se registrirali na naši spletni trgovini!</p>
                
                <p>Vaš račun je bil uspešno ustvarjen. Zdaj se lahko prijavite in začnete z nakupovanjem.</p>
                
                <p><strong>Vaši prijavni podatki:</strong><br>
                Email: " . htmlspecialchars($uporabnik['email']) . "</p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost:8000/login.php' class='button'>Prijavi se</a>
                </p>
                
                <p>Če imate kakršnakoli vprašanja, nas kontaktirajte na info@racunalniki.si</p>
                
                <p>Lep pozdrav,<br>
                Ekipa Računalniki.si</p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 Računalniki.si | Ljubljana, Slovenija</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return posalji_email($uporabnik['email'], $subject, $html);
}

/**
 * Email po oddaji naročila
 */
function posalji_narocilo_email($narocilo, $uporabnik, $postavke)
{
    $subject = "Potrditev naročila #" . $narocilo['narocilo_stevilka'];

    // Generiraj tabelo izdelkov
    $izdelki_html = '';
    foreach ($postavke as $item) {
        $izdelki_html .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'>" . htmlspecialchars($item['naziv_izdelka']) . "</td>
            <td style='padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: center;'>" . $item['kolicina'] . "x</td>
            <td style='padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: right;'>" . number_format($item['cena'], 2) . " €</td>
            <td style='padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: right;'><strong>" . number_format($item['skupaj'], 2) . " €</strong></td>
        </tr>
        ";
    }

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: white; padding: 30px; border: 1px solid #e2e8f0; }
            .order-box { background: #f7fafc; padding: 20px; border-radius: 8px; margin: 20px 0; }
            .button { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .summary { background: #f7fafc; padding: 15px; border-radius: 8px; margin-top: 20px; }
            .total { font-size: 18px; font-weight: bold; color: #667eea; padding-top: 10px; border-top: 2px solid #667eea; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✅ Naročilo potrjeno!</h1>
                <p>Hvala za vaše naročilo</p>
            </div>
            <div class='content'>
                <p>Pozdravljeni <strong>" . htmlspecialchars($uporabnik['ime']) . "</strong>,</p>
                
                <p>Vaše naročilo je bilo uspešno sprejeto in je v obdelavi.</p>
                
                <div class='order-box'>
                    <p><strong>Številka naročila:</strong> " . htmlspecialchars($narocilo['narocilo_stevilka']) . "</p>
                    <p><strong>Datum:</strong> " . date('d.m.Y H:i', strtotime($narocilo['kreiran_datum'])) . "</p>
                    <p><strong>Status:</strong> " . strtoupper($narocilo['status']) . "</p>
                </div>
                
                <h3>Naročeni izdelki:</h3>
                <table>
                    <thead>
                        <tr style='background: #f7fafc;'>
                            <th style='padding: 10px; text-align: left;'>Izdelek</th>
                            <th style='padding: 10px; text-align: center;'>Količina</th>
                            <th style='padding: 10px; text-align: right;'>Cena</th>
                            <th style='padding: 10px; text-align: right;'>Skupaj</th>
                        </tr>
                    </thead>
                    <tbody>
                        " . $izdelki_html . "
                    </tbody>
                </table>
                
                <div class='summary'>
                    <p>Vmesni seštevek: " . number_format($narocilo['skupna_cena'] - $narocilo['ddv'] - $narocilo['dostava'], 2) . " €</p>
                    <p>DDV (22%): " . number_format($narocilo['ddv'], 2) . " €</p>
                    <p>Dostava: " . ($narocilo['dostava'] > 0 ? number_format($narocilo['dostava'], 2) . ' €' : 'Brezplačno') . "</p>
                    <p class='total'>SKUPAJ: " . number_format($narocilo['skupna_cena'], 2) . " €</p>
                </div>
                
                <h3>Podatki za dostavo:</h3>
                <p>
                    " . htmlspecialchars($narocilo['dostava_ime'] . ' ' . $narocilo['dostava_priimek']) . "<br>
                    " . htmlspecialchars($narocilo['dostava_naslov']) . "<br>
                    " . htmlspecialchars($narocilo['dostava_posta'] . ' ' . $narocilo['dostava_mesto']) . "<br>
                    Telefon: " . htmlspecialchars($narocilo['dostava_telefon']) . "
                </p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost:8000/narocilo_potrjeno.php?id=" . $narocilo['id'] . "' class='button'>Poglej naročilo</a>
                </p>
                
                <p>Če imate kakršnakoli vprašanja, nas kontaktirajte na info@racunalniki.si</p>
                
                <p>Lep pozdrav,<br>
                Ekipa Računalniki.si</p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 Računalniki.si | Ljubljana, Slovenija</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return posalji_email($uporabnik['email'], $subject, $html);
}
