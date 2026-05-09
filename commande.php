<?php
session_start();
try {
    $host = 'localhost';
    $dbname = 'boutique_db'; 
    $user = 'root';
    $pass = '';
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if (!isset($_SESSION['user'])) {
    header("Location: connexion.php?redirect=1");
    exit;
}
$user_id = $_SESSION['user']['id'];
$succes = "";
$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produit_id = (int)$_POST['produit_id'];
    $quantite = (int)$_POST['quantite'];

    if ($quantite < 1) {
        $erreur = "La quantité doit être au moins 1.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch();

        if (!$produit) {
            $erreur = "Produit introuvable.";
        } elseif ($produit['stock'] < $quantite) {
            $erreur = "Stock insuffisant. Disponible : " . $produit['stock'];
        } else {
            $total = $produit['prix'] * $quantite;

            $ins = $pdo->prepare("INSERT INTO commandes (utilisateur_id, produit_id, quantite, total) VALUES (?, ?, ?, ?)");
            $ins->execute([$user_id, $produit_id, $quantite, $total]);

            $upd = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
            $upd->execute([$quantite, $produit_id]);

            $succes = "Commande passée avec succès ! Total : " . number_format($total, 2) . " DT";
        }
    }
}

$produits_dispo = $pdo->query("SELECT * FROM produits WHERE stock > 0 ORDER BY nom")->fetchAll();

$commandes = $pdo->prepare("
    SELECT c.*, p.nom as produit_nom, p.prix as produit_prix
    FROM commandes c
    JOIN produits p ON c.produit_id = p.id
    WHERE c.utilisateur_id = ?
    ORDER BY c.date_commande DESC
");
$commandes->execute([$user_id]);
$mes_commandes = $commandes->fetchAll();

$produit_preselect = null;
if (isset($_GET['produit'])) {
    $ps = $pdo->prepare("SELECT * FROM produits WHERE id = ? AND stock > 0");
    $ps->execute([(int)$_GET['produit']]);
    $produit_preselect = $ps->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechShop - Commandes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a href="index.php" class="logo">⚡ TechShop</a>
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="produits.php">Produits</a></li>
        <li><a href="commande.php" class="active">Mes Commandes</a></li>
        <li><a href="logout.php">Déconnexion</a></li>
    </ul>
</nav>

<div class="container">
    <div class="section-title">
        <h2>🛒 Passer une Commande</h2>
    </div>

    <?php if ($succes): ?>
        <div class="alert alert-success"><?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; align-items:start">
        <div class="form-container" style="margin:0">
            <h2 style="font-size:20px; margin-bottom:25px">Nouvelle commande</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Produit</label>
                    <select name="produit_id" required onchange="updatePrice(this)">
                        <option value="">-- Choisir un produit --</option>
                        <?php foreach ($produits_dispo as $p): ?>
                            <option value="<?= $p['id'] ?>"
                                    data-prix="<?= $p['prix'] ?>"
                                    data-stock="<?= $p['stock'] ?>"
                                    <?= ($produit_preselect && $produit_preselect['id'] == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nom']) ?> - <?= number_format($p['prix'], 2) ?> DT
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantité</label>
                    <input type="number" name="quantite" min="1" value="1" id="qty" required oninput="updateTotal()">
                    <small id="stock-info" style="color:#888"></small>
                </div>

                <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px">
                    <strong>Total estimé : <span id="total" style="color:#e94560">0.00 DT</span></strong>
                </div>

                <button type="submit" class="btn" style="width:100%">Confirmer la commande</button>
            </form>
        </div>

        <div>
            <h3 style="margin-bottom:20px; color:#1a1a2e">Mes commandes récentes</h3>
            <?php if (empty($mes_commandes)): ?>
                <div class="alert alert-info">Vous n'avez pas encore de commandes.</div>
            <?php else: ?>
                <?php foreach ($mes_commandes as $cmd): ?>
                <div class="order-card">
                    <div>
                        <strong><?= htmlspecialchars($cmd['produit_nom']) ?></strong>
                        <div style="font-size:13px; color:#888; margin-top:4px">
                            Qté : <?= $cmd['quantite'] ?> &bull; <?= date('d/m/Y H:i', strtotime($cmd['date_commande'])) ?>
                        </div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-weight:700; color:#e94560"><?= number_format($cmd['total'], 2) ?> DT</div>
                        <span class="status-badge status-<?= $cmd['statut'] ?>"><?= ucfirst(str_replace('_', ' ', $cmd['statut'])) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer>
    <p>&copy; 2026 TechShop - Tous droits réservés</p>
</footer>

<script>
function updatePrice(select) {
    const opt = select.options[select.selectedIndex];
    const prix = parseFloat(opt.dataset.prix) || 0;
    const stock = parseInt(opt.dataset.stock) || 0;
    document.getElementById('qty').max = stock;
    document.getElementById('stock-info').textContent = stock ? `Stock disponible : ${stock}` : '';
    updateTotal();
}

function updateTotal() {
    const select = document.querySelector('select[name=produit_id]');
    const opt = select.options[select.selectedIndex];
    const prix = parseFloat(opt.dataset.prix) || 0;
    const qty = parseInt(document.getElementById('qty').value) || 0;
    document.getElementById('total').textContent = (prix * qty).toFixed(2) + ' DT';
}
</script>

</body>
</html>
