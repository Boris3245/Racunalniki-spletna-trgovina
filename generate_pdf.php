<?php
require_once 'config.php';
require_once 'check_auth.php';

// Pridobi naročilo ID
$narocilo_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$narocilo_id) {
    die("Napaka: ID naročila ni podan!");
}

// Pridobi naročilo
$sql = "SELECT * FROM narocila WHERE id = ? AND uporabnik_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$narocilo_id, $_SESSION['uporabnik_id']]);
$narocilo = $stmt->fetch();

if (!$narocilo) {
    die("Napaka: Naročilo ne obstaja ali nimate dostopa!");
}

// Pridobi postavke
$sql_postavke = "SELECT * FROM postavke_narocila WHERE narocilo_id = ?";
$stmt_postavke = $pdo->prepare($sql_postavke);
$stmt_postavke->execute([$narocilo_id]);
$postavke = $stmt_postavke->fetchAll();

// Pridobi uporabnika
$sql_user = "SELECT * FROM uporabniki WHERE id = ?";
$stmt_user = $pdo->prepare($sql_user);
$stmt_user->execute([$_SESSION['uporabnik_id']]);
$uporabnik = $stmt_user->fetch();

// Generiraj HTML za PDF
ob_start();
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.6;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #667eea;
        }

        .header h1 {
            color: #667eea;
            font-size: 28pt;
            margin: 0;
        }

        .header p {
            color: #666;
            margin: 5px 0;
        }

        .invoice-info {
            margin: 20px 0;
            background: #f7fafc;
            padding: 15px;
            border-radius: 5px;
        }

        .invoice-info table {
            width: 100%;
        }

        .invoice-info td {
            padding: 5px;
        }

        .invoice-info .label {
            font-weight: bold;
            color: #667eea;
        }

        .section {
            margin: 30px 0;
        }

        .section h2 {
            color: #667eea;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .items-table th {
            background: #667eea;
            color: white;
            padding: 10px;
            text-align: left;
        }

        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .items-table tr:last-child td {
            border-bottom: 2px solid #667eea;
        }

        .summary {
            float: right;
            width: 300px;
            margin-top: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-row.total {
            font-size: 16pt;
            font-weight: bold;
            color: #667eea;
            border-top: 3px solid #667eea;
            border-bottom: 3px solid #667eea;
            margin-top: 10px;
            padding-top: 15px;
        }

        .qr-code {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: #f7fafc;
            border-radius: 5px;
        }

        .qr-code img {
            width: 200px;
            height: 200px;
        }

        .footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            color: #666;
            font-size: 10pt;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <h1>RAČUNALNIKI.SI</h1>
        <p>Ljubljana, Slovenija | info@racunalniki.si | +386 1 234 5678</p>
    </div>

    <!-- Invoice Info -->
    <div class="invoice-info">
        <table>
            <tr>
                <td class="label">Številka računa:</td>
                <td><?= escape($narocilo['narocilo_stevilka']) ?></td>
                <td class="label">Datum izdaje:</td>
                <td><?= date('d.m.Y', strtotime($narocilo['kreiran_datum'])) ?></td>
            </tr>
            <tr>
                <td class="label">Status:</td>
                <td><?= strtoupper($narocilo['status']) ?></td>
                <td class="label">Ura izdaje:</td>
                <td><?= date('H:i', strtotime($narocilo['kreiran_datum'])) ?></td>
            </tr>
        </table>
    </div>

    <!-- Customer Info -->
    <div class="section">
        <h2>Kupec</h2>
        <p>
            <strong><?= escape($uporabnik['ime'] . ' ' . $uporabnik['priimek']) ?></strong><br>
            Email: <?= escape($uporabnik['email']) ?><br>
            Telefon: <?= escape($uporabnik['telefon']) ?>
        </p>
    </div>

    <!-- Delivery Info -->
    <div class="section">
        <h2>Dostava</h2>
        <p>
            <strong><?= escape($narocilo['dostava_ime'] . ' ' . $narocilo['dostava_priimek']) ?></strong><br>
            <?= escape($narocilo['dostava_naslov']) ?><br>
            <?= escape($narocilo['dostava_posta'] . ' ' . $narocilo['dostava_mesto']) ?><br>
            Telefon: <?= escape($narocilo['dostava_telefon']) ?>
        </p>
        <?php if ($narocilo['opombe']): ?>
            <p><em>Opombe: <?= escape($narocilo['opombe']) ?></em></p>
        <?php endif; ?>
    </div>

    <!-- Items -->
    <div class="section">
        <h2>Naročeni izdelki</h2>
        <table class="items-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Izdelek</th>
                    <th>Cena</th>
                    <th>Količina</th>
                    <th>Skupaj</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1;
                foreach ($postavke as $item): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= escape($item['naziv_izdelka']) ?></td>
                        <td><?= number_format($item['cena'], 2) ?> €</td>
                        <td><?= $item['kolicina'] ?>x</td>
                        <td><?= number_format($item['skupaj'], 2) ?> €</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary -->
    <div class="summary">
        <div class="summary-row">
            <span>Vmesni seštevek:</span>
            <span><?= number_format($narocilo['skupna_cena'] - $narocilo['ddv'] - $narocilo['dostava'], 2) ?> €</span>
        </div>
        <div class="summary-row">
            <span>DDV (22%):</span>
            <span><?= number_format($narocilo['ddv'], 2) ?> €</span>
        </div>
        <div class="summary-row">
            <span>Dostava:</span>
            <span><?= $narocilo['dostava'] > 0 ? number_format($narocilo['dostava'], 2) . ' €' : 'Brezplačno' ?></span>
        </div>
        <div class="summary-row total">
            <span>SKUPAJ:</span>
            <span><?= number_format($narocilo['skupna_cena'], 2) ?> €</span>
        </div>
    </div>

    <div style="clear: both;"></div>

    <!-- QR Code -->
    <?php if ($narocilo['qr_koda']): ?>
        <div class="qr-code">
            <h3>QR koda naročila</h3>
            <img src="<?= $narocilo['qr_koda'] ?>" alt="QR koda">
            <p>Skenirajte za hitro informacijo o naročilu</p>
        </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="footer">
        <p><strong>Hvala za vaše naročilo!</strong></p>
        <p>Računalniki.si | Ljubljana, Slovenija</p>
        <p>www.racunalniki.si | info@racunalniki.si | +386 1 234 5678</p>
    </div>
</body>

</html>
<?php
$html = ob_get_clean();

// Za development - prikaži HTML
// Za production - uporabi PDF library (TCPDF, FPDF, ili wkhtmltopdf)

// OPCIJA 1: Prikaži HTML (za testiranje)
echo $html;

// OPCIJA 2: Generiraj PDF z DomPDF (potrebna instalacija preko Composer)
/*
require_once 'vendor/autoload.php';
use Dompdf\Dompdf;

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("racun_" . $narocilo['narocilo_stevilka'] . ".pdf", ["Attachment" => true]);
*/

// OPCIJA 3: Browser print (najlakše za sada)
?>
<script>
    // Auto print nakon učitavanja
    window.onload = function() {
        if (confirm('Želite odštampati račun?')) {
            window.print();
        }
    };
</script>
<?php
// Shrani PDF path u bazu (simulacija)
$pdf_filename = 'racun_' . $narocilo['narocilo_stevilka'] . '.pdf';
$sql_pdf = "UPDATE narocila SET pdf_racun = ? WHERE id = ?";
$stmt_pdf = $pdo->prepare($sql_pdf);
$stmt_pdf->execute([$pdf_filename, $narocilo_id]);
?>