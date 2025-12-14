<?php
require_once 'config.php';

// ===== ZAŠČITA - Samo prijavljeni uporabniki =====
require_once 'check_auth.php';

// Pridobivanje izdelkov iz košarice - samo za tega uporabnika
$uporabnik_id = $_SESSION['uporabnik_id'];

$sql = "SELECT k.*, i.naziv, i.cena, i.slika_glavna, i.procesor, i.ram, i.storage, i.zaloga
        FROM kosarica k
        JOIN izdelki i ON k.izdelek_id = i.id
        WHERE k.uporabnik_id = ?
        ORDER BY k.dodano_datum DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$uporabnik_id]);
$kosarica_izdelki = $stmt->fetchAll();

// Izračun seštevkov
$vmesni_sestevek = 0;
foreach ($kosarica_izdelki as $item) {
    $vmesni_sestevek += $item['cena'] * $item['kolicina'];
}

$ddv = $vmesni_sestevek * 0.22;
$dostava = $vmesni_sestevek >= 50 ? 0 : 4.99;
$skupaj = $vmesni_sestevek + $ddv + $dostava;
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Košarica - Spletna Trgovina Računalnikov</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="cart.css">
</head>

<body>
    <header>
        <nav>
            <a href="index.html">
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

    <div class="breadcrumb">
        <div class="container">
            <a href="index.html">Domov</a> / <span>Košarica</span>
        </div>
    </div>

    <section class="cart-section">
        <div class="container">
            <h1>Vaša Košarica</h1>

            <?php if (isset($_SESSION['uspeh'])): ?>
                <div style="background: #48bb78; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
                    <?= escape($_SESSION['uspeh']) ?>
                    <?php unset($_SESSION['uspeh']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['napaka'])): ?>
                <div style="background: #e53e3e; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
                    <?= escape($_SESSION['napaka']) ?>
                    <?php unset($_SESSION['napaka']); ?>
                </div>
            <?php endif; ?>

            <?php if (empty($kosarica_izdelki)): ?>
                <div style="text-align: center; padding: 3rem;">
                    <h2>🛒 Vaša košarica je prazna</h2>
                    <p style="margin: 1rem 0; color: #666;">Dodajte izdelke v košarico za nadaljevanje.</p>
                    <a href="products.php" class="btn-primary" style="display: inline-block; text-decoration: none;">
                        Pojdi na izdelke
                    </a>
                </div>
            <?php else: ?>

                <div class="cart-layout">
                    <!-- Cart Items -->
                    <div class="cart-items">
                        <?php foreach ($kosarica_izdelki as $item): ?>
                            <div class="cart-item">
                                <div class="item-image">
                                    <img src="<?= $item['slika_glavna'] ?? 'https://via.placeholder.com/150' ?>"
                                        alt="<?= escape($item['naziv']) ?>">
                                </div>
                                <div class="item-details">
                                    <h3><?= escape($item['naziv']) ?></h3>
                                    <p class="item-specs">
                                        <?= escape($item['procesor']) ?>,
                                        <?= escape($item['ram']) ?>,
                                        <?= escape($item['storage']) ?>
                                    </p>
                                    <form method="POST" action="odstrani_iz_kosarice.php" style="display: inline;">
                                        <input type="hidden" name="kosarica_id" value="<?= $item['id'] ?>">
                                        <button type="submit" class="remove-btn">🗑️ Odstrani</button>
                                    </form>
                                </div>
                                <div class="item-quantity">
                                    <label>Količina:</label>
                                    <div class="quantity-controls">
                                        <form method="POST" action="posodobi_kolicino.php" style="display: inline;">
                                            <input type="hidden" name="kosarica_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="akcija" value="zmanjsaj">
                                            <button type="submit" class="qty-btn">-</button>
                                        </form>
                                        <input type="number" value="<?= $item['kolicina'] ?>" readonly>
                                        <form method="POST" action="posodobi_kolicino.php" style="display: inline;">
                                            <input type="hidden" name="kosarica_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="akcija" value="povecaj">
                                            <button type="submit" class="qty-btn">+</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="item-price">
                                    <p class="price"><?= number_format($item['cena'] * $item['kolicina'], 2) ?> €</p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="continue-shopping">
                            <a href="products.php" class="btn-secondary">← Nadaljuj z Nakupovanjem</a>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="order-summary">
                        <h2>Povzetek Naročila</h2>

                        <div class="summary-row">
                            <span>Vmesni seštevek:</span>
                            <span><?= number_format($vmesni_sestevek, 2) ?> €</span>
                        </div>

                        <div class="summary-row">
                            <span>Dostava:</span>
                            <?php if ($dostava == 0): ?>
                                <span class="free">Brezplačno</span>
                            <?php else: ?>
                                <span><?= number_format($dostava, 2) ?> €</span>
                            <?php endif; ?>
                        </div>

                        <div class="summary-row">
                            <span>DDV (22%):</span>
                            <span><?= number_format($ddv, 2) ?> €</span>
                        </div>

                        <hr>

                        <div class="summary-row total">
                            <span>Skupaj:</span>
                            <span><?= number_format($skupaj, 2) ?> €</span>
                        </div>

                        <a href="checkout.php" style="text-decoration: none;">
                            <button class="btn-checkout">
                                Nadaljuj na Plačilo →
                            </button>
                        </a>

                        <div class="security-badge">
                            <p>🔒 Varno plačilo z SSL šifriranjem</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>O Nas</h3>
                <p>Najboljša trgovina! :() </p>
            </div>
            <div class="footer-section">
                <h3>Kontakt</h3>
                <p>Email: info@racunalniki.si</p>
                <p>Telefon: +386 1 234 5678</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Računalniki.si. Vse pravice pridržane.</p>
        </div>
    </footer>
</body>

</html>