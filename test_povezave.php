<?php
echo "<h1>🔍 Test povezave na bazo podatkov</h1>";
echo "<hr>";

// Test 1: Povezava na bazo
echo "<h2>1️⃣ Test PDO povezave</h2>";
try {
    // Nastavitve
    define('DB_HOST', 'podatkovna-baza');
    define('DB_NAME', 'racunalniki_trgovina');
    define('DB_USER', 'root');
    define('DB_PASS', 'superVarnoGeslo');
    define('DB_CHARSET', 'utf8mb4');

    // Povezava
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    echo "✅ <strong>Povezava uspešna!</strong><br>";
    echo "Baza: <strong>" . DB_NAME . "</strong><br>";
    echo "Strežnik: <strong>" . DB_HOST . "</strong><br>";
} catch (Exception $e) {
    echo "❌ <strong>Napaka pri povezavi:</strong> " . $e->getMessage() . "<br>";
    die();
}

echo "<hr>";

// Test 2: Branje podatkov
echo "<h2>2️⃣ Test BRANJA podatkov (SELECT)</h2>";
try {
    $sql = "SELECT COUNT(*) as stevilo FROM izdelki";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $rezultat = $stmt->fetch();

    echo "✅ <strong>Branje uspešno!</strong><br>";
    echo "Število izdelkov v bazi: <strong>" . $rezultat['stevilo'] . "</strong><br>";

    // Prikaz prvih 3 izdelkov
    $sql2 = "SELECT id, naziv, cena FROM izdelki LIMIT 3";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute();
    $izdelki = $stmt2->fetchAll();

    echo "<br><strong>Primeri izdelkov:</strong><ul>";
    foreach ($izdelki as $izdelek) {
        echo "<li>ID: {$izdelek['id']} - {$izdelek['naziv']} - {$izdelek['cena']} €</li>";
    }
    echo "</ul>";
} catch (PDOException $e) {
    echo "❌ <strong>Napaka pri branju:</strong> " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 3: Pisanje podatkov
echo "<h2>3️⃣ Test PISANJA podatkov (INSERT)</h2>";
try {
    // Preveri ali testni izdelek že obstaja
    $sql_check = "SELECT id FROM izdelki WHERE naziv = 'TEST IZDELEK - Izbriši me'";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute();
    $obstaja = $stmt_check->fetch();

    if ($obstaja) {
        echo "ℹ️ Testni izdelek že obstaja (ID: {$obstaja['id']})<br>";
        echo "➡️ Izbrišem starega in dodam novega...<br>";

        $sql_delete = "DELETE FROM izdelki WHERE id = ?";
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute([$obstaja['id']]);
    }

    // Dodaj testni izdelek
    $sql_insert = "INSERT INTO izdelki (naziv, opis, cena, zaloga, kategorija_id, znamka_id) 
                   VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_insert = $pdo->prepare($sql_insert);
    $stmt_insert->execute([
        'TEST IZDELEK - Izbriši me',
        'To je testni izdelek za preverjanje pisanja v bazo',
        99.99,
        10,
        1,
        1
    ]);

    $nov_id = $pdo->lastInsertId();

    echo "✅ <strong>Pisanje uspešno!</strong><br>";
    echo "Nov izdelek dodan z ID: <strong>" . $nov_id . "</strong><br>";
} catch (PDOException $e) {
    echo "❌ <strong>Napaka pri pisanju:</strong> " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h2>🎉 Zaključek</h2>";
echo "<p><strong>Če vidiš zelene ✅ oznake, je vse v redu!</strong></p>";
echo "<p>Naslednji korak: Obišči <a href='products.php'><strong>products.php</strong></a></p>";

// CSS styling
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
    h1 { color: #667eea; }
    h2 { color: #333; margin-top: 30px; }
    hr { margin: 20px 0; }
    ul { background: #f5f7fa; padding: 15px 30px; border-radius: 8px; }
    li { margin: 5px 0; }
    a { color: #667eea; text-decoration: none; font-weight: bold; }
    a:hover { text-decoration: underline; }
</style>";
