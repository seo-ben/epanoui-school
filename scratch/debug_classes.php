<?php
require '../config/config.php';
session_start();

$ecole_id = $_SESSION['ecole_id'] ?? 1;

echo "<h3>Diagnostic des classes pour ecole_id = $ecole_id</h3>";

// Année active
$stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);
echo "<p>Année active: ID=<b>{$annee['id']}</b> ({$annee['annee']})</p>";

// Toutes les classes de cette école
$stmt = $con->prepare("SELECT id, nom, annee_id, ecole_id, niveau_id, niveau_classe_id FROM classes WHERE ecole_id = ?");
$stmt->execute([$ecole_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h4>Toutes les classes (ecole_id=$ecole_id) :</h4>";
echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Nom</th><th>annee_id</th><th>ecole_id</th><th>niveau_id</th><th>niveau_classe_id</th></tr>";
foreach ($classes as $c) {
    $color = ($c['annee_id'] == $annee['id']) ? 'green' : 'red';
    echo "<tr style='color:$color'><td>{$c['id']}</td><td>{$c['nom']}</td><td>{$c['annee_id']}</td><td>{$c['ecole_id']}</td><td>{$c['niveau_id']}</td><td>{$c['niveau_classe_id']}</td></tr>";
}
echo "</table>";
echo "<p style='color:green'>Vert = correspond à l'année active</p>";
echo "<p style='color:red'>Rouge = ne correspond PAS à l'année active (ne s'affichera pas)</p>";

// Classes avec le filtre exact de note_test.php
echo "<h4>Requête exacte de note_test.php :</h4>";
$stmt = $con->prepare("SELECT id, nom, niveau_classe_id FROM classes WHERE annee_id = ? AND ecole_id = ? ORDER BY nom");
$stmt->execute([$annee['id'], $ecole_id]);
$filtered = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<p>Résultat : <b>" . count($filtered) . " classes</b></p>";
foreach ($filtered as $c) {
    echo "- {$c['nom']} (ID: {$c['id']})<br>";
}
?>
