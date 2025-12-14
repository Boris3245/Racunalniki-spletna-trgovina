<?php
require_once 'config.php';

echo "<h1>🔧 Kreiranje Admin Računa</h1>";
echo "<hr>";

// Admin podatki
$email = 'admin@racunalniki.si';
$geslo = 'admin123';
$ime = 'Admin';
$priimek = 'Uporabnik';

try {
    // Preveri če admin že obstaja
    $sql_check = "SELECT id, email FROM uporabniki WHERE email = ?";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute([$email]);
    $obstaja = $stmt_check->fetch();

    if ($obstaja) {
        echo "⚠️ <strong>Admin uporabnik že obstaja!</strong><br>";
        echo "Email: <strong>" . $obstaja['email'] . "</strong><br>";
        echo "ID: <strong>" . $obstaja['id'] . "</strong><br><br>";

        // POSODOBI geslo
        echo "🔄 <strong>Posodabljam geslo...</strong><br>";
        $geslo_hash = password_hash($geslo, PASSWORD_BCRYPT);

        $sql_update = "UPDATE uporabniki 
                       SET geslo = ?, 
                           aktiviran = 1,
                           vloga = 'admin'
                       WHERE email = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$geslo_hash, $email]);

        echo "✅ <strong>Geslo uspešno posodobljeno!</strong><br>";
    } else {
        echo "➕ <strong>Kreiram novega admin uporabnika...</strong><br>";

        // Hashiraj geslo
        $geslo_hash = password_hash($geslo, PASSWORD_BCRYPT);

        // Dodaj admin uporabnika
        $sql_insert = "INSERT INTO uporabniki 
                       (ime, priimek, email, geslo, vloga, aktiviran) 
                       VALUES (?, ?, ?, ?, 'admin', 1)";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([$ime, $priimek, $email, $geslo_hash]);

        echo "✅ <strong>Admin uporabnik uspešno kreiran!</strong><br>";
        echo "ID: <strong>" . $pdo->lastInsertId() . "</strong><br>";
    }

    echo "<hr>";
    echo "<h2>🎉 Uspeh!</h2>";
    echo "<div style='background: #48bb78; color: white; padding: 1rem; border-radius: 8px; margin: 1rem 0;'>";
    echo "<strong>Prijavni podatki:</strong><br>";
    echo "Email: <strong>" . $email . "</strong><br>";
    echo "Geslo: <strong>" . $geslo . "</strong>";
    echo "</div>";

    echo "<p><a href='login.php' style='display: inline-block; padding: 1rem 2rem; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;'>➡️ Pojdi na prijavo</a></p>";
} catch (PDOException $e) {
    echo "❌ <strong>Napaka:</strong> " . $e->getMessage();
}

echo "<style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
    h1 { color: #667eea; }
    h2 { color: #333; margin-top: 30px; }
    hr { margin: 20px 0; }
</style>";
