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
$stmt = $pdo->query("SELECT * FROM produits ORDER BY date_ajout DESC LIMIT 4");
$produits = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechShop - Accueil</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a href="index.php" class="logo">⚡ TechShop</a>
    <ul>
        <li><a href="index.php" class="active">Accueil</a></li>
        <li><a href="produits.php">Produits</a></li>
        <?php if (isset($_SESSION['user'])): ?>
            <li><a href="commande.php">Mes Commandes</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        <?php else: ?>
            <li><a href="connexion.php">Connexion</a></li>
            <li><a href="inscription.php">S'inscrire</a></li>
        <?php endif; ?>
    </ul>
</nav>

<section class="hero">
    <h1>Bienvenue sur TechShop</h1>
    <p>Découvrez les meilleurs produits technologiques au meilleur prix</p>
    <a href="produits.php" class="btn">Voir nos produits</a>
    <?php if (!isset($_SESSION['user'])): ?>
        <a href="inscription.php" class="btn btn-secondary" style="margin-left:15px">Créer un compte</a>
    <?php endif; ?>
</section>

<div class="container">
    <div class="features-grid">
        <div class="feature-card">
            <div class="icon">🚚</div>
            <h3>Livraison Rapide</h3>
            <p>Livraison express en 24h partout en Tunisie</p>
        </div>
        <div class="feature-card">
            <div class="icon">🔒</div>
            <h3>Paiement Sécurisé</h3>
            <p>Toutes les transactions sont sécurisées et cryptées</p>
        </div>
        <div class="feature-card">
            <div class="icon">🔄</div>
            <h3>Retour Facile</h3>
            <p>Retour gratuit sous 30 jours sans conditions</p>
        </div>
        <div class="feature-card">
            <div class="icon">💬</div>
            <h3>Support 24/7</h3>
            <p>Une équipe disponible pour vous aider à tout moment</p>
        </div>
    </div>
</div>

<footer>
    <p>&copy; 2026 TechShop - Tous droits réservés</p>
</footer>

</body>
</html>
