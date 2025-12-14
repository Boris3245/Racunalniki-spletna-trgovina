<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kosarica_id']) && isset($_POST['akcija'])) {
    $kosarica_id = (int)$_POST['kosarica_id'];
    $akcija = $_POST['akcija'];

    try {
        $sql = "SELECT kolicina FROM kosarica WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kosarica_id]);
        $item = $stmt->fetch();

        if ($item) {
            $nova_kolicina = $item['kolicina'];

            if ($akcija == 'povecaj') {
                $nova_kolicina++;
            } elseif ($akcija == 'zmanjsaj' && $nova_kolicina > 1) {
                $nova_kolicina--;
            }

            $sql_update = "UPDATE kosarica SET kolicina = ? WHERE id = ?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$nova_kolicina, $kosarica_id]);

            $_SESSION['uspeh'] = "Količina posodobljena!";
        }
    } catch (PDOException $e) {
        $_SESSION['napaka'] = "Napaka: " . $e->getMessage();
    }
}

header("Location: kosarica.php");
exit();
