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
        $stmt = $con->prepare("UPDATE ecole SET Ecole = ?, fondateur = ?, directeur = ?, cecretaire = ?, annee = ? WHERE id = ?");
        $stmt->execute([$ecole, $fondateur, $directeur, $secretaire, $annee_active, $id]);
    } else {
        // Insertion des informations
        $stmt = $con->prepare("INSERT INTO ecole (Ecole, fondateur, directeur, cecretaire, annee) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ecole, $fondateur, $directeur, $secretaire, $annee_active]);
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

// Liste des écoles
$stmt = $con->prepare("SELECT id, fondateur, Ecole, directeur, cecretaire FROM ecole ORDER BY id DESC");
$stmt->execute();
$ecoles = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Gestion des écoles';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Gestion des écoles</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Administrez les établissements, fondateurs, directeurs et secrétaires.</p>
    </div>
    <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin'): ?>
        <button type="button" class="btn-ep btn-ep-primary" data-bs-toggle="modal" data-bs-target="#ecoleModal">
            <i class="fa fa-plus"></i> Ajouter un établissement
        </button>
    <?php endif; ?>
</div>

<div class="card-ep">
    <div class="card-ep-header d-flex align-center justify-between">
        <h4 class="card-ep-title"><i class="fa fa-building mr-2 text-ep-primary"></i> Liste des écoles</h4>
        <span class="badge-ep badge-ep-info"><?= count($ecoles) ?> établissement(s)</span>
    </div>
    <div class="card-ep-body p-0">
        <div class="table-responsive">
            <table class="table-ep mb-0">
                <thead>
                    <tr>
                        <th>Nom de l'école</th>
                        <th>Fondateur</th>
                        <th>Directeur</th>
                        <th>Secrétaire</th>
                        <th style="width: 120px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ecoles)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Aucune école enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ecoles as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($row['Ecole'] ?? '') ?></td>
                                <td><?= !empty($row['fondateur']) ? htmlspecialchars($row['fondateur']) : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($row['directeur']) ? htmlspecialchars($row['directeur']) : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($row['cecretaire']) ? htmlspecialchars($row['cecretaire']) : '<span class="text-muted">—</span>' ?></td>
                                <td style="text-align: right;">
                                    <a href="?edit=<?= (int)$row['id'] ?>" class="btn btn-warning btn-sm">
                                        <i class="fa fa-edit"></i> Modifier
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout / Modification -->
<div class="modal fade" id="ecoleModal" tabindex="-1" aria-labelledby="ecoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none; box-shadow: var(--ep-shadow-lg);">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="ecoleModalLabel">
                    <?= $ecole_data ? 'Modifier une école' : 'Ajouter une école' ?>
                </h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Fermer" style="border:none; background:none; font-size:1.4rem; cursor:pointer;">&times;</button>
            </div>
            <form method="POST" action="" id="ecoleForm">
                <div class="modal-body">
                    <div class="form-ep-group">
                        <label for="ecole" class="form-ep-label">Nom de l'école</label>
                        <input type="text" class="form-ep-control" id="ecole" name="ecole" value="<?= htmlspecialchars($ecole_data['Ecole'] ?? '') ?>" required>
                    </div>

                    <div class="form-ep-group">
                        <label for="fondateur" class="form-ep-label">Fondateur</label>
                        <input type="text" class="form-ep-control" id="fondateur" name="fondateur" value="<?= htmlspecialchars($ecole_data['fondateur'] ?? '') ?>" required>
                    </div>

                    <div class="form-ep-group">
                        <label for="directeur" class="form-ep-label">Directeur</label>
                        <input type="text" class="form-ep-control" id="directeur" name="directeur" value="<?= htmlspecialchars($ecole_data['directeur'] ?? '') ?>" required>
                    </div>

                    <div class="form-ep-group mb-0">
                        <label for="secretaire" class="form-ep-label">Secrétaire</label>
                        <input type="text" class="form-ep-control" id="secretaire" name="secretaire" value="<?= htmlspecialchars($ecole_data['cecretaire'] ?? '') ?>" required>
                    </div>

                    <?php if ($ecole_data): ?>
                        <input type="hidden" name="id" value="<?= (int)$ecole_data['id'] ?>">
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <?php if ($ecole_data): ?>
                        <a href="administration.php" class="btn btn-secondary">Annuler</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <?php endif; ?>
                    <button type="submit" class="btn-ep btn-ep-primary" style="padding: 0.5rem 1.25rem;">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
if (isset($_GET['edit']) && $ecole_data) {
    $page_scripts = '<script>document.addEventListener("DOMContentLoaded", function() { new bootstrap.Modal(document.getElementById("ecoleModal")).show(); });</script>';
}
require_once('./include/layout.php');
?>