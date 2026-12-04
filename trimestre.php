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
    <style>
        .active-indicator {
            width: 10px;
            height: 10px;
            background-color: green;
            border-radius: 50%;
            display: inline-block;
        }
        .desactive-indicator {
            width: 10px;
            height: 10px;
            background-color: red;
            border-radius: 50%;
            display: inline-block;
        }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <?php if (isset($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Configurer les trimestres</h5>
                        </div>
                        <div class="card-body">
                            <form id="periodeForm" action="#" method="post">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Collège/Lycée</label>
                                            <select class="form-control border" name="niveau" required>
                                                <option selected disabled>Sélectionner</option>
                                                <?php foreach ($niveaus as $niveau): ?>
                                                    <option value="<?= htmlspecialchars($niveau['id']) ?>">
                                                        <?= htmlspecialchars($niveau['type_niveau']) ?>
                                                    </option>
                                                <?php endforeach ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Trimestre</label>
                                            <select name="nom" class="form-control" required>
                                                <option selected disabled>Choisir</option>
                                                <option value="Trimestre 1">Trimestre 1</option>
                                                <option value="Trimestre 2">Trimestre 2</option>
                                                <option value="Trimestre 3">Trimestre 3</option>
                                                <option value="Trimestre 1">Trimestre 1</option>
                                                <option value="Trimestre 2">Trimestre 2</option>
                                                <option value="Trimestre 3">Trimestre 3</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-6 d-none">
                                        <div class="form-group">
                                            <label class="form-label">Année scolaire</label>
                                            <select class="form-control border" name="annee_scolaire_id" required>
                                                <?php
                                                $stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1");
                                                $stmt->execute();
                                                $annees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                foreach ($annees as $annee) {
                                                    echo "<option value=\"" . htmlspecialchars($annee['id']) . "\">" . 
                                                         htmlspecialchars($annee['annee']) . "</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Début</label>
                                            <input type="date" name="debut" class="form-control border" required>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Fin</label>
                                            <input type="date" name="fin" class="form-control border" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="w-100 d-flex justify-content-center align-items-lg-center">
                                    <button type="submit" class="btn btn-primary btn-rounded px-5 btn-lg" name="periodes">
                                        Enregistrer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Liste des périodes</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Période</th>
                                        <th>Année</th>
                                        <th>Début</th>
                                        <th>Fin</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($periodes as $periode): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])) ?></td>
                                            <td>
                                                <?php 
                                                    $stmt = $con->prepare("SELECT annee FROM annees_scolaires WHERE id = ?");
                                                    $stmt->execute([$periode['annee_scolaire_id']]);
                                                    $annee = $stmt->fetch(PDO::FETCH_ASSOC);
                                                    echo $annee ? htmlspecialchars($annee['annee']) : 'N/A';
                                                ?>
                                            </td>
                                            <td><?= htmlspecialchars($periode['date_debut']) ?></td>
                                            <td><?= htmlspecialchars($periode['date_fin']) ?></td>
                                            <td>
                                                <?= $periode['active'] 
                                                    ? "<span class='active-indicator'></span> Active" 
                                                    : "<span class='desactive-indicator'></span> Inactive" ?>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm w-100 my-2" data-toggle="modal" 
                                                        data-target="#editModal<?= $periode['id'] ?>">
                                                    Modifier
                                                </button>
                                                <button type="button" class="btn btn-info btn-sm w-100" data-toggle="modal" 
                                                        data-target="#statusModal<?= $periode['id'] ?>">
                                                    Status
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Modal de modification -->
                                        <div class="modal fade" id="editModal<?= $periode['id'] ?>" tabindex="-1" role="dialog">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Modifier la période</h5>
                                                        <button type="button" class="close" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <form action="#" method="post">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="periode_id" value="<?= $periode['id'] ?>">
                                                            <input type="hidden" name="nom" value="<?= $periode['nom'] ?>">
                                                            <input type="hidden" name="niveau_edit" value="<?= $periode['niveau'] ?>">
                                                            <input type="hidden" name="annee_scolaire_id_edit" value="<?= $periode['annee_scolaire_id'] ?>">
                                                            
                                                            <div class="form-group">
                                                                <label>Période</label>
                                                                <input type="text" class="form-control" value="<?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])) ?>" readonly>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Niveau</label>
                                                                <input type="text" class="form-control" value="<?= htmlspecialchars($periode['type_niveau']) ?>" readonly>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Début</label>
                                                                <input type="date" name="debut_edit" class="form-control" 
                                                                       value="<?= htmlspecialchars($periode['date_debut']) ?>" required>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Fin</label>
                                                                <input type="date" name="fin_edit" class="form-control" 
                                                                       value="<?= htmlspecialchars($periode['date_fin']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                                            <button type="submit" class="btn btn-primary" name="modifier">Enregistrer</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal de status -->
                                        <div class="modal fade" id="statusModal<?= $periode['id'] ?>" tabindex="-1" role="dialog">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Modifier le statut</h5>
                                                        <button type="button" class="close" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Statut actuel : 
                                                            <?= $periode['active'] ? 'Active' : 'Inactive' ?>
                                                        </p>
                                                        <div class="d-flex justify-content-around">
                                                            <form method="post" action="">
                                                                <input type="hidden" name="periode_id" value="<?= $periode['id'] ?>">
                                                                <button type="submit" class="btn btn-success" name="periode"
                                                                    <?= $periode['active'] ? 'disabled' : '' ?>>
                                                                    Activer
                                                                </button>
                                                            </form>
                                                            <form method="post" action="">
                                                                <input type="hidden" name="periode_id" value="<?= $periode['id'] ?>">
                                                                <button type="submit" class="btn btn-danger" name="desactive"
                                                                    <?= !$periode['active'] ? 'disabled' : '' ?>>
                                                                    Désactiver
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
</div>
<?php require_once('./scriptjs.php') ?>
</body>
</html>