<?php
require_once 'config.php';

// Preveri če je uporabnik že prijavljen
$je_prijavljen = isset($_SESSION['uporabnik_id']);
$je_admin = isset($_SESSION['uporabnik_vloga']) && $_SESSION['uporabnik_vloga'] == 'admin';

// Če je admin prijavljen, preusmeri direktno na dashboard
if ($je_admin) {
    header("Location: admin/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spletna Trgovina Računalnikov</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <nav>
            <a href="index.php">
                <div class="logo">Računalniki.si</div>
            </a>
            <ul class="nav-links">
                <?php if ($je_prijavljen): ?>
                    <li><a href="products.php">Izdelki</a></li>
                    <li><a href="kosarica.php">Košarica</a></li>
                    <li>Pozdravljeni, <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>!</li>
                    <li><a href="logout.php">Odjava</a></li>
                <?php else: ?>
                    <li><a href="products.php">Izdelki</a></li>
                    <li><a href="login.php">Prijava</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <section class="hero">
        <h1>Dobrodošli v Spletni Trgovini Računalnikov</h1>
        <p>Najdite popoln računalnik za vaše potrebe. Kakovostni izdelki, konkurenčne cene.</p>

        <?php if ($je_prijavljen): ?>
            <a href="products.php">
                <button class="cta-button">Razišči Izdelke</button>
            </a>
        <?php else: ?>
            <a href="login.php">
                <button class="cta-button">Prijavi se za nakup</button>
            </a>
        <?php endif; ?>
    </section>

    <section id="izdelki">
        <h2>Izpostavljeni Izdelki</h2>

        <?php if (!$je_prijavljen): ?>
            <div style="text-align: center; padding: 2rem; background: #f7fafc; border-radius: 15px; margin-bottom: 2rem;">
                <h3>🔒 Za ogled izdelkov se prijavite</h3>
                <p style="color: #666; margin: 1rem 0;">
                    Naša ponudba je na voljo samo registriranim uporabnikom.
                </p>
                <a href="login.php" style="display: inline-block; padding: 0.8rem 2rem; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; margin-right: 1rem;">
                    Prijavi se
                </a>
                <a href="register.php" style="display: inline-block; padding: 0.8rem 2rem; background: white; color: #667eea; text-decoration: none; border-radius: 8px; font-weight: bold; border: 2px solid #667eea;">
                    Registriraj se
                </a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <div class="product-card">
                    <div class="product-image">🖥️</div>
                    <h3>Gaming Računalnik Pro</h3>
                    <p class="price">1.299,99 €</p>
                    <p class="description">Intel i7, RTX 4060, 16GB RAM, 1TB SSD</p>
                    <div class="rating">★★★★★</div>
                    <a href="products.php"><button class="btn-primary">Razišči Izdelke</button></a>
                </div>

                <div class="product-card">
                    <div class="product-image">💻</div>
                    <h3>Prenosni Računalnik Ultra</h3>
                    <p class="price">899,99 €</p>
                    <p class="description">Intel i5, 8GB RAM, 512GB SSD, 14"</p>
                    <div class="rating">★★★★☆</div>
                    <a href="products.php"><button class="btn-primary">Razišči Izdelke</button></a>
                </div>

                <div class="product-card">
                    <div class="product-image">🖱️</div>
                    <h3>Pisarniški Računalnik</h3>
                    <p class="price">599,99 €</p>
                    <p class="description">Intel i3, 8GB RAM, 256GB SSD</p>
                    <div class="rating">★★★★☆</div>
                    <a href="products.php"><button class="btn-primary">Razišči Izdelke</button></a>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section id="kategorije">
        <h2>Kategorije</h2>
        <div class="categories-grid">
            <div class="category-card">
                <div class="category-icon">💻</div>
                <h3>Prenosniki</h3>
            </div>
            <div class="category-card">
                <div class="category-icon">🖥️</div>
                <h3>Namizni Računalniki</h3>
            </div>
            <div class="category-card">
                <div class="category-icon">🎮</div>
                <h3>Gaming</h3>
            </div>
            <div class="category-card">
                <div class="category-icon">⌨️</div>
                <h3>Dodatna Oprema</h3>
            </div>
        </div>
    </section>

    <section>
        <h2>Zakaj Izbrati Nas?</h2>
        <div class="features-grid">
            <div class="feature">
                <div class="feature-icon">🚚</div>
                <h3>Brezplačna Dostava</h3>
                <p>Za naročila nad 50€</p>
            </div>
            <div class="feature">
                <div class="feature-icon">🛡️</div>
                <h3>2 Leti Garancije</h3>
                <p>Na vse izdelke</p>
            </div>
            <div class="feature">
                <div class="feature-icon">💬</div>
                <h3>24/7 Podpora</h3>
                <p>Vedno tukaj za vas</p>
            </div>
        </div>
    </section>

    <?php if (!$je_prijavljen): ?>
        <section>
            <div class="newsletter">
                <h2>Prijavite se na Novice</h2>
                <p>Registrirajte se in bodite obveščeni o novih izdelkih in posebnih ponudbah</p>
                <a href="register.php">
                    <button class="cta-button" style="margin-top: 1rem;">Registriraj se zdaj</button>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>O Nas</h3>
                <p>Najboljša trgovina! :() </p>
            </div>
            <div class="footer-section">
                <h3>Hitri Povezavi</h3>
                <ul>
                    <li><a href="#">O nas</a></li>
                    <li><a href="#">Kontakt</a></li>
                    <li><a href="#">Pogoji uporabe</a></li>
                    <li><a href="#">Politika zasebnosti</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Kontakt</h3>
                <p>Email: info@racunalniki.si</p>
                <p>Telefon: +386 1 234 5678</p>
                <p>Naslov: Ljubljana, Slovenija</p>
            </div>
            <div class="footer-section">
                <h3>Sledite Nam</h3>
                <div class="social-icons">
                    <a href="#">📘</a>
                    <a href="#">📷</a>
                    <a href="#">🦅</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Računalniki.si. Vse pravice pridržane.</p>
        </div>
    </footer>
</body>

</html>