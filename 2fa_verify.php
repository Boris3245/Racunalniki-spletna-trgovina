<?php
require_once 'config.php';

// Preveri če je uporabnik v 2FA procesu
if (!isset($_SESSION['2fa_user_id'])) {
    header("Location: login.php");
    exit();
}

$uporabnik = $_SESSION['2fa_user_data'];
$napaka = '';

// TOTP funkcije (iste kot u 2fa_setup.php)
function base32_decode($data)
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $decoded = '';
    $n = 0;
    $bits = 0;

    for ($i = 0; $i < strlen($data); $i++) {
        $c = $data[$i];
        $pos = strpos($chars, $c);

        if ($pos === false) continue;

        $n = ($n << 5) + $pos;
        $bits += 5;

        if ($bits >= 8) {
            $bits -= 8;
            $decoded .= chr($n >> $bits);
            $n &= (1 << $bits) - 1;
        }
    }

    return $decoded;
}

function generateTOTP($secret, $time = null)
{
    if ($time === null) {
        $time = floor(time() / 30);
    }

    $secret = str_replace(' ', '', strtoupper($secret));
    $key = base32_decode($secret);

    $time = pack('N*', 0) . pack('N*', $time);
    $hash = hash_hmac('sha1', $time, $key, true);

    $offset = ord($hash[19]) & 0xf;
    $code = (
        ((ord($hash[$offset]) & 0x7f) << 24) |
        ((ord($hash[$offset + 1]) & 0xff) << 16) |
        ((ord($hash[$offset + 2]) & 0xff) << 8) |
        (ord($hash[$offset + 3]) & 0xff)
    ) % 1000000;

    return str_pad($code, 6, '0', STR_PAD_LEFT);
}

function verifyTOTP($secret, $code, $discrepancy = 1)
{
    $currentTime = floor(time() / 30);

    for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
        if (generateTOTP($secret, $currentTime + $i) == $code) {
            return true;
        }
    }

    return false;
}

// Verifikacija koda
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = trim($_POST['code']);

    if (empty($code)) {
        $napaka = "Vnesite 6-mestno kodo!";
    } elseif (!preg_match('/^\d{6}$/', $code)) {
        $napaka = "Koda mora biti 6 števk!";
    } else {
        // Verifikacija
        if (verifyTOTP($uporabnik['two_factor_secret'], $code)) {
            // 2FA uspešen - dokonči prijavo
            $_SESSION['uporabnik_id'] = $uporabnik['id'];
            $_SESSION['uporabnik_ime'] = $uporabnik['ime'];
            $_SESSION['uporabnik_email'] = $uporabnik['email'];
            $_SESSION['uporabnik_vloga'] = $uporabnik['vloga'];

            // Počisti 2FA session
            unset($_SESSION['2fa_user_id']);
            unset($_SESSION['2fa_user_data']);

            // Posodobi zadnjo prijavo
            $sql_update = "UPDATE uporabniki SET zadnja_prijava = NOW() WHERE id = ?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$uporabnik['id']]);

            // Preusmeri glede na vlogo
            if ($uporabnik['vloga'] == 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: products.php");
            }
            exit();
        } else {
            $napaka = "Napačna koda! Poskusite znova.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verifikacija - Računalniki.si</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="login.css">
    <style>
        .verify-container {
            max-width: 500px;
            margin: 5rem auto;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        .verify-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
        }

        .verify-container h1 {
            color: #667eea;
            margin-bottom: 1rem;
        }

        .code-input {
            font-size: 2rem !important;
            text-align: center !important;
            letter-spacing: 1rem !important;
            padding: 1rem !important;
            margin: 2rem 0 !important;
        }

        .help-text {
            color: #666;
            font-size: 0.9rem;
            margin: 1rem 0;
        }
    </style>
</head>

<body style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="verify-container">
        <div class="verify-icon">🔐</div>
        <h1>Two-Factor Authentication</h1>
        <p class="help-text">
            Vnesite 6-mestno kodo iz Google Authenticator aplikacije
        </p>

        <?php if ($napaka): ?>
            <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                ❌ <?= escape($napaka) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="code" class="code-input"
                maxlength="6" pattern="\d{6}"
                placeholder="000000"
                required autofocus
                autocomplete="off">

            <button type="submit" class="btn-submit">
                ✅ Potrdi
            </button>
        </form>

        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e2e8f0;">
            <a href="login.php" style="color: #667eea; text-decoration: none;">
                ← Nazaj na prijavo
            </a>
        </div>
    </div>
</body>

</html>