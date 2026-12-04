<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Récupérer l'année scolaire active
$annee_active = 0;
$stmt = $con->prepare("SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1");
$stmt->execute();
$stmt->setFetchMode(PDO::FETCH_ASSOC);
$row = $stmt->fetch();

if ($row) {
    $annee_active = $row['id'];
} else {
    die("Aucune année scolaire active trouvée.");
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ecole = $_POST['ecole'];
    $fondateur = $_POST['fondateur'];
    $directeur = $_POST['directeur'];
    $secretaire = $_POST['secretaire'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    if ($id) {
        // Modification des informations
        $stmt = $con->prepare("UPDATE ecole SET Ecole = ?,fondateur = ?, directeur = ?, cecretaire = ?, annee = ? WHERE id = ?");
        $stmt->execute([$ecole,$fondateur, $directeur, $secretaire, $annee_active, $id]);
    } else {
        // Insertion des informations
        $stmt = $con->prepare("INSERT INTO ecole (Ecole, directeur, cecretaire, annee) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ecole, $directeur, $secretaire, $annee_active]);
    }
    
    // Rediriger pour éviter la soumission multiple du formulaire
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Récupérer les informations d'une école pour modification
$ecole_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $con->prepare("SELECT * FROM ecole WHERE id = ?");
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_ASSOC);
    $ecole_data = $stmt->fetch();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <?php require_once('./link.php') ?>
</head>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="container mt-2">
                <h1 class="text-center">Gestion de écoles</h1>
                <?php
                  $stmt = $con->prepare("SELECT COUNT(*) FROM ecole");
                  $stmt->execute();
                  $count = $stmt->fetchColumn();
                  
                  // Seulement le SuperAdmin devrait pouvoir ajouter une école entière.
                  if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin'): ?>
                      <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#ecoleModal">
                          Ajouter un établissement
                      </button>
                 <?php endif; ?>
              

                <!-- Modal -->
                <div class="modal fade" id="ecoleModal" tabindex="-1" aria-labelledby="ecoleModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="ecoleModalLabel">
                                    <?= $ecole_data ? 'Modifier une école' : 'Ajouter une école' ?>
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form method="POST" action="" id="ecoleForm">
                                    <div class="mb-3">
                                        <label for="ecole" class="form-label">Nom de l'école</label>
                                        <input type="text" class="form-control" id="ecole" name="ecole" value="<?= htmlspecialchars($ecole_data['Ecole'] ?? '') ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="directeur" class="form-label">Directeur</label>
                                        <input type="text" class="form-control" id="directeur" name="fondateur" value="<?= htmlspecialchars($ecole_data['fondateur'] ?? '') ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="directeur" class="form-label">Directeur</label>
                                        <input type="text" class="form-control" id="directeur" name="directeur" value="<?= htmlspecialchars($ecole_data['directeur'] ?? '') ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="secretaire" class="form-label">Secrétaire</label>
                                        <input type="text" class="form-control" id="secretaire" name="secretaire" value="<?= htmlspecialchars($ecole_data['cecretaire'] ?? '') ?>" required>
                                    </div>

                                    <?php if ($ecole_data): ?>
                                        <input type="hidden" name="id" value="<?= $ecole_data['id'] ?>">
                                    <?php endif; ?>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                                <button type="submit" form="ecoleForm" class="btn btn-primary">Enregistrer</button>
                            </div>
                        </div>
                    </div>
                </div>

                <h2>Liste des écoles</h2>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>fondateur</th>
                            <th>Directeur</th>
                            <th>Secrétaire</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    // Afficher la liste des écoles, indépendant de l'année
                    $stmt = $con->prepare("SELECT id, fondateur, Ecole, directeur, cecretaire FROM ecole");
                    $stmt->execute();
                    $stmt->setFetchMode(PDO::FETCH_ASSOC);

                    while ($row = $stmt->fetch()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['Ecole']) ?></td>
                            <td><?= htmlspecialchars($row['fondateur']) ?></td>
                            <td><?= htmlspecialchars($row['directeur']) ?></td>
                            <td><?= htmlspecialchars($row['cecretaire']) ?></td>
                            <td>
                                <button type="button" class="btn btn-warning btn-sm" 
                                        onclick="window.location.href='?edit=<?= $row['id'] ?>'"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#ecoleModal">
                                    Modifier
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
    // Script pour ouvrir automatiquement le modal si on est en mode édition
    <?php if (isset($_GET['edit'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var myModal = new bootstrap.Modal(document.getElementById('ecoleModal'));
        myModal.show();
    });
    <?php endif; ?>
    </script>
</body>
</html>