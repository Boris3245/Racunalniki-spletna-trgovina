<?php
require_once 'config.php';

// ===== ZAŠČITA - Samo prijavljeni uporabniki =====
require_once 'check_auth.php';

// PISANJE PODATKOV - Dodajanje izdelka v košarico
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['izdelek_id'])) {

    $izdelek_id = (int)$_POST['izdelek_id'];
    $kolicina = isset($_POST['kolicina']) ? (int)$_POST['kolicina'] : 1;

    // Uporabi ID prijavljenega uporabnika
    $uporabnik_id = $_SESSION['uporabnik_id'];

    try {
        // Preveri ali izdelek obstaja
        $sql_check = "SELECT id, naziv, cena, zaloga FROM izdelki WHERE id = ?";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$izdelek_id]);
        $izdelek = $stmt_check->fetch();

        if (!$izdelek) {
            $_SESSION['napaka'] = "Izdelek ne obstaja!";
            header("Location: products.php");
            exit();
        }

        if ($izdelek['zaloga'] < $kolicina) {
            $_SESSION['napaka'] = "Izdelek ni na zalogi v želeni količini!";
            header("Location: products.php");
            exit();
        }

        // Preveri ali je izdelek že v košarici
        $sql_exists = "SELECT id, kolicina FROM kosarica 
                      WHERE uporabnik_id = ? AND izdelek_id = ?";
        $stmt_exists = $pdo->prepare($sql_exists);
        $stmt_exists->execute([$uporabnik_id, $izdelek_id]);
        $obstojen = $stmt_exists->fetch();

        if ($obstojen) {
            // Posodobi količino
            $nova_kolicina = $obstojen['kolicina'] + $kolicina;

            // Preveri zaloge
            if ($izdelek['zaloga'] < $nova_kolicina) {
                $_SESSION['napaka'] = "Ni dovolj zaloge! Na voljo: " . $izdelek['zaloga'] . " kosov";
                header("Location: products.php");
                exit();
            }

            $sql_update = "UPDATE kosarica SET kolicina = ? WHERE id = ?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$nova_kolicina, $obstojen['id']]);
        } else {
            // Dodaj nov izdelek v košarico - NE uporabljamo več session_id
            $sql_insert = "INSERT INTO kosarica (uporabnik_id, izdelek_id, kolicina) 
                          VALUES (?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->execute([$uporabnik_id, $izdelek_id, $kolicina]);
        }

        $_SESSION['uspeh'] = "Izdelek '" . $izdelek['naziv'] . "' dodan v košarico!";
        header("Location: kosarica.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['napaka'] = "Napaka pri dodajanju v košarico: " . $e->getMessage();
        header("Location: products.php");
        exit();
    }
} else {
    header("Location: products.php");
    exit();
}
