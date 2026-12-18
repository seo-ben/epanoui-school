<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

class PeriodeManager {
    private $con;
    private $errors = [];
    
    public function __construct($con) {
        $this->con = $con;
    }
    
    public function getNiveaux() {
        $sql = "SELECT id, type_niveau FROM nivaux";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllPeriodes() {
        $sql = "SELECT p.*, n.type_niveau
                FROM periodes p
                LEFT JOIN nivaux n ON p.niveau = n.id
                LEFT JOIN annees_scolaires an ON p.annee_scolaire_id = an.id 
                WHERE an.statut = 1
                ORDER BY p.id ASC";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPeriodeById($id) {
        $sql = "SELECT * FROM periodes WHERE id = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function checkPeriodeExists($nom, $niveau, $annee_scolaire_id) {
        $sql = "SELECT COUNT(*) FROM periodes 
                WHERE nom = ? AND niveau = ? AND annee_scolaire_id = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->execute([$nom, $niveau, $annee_scolaire_id]);
        return $stmt->fetchColumn() > 0;
    }
    
    public function validatePeriodeData($data, $isUpdate = false) {
        // Validation du nom
        if (empty($data['nom'])) {
            $this->errors[] = "Le nom de la période est vide";
        } elseif (strlen($data['nom']) > 50) {
            $this->errors[] = "Le nom de la période ne doit pas dépasser 50 caractères";
        }
        
        // Vérification des doublons seulement pour les nouvelles entrées
        if (!$isUpdate && $this->checkPeriodeExists($data['nom'], $data['niveau'], $data['annee_scolaire_id'])) {
            $this->errors[] = "Ce Trimestre existe déjà";
        }
        
        // Validation du niveau
        if (empty($data['niveau'])) {
            $this->errors[] = "Le niveau est requis";
        }
        
        // Validation de l'année scolaire
        if (empty($data['annee_scolaire_id'])) {
            $this->errors[] = "L'année scolaire est requise";
        }
        
        // Validation des dates
        if (empty($data['date_debut'])) {
            $this->errors[] = "La date de début est requise";
        }
        if (empty($data['date_fin'])) {
            $this->errors[] = "La date de fin est requise";
        }
        
        if (!empty($data['date_debut']) && !empty($data['date_fin'])) {
            $debut = new DateTime($data['date_debut']);
            $fin = new DateTime($data['date_fin']);
            
            if ($fin <= $debut) {
                $this->errors[] = "La date de fin doit être postérieure à la date de début";
            }
            
            // Vérifier le chevauchement avec d'autres périodes
            $sql = "SELECT COUNT(*) FROM periodes 
                    WHERE niveau = ? 
                    AND annee_scolaire_id = ?
                    AND ((date_debut BETWEEN ? AND ?) 
                    OR (date_fin BETWEEN ? AND ?))";
            
            if ($isUpdate) {
                $sql .= " AND id != ?";
            }
            
            $stmt = $this->con->prepare($sql);
            
            $params = [
                $data['niveau'],
                $data['annee_scolaire_id'],
                $data['date_debut'],
                $data['date_fin'],
                $data['date_debut'],
                $data['date_fin']
            ];
            
            if ($isUpdate) {
                $params[] = $data['id'];
            }
            
            $stmt->execute($params);
            
            if ($stmt->fetchColumn() > 0) {
                $this->errors[] = "Cette période chevauche une période existante";
            }
        }
        
        return empty($this->errors);
    }
    
    public function insertPeriode($data) {
        if (!$this->validatePeriodeData($data)) {
            return false;
        }
        
        try {
            $stmt = $this->con->prepare("
                INSERT INTO periodes (
                    nom, niveau, annee_scolaire_id, 
                    date_debut, date_fin, active
                ) VALUES (?, ?, ?, ?, ?, 0)
            ");
            
            $stmt->execute([
                capitalizeFirstLetter(trim($data['nom'])),
                $data['niveau'],
                $data['annee_scolaire_id'],
                $data['date_debut'],
                $data['date_fin']
            ]);
            
            return true;
        } catch (PDOException $e) {
            $this->errors[] = "Erreur lors de l'insertion : " . $e->getMessage();
            return false;
        }
    }

    public function updatePeriode($data) {
        if (!$this->validatePeriodeData($data, true)) {
            return false;
        }
        
        try {
            $stmt = $this->con->prepare("
                UPDATE periodes 
                SET date_debut = ?,
                    date_fin = ?
                WHERE id = ?
            ");
            
            return $stmt->execute([
                $data['date_debut'],
                $data['date_fin'],
                $data['id']
            ]);
        } catch (PDOException $e) {
            $this->errors[] = "Erreur lors de la modification : " . $e->getMessage();
            return false;
        }
    }
    
    public function togglePeriodeStatus($periodeId, $status) {
        try {
            $stmt = $this->con->prepare("
                UPDATE periodes 
                SET active = ? 
                WHERE id = ?
            ");
            return $stmt->execute([$status, $periodeId]);
        } catch (PDOException $e) {
            $this->errors[] = "Erreur lors de la modification du statut : " . $e->getMessage();
            return false;
        }
    }
    
    public function getErrors() {
        return $this->errors;
    }
}

// Initialisation
$periodeManager = new PeriodeManager($con);
$niveaus = $periodeManager->getNiveaux();
$periodes = $periodeManager->getAllPeriodes();

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['periodes'])) {
        $data = [
            'nom' => $_POST['nom'],
            'niveau' => $_POST['niveau'],
            'annee_scolaire_id' => $_POST['annee_scolaire_id'],
            'date_debut' => $_POST['debut'],
            'date_fin' => $_POST['fin']
        ];
        
        if ($periodeManager->insertPeriode($data)) {
            $_SESSION['success'] = "La période a été ajoutée avec succès";
            header('Location: ./trimestre.php');
            exit;
        } else {
            $errors = $periodeManager->getErrors();
        }
    } elseif (isset($_POST['modifier'])) {
        $data = [
            'id' => $_POST['periode_id'],
            'nom' => $_POST['nom'],
            'niveau' => $_POST['niveau_edit'],
            'date_debut' => $_POST['debut_edit'],
            'date_fin' => $_POST['fin_edit'],
            'annee_scolaire_id' => $_POST['annee_scolaire_id_edit']
        ];
        
        if ($periodeManager->updatePeriode($data)) {
            $_SESSION['success'] = "La période a été modifiée avec succès";
            header('Location: ./trimestre.php');
            exit;
        } else {
            $errors = $periodeManager->getErrors();
        }
    } elseif (isset($_POST['periode'])) {
        $periodeManager->togglePeriodeStatus($_POST['periode_id'], 1);
        header('Location: ./trimestre.php');
        exit;
    } elseif (isset($_POST['desactive'])) {
        $periodeManager->togglePeriodeStatus($_POST['periode_id'], 0);
        header('Location: ./trimestre.php');
        exit;
    }
}
$page_title = 'Gestion des trimestres';
ob_start();
?>

<div class="mb-4">
    <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Gestion des trimestres</h2>
    <p class="text-muted mb-0" style="font-size: 0.9rem;">Configurez les périodes d'évaluation pour le Collège et le Lycée.</p>
</div>

<?php if (isset($errors)): ?>
    <div class="alert-ep alert-ep-error mb-3">
        <i class="fa fa-exclamation-circle"></i>
        <div>
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert-ep alert-ep-success mb-3">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card-ep">
            <div class="card-ep-header">
                <h5 class="card-ep-title">Configurer un trimestre</h5>
            </div>
            <div class="card-ep-body">
                <form id="periodeForm" action="" method="post">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Niveau (Collège / Lycée)</label>
                        <select class="form-ep-control" name="niveau" required>
                            <option value="" selected disabled>Sélectionner</option>
                            <?php foreach ($niveaus as $niveau): ?>
                                <option value="<?= htmlspecialchars($niveau['id']) ?>">
                                    <?= htmlspecialchars($niveau['type_niveau']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="form-ep-group">
                        <label class="form-ep-label">Période</label>
                        <select name="nom" class="form-ep-control" required>
                            <option value="" selected disabled>Choisir</option>
                            <option value="Trimestre 1">Trimestre 1</option>
                            <option value="Trimestre 2">Trimestre 2</option>
                            <option value="Trimestre 3">Trimestre 3</option>
                        </select>
                    </div>

                    <?php
                    $stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
                    $stmt->execute();
                    $active_annee = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <input type="hidden" name="annee_scolaire_id" value="<?= (int)($active_annee['id'] ?? 0) ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-ep-group">
                                <label class="form-ep-label">Début</label>
                                <input type="date" name="debut" class="form-ep-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-ep-group">
                                <label class="form-ep-label">Fin</label>
                                <input type="date" name="fin" class="form-ep-control" required>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-ep btn-ep-primary w-100" name="periodes">
                        <i class="fa fa-save"></i> Enregistrer
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card-ep">
            <div class="card-ep-header d-flex align-center justify-between">
                <h5 class="card-ep-title">Liste des périodes (<?= htmlspecialchars($active_annee['annee'] ?? '') ?>)</h5>
                <span class="badge-ep badge-ep-info"><?= count($periodes) ?> période(s)</span>
            </div>
            <div class="card-ep-body p-0">
                <div class="table-responsive">
                    <table class="table-ep mb-0">
                        <thead>
                            <tr>
                                <th>Période</th>
                                <th>Niveau</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Statut</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periodes as $periode): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])) ?></td>
                                    <td><span class="badge-ep badge-ep-info"><?= htmlspecialchars($periode['type_niveau'] ?? 'N/A') ?></span></td>
                                    <td><?= htmlspecialchars($periode['date_debut']) ?></td>
                                    <td><?= htmlspecialchars($periode['date_fin']) ?></td>
                                    <td>
                                        <?= $periode['active']
                                            ? '<span class="badge-ep badge-ep-success">Active</span>'
                                            : '<span class="badge-ep badge-ep-warning">Inactive</span>' ?>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$periode['id'] ?>">
                                            <i class="fa fa-edit"></i> Modifier
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#statusModal<?= (int)$periode['id'] ?>">
                                            <i class="fa fa-power-off"></i> Statut
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php foreach ($periodes as $periode): ?>
    <!-- Modal de modification -->
    <div class="modal fade" id="editModal<?= (int)$periode['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Modifier la période</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
                </div>
                <form action="" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="periode_id" value="<?= (int)$periode['id'] ?>">
                        <input type="hidden" name="nom" value="<?= htmlspecialchars($periode['nom']) ?>">
                        <input type="hidden" name="niveau_edit" value="<?= (int)$periode['niveau'] ?>">
                        <input type="hidden" name="annee_scolaire_id_edit" value="<?= (int)$periode['annee_scolaire_id'] ?>">

                        <div class="form-ep-group">
                            <label class="form-ep-label">Période</label>
                            <input type="text" class="form-ep-control" value="<?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])) ?>" readonly>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Niveau</label>
                            <input type="text" class="form-ep-control" value="<?= htmlspecialchars($periode['type_niveau'] ?? '') ?>" readonly>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-ep-group mb-0">
                                    <label class="form-ep-label">Début</label>
                                    <input type="date" name="debut_edit" class="form-ep-control" value="<?= htmlspecialchars($periode['date_debut']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-ep-group mb-0">
                                    <label class="form-ep-label">Fin</label>
                                    <input type="date" name="fin_edit" class="form-ep-control" value="<?= htmlspecialchars($periode['date_fin']) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn-ep btn-ep-primary" name="modifier" style="padding: 0.5rem 1.25rem;">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de statut -->
    <div class="modal fade" id="statusModal<?= (int)$periode['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Statut : <?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])) ?> (<?= htmlspecialchars($periode['type_niveau'] ?? '') ?>)</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="mb-4">Statut actuel :
                        <?= $periode['active'] ? '<span class="badge-ep badge-ep-success">Active</span>' : '<span class="badge-ep badge-ep-warning">Inactive</span>' ?>
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <form method="post" action="">
                            <input type="hidden" name="periode_id" value="<?= (int)$periode['id'] ?>">
                            <button type="submit" class="btn btn-success" name="periode" <?= $periode['active'] ? 'disabled' : '' ?>>
                                <i class="fa fa-check"></i> Activer
                            </button>
                        </form>
                        <form method="post" action="">
                            <input type="hidden" name="periode_id" value="<?= (int)$periode['id'] ?>">
                            <button type="submit" class="btn btn-danger" name="desactive" <?= !$periode['active'] ? 'disabled' : '' ?>>
                                <i class="fa fa-ban"></i> Désactiver
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>