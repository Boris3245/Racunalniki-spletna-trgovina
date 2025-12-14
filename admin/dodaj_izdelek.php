<?php
require_once '../config.php';

// Preveri če je admin
if (!isset($_SESSION['uporabnik_id']) || $_SESSION['uporabnik_vloga'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$napaka = '';
$uspeh = '';

// DODAJANJE IZDELKA
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $naziv = trim($_POST['naziv']);
    $opis = trim($_POST['opis']);
    $cena = (float)$_POST['cena'];
    $popust = (float)$_POST['popust'];
    $zaloga = (int)$_POST['zaloga'];
    $kategorija_id = (int)$_POST['kategorija_id'];
    $znamka_id = (int)$_POST['znamka_id'];
    $procesor = trim($_POST['procesor']);
    $ram = trim($_POST['ram']);
    $storage = trim($_POST['storage']);
    $graficna = trim($_POST['graficna']);
    $status = $_POST['status'];

    // Validacija
    if (empty($naziv) || empty($cena) || empty($kategorija_id) || empty($znamka_id)) {
        $napaka = "Naziv, cena, kategorija in znamka so obvezna polja!";
    } elseif ($cena <= 0) {
        $napaka = "Cena mora biti večja od 0!";
    } else {
        try {
            // UPLOAD SLIKE
            $slika_glavna = null;

            if (isset($_FILES['slika']) && $_FILES['slika']['error'] == 0) {
                $upload_dir = '../uploads/izdelki/';

                // Kreiraj mapo če ne obstaja
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB

                $file_type = $_FILES['slika']['type'];
                $file_size = $_FILES['slika']['size'];

                if (!in_array($file_type, $allowed_types)) {
                    $napaka = "Dovoljeni so samo JPG, PNG in WEBP formati!";
                } elseif ($file_size > $max_size) {
                    $napaka = "Slika je prevelika! Maksimum 5MB.";
                } else {
                    // Generiraj unikatno ime
                    $ext = pathinfo($_FILES['slika']['name'], PATHINFO_EXTENSION);
                    $filename = 'izdelek_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($_FILES['slika']['tmp_name'], $filepath)) {
                        $slika_glavna = 'uploads/izdelki/' . $filename;
                    } else {
                        $napaka = "Napaka pri nalaganju slike!";
                    }
                }
            }

            if (empty($napaka)) {
                $sql = "INSERT INTO izdelki 
                        (naziv, opis, cena, popust, zaloga, kategorija_id, znamka_id, 
                         procesor, ram, storage, graficna, status, slika_glavna) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $naziv,
                    $opis,
                    $cena,
                    $popust,
                    $zaloga,
                    $kategorija_id,
                    $znamka_id,
                    $procesor,
                    $ram,
                    $storage,
                    $graficna,
                    $status,
                    $slika_glavna
                ]);

                $uspeh = "Izdelek uspešno dodan! ID: " . $pdo->lastInsertId();

                // Počisti formo
                $_POST = [];
            }
        } catch (PDOException $e) {
            $napaka = "Napaka pri dodajanju: " . $e->getMessage();
        }
    }
}

// Pridobi kategorije
$sql_kat = "SELECT * FROM kategorije WHERE aktivna = 1 ORDER BY naziv";
$stmt_kat = $pdo->prepare($sql_kat);
$stmt_kat->execute();
$kategorije = $stmt_kat->fetchAll();

// Pridobi znamke
$sql_znamke = "SELECT * FROM znamke ORDER BY naziv";
$stmt_znamke = $pdo->prepare($sql_znamke);
$stmt_znamke->execute();
$znamke = $stmt_znamke->fetchAll();
?>
<!DOCTYPE html>
<html lang="sl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodaj Izdelek - Admin Panel</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #667eea;
        }

        .admin-header h1 {
            color: #667eea;
            font-size: 2rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #48bb78;
            color: white;
        }

        .alert-error {
            background: #e53e3e;
            color: white;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: transform 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }

        .image-preview {
            margin-top: 1rem;
            max-width: 300px;
        }

        .image-preview img {
            width: 100%;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
    </style>
</head>

<body>
    <header>
        <nav>
            <a href="../index.php">
                <div class="logo">Računalniki.si - ADMIN</div>
            </a>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="../products.php">Izdelki</a></li>
                <li><a href="../logout.php">Odjava</a></li>
            </ul>
        </nav>
    </header>

    <div class="admin-container">
        <div class="admin-header">
            <h1>➕ Dodaj Nov Izdelek</h1>
            <a href="dashboard.php" class="btn-secondary">← Nazaj</a>
        </div>

        <?php if ($napaka): ?>
            <div class="alert alert-error">❌ <?= escape($napaka) ?></div>
        <?php endif; ?>

        <?php if ($uspeh): ?>
            <div class="alert alert-success">✅ <?= escape($uspeh) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <!-- Naziv -->
                <div class="form-group full-width">
                    <label for="naziv">Naziv izdelka *</label>
                    <input type="text" id="naziv" name="naziv" required
                        value="<?= isset($_POST['naziv']) ? escape($_POST['naziv']) : '' ?>">
                </div>

                <!-- Opis -->
                <div class="form-group full-width">
                    <label for="opis">Opis</label>
                    <textarea id="opis" name="opis"><?= isset($_POST['opis']) ? escape($_POST['opis']) : '' ?></textarea>
                </div>

                <!-- UPLOAD SLIKE -->
                <div class="form-group full-width">
                    <label for="slika">📸 Slika izdelka (JPG, PNG, WEBP - Max 5MB)</label>
                    <input type="file" id="slika" name="slika" accept="image/jpeg,image/jpg,image/png,image/webp" onchange="previewImage(this)">
                    <div id="imagePreview" class="image-preview" style="display: none;">
                        <img id="preview" src="" alt="Preview">
                    </div>
                </div>

                <!-- Cena -->
                <div class="form-group">
                    <label for="cena">Cena (€) *</label>
                    <input type="number" id="cena" name="cena" step="0.01" min="0" required
                        value="<?= isset($_POST['cena']) ? escape($_POST['cena']) : '' ?>">
                </div>

                <!-- Popust -->
                <div class="form-group">
                    <label for="popust">Popust (%)</label>
                    <input type="number" id="popust" name="popust" step="0.01" min="0" max="100"
                        value="<?= isset($_POST['popust']) ? escape($_POST['popust']) : '0' ?>">
                </div>

                <!-- Zaloga -->
                <div class="form-group">
                    <label for="zaloga">Zaloga (kos)</label>
                    <input type="number" id="zaloga" name="zaloga" min="0"
                        value="<?= isset($_POST['zaloga']) ? escape($_POST['zaloga']) : '0' ?>">
                </div>

                <!-- Status -->
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="novo">Novo</option>
                        <option value="akcija">Akcija</option>
                        <option value="razprodano">Razprodano</option>
                    </select>
                </div>

                <!-- Kategorija -->
                <div class="form-group">
                    <label for="kategorija_id">Kategorija *</label>
                    <select id="kategorija_id" name="kategorija_id" required>
                        <option value="">-- Izberi kategorijo --</option>
                        <?php foreach ($kategorije as $kat): ?>
                            <option value="<?= $kat['id'] ?>"
                                <?= (isset($_POST['kategorija_id']) && $_POST['kategorija_id'] == $kat['id']) ? 'selected' : '' ?>>
                                <?= escape($kat['naziv']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Znamka -->
                <div class="form-group">
                    <label for="znamka_id">Znamka *</label>
                    <select id="znamka_id" name="znamka_id" required>
                        <option value="">-- Izberi znamko --</option>
                        <?php foreach ($znamke as $znamka): ?>
                            <option value="<?= $znamka['id'] ?>"
                                <?= (isset($_POST['znamka_id']) && $_POST['znamka_id'] == $znamka['id']) ? 'selected' : '' ?>>
                                <?= escape($znamka['naziv']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Procesor -->
                <div class="form-group">
                    <label for="procesor">Procesor</label>
                    <input type="text" id="procesor" name="procesor"
                        placeholder="npr. Intel i7-13700K"
                        value="<?= isset($_POST['procesor']) ? escape($_POST['procesor']) : '' ?>">
                </div>

                <!-- RAM -->
                <div class="form-group">
                    <label for="ram">RAM</label>
                    <input type="text" id="ram" name="ram"
                        placeholder="npr. 16GB DDR5"
                        value="<?= isset($_POST['ram']) ? escape($_POST['ram']) : '' ?>">
                </div>

                <!-- Storage -->
                <div class="form-group">
                    <label for="storage">Storage</label>
                    <input type="text" id="storage" name="storage"
                        placeholder="npr. 1TB NVMe SSD"
                        value="<?= isset($_POST['storage']) ? escape($_POST['storage']) : '' ?>">
                </div>

                <!-- Grafična -->
                <div class="form-group">
                    <label for="graficna">Grafična kartica</label>
                    <input type="text" id="graficna" name="graficna"
                        placeholder="npr. NVIDIA RTX 4060"
                        value="<?= isset($_POST['graficna']) ? escape($_POST['graficna']) : '' ?>">
                </div>

                <!-- Submit -->
                <div class="form-group full-width">
                    <button type="submit" class="btn-submit">✅ Dodaj Izdelek</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const img = document.getElementById('preview');

            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    img.src = e.target.result;
                    preview.style.display = 'block';
                }

                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
    </script>
</body>

</html>