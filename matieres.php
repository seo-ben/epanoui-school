<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Fonction pour nettoyer les entrées
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Initialisation des variables
$all_niveau = [];
$all_periode = [];
$all_classe = [];
$niveau = isset($_GET['niveau']) ? cleanInput($_GET['niveau']) : '';
$message = '';

try {
    // Récupération des niveaux
    $sql = "SELECT * FROM nivaux";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $all_niveau = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupération des périodes
    $sql = "SELECT * FROM periodes";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $all_periode = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Traitement de la suppression d'une matière
    if (isset($_POST['delete_matiere']) && isset($_POST['matiere_id'])) {
        $matiere_id = cleanInput($_POST['matiere_id']);
        
        // Vérification de l'existence de la matière
        $check_sql = "SELECT id FROM matieres WHERE id = ?";
        $check_stmt = $con->prepare($check_sql);
        $check_stmt->execute([$matiere_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $sql_delete = "DELETE FROM matieres WHERE id = ?";
            $stmt_delete = $con->prepare($sql_delete);
            
            if ($stmt_delete->execute([$matiere_id])) {
                // Utilisation de $_SESSION pour les messages flash
                $_SESSION['success_message'] = "La matière a été supprimée avec succès.";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la suppression de la matière.";
            }
        }
        
        // Redirection avec conservation des paramètres
        $redirect_url = 'matieres.php?';
        if (!empty($niveau)) {
            $redirect_url .= 'niveau=' . urlencode($niveau) . '&';
        }
        $redirect_url .= 'matiere_call=1';
        
        header("Location: " . $redirect_url);
        exit();
    }

    // Récupération des classes si un niveau est sélectionné (année active)
    if (isset($_GET['matiere_call']) && !empty($niveau)) {
        $sql = "SELECT nc.id as classe_id, nc.nom as nom 
                FROM niveau_classes nc
                JOIN nivaux n ON nc.niveau_id = n.id
                WHERE nc.niveau_id = ?
                AND nc.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1)
                ORDER BY nc.id ASC";
        $stmt = $con->prepare($sql);
        $stmt->execute([$niveau]);
        $all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($all_classe)) {
            $message = 'Aucune classe trouvée pour ce niveau.';
        }
    }
} catch (PDOException $e) {
    $message = "Une erreur est survenue : " . $e->getMessage();
    // Log l'erreur dans un fichier de log
    error_log($e->getMessage());
}
$page_title = 'Liste des matières';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Liste des matières</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Consultez et gérez les matières par niveau et classe.</p>
    </div>
    <a href="./matiere.php" class="btn-ep btn-ep-primary">
        <i class="fa fa-plus"></i> Ajouter une matière
    </a>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert-ep alert-ep-success mb-3">
        <i class="fa fa-check-circle"></i>
        <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert-ep alert-ep-error mb-3">
        <i class="fa fa-exclamation-circle"></i>
        <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
    </div>
<?php endif; ?>

<div class="card-ep mb-4">
    <div class="card-ep-header">
        <h5 class="card-ep-title">Filtrer par niveau</h5>
    </div>
    <div class="card-ep-body">
        <form id="classeForm" method="GET" class="row align-items-end">
            <div class="col-md-5 mb-2 mb-md-0">
                <label class="form-ep-label">Niveau</label>
                <select class="form-ep-control" name="niveau" required>
                    <option value="" disabled <?= empty($niveau) ? 'selected' : '' ?>>Collège / Lycée</option>
                    <?php foreach ($all_niveau as $nivaux): ?>
                        <option value="<?= (int)$nivaux['id'] ?>" <?= $niveau == $nivaux['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nivaux['type_niveau']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" name="matiere_call" value="1" class="btn-ep btn-ep-primary">
                    <i class="fa fa-search"></i> Voir les matières
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($all_classe)): ?>
    <div class="row">
        <?php foreach ($all_classe as $classe):
            $classe_id = $classe['classe_id'];
            $sql = "SELECT m.id as matiere_id, m.nom as nom_matiere, m.coefficient as coef
                    FROM matieres m
                    INNER JOIN nivaux n ON m.niveau = n.id
                    WHERE m.niveau_classe_id = ? AND m.niveau = ?
                    ORDER BY m.nom ASC";
            $stmt = $con->prepare($sql);
            $stmt->execute([$classe_id, $niveau]);
            $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="col-lg-6 mb-4">
                <div class="card-ep h-100">
                    <div class="card-ep-header d-flex align-center justify-between">
                        <h5 class="card-ep-title"><?= htmlspecialchars($classe['nom']) ?></h5>
                        <span class="badge-ep badge-ep-info"><?= count($matieres) ?> matière(s)</span>
                    </div>
                    <div class="card-ep-body p-0">
                        <?php if (empty($matieres)): ?>
                            <div class="p-3 text-muted text-center">Aucune matière enregistrée.</div>
                        <?php else: ?>
                            <table class="table-ep mb-0">
                                <tbody>
                                    <?php foreach ($matieres as $matiere): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($matiere['nom_matiere']) ?></td>
                                            <td style="width: 90px;"><span class="badge-ep badge-ep-info">Coef. <?= htmlspecialchars($matiere['coef']) ?></span></td>
                                            <td style="width: 60px; text-align: right;">
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette matière ?')">
                                                    <input type="hidden" name="matiere_id" value="<?= (int)$matiere['matiere_id'] ?>">
                                                    <button type="submit" name="delete_matiere" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($message)): ?>
    <div class="alert-ep alert-ep-info mt-3">
        <i class="fa fa-info-circle"></i> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>