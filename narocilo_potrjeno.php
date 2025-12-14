<?php
require_once 'config.php';
require_once 'check_auth.php';

// Pridobi naročilo ID
$narocilo_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$narocilo_id) {
    header("Location: kosarica.php");
    exit();
}

// Pridobi naročilo
$sql = "SELECT * FROM narocila WHERE id = ? AND uporabnik_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$narocilo_id, $_SESSION['uporabnik_id']]);
$narocilo = $stmt->fetch();

if (!$narocilo) {
    header("Location: kosarica.php");
    exit();
}

// Pridobi postavke naročila
$sql_postavke = "SELECT * FROM postavke_narocila WHERE narocilo_id = ?";
$stmt_postavke = $pdo->prepare($sql_postavke);
$stmt_postavke->execute([$narocilo_id]);
$postavke = $stmt_postavke->fetchAll();

// Generiraj QR kodo (če še ni)
if (empty($narocilo['qr_koda'])) {
    // QR kod text - vse info o naročilu
    $qr_text = "NAROCILO: " . $narocilo['narocilo_stevilka'] . "\n";
    $qr_text .= "ZNESEK: " . number_format($narocilo['skupna_cena'], 2) . " EUR\n";
    $qr_text .= "DATUM: " . date('d.m.Y H:i', strtotime($narocilo['kreiran_datum']));

    // Generiraj QR kodo URL (uporabljamo Google Charts API)
    $qr_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($qr_text);

    // Shrani QR URL v bazo
    $sql_qr = "UPDATE narocila SET qr_koda = ? WHERE id = ?";
    $stmt_qr = $pdo->prepare($sql_qr);
    $stmt_qr->execute([$qr_url, $narocilo_id]);

    $narocilo['qr_koda'] = $qr_url;
}
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Naročilo potrjeno - Računalniki.si</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .confirmation-container {
            max-width: 900px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        .success-box {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            padding: 3rem;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 3rem;
            box-shadow: 0 10px 40px rgba(72, 187, 120, 0.3);
        }

        .success-box h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .success-box .order-number {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 1rem 0;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .info-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .info-card h2 {
            color: #667eea;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row.total {
            font-size: 1.3rem;
            font-weight: bold;
            color: #667eea;
            margin-top: 1rem;
        }

        .qr-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .qr-section img {
            max-width: 300px;
            margin: 1rem auto;
            border: 3px solid #667eea;
            border-radius: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn {
            padding: 1rem 2rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: transform 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .items-table {
            width: 100%;
            margin-top: 1rem;
            border-collapse: collapse;
        }

        .items-table th,
        .items-table td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .items-table th {
            background: #f7fafc;
            font-weight: 600;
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
                <li>Pozdravljeni, <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>!</li>
                <li><a href="logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="confirmation-container">
        <!-- Success Message -->
        <div class="success-box">
            <h1>✅ Naročilo uspešno oddano!</h1>
            <p>Hvala za vaše naročilo. Potrditev smo poslali na vaš email.</p>
            <div class="order-number">
                Številka naročila: <?= escape($narocilo['narocilo_stevilka']) ?>
            </div>
            <p style="font-size: 0.9rem; margin-top: 1rem;">
                📅 Datum: <?= date('d.m.Y H:i', strtotime($narocilo['kreiran_datum'])) ?>
            </p>
        </div>

        <!-- Info Grid -->
        <div class="info-grid">
            <!-- Delivery Info -->
            <div class="info-card">
                <h2>📦 Podatki za dostavo</h2>
                <p><strong><?= escape($narocilo['dostava_ime'] . ' ' . $narocilo['dostava_priimek']) ?></strong></p>
                <p><?= escape($narocilo['dostava_naslov']) ?></p>
                <p><?= escape($narocilo['dostava_posta'] . ' ' . $narocilo['dostava_mesto']) ?></p>
                <p>📞 <?= escape($narocilo['dostava_telefon']) ?></p>
                <?php if ($narocilo['opombe']): ?>
                    <p style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e2e8f0;">
                        <em><?= escape($narocilo['opombe']) ?></em>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Order Summary -->
            <div class="info-card">
                <h2>💰 Povzetek</h2>
                <div class="info-row">
                    <span>Vmesni seštevek:</span>
                    <span><?= number_format($narocilo['skupna_cena'] - $narocilo['ddv'] - $narocilo['dostava'], 2) ?> €</span>
                </div>
                <div class="info-row">
                    <span>DDV (22%):</span>
                    <span><?= number_format($narocilo['ddv'], 2) ?> €</span>
                </div>
                <div class="info-row">
                    <span>Dostava:</span>
                    <span><?= $narocilo['dostava'] > 0 ? number_format($narocilo['dostava'], 2) . ' €' : 'Brezplačno' ?></span>
                </div>
                <div class="info-row total">
                    <span>SKUPAJ:</span>
                    <span><?= number_format($narocilo['skupna_cena'], 2) ?> €</span>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="info-card">
            <h2>🛒 Naročeni izdelki</h2>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Izdelek</th>
                        <th>Cena</th>
                        <th>Količina</th>
                        <th>Skupaj</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($postavke as $item): ?>
                        <tr>
                            <td><strong><?= escape($item['naziv_izdelka']) ?></strong></td>
                            <td><?= number_format($item['cena'], 2) ?> €</td>
                            <td><?= $item['kolicina'] ?>x</td>
                            <td><strong><?= number_format($item['skupaj'], 2) ?> €</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- QR Code -->
        <div class="qr-section">
            <h2>📱 QR koda naročila</h2>
            <p>Skenirajte QR kodo za hitro informacijo o naročilu</p>
            <img src="<?= $narocilo['qr_koda'] ?>" alt="QR koda">
        </div>

        <!-- Actions -->
        <div class="action-buttons">
            <a href="generate_pdf.php?id=<?= $narocilo_id ?>" class="btn btn-primary" target="_blank">
                📄 Prenesi PDF račun
            </a>
            <a href="products.php" class="btn btn-secondary">
                🛍️ Nadaljuj z nakupovanjem
            </a>
        </div>

        <div style="text-align: center; margin-top: 3rem; padding: 2rem; background: #f7fafc; border-radius: 10px;">
            <p style="color: #666;">
                📧 Potrditev naročila in račun sta bila poslana na <strong><?= escape($_SESSION['uporabnik_email']) ?></strong>
            </p>
            <p style="color: #999; font-size: 0.9rem; margin-top: 0.5rem;">
                Če ne prejmete emaila v nekaj minutah, preverite spam folder.
            </p>
        </div>
    </div>

    <footer>
        <div class="footer-content">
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