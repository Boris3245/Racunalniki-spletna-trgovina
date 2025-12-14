<?php
require_once 'config.php';

// ===== ZAŠČITA - Samo prijavljeni uporabniki =====
require_once 'check_auth.php';

// ===== ISKANJE IN FILTRI =====
$iskanje = isset($_GET['iskanje']) ? trim($_GET['iskanje']) : '';
$kategorije_filter = isset($_GET['kategorija']) ? $_GET['kategorija'] : [];
$znamke_filter = isset($_GET['znamka']) ? $_GET['znamka'] : [];
$cena_od = isset($_GET['cena_od']) ? (float)$_GET['cena_od'] : 0;
$cena_do = isset($_GET['cena_do']) ? (float)$_GET['cena_do'] : 10000;
$sortiranje = isset($_GET['sort']) ? $_GET['sort'] : '';

// ===== SQL POIZVEDBA =====
$sql = "SELECT i.*, k.naziv as kategorija_naziv, z.naziv as znamka_naziv 
        FROM izdelki i 
        LEFT JOIN kategorije k ON i.kategorija_id = k.id 
        LEFT JOIN znamke z ON i.znamka_id = z.id 
        WHERE 1=1";

$params = [];

// Iskanje po imenu ali opisu
if (!empty($iskanje)) {
    $sql .= " AND (i.naziv LIKE ? OR i.opis LIKE ? OR i.procesor LIKE ?)";
    $search_term = "%{$iskanje}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Filter po kategorijah
if (!empty($kategorije_filter)) {
    $placeholders = str_repeat('?,', count($kategorije_filter) - 1) . '?';
    $sql .= " AND i.kategorija_id IN ($placeholders)";
    $params = array_merge($params, $kategorije_filter);
}

// Filter po znamkah
if (!empty($znamke_filter)) {
    $placeholders = str_repeat('?,', count($znamke_filter) - 1) . '?';
    $sql .= " AND i.znamka_id IN ($placeholders)";
    $params = array_merge($params, $znamke_filter);
}

// Filter po ceni
$sql .= " AND i.cena BETWEEN ? AND ?";
$params[] = $cena_od;
$params[] = $cena_do;

// Sortiranje
switch ($sortiranje) {
    case 'cena_asc':
        $sql .= " ORDER BY i.cena ASC";
        break;
    case 'cena_desc':
        $sql .= " ORDER BY i.cena DESC";
        break;
    case 'ime_asc':
        $sql .= " ORDER BY i.naziv ASC";
        break;
    case 'ime_desc':
        $sql .= " ORDER BY i.naziv DESC";
        break;
    case 'ocena':
        $sql .= " ORDER BY i.ocena DESC";
        break;
    default:
        $sql .= " ORDER BY i.kreiran_datum DESC";
}

$sql .= " LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$izdelki = $stmt->fetchAll();

// Pridobivanje kategorij za filtre
$sql_kategorije = "SELECT k.*, COUNT(i.id) as stevilo 
                   FROM kategorije k 
                   LEFT JOIN izdelki i ON k.id = i.kategorija_id 
                   WHERE k.aktivna = 1 
                   GROUP BY k.id";
$stmt_kat = $pdo->prepare($sql_kategorije);
$stmt_kat->execute();
$kategorije = $stmt_kat->fetchAll();

// Pridobivanje znamk za filtre
$sql_znamke = "SELECT z.*, COUNT(i.id) as stevilo 
               FROM znamke z 
               LEFT JOIN izdelki i ON z.id = i.znamka_id 
               GROUP BY z.id 
               HAVING stevilo > 0 
               ORDER BY z.naziv";
$stmt_znamke = $pdo->prepare($sql_znamke);
$stmt_znamke->execute();
$znamke = $stmt_znamke->fetchAll();

// Število vseh izdelkov
$sql_count = "SELECT COUNT(*) as skupaj FROM izdelki WHERE cena BETWEEN ? AND ?";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute([$cena_od, $cena_do]);
$skupaj_izdelkov = $stmt_count->fetch()['skupaj'];
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Izdelki - Spletna Trgovina Računalnikov</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="products.css">
</head>

<body>
    <header>
        <nav>
            <a href="index.html">
                <div class="logo">Računalniki.si</div>
            </a>
            <ul class="nav-links">
                <li><a href="kosarica.php">Košarica</a></li>
                <li><a href="2fa_setup.php">🔐 2FA</a></li>
                <li>Pozdravljeni, <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>!</li>
                <li><a href="logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="breadcrumb">
        <div class="container">
            <a href="index.html">Domov</a> / <span>Izdelki</span>
        </div>
    </div>

    <section class="products-section">
        <div class="container">
            <div class="products-layout">
                <!-- Sidebar Filters -->
                <aside class="filters-sidebar">
                    <h2>Filtri</h2>
                    <form method="GET" action="products.php" id="filter-form">

                        <!-- Iskanje -->
                        <div class="filter-group">
                            <h3>Iskanje</h3>
                            <input type="text" name="iskanje" class="search-input"
                                placeholder="Išči izdelke..."
                                value="<?= escape($iskanje) ?>">
                        </div>

                        <!-- Kategorije -->
                        <div class="filter-group">
                            <h3>Kategorije</h3>
                            <?php foreach ($kategorije as $kat): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="kategorija[]"
                                        value="<?= $kat['id'] ?>"
                                        <?= in_array($kat['id'], $kategorije_filter) ? 'checked' : '' ?>>
                                    <?= escape($kat['naziv']) ?>
                                    <span>(<?= $kat['stevilo'] ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <!-- Cena -->
                        <div class="filter-group">
                            <h3>Cena</h3>
                            <div class="price-inputs">
                                <input type="number" name="cena_od" placeholder="Od"
                                    value="<?= $cena_od ?>" min="0">
                                <span>-</span>
                                <input type="number" name="cena_do" placeholder="Do"
                                    value="<?= $cena_do ?>" min="0">
                            </div>
                        </div>

                        <!-- Znamke -->
                        <div class="filter-group">
                            <h3>Znamka</h3>
                            <?php foreach ($znamke as $znamka): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="znamka[]"
                                        value="<?= $znamka['id'] ?>"
                                        <?= in_array($znamka['id'], $znamke_filter) ? 'checked' : '' ?>>
                                    <?= escape($znamka['naziv']) ?>
                                    <span>(<?= $znamka['stevilo'] ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" class="btn-primary">Filtriraj</button>
                        <a href="products.php" class="btn-reset">Počisti Filtre</a>
                    </form>
                </aside>

                <!-- Products Area -->
                <div class="products-area">
                    <!-- Toolbar -->
                    <div class="products-toolbar">
                        <div class="results-count">
                            <p>Prikazujem <strong><?= count($izdelki) ?></strong> od
                                <strong><?= $skupaj_izdelkov ?></strong> izdelkov
                            </p>
                        </div>
                        <div class="sort-options">
                            <label>Razvrsti:</label>
                            <select id="sort-select" onchange="document.getElementById('filter-form').submit()">
                                <option value="" <?= $sortiranje == '' ? 'selected' : '' ?>>Privzeto</option>
                                <option value="cena_asc" <?= $sortiranje == 'cena_asc' ? 'selected' : '' ?>>
                                    Cena: Nizka do Visoka
                                </option>
                                <option value="cena_desc" <?= $sortiranje == 'cena_desc' ? 'selected' : '' ?>>
                                    Cena: Visoka do Nizka
                                </option>
                                <option value="ime_asc" <?= $sortiranje == 'ime_asc' ? 'selected' : '' ?>>
                                    Ime: A-Z
                                </option>
                                <option value="ime_desc" <?= $sortiranje == 'ime_desc' ? 'selected' : '' ?>>
                                    Ime: Z-A
                                </option>
                                <option value="ocena" <?= $sortiranje == 'ocena' ? 'selected' : '' ?>>
                                    Najboljše ocenjeno
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="products-grid">
                        <?php if (empty($izdelki)): ?>
                            <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                                <h3>Ni najdenih izdelkov</h3>
                                <p>Poskusite spremeniti filtre ali iskalni niz.</p>
                                <a href="products.php" class="btn-primary" style="display: inline-block; margin-top: 1rem;">
                                    Počisti filtre
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($izdelki as $izdelek):
                                $cena_z_popustom = $izdelek['cena'] * (1 - $izdelek['popust'] / 100);
                            ?>
                                <div class="product-card">
                                    <?php if ($izdelek['status'] == 'novo'): ?>
                                        <div class="product-badge">NOVO</div>
                                    <?php elseif ($izdelek['popust'] > 0): ?>
                                        <div class="product-badge sale">-<?= $izdelek['popust'] ?>%</div>
                                    <?php endif; ?>

                                    <div class="product-image">
                                        <img src="<?= $izdelek['slika_glavna'] ?? 'https://via.placeholder.com/300x200' ?>"
                                            alt="<?= escape($izdelek['naziv']) ?>">
                                        <div class="quick-view">
                                            <button onclick="window.location.href='izdelek.php?id=<?= $izdelek['id'] ?>'">
                                                👁️ Hiter pregled
                                            </button>
                                        </div>
                                    </div>

                                    <div class="product-info">
                                        <h3><?= escape($izdelek['naziv']) ?></h3>
                                        <div class="rating">
                                            <?php
                                            $ocena = round($izdelek['ocena']);
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $ocena ? '★' : '☆';
                                            }
                                            ?>
                                            <span>(<?= $izdelek['stevilo_ocen'] ?>)</span>
                                        </div>
                                        <p class="description">
                                            <?= escape($izdelek['procesor']) ?>,
                                            <?= escape($izdelek['ram']) ?>,
                                            <?= escape($izdelek['storage']) ?>
                                        </p>
                                        <div class="product-footer">
                                            <?php if ($izdelek['popust'] > 0): ?>
                                                <p class="price">
                                                    <?= number_format($cena_z_popustom, 2) ?> €
                                                    <span class="old-price"><?= number_format($izdelek['cena'], 2) ?> €</span>
                                                </p>
                                            <?php else: ?>
                                                <p class="price"><?= number_format($izdelek['cena'], 2) ?> €</p>
                                            <?php endif; ?>

                                            <form method="POST" action="dodaj_v_kosaricu.php" style="display: inline;">
                                                <input type="hidden" name="izdelek_id" value="<?= $izdelek['id'] ?>">
                                                <button type="submit" class="btn-add-cart">🛒 Dodaj</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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

    <script>
        // Auto-submit forme ko spremenimo sortiranje
        document.getElementById('sort-select').addEventListener('change', function() {
            const form = document.getElementById('filter-form');

            // Dodaj sortiranje v formo
            let sortInput = form.querySelector('input[name="sort"]');
            if (!sortInput) {
                sortInput = document.createElement('input');
                sortInput.type = 'hidden';
                sortInput.name = 'sort';
                form.appendChild(sortInput);
            }
            sortInput.value = this.value;

            form.submit();
        });

        // Auto-submit forme ko spremenimo katerikoli checkbox
        const checkboxes = document.querySelectorAll('.filter-group input[type="checkbox"]');
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                document.getElementById('filter-form').submit();
            });
        });
    </script>
</body>

</html>