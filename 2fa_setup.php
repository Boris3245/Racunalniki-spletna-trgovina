<?php
require_once 'config.php';
require_once 'check_auth.php';

/**
 * Simple TOTP (Time-based One-Time Password) implementacija
 */

// Generiraj secret ako ne postoji
$sql = "SELECT two_factor_secret, two_factor_enabled FROM uporabniki WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['uporabnik_id']]);
$user = $stmt->fetch();

$secret = $user['two_factor_secret'];
$enabled = $user['two_factor_enabled'];

// Ako nema secret, generiraj novi
if (empty($secret)) {
    $secret = base32_encode(random_bytes(10));

    $sql_update = "UPDATE uporabniki SET two_factor_secret = ? WHERE id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([$secret, $_SESSION['uporabnik_id']]);
}

// Google Authenticator URL
$app_name = "Racunalniki.si";
$user_email = $_SESSION['uporabnik_email'];
$qr_text = "otpauth://totp/{$app_name}:{$user_email}?secret={$secret}&issuer={$app_name}";

// Koristi QR Server API (besplatan i brži)
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_text);

// BACKUP: Ako ne radi, koristi chart.googleapis.com
// $qr_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($qr_text);

$napaka = '';
$uspeh = '';

// Verifikacija koda
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_code'])) {
    $code = trim($_POST['code']);

    if (empty($code)) {
        $napaka = "Vnesite 6-mestno kodo!";
    } elseif (!preg_match('/^\d{6}$/', $code)) {
        $napaka = "Koda mora biti 6 števk!";
    } else {
        // Verifikacija TOTP koda
        if (verifyTOTP($secret, $code)) {
            // Omogoči 2FA
            $sql_enable = "UPDATE uporabniki SET two_factor_enabled = 1 WHERE id = ?";
            $stmt_enable = $pdo->prepare($sql_enable);
            $stmt_enable->execute([$_SESSION['uporabnik_id']]);

            $uspeh = "2FA je uspešno omogočen!";
            $enabled = 1;
        } else {
            $napaka = "Napačna koda! Poskusite znova.";
        }
    }
}

// Onemogoči 2FA
if (isset($_POST['disable_2fa'])) {
    $sql_disable = "UPDATE uporabniki SET two_factor_enabled = 0 WHERE id = ?";
    $stmt_disable = $pdo->prepare($sql_disable);
    $stmt_disable->execute([$_SESSION['uporabnik_id']]);

    $uspeh = "2FA je onemogočen!";
    $enabled = 0;
}

/**
 * TOTP funkcije
 */
function base32_encode($data)
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $encoded = '';
    $n = 0;
    $bits = 0;

    for ($i = 0; $i < strlen($data); $i++) {
        $n = $n << 8;
        $n += ord($data[$i]);
        $bits += 8;

        while ($bits >= 5) {
            $bits -= 5;
            $encoded .= $chars[($n >> $bits) & 0x1F];
        }
    }

    if ($bits > 0) {
        $n = $n << (5 - $bits);
        $encoded .= $chars[$n & 0x1F];
    }

    return $encoded;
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
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Setup - Računalniki.si</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .setup-container {
            max-width: 600px;
            margin: 3rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .setup-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .setup-header h1 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .qr-section {
            text-align: center;
            padding: 2rem;
            background: #f7fafc;
            border-radius: 10px;
            margin: 2rem 0;
        }

        .qr-section img {
            max-width: 300px;
            border: 3px solid #667eea;
            border-radius: 10px;
            margin: 1rem 0;
            background: white;
            padding: 10px;
        }

        .secret-code {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            font-family: monospace;
            font-size: 1.2rem;
            letter-spacing: 2px;
            word-break: break-all;
            color: #667eea;
            font-weight: bold;
        }

        .steps {
            margin: 2rem 0;
        }

        .step {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 8px;
        }

        .step-number {
            min-width: 40px;
            height: 40px;
            background: #667eea;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .form-group {
            margin: 2rem 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1.2rem;
            text-align: center;
            letter-spacing: 0.5rem;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
            margin-top: 1rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #48bb78;
            color: white;
        }

        .alert-error {
            background: #e53e3e;
            color: white;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            margin: 1rem 0;
        }

        .status-enabled {
            background: #48bb78;
            color: white;
        }

        .status-disabled {
            background: #e2e8f0;
            color: #666;
        }

        .manual-entry {
            margin-top: 1rem;
            padding: 1rem;
            background: #fff3cd;
            border-radius: 8px;
            border: 2px solid #ffc107;
        }

        .manual-entry p {
            margin: 0.5rem 0;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <header>
        <nav>
            <a href="index.php">
                <div class="logo">Računalniki.si</div>
            </a>
            <ul class="nav-links">
                <li><a href="products.php">Izdelki</a></li>
                <li><a href="2fa_setup.php">🔐 2FA</a></li>
                <li>Pozdravljeni, <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>!</li>
                <li><a href="logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="setup-container">
        <div class="setup-header">
            <h1>🔐 Two-Factor Authentication (2FA)</h1>
            <p>Dodatna varnost za vaš račun</p>

            <?php if ($enabled): ?>
                <span class="status-badge status-enabled">✅ Omogočen</span>
            <?php else: ?>
                <span class="status-badge status-disabled">❌ Onemogočen</span>
            <?php endif; ?>
        </div>

        <?php if ($napaka): ?>
            <div class="alert alert-error">❌ <?= escape($napaka) ?></div>
        <?php endif; ?>

        <?php if ($uspeh): ?>
            <div class="alert alert-success">✅ <?= escape($uspeh) ?></div>
        <?php endif; ?>

        <?php if (!$enabled): ?>
            <!-- Setup 2FA -->
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <div>
                        <strong>Prenesite aplikacijo</strong>
                        <p>Prenesite Google Authenticator ali drugo TOTP aplikacijo na vaš telefon.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">2</div>
                    <div>
                        <strong>Skenirajte QR kodo</strong>
                        <p>Odprite aplikacijo in skenirajte spodnjo QR kodo.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">3</div>
                    <div>
                        <strong>Vnesite kodo</strong>
                        <p>Vnesite 6-mestno kodo iz aplikacije za potrditev.</p>
                    </div>
                </div>
            </div>

            <div class="qr-section">
                <h3>📱 QR koda za Google Authenticator</h3>
                <img src="<?= $qr_url ?>"
                    alt="2FA QR Code"
                    onerror="this.onerror=null; this.src='https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=<?= urlencode($qr_text) ?>';">

                <div class="manual-entry">
                    <p><strong>⚠️ QR kod se ne prikazuje?</strong></p>
                    <p>Ročno vnesite kodo v Google Authenticator:</p>
                    <div class="secret-code"><?= chunk_split($secret, 4, ' ') ?></div>
                    <p style="font-size: 0.85rem; color: #666;">
                        Account name: <?= $user_email ?><br>
                        Type: Time based
                    </p>
                </div>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="code">Vnesite 6-mestno kodo iz aplikacije:</label>
                    <input type="text" id="code" name="code" maxlength="6"
                        pattern="\d{6}" required autofocus
                        placeholder="000000">
                </div>

                <button type="submit" name="verify_code" class="btn btn-primary">
                    ✅ Potrdi in omogoči 2FA
                </button>
            </form>

        <?php else: ?>
            <!-- 2FA je omogočen -->
            <div style="text-align: center; padding: 2rem;">
                <div style="font-size: 5rem; margin-bottom: 1rem;">🔒</div>
                <h2>2FA je omogočen!</h2>
                <p style="color: #666; margin: 1rem 0;">
                    Vaš račun je zaščiten z dvostopenjsko avtentikacijo.
                </p>
                <p style="color: #666;">
                    Pri vsaki prijavi boste morali vnesti kodo iz Google Authenticator aplikacije.
                </p>
            </div>

            <form method="POST" onsubmit="return confirm('Ali res želite onemogočiti 2FA?');">
                <button type="submit" name="disable_2fa" class="btn btn-danger">
                    ❌ Onemogoči 2FA
                </button>
            </form>
        <?php endif; ?>

        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e2e8f0; text-align: center;">
            <a href="<?= $_SESSION['uporabnik_vloga'] == 'admin' ? 'admin/dashboard.php' : 'products.php' ?>"
                style="color: #667eea; text-decoration: none;">
                ← Nazaj
            </a>
        </div>
    </div>

    <script>
        // Debug QR kod
        const qrImg = document.querySelector('.qr-section img');
        qrImg.addEventListener('load', function() {
            console.log('✅ QR kod učitan uspješno!');
        });
        qrImg.addEventListener('error', function() {
            console.log('❌ QR kod se nije učitao - koristi ručni unos!');
        });
    </script>
</body>

</html>