<?php
require_once 'config.php';
require_once 'check_auth.php';

$uporabnik_id = $_SESSION['uporabnik_id'];

// Pridobi izdelke iz košarice
$sql = "SELECT k.*, i.naziv, i.cena, i.slika_glavna 
        FROM kosarica k
        JOIN izdelki i ON k.izdelek_id = i.id
        WHERE k.uporabnik_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$uporabnik_id]);
$kosarica_izdelki = $stmt->fetchAll();

// Če je košarica prazna, preusmeri
if (empty($kosarica_izdelki)) {
    header("Location: kosarica.php");
    exit();
}

// Izračun seštevkov
$vmesni_sestevek = 0;
foreach ($kosarica_izdelki as $item) {
    $vmesni_sestevek += $item['cena'] * $item['kolicina'];
}
$ddv = $vmesni_sestevek * 0.22;
$dostava = $vmesni_sestevek >= 50 ? 0 : 4.99;
$skupaj = $vmesni_sestevek + $ddv + $dostava;

// Pridobi podatke uporabnika
$sql_user = "SELECT * FROM uporabniki WHERE id = ?";
$stmt_user = $pdo->prepare($sql_user);
$stmt_user->execute([$uporabnik_id]);
$uporabnik = $stmt_user->fetch();

$napaka = '';
$uspeh = '';

// ODDAJA NAROČILA
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ime = trim($_POST['ime']);
    $priimek = trim($_POST['priimek']);
    $naslov = trim($_POST['naslov']);
    $mesto = trim($_POST['mesto']);
    $posta = trim($_POST['posta']);
    $telefon = trim($_POST['telefon']);
    $opombe = trim($_POST['opombe']);

    // Validacija
    if (empty($ime) || empty($priimek) || empty($naslov) || empty($mesto) || empty($posta)) {
        $napaka = "Vsa polja z * so obvezna!";
    } else {
        try {
            $pdo->beginTransaction();

            // Generiraj naročilo številko
            $narocilo_stevilka = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);

            // Kreiraj naročilo
            $sql_narocilo = "INSERT INTO narocila 
                (uporabnik_id, narocilo_stevilka, skupna_cena, ddv, dostava, status,
                 dostava_ime, dostava_priimek, dostava_naslov, dostava_mesto, 
                 dostava_posta, dostava_telefon, opombe)
                VALUES (?, ?, ?, ?, ?, 'cakanje', ?, ?, ?, ?, ?, ?, ?)";

            $stmt_narocilo = $pdo->prepare($sql_narocilo);
            $stmt_narocilo->execute([
                $uporabnik_id,
                $narocilo_stevilka,
                $skupaj,
                $ddv,
                $dostava,
                $ime,
                $priimek,
                $naslov,
                $mesto,
                $posta,
                $telefon,
                $opombe
            ]);

            $narocilo_id = $pdo->lastInsertId();

            // Dodaj postavke naročila
            foreach ($kosarica_izdelki as $item) {
                $sql_postavka = "INSERT INTO postavke_narocila 
                    (narocilo_id, izdelek_id, naziv_izdelka, cena, kolicina, skupaj)
                    VALUES (?, ?, ?, ?, ?, ?)";

                $stmt_postavka = $pdo->prepare($sql_postavka);
                $stmt_postavka->execute([
                    $narocilo_id,
                    $item['izdelek_id'],
                    $item['naziv'],
                    $item['cena'],
                    $item['kolicina'],
                    $item['cena'] * $item['kolicina']
                ]);

                // Zmanjšaj zalogo
                $sql_zaloga = "UPDATE izdelki SET zaloga = zaloga - ? WHERE id = ?";
                $stmt_zaloga = $pdo->prepare($sql_zaloga);
                $stmt_zaloga->execute([$item['kolicina'], $item['izdelek_id']]);
            }

            // Počisti košarico
            $sql_clear = "DELETE FROM kosarica WHERE uporabnik_id = ?";
            $stmt_clear = $pdo->prepare($sql_clear);
            $stmt_clear->execute([$uporabnik_id]);

            $pdo->commit();

            // POŠALJI EMAIL POTRDITEV
            require_once 'email_helper.php';
            posalji_narocilo_email($narocilo, $uporabnik, $kosarica_izdelki);

            // Shrani naročilo ID v session za kasnejšo uporabo
            $_SESSION['zadnje_narocilo_id'] = $narocilo_id;
            $_SESSION['uspeh'] = "Naročilo uspešno oddano! Številka: " . $narocilo_stevilka;

            // Preusmeri na plačilo ali potrditev
            header("Location: narocilo_potrjeno.php?id=" . $narocilo_id);
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $napaka = "Napaka pri oddaji naročila: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Računalniki.si</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="cart.css">
    <style>
        .checkout-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            max-width: 1200px;
            margin: 2rem auto;
        }

        .checkout-form {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .checkout-form h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .order-summary-checkout {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .order-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .order-item-info {
            flex: 1;
        }

        .order-item-info h4 {
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .order-item-info p {
            font-size: 0.85rem;
            color: #666;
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
                <li><a href="kosarica.php">Košarica</a></li>
                <li><a href="2fa_setup.php">🔐 2FA</a></li>
                <li>Pozdravljeni, <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>!</li>
                <li><a href="logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="breadcrumb">
        <div class="container">
            <a href="index.php">Domov</a> /
            <a href="kosarica.php">Košarica</a> /
            <span>Checkout</span>
        </div>
    </div>

    <section class="cart-section">
        <div class="container">
            <h1>🛒 Oddaja naročila</h1>

            <?php if ($napaka): ?>
                <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
                    ❌ <?= escape($napaka) ?>
                </div>
            <?php endif; ?>

            <div class="checkout-layout">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <h2>📦 Podatki za dostavo</h2>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="ime">Ime *</label>
                                <input type="text" id="ime" name="ime" required
                                    value="<?= escape($uporabnik['ime']) ?>">
                            </div>
                            <div class="form-group">
                                <label for="priimek">Priimek *</label>
                                <input type="text" id="priimek" name="priimek" required
                                    value="<?= escape($uporabnik['priimek']) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="naslov">Naslov *</label>
                            <input type="text" id="naslov" name="naslov" required
                                placeholder="Ulica in hišna številka">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="posta">Poštna številka *</label>
                                <input type="text" id="posta" name="posta" required
                                    placeholder="1000">
                            </div>
                            <div class="form-group">
                                <label for="mesto">Mesto *</label>
                                <input type="text" id="mesto" name="mesto" required
                                    placeholder="Ljubljana">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="telefon">Telefon *</label>
                            <input type="tel" id="telefon" name="telefon" required
                                value="<?= escape($uporabnik['telefon']) ?>"
                                placeholder="+386 40 123 456">
                        </div>

                        <div class="form-group">
                            <label for="opombe">Opombe</label>
                            <textarea id="opombe" name="opombe" rows="3"
                                placeholder="Dodatne informacije za dostavo..."></textarea>
                        </div>

                        <button type="submit" class="btn-checkout">
                            Potrdi naročilo →
                        </button>
                    </form>
                </div>

                <!-- Order Summary -->
                <div class="order-summary-checkout">
                    <h2>Povzetek</h2>

                    <?php foreach ($kosarica_izdelki as $item): ?>
                        <div class="order-item">
                            <img src="<?= $item['slika_glavna'] ?? 'https://via.placeholder.com/60' ?>"
                                alt="<?= escape($item['naziv']) ?>">
                            <div class="order-item-info">
                                <h4><?= escape($item['naziv']) ?></h4>
                                <p><?= $item['kolicina'] ?>x <?= number_format($item['cena'], 2) ?> €</p>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div style="margin-top: 1.5rem;">
                        <div class="summary-row">
                            <span>Vmesni seštevek:</span>
                            <span><?= number_format($vmesni_sestevek, 2) ?> €</span>
                        </div>
                        <div class="summary-row">
                            <span>DDV (22%):</span>
                            <span><?= number_format($ddv, 2) ?> €</span>
                        </div>
                        <div class="summary-row">
                            <span>Dostava:</span>
                            <?php if ($dostava == 0): ?>
                                <span class="free">Brezplačno</span>
                            <?php else: ?>
                                <span><?= number_format($dostava, 2) ?> €</span>
                            <?php endif; ?>
                        </div>
                        <hr>
                        <div class="summary-row total">
                            <span>Skupaj:</span>
                            <span><?= number_format($skupaj, 2) ?> €</span>
                        </div>
                    </div>

                    <div class="security-badge">
                        <p>🔒 Varno plačilo</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>

</html>