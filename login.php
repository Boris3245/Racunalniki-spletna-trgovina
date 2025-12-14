<?php
require_once 'config.php';

$napaka = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $geslo = $_POST['geslo'];
    $zapomni = isset($_POST['zapomni']);

    if (empty($email) || empty($geslo)) {
        $napaka = "Vnesite email in geslo!";
    } else {
        // Pridobi uporabnika
        $sql = "SELECT * FROM uporabniki WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        $uporabnik = $stmt->fetch();

        if ($uporabnik && password_verify($geslo, $uporabnik['geslo'])) {
            // Preveri če je aktiviran
            if (!$uporabnik['aktiviran']) {
                $napaka = "Račun še ni aktiviran! Preverite email.";
            } else {
                // Preveri če ima 2FA omogočen
                if ($uporabnik['two_factor_enabled']) {
                    // Shrani uporabnika v session začasno
                    $_SESSION['2fa_user_id'] = $uporabnik['id'];
                    $_SESSION['2fa_user_data'] = $uporabnik;

                    // Preusmeri na 2FA verifikacijo
                    header("Location: 2fa_verify.php");
                    exit();
                }

                // Uspešna prijava (brez 2FA)
                $_SESSION['uporabnik_id'] = $uporabnik['id'];
                $_SESSION['uporabnik_ime'] = $uporabnik['ime'];
                $_SESSION['uporabnik_email'] = $uporabnik['email'];
                $_SESSION['uporabnik_vloga'] = $uporabnik['vloga'];

                // Posodobi zadnjo prijavo
                $sql_update = "UPDATE uporabniki SET zadnja_prijava = NOW() WHERE id = ?";
                $stmt_update = $pdo->prepare($sql_update);
                $stmt_update->execute([$uporabnik['id']]);

                // Prenesi košarico iz session_id na uporabnik_id (če obstajajo stari podatki)
                $session_id = session_id();
                $sql_cart = "UPDATE kosarica SET uporabnik_id = ?, session_id = NULL 
                            WHERE session_id = ?";
                $stmt_cart = $pdo->prepare($sql_cart);
                $stmt_cart->execute([$uporabnik['id'], $session_id]);

                // Preveri če obstaja redirect URL
                if (isset($_SESSION['redirect_after_login'])) {
                    $redirect_url = $_SESSION['redirect_after_login'];
                    unset($_SESSION['redirect_after_login']);
                    header("Location: " . $redirect_url);
                    exit();
                }

                // Preusmeri glede na vlogo
                if ($uporabnik['vloga'] == 'admin') {
                    // ADMIN → Dashboard
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    // UPORABNIK → Izdelki
                    header("Location: products.php");
                    exit();
                }
            }
        } else {
            $napaka = "Napačen email ali geslo!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava - Računalniki.si</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="login.css">
</head>

<body>
    <header>
        <nav>
            <a href="index.html">
                <div class="logo">Računalniki.si</div>
            </a>
            <ul class="nav-links">
                <li><a href="index.html">Domov</a></li>
                <li><a href="register.php">Registracija</a></li>
            </ul>
        </nav>
    </header>

    <section class="auth-section">
        <div class="auth-container">
            <div class="auth-box">
                <div class="auth-header">
                    <h2>Prijava</h2>
                    <p>Dobrodošli nazaj! Prijavite se v svoj račun.</p>
                </div>

                <?php if (isset($_GET['registered'])): ?>
                    <div style="background: #48bb78; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        ✅ Registracija uspešna! Zdaj se lahko prijavite.
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['napaka'])): ?>
                    <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        ⚠️ <?= escape($_SESSION['napaka']) ?>
                        <?php unset($_SESSION['napaka']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($napaka): ?>
                    <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        ❌ <?= escape($napaka) ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST">
                    <div class="form-group">
                        <label for="email">E-pošta</label>
                        <input type="email" id="email" name="email" required
                            value="<?= isset($email) ? escape($email) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="geslo">Geslo</label>
                        <input type="password" id="geslo" name="geslo" required>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="zapomni">
                            <span>Zapomni si me</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-submit">Prijavi se</button>

                    <div class="auth-switch">
                        <p>Nimate računa? <a href="register.php">Registrirajte se</a></p>
                    </div>
                </form>
            </div>

            <div class="benefits-sidebar">
                <h3>Za testiranje</h3>
                <div class="benefit-item">
                    <div class="benefit-text">
                        <h4>🔑 Admin račun:</h4>
                        <p><strong>Email:</strong> admin@racunalniki.si<br>
                            <strong>Geslo:</strong> admin123
                        </p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-text">
                        <h4>👤 Testni uporabnik:</h4>
                        <p>Registrirajte nov račun za testiranje</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-text">
                        <h4>🔒 Zaščita:</h4>
                        <p>Izdelki in košarica so dostopni samo prijavljenim uporabnikom</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>

</html>