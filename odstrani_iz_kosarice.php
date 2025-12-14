<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kosarica_id'])) {
    $kosarica_id = (int)$_POST['kosarica_id'];

    try {
        $sql = "DELETE FROM kosarica WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kosarica_id]);

        $_SESSION['uspeh'] = "Izdelek odstranjen iz košarice!";
    } catch (PDOException $e) {
        $_SESSION['napaka'] = "Napaka: " . $e->getMessage();
    }
}

header("Location: kosarica.php");
exit();
