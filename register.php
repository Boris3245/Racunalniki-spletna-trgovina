<?php
require_once 'config.php';

$napaka = '';
$uspeh = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ime = trim($_POST['ime']);
    $priimek = trim($_POST['priimek']);
    $email = trim($_POST['email']);
    $telefon = trim($_POST['telefon']);
    $geslo = trim($_POST['geslo']);
    $geslo_ponovitev = trim($_POST['geslo_ponovitev']);

    // Validacija
    if (empty($ime) || empty($priimek) || empty($email) || empty($geslo)) {
        $napaka = "Vsa polja so obvezna!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $napaka = "Neveljaven email naslov!";
    } elseif (strlen($geslo) < 8) {
        $napaka = "Geslo mora biti dolgo vsaj 8 znakov!";
    } elseif ($geslo !== $geslo_ponovitev) {
        $napaka = "Gesli se ne ujemata!";
    } else {
        // Preveri če email že obstaja
        $sql_check = "SELECT id FROM uporabniki WHERE email = ?";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$email]);

        if ($stmt_check->fetch()) {
            $napaka = "Ta email je že registriran!";
        } else {
            // Hashiraj geslo
            $geslo_hash = password_hash($geslo, PASSWORD_BCRYPT);

            // Kreiraj aktivacijsko kodo
            $aktivacijska_koda = bin2hex(random_bytes(32));

            // Dodaj uporabnika
            $sql_insert = "INSERT INTO uporabniki (ime, priimek, email, telefon, geslo, aktivacijska_koda, aktiviran) 
                          VALUES (?, ?, ?, ?, ?, ?, 0)";
            $stmt_insert = $pdo->prepare($sql_insert);

            if ($stmt_insert->execute([$ime, $priimek, $email, $telefon, $geslo_hash, $aktivacijska_koda])) {
                $uspeh = "Registracija uspešna! Preverite email za aktivacijo računa.";

                // Za testiranje - aktiviraj takoj
                $sql_activate = "UPDATE uporabniki SET aktiviran = 1 WHERE email = ?";
                $stmt_activate = $pdo->prepare($sql_activate);
                $stmt_activate->execute([$email]);

                // POŠLJI EMAIL
                require_once 'email_helper.php';
                $uporabnik_data = [
                    'ime' => $ime,
                    'priimek' => $priimek,
                    'email' => $email
                ];
                posalji_registracijski_email($uporabnik_data);

                header("Location: login.php?registered=1");
                exit();
            } else {
                $napaka = "Napaka pri registraciji!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija - Računalniki.si</title>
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
                <li><a href="products.php">Izdelki</a></li>
                <li><a href="login.php">Prijava</a></li>
            </ul>
        </nav>
    </header>

    <section class="auth-section">
        <div class="auth-container">
            <div class="auth-box">
                <div class="auth-header">
                    <h2>Registracija</h2>
                    <p>Ustvarite nov račun in začnite nakupovati!</p>
                </div>

                <?php if ($napaka): ?>
                    <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        <?= escape($napaka) ?>
                    </div>
                <?php endif; ?>

                <?php if ($uspeh): ?>
                    <div style="background: #48bb78; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        <?= escape($uspeh) ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="ime">Ime *</label>
                            <input type="text" id="ime" name="ime" required
                                value="<?= isset($ime) ? escape($ime) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label for="priimek">Priimek *</label>
                            <input type="text" id="priimek" name="priimek" required
                                value="<?= isset($priimek) ? escape($priimek) : '' ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">E-pošta *</label>
                        <input type="email" id="email" name="email" required
                            value="<?= isset($email) ? escape($email) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="telefon">Telefon</label>
                        <input type="tel" id="telefon" name="telefon"
                            value="<?= isset($telefon) ? escape($telefon) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="geslo">Geslo * (vsaj 8 znakov)</label>
                        <input type="password" id="geslo" name="geslo" required minlength="8">
                        <div class="password-strength">
                            <div class="strength-bar" id="strength-bar"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="geslo_ponovitev">Ponovite geslo *</label>
                        <input type="password" id="geslo_ponovitev" name="geslo_ponovitev" required minlength="8">
                    </div>

                    <button type="submit" class="btn-submit">Ustvari račun</button>

                    <div class="auth-switch">
                        <p>Že imate račun? <a href="login.php">Prijavite se</a></p>
                    </div>
                </form>
            </div>

            <div class="benefits-sidebar">
                <h3>Prednosti registracije</h3>
                <div class="benefit-item">
                    <div class="benefit-icon">🚀</div>
                    <div class="benefit-text">
                        <h4>Hitrejše nakupovanje</h4>
                        <p>Shranjeni podatki za hitrejši checkout</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">📦</div>
                    <div class="benefit-text">
                        <h4>Sledenje naročilom</h4>
                        <p>Spremljajte status vaših naročil</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">💰</div>
                    <div class="benefit-text">
                        <h4>Ekskluzivne ponudbe</h4>
                        <p>Posebni popusti samo za člane</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Password strength indicator
        document.getElementById('geslo').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strength-bar');
            let strength = 0;

            if (password.length >= 8) strength += 25;
            if (password.match(/[a-z]/)) strength += 25;
            if (password.match(/[A-Z]/)) strength += 25;
            if (password.match(/[0-9]/)) strength += 25;

            strengthBar.style.width = strength + '%';

            if (strength < 50) strengthBar.style.background = '#e53e3e';
            else if (strength < 75) strengthBar.style.background = '#ed8936';
            else strengthBar.style.background = '#48bb78';
        });
    </script>
</body>

</html>