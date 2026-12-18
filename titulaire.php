<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

$sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);
$ecole_id = $_SESSION['ecole_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $query = "DELETE FROM titulaires WHERE id = ?";
        $stmt = $con->prepare($query);
        if ($stmt->execute([$id])) {
            $_SESSION['success'] = "Titulaire supprimé avec succès";
        } else {
            $_SESSION['error'] = "Erreur lors de la suppression";
        }
        header("Location: titulaire.php");
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $enseignant = intval($_POST['enseignant']);
        $classe = intval($_POST['classe']);
        
        $checkQuery = "SELECT id FROM titulaires WHERE classe = ? AND annee_scolaire = ? AND id != ?";
        $checkStmt = $con->prepare($checkQuery);
        $checkStmt->execute([$classe, $annee['id'], $id]);
        
        if ($checkStmt->rowCount() > 0) {
            $_SESSION['error'] = "Cette classe a déjà un titulaire pour cette année scolaire";
        } else {
            $updateQuery = "UPDATE titulaires SET enseignant = ?, classe = ? WHERE id = ?";
            $updateStmt = $con->prepare($updateQuery);
            if ($updateStmt->execute([$enseignant, $classe, $id])) {
                $_SESSION['success'] = "Titulaire modifié avec succès";
            } else {
                $_SESSION['error'] = "Erreur lors de la modification";
            }
        }
        header("Location: titulaire.php");
        exit;
    }

    if (isset($_POST['enseignant']) && isset($_POST['classe']) && isset($_POST['annee_scolaire'])) {
        $enseignant = intval($_POST['enseignant']);
        $classe = intval($_POST['classe']);
        $annee_scolaire = intval($_POST['annee_scolaire']);

        $checkQuery = "SELECT id FROM titulaires WHERE classe = ? AND annee_scolaire = ?";
        $checkStmt = $con->prepare($checkQuery);
        $checkStmt->execute([$classe, $annee_scolaire]);

        if ($checkStmt->rowCount() > 0) {
            $_SESSION['error'] = "Cette classe a déjà un titulaire pour cette année scolaire";
        } else {
            $insertQuery = "INSERT INTO titulaires (enseignant, classe, annee_scolaire) VALUES (?, ?, ?)";
            $insertStmt = $con->prepare($insertQuery);
            if ($insertStmt->execute([$enseignant, $classe, $annee_scolaire])) {
                $_SESSION['success'] = "Titulaire ajouté avec succès";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout";
            }
        }
        header("Location: titulaire.php");
        exit;
    }
}
$page_title = 'Professeurs Titulaires';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Attribution des Professeurs Titulaires</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Assignez un professeur titulaire à chaque classe pour l'année scolaire active.</p>
    </div>
    <?php if (!isset($_GET['edit'])): ?>
        <button type="button" class="btn-ep btn-ep-primary" data-bs-toggle="modal" data-bs-target="#addTitulaireModal">
            <i class="fa fa-plus"></i> Ajouter un Titulaire
        </button>
    <?php endif; ?>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert-ep alert-ep-success mb-3">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert-ep alert-ep-error mb-3">
        <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']) ?>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php
if (isset($_GET['edit'])):
    $id = intval($_GET['edit']);
    $query = "SELECT * FROM titulaires WHERE id = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($editData):
?>
    <div class="card-ep mb-4">
        <div class="card-ep-header">
            <h5 class="card-ep-title">Modifier le titulaire</h5>
        </div>
        <div class="card-ep-body">
            <form method="POST" class="row align-items-end">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="form-ep-label">Professeur</label>
                    <select class="form-ep-control" name="enseignant" required>
                        <?php
                        $stmt = $con->prepare("SELECT id, nom, prenom FROM enseignants WHERE ecole_id = ? ORDER BY nom");
                        $stmt->execute([$ecole_id]);
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $selected = ($row['id'] == $editData['enseignant']) ? 'selected' : '';
                            echo "<option value='" . intval($row['id']) . "' $selected>" .
                                htmlspecialchars($row['nom']) . " " . htmlspecialchars($row['prenom']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="form-ep-label">Classe</label>
                    <select class="form-ep-control" name="classe" required>
                        <?php
                        $stmt = $con->prepare("SELECT id, nom FROM classes WHERE ecole_id = ? AND annee_id = ? ORDER BY nom");
                        $stmt->execute([$ecole_id, $annee['id']]);
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $selected = ($row['id'] == $editData['classe']) ? 'selected' : '';
                            echo "<option value='" . intval($row['id']) . "' $selected>" .
                                htmlspecialchars($row['nom']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn-ep btn-ep-primary">Enregistrer</button>
                    <a href="titulaire.php" class="btn-ep btn-ep-outline">Annuler</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; endif; ?>

<div class="card-ep">
    <div class="card-ep-header">
        <h5 class="card-ep-title">Gestion des Titulaires</h5>
    </div>
    <div class="card-ep-body">
        <div class="table-responsive">
            <table id="example" class="table-ep display w-100">
                <thead>
                    <tr>
                        <th>Professeur</th>
                        <th>Classe</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT t.id, e.nom as nom_prof, e.prenom as prenom_prof, c.nom as nom_classe
                            FROM titulaires t
                            INNER JOIN enseignants e ON t.enseignant = e.id
                            INNER JOIN classes c ON t.classe = c.id
                            INNER JOIN annees_scolaires a ON t.annee_scolaire = a.id
                            WHERE a.statut = 1 AND c.ecole_id = ?
                            ORDER BY e.nom";
                    $stmt = $con->prepare($query);
                    $stmt->execute([$ecole_id]);
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<tr>";
                        echo "<td class='fw-semibold'>" . htmlspecialchars($row['nom_prof']) . " " . htmlspecialchars($row['prenom_prof']) . "</td>";
                        echo "<td><span class='badge-ep badge-ep-info'>" . htmlspecialchars($row['nom_classe']) . "</span></td>";
                        echo "<td style='text-align: right; white-space: nowrap;'>
                                <a href='?edit=" . intval($row['id']) . "' class='btn btn-sm btn-warning mr-1'>
                                    <i class='fa fa-edit'></i> Modifier
                                </a>
                                <form method='POST' style='display: inline;' onsubmit='return confirm(\"Êtes-vous sûr de vouloir supprimer ce titulaire ?\");'>
                                    <input type='hidden' name='action' value='delete'>
                                    <input type='hidden' name='id' value='" . intval($row['id']) . "'>
                                    <button type='submit' class='btn btn-sm btn-danger'>
                                        <i class='fa fa-trash'></i>
                                    </button>
                                </form>
                            </td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout Titulaire -->
<div class="modal fade" id="addTitulaireModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Ajouter un Titulaire</h5>
                <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Professeur</label>
                        <select class="form-ep-control" name="enseignant" required>
                            <option value="">Sélectionner un professeur</option>
                            <?php
                            $stmt = $con->prepare("SELECT id, nom, prenom FROM enseignants WHERE ecole_id = ? ORDER BY nom");
                            $stmt->execute([$ecole_id]);
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='" . intval($row['id']) . "'>" .
                                    htmlspecialchars($row['nom']) . " " . htmlspecialchars($row['prenom']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-ep-group mb-0">
                        <label class="form-ep-label">Classe</label>
                        <select class="form-ep-control" name="classe" required>
                            <option value="">Sélectionner une classe</option>
                            <?php
                            $stmt = $con->prepare("SELECT id, nom FROM classes WHERE ecole_id = ? AND annee_id = ? ORDER BY nom");
                            $stmt->execute([$ecole_id, $annee['id']]);
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='" . intval($row['id']) . "'>" .
                                    htmlspecialchars($row['nom']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <input type="hidden" name="annee_scolaire" value="<?= (int)$annee['id'] ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn-ep btn-ep-primary" style="padding: 0.5rem 1.25rem;">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>