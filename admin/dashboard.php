<?php
require_once '../config.php';

// Preveri če je admin
if (!isset($_SESSION['uporabnik_id']) || $_SESSION['uporabnik_vloga'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Statistika
$sql_stats = "SELECT 
    (SELECT COUNT(*) FROM izdelki) as stevilo_izdelkov,
    (SELECT COUNT(*) FROM uporabniki WHERE vloga = 'uporabnik') as stevilo_uporabnikov,
    (SELECT COUNT(*) FROM narocila) as stevilo_narocil,
    (SELECT SUM(skupna_cena) FROM narocila WHERE status = 'placano') as skupna_prodaja";
$stmt_stats = $pdo->prepare($sql_stats);
$stmt_stats->execute();
$stats = $stmt_stats->fetch();

// Podatki za graf - prodaja po dnevih (zadnjih 7 dni)
$sql_prodaja = "SELECT 
    DATE(kreiran_datum) as datum,
    COUNT(*) as stevilo_narocil,
    SUM(skupna_cena) as skupna_prodaja
    FROM narocila
    WHERE kreiran_datum >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(kreiran_datum)
    ORDER BY datum ASC";
$stmt_prodaja = $pdo->prepare($sql_prodaja);
$stmt_prodaja->execute();
$prodaja_data = $stmt_prodaja->fetchAll();

// Pripravi podatke za Chart.js
$datumi = [];
$prodaja_values = [];
$narocila_values = [];

foreach ($prodaja_data as $row) {
    $datumi[] = date('d.m.Y', strtotime($row['datum']));
    $prodaja_values[] = (float)$row['skupna_prodaja'];
    $narocila_values[] = (int)$row['stevilo_narocil'];
}

// Top 5 izdelkov po prodaji
$sql_top = "SELECT 
    i.naziv,
    SUM(pn.kolicina) as prodanih,
    SUM(pn.skupaj) as zasluzek
    FROM postavke_narocila pn
    JOIN izdelki i ON pn.izdelek_id = i.id
    GROUP BY pn.izdelek_id
    ORDER BY prodanih DESC
    LIMIT 5";
$stmt_top = $pdo->prepare($sql_top);
$stmt_top->execute();
$top_izdelki = $stmt_top->fetchAll();

// Pripravi podatke za pie chart
$top_izdelki_labels = [];
$top_izdelki_data = [];
foreach ($top_izdelki as $item) {
    $top_izdelki_labels[] = $item['naziv'];
    $top_izdelki_data[] = (int)$item['prodanih'];
}

// Zadnjih 10 izdelkov
$sql_izdelki = "SELECT i.*, k.naziv as kategorija, z.naziv as znamka 
                FROM izdelki i
                LEFT JOIN kategorije k ON i.kategorija_id = k.id
                LEFT JOIN znamke z ON i.znamka_id = z.id
                ORDER BY i.kreiran_datum DESC 
                LIMIT 10";
$stmt_izdelki = $pdo->prepare($sql_izdelki);
$stmt_izdelki->execute();
$izdelki = $stmt_izdelki->fetchAll();
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Računalniki.si</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .stat-card .value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .stat-card .label {
            color: #666;
            font-size: 1rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 3rem;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 15px;
            transition: transform 0.3s;
            font-weight: bold;
        }

        .action-btn:hover {
            transform: translateY(-5px);
        }

        .action-btn .icon {
            font-size: 2.5rem;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .chart-container {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .chart-container h2 {
            margin-bottom: 1.5rem;
            color: #333;
            text-align: left;
        }

        .table-container {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }

        .table-container h2 {
            margin-bottom: 1.5rem;
            color: #333;
            text-align: left;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f7fafc;
            font-weight: 600;
            color: #333;
        }

        tr:hover {
            background: #f7fafc;
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .badge-novo {
            background: #667eea;
            color: white;
        }

        .badge-akcija {
            background: #e53e3e;
            color: white;
        }

        .badge-razprodano {
            background: #999;
            color: white;
        }

        .admin-footer {
            margin-top: 4rem;
            background: #2d3748;
            color: white;
            padding: 3rem 2rem;
        }

        .admin-footer-content {
            max-width: 1400px;
            margin: 0 auto;
        }

        .admin-footer h3 {
            color: white;
            margin-bottom: 1rem;
            border-bottom: 2px solid #667eea;
            padding-bottom: 0.5rem;
        }

        .admin-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .admin-link-group h4 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .admin-link-group a {
            display: block;
            color: #cbd5e0;
            text-decoration: none;
            padding: 0.3rem 0;
            transition: color 0.3s;
        }

        .admin-link-group a:hover {
            color: white;
        }
    </style>
</head>

<body>
    <header>
        <nav>
            <a href="dashboard.php">
                <div class="logo">Računalniki.si - ADMIN</div>
            </a>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li>Admin: <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong></li>
                <li><a href="../logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="admin-container">
        <h1 style="text-align: center; color: #667eea; margin-bottom: 2rem;">
            📊 Admin Dashboard
        </h1>

        <!-- Statistika -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">📦</div>
                <div class="value"><?= $stats['stevilo_izdelkov'] ?></div>
                <div class="label">Izdelki</div>
            </div>
            <div class="stat-card">
                <div class="icon">👥</div>
                <div class="value"><?= $stats['stevilo_uporabnikov'] ?></div>
                <div class="label">Uporabniki</div>
            </div>
            <div class="stat-card">
                <div class="icon">🛒</div>
                <div class="value"><?= $stats['stevilo_narocil'] ?></div>
                <div class="label">Naročila</div>
            </div>
            <div class="stat-card">
                <div class="icon">💰</div>
                <div class="value"><?= number_format($stats['skupna_prodaja'] ?? 0, 0) ?> €</div>
                <div class="label">Skupna prodaja</div>
            </div>
        </div>

        <!-- Akcije -->
        <div class="actions-grid">
            <a href="dodaj_izdelek.php" class="action-btn">
                <span class="icon">➕</span>
                <span>Dodaj Izdelek</span>
            </a>
            <a href="izdelki.php" class="action-btn">
                <span class="icon">📝</span>
                <span>Uredi Izdelke</span>
            </a>
            <a href="narocila.php" class="action-btn">
                <span class="icon">📋</span>
                <span>Naročila</span>
            </a>
            <a href="uporabniki.php" class="action-btn">
                <span class="icon">👤</span>
                <span>Uporabniki</span>
            </a>
        </div>

        <!-- GRAFIKONI -->
        <div class="charts-grid">
            <!-- Line Chart - Prodaja po dnevih -->
            <div class="chart-container">
                <h2>📈 Prodaja zadnjih 7 dni</h2>
                <canvas id="prodajaChart"></canvas>
            </div>

            <!-- Pie Chart - Top izdelki -->
            <div class="chart-container">
                <h2>🏆 Top 5 izdelkov</h2>
                <canvas id="topIzdelkiChart"></canvas>
            </div>
        </div>

        <!-- Zadnji izdelki -->
        <div class="table-container">
            <h2>📦 Zadnjih 10 izdelkov</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Naziv</th>
                        <th>Kategorija</th>
                        <th>Znamka</th>
                        <th>Cena</th>
                        <th>Zaloga</th>
                        <th>Status</th>
                        <th>Datum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($izdelki as $izdelek): ?>
                        <tr>
                            <td><?= $izdelek['id'] ?></td>
                            <td><strong><?= escape($izdelek['naziv']) ?></strong></td>
                            <td><?= escape($izdelek['kategorija']) ?></td>
                            <td><?= escape($izdelek['znamka']) ?></td>
                            <td><?= number_format($izdelek['cena'], 2) ?> €</td>
                            <td><?= $izdelek['zaloga'] ?></td>
                            <td>
                                <span class="badge badge-<?= $izdelek['status'] ?>">
                                    <?= strtoupper($izdelek['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d.m.Y', strtotime($izdelek['kreiran_datum'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADMIN FOOTER s linkovima -->
    <footer class="admin-footer">
        <div class="admin-footer-content">
            <h3>🔧 Admin Navigation - Pregled vseh strani</h3>

            <div class="admin-links">
                <div class="admin-link-group">
                    <h4>👁️ Pregled Storitve (kot uporabnik)</h4>
                    <a href="../index.php" target="_blank">📄 Domov (index.php)</a>
                    <a href="../products.php" target="_blank">🛍️ Izdelki (products.php)</a>
                    <a href="../kosarica.php" target="_blank">🛒 Košarica (kosarica.php)</a>
                </div>

                <div class="admin-link-group">
                    <h4>🔐 Avtentikacija</h4>
                    <a href="../login.php" target="_blank">🔑 Prijava (login.php)</a>
                    <a href="../register.php" target="_blank">📝 Registracija (register.php)</a>
                    <a href="../logout.php">🚪 Odjava (logout.php)</a>
                </div>

                <div class="admin-link-group">
                    <h4>⚙️ Admin Funkcije</h4>
                    <a href="dashboard.php">📊 Dashboard</a>
                    <a href="dodaj_izdelek.php">➕ Dodaj Izdelek</a>
                    <a href="izdelki.php">📝 Uredi Izdelke</a>
                    <a href="narocila.php">📋 Naročila</a>
                    <a href="uporabniki.php">👥 Uporabniki</a>
                </div>

                <div class="admin-link-group">
                    <h4>🛠️ Sistem</h4>
                    <a href="../test.php" target="_blank">🧪 Test PHP</a>
                    <a href="../test_povezave.php" target="_blank">🔌 Test Povezave</a>
                    <a href="http://localhost:8001" target="_blank">🗄️ phpMyAdmin</a>
                </div>
            </div>

            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #4a5568; color: #cbd5e0;">
                <p>&copy; 2025 Računalniki.si - Admin Panel</p>
                <p style="font-size: 0.9rem; margin-top: 0.5rem;">
                    Prijavljen kot: <strong><?= escape($_SESSION['uporabnik_ime']) ?></strong>
                    (<?= escape($_SESSION['uporabnik_email']) ?>)
                </p>
            </div>
        </div>
    </footer>

    <script>
        // LINE CHART - Prodaja po dnevih
        const ctxProdaja = document.getElementById('prodajaChart').getContext('2d');
        const prodajaChart = new Chart(ctxProdaja, {
            type: 'line',
            data: {
                labels: <?= json_encode($datumi) ?>,
                datasets: [{
                    label: 'Prodaja (€)',
                    data: <?= json_encode($prodaja_values) ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Število naročil',
                    data: <?= json_encode($narocila_values) ?>,
                    borderColor: '#48bb78',
                    backgroundColor: 'rgba(72, 187, 120, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Prodaja (€)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Število naročil'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });

        // PIE CHART - Top izdelki
        const ctxTop = document.getElementById('topIzdelkiChart').getContext('2d');
        const topChart = new Chart(ctxTop, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($top_izdelki_labels) ?>,
                datasets: [{
                    data: <?= json_encode($top_izdelki_data) ?>,
                    backgroundColor: [
                        '#667eea',
                        '#48bb78',
                        '#ed8936',
                        '#e53e3e',
                        '#9f7aea'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>

</html>