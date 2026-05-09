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

$recherche = $_GET['q'] ?? '';
$categorie = $_GET['cat'] ?? '';

$sql = "SELECT * FROM produits WHERE 1=1";
$params = [];

if (!empty($recherche)) {
    $sql .= " AND (nom LIKE ? OR description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

if (!empty($categorie)) {
    $sql .= " AND categorie = ?";
    $params[] = $categorie;
}

$sql .= " ORDER BY date_ajout DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

$cats = $pdo->query("SELECT DISTINCT categorie FROM produits ORDER BY categorie")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechShop - Produits</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a href="index.php" class="logo">⚡ TechShop</a>
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="produits.php" class="active">Produits</a></li>
        <li><a href="commande.php">Mes Commandes</a></li>
        <li><a href="logout.php">Déconnexion</a></li>
    </ul>
</nav>

<div class="container">
    <div class="section-title">
        <h2>Nos Produits</h2>
        <p>Bonjour <?= htmlspecialchars($_SESSION['user']['prenom']) ?>, explorez notre catalogue</p>
    </div>

    <form method="GET" style="display:flex; gap:15px; margin-bottom:35px; flex-wrap:wrap">
        <input type="text" name="q" placeholder="Rechercher un produit..." value="<?= htmlspecialchars($recherche) ?>"
               style="flex:1; padding:12px 15px; border:2px solid #e8e8e8; border-radius:8px; font-size:15px; outline:none; min-width:200px">
        <select name="cat" style="padding:12px 15px; border:2px solid #e8e8e8; border-radius:8px; font-size:15px; outline:none">
            <option value="">Toutes les catégories</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= htmlspecialchars($c['categorie']) ?>" <?= $categorie === $c['categorie'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['categorie']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filtrer</button>
        <?php if ($recherche || $categorie): ?>
            <a href="produits.php" class="btn btn-secondary">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if (empty($produits)): ?>
        <div class="alert alert-info">Aucun produit trouvé.</div>
    <?php else: ?>
        <p style="margin-bottom:20px; color:#666"><?= count($produits) ?> produit(s) trouvé(s)</p>
        <div class="products-grid">
            <?php foreach ($produits as $p): ?>
                <div class="product-card">
                    <div class="product-img-container">
                        <?php if (!empty($p['image'])): ?>
                            <img src="images/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>" style="width:100%; height:200px; object-fit:cover;">
                        <?php else: ?>
                            <div class="placeholder-img">🖥️</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <span class="badge badge-cat"><?= htmlspecialchars($p['categorie']) ?></span>
                        <h3><?= htmlspecialchars($p['nom']) ?></h3>
                        <p><?= htmlspecialchars(substr($p['description'], 0, 90)) ?>...</p>
                        <div class="product-price"><?= number_format($p['prix'], 2) ?> DT</div>
                        <p style="font-size:12px; color:<?= $p['stock'] > 0 ? '#28a745' : '#dc3545' ?>; margin-bottom:12px">
                            <?= $p['stock'] > 0 ? "✓ En stock ({$p['stock']})" : " Rupture de stock" ?>
                        </p>
                        <?php if ($p['stock'] > 0): ?>
                            <a href="commande.php?produit=<?= $p['id'] ?>" class="btn btn-sm">🛒 Commander</a>
                        <?php else: ?>
                            <button class="btn btn-sm" disabled style="opacity:0.5; cursor:not-allowed">Indisponible</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<footer>
    <p>&copy; 2026 TechShop - Tous droits réservés</p>
</footer>

</body>
</html>