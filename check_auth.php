<?php

/**
 * Middleware za preverjanje ali je uporabnik prijavljen
 */

// Preveri če je uporabnik prijavljen
if (!isset($_SESSION['uporabnik_id'])) {
    // Shrani trenutno URL za redirect po prijavi
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

    // Nastavi sporočilo
    $_SESSION['napaka'] = "Za dostop do te strani se morate prijaviti!";

    // Preusmeri na prijavo
    header("Location: login.php");
    exit();
}
