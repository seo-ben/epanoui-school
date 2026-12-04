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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>EPANOUI</title>
    <?php require_once('./link.php') ?>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Attribution des Professeurs Titulaires</h4>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success text-black"><?= htmlspecialchars($_SESSION['success']) ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger text-black"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Gestion des Titulaires</h4>
                            <?php if (!isset($_GET['edit'])): ?>
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addTitulaireModal">
                                    Ajouter un Titulaire
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php 
                            if (isset($_GET['edit'])): 
                                $id = intval($_GET['edit']);
                                $query = "SELECT * FROM titulaires WHERE id = ?";
                                $stmt = $con->prepare($query);
                                $stmt->execute([$id]);
                                $editData = $stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5 class="card-title">Modifier le titulaire</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Professeur</label>
                                                        <select class="form-control" name="enseignant" required>
                                                            <?php
                                                            $query = "SELECT id, nom, prenom FROM enseignants WHERE ecole_id = ? ORDER BY nom";
                                                            $stmt = $con->prepare($query);
                                                            $stmt->execute([$ecole_id]);
                                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                                $selected = ($row['id'] == $editData['enseignant']) ? 'selected' : '';
                                                                echo "<option value='" . intval($row['id']) . "' $selected>" . 
                                                                    htmlspecialchars($row['nom']) . " " . htmlspecialchars($row['prenom']) . "</option>";
                                                            }
                                                            ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Classe</label>
                                                        <select class="form-control" name="classe" required>
                                                            <?php
                                                            $query = "SELECT id, nom FROM classes WHERE ecole_id = ? ORDER BY id";
                                                            $stmt = $con->prepare($query);
                                                            $stmt->execute([$ecole_id]);
                                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                                $selected = ($row['id'] == $editData['classe']) ? 'selected' : '';
                                                                echo "<option value='" . intval($row['id']) . "' $selected>" . 
                                                                    htmlspecialchars($row['nom']) . "</option>";
                                                            }
                                                            ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>&nbsp;</label>
                                                        <div class=" d-flex justify-content-center align-content-center">
                                                            <button type="submit" class="btn btn-primary mx-3">Enregistrer</button>
                                                            <a href="titulaire.php" class="btn btn-secondary">Annuler</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="table-responsive">
                                <table id="example" class="display" style="min-width: 845px">
                                    <thead>
                                        <tr>
                                            <th>Professeur</th>
                                            <th>Classe</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT t.id, e.nom as nom_prof, e.prenom as prenom_prof, 
                                                c.nom as nom_classe 
                                                FROM titulaires t
                                                INNER JOIN enseignants e ON t.enseignant = e.id
                                                INNER JOIN classes c ON t.classe = c.id
                                                INNER JOIN annees_scolaires a ON t.annee_scolaire = a.id
                                                WHERE a.statut = 1 AND c.ecole_id = ?
                                                ORDER BY e.nom ";
                                        $stmt = $con->prepare($query);
                                        $stmt->execute([$ecole_id]);
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<tr>";
                                            echo "<td>" . htmlspecialchars($row['nom_prof']) . " " . htmlspecialchars($row['prenom_prof']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['nom_classe']) . "</td>";
                                            echo "<td>
                                                    <a href='?edit=" . $row['id'] . "' class='btn btn-sm btn-primary w-25'>
                                                        <i class='fa fa-pencil'></i>
                                                    </a>
                                                    <form method='POST' style='display: inline;' onsubmit='return confirm(\"Êtes-vous sûr de vouloir supprimer ce titulaire ?\");'>
                                                        <input type='hidden' name='action' value='delete'>
                                                        <input type='hidden' name='id' value='" . $row['id'] . "'>
                                                        <button type='submit' class='btn btn-sm btn-danger w-25'>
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
                </div>
            </div>

            <!-- Modal Ajout Titulaire -->
            <div class="modal fade" id="addTitulaireModal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Ajouter un Titulaire</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Professeur</label>
                                    <select class="form-control" name="enseignant" required>
                                        <option value="">Sélectionner un professeur</option>
                                        <?php
                                        $query = "SELECT id, nom, prenom FROM enseignants WHERE ecole_id = ? ORDER BY nom";
                                        $stmt = $con->prepare($query);
                                        $stmt->execute([$ecole_id]);
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<option value='" . intval($row['id']) . "'>" . 
                                                htmlspecialchars($row['nom']) . " " . htmlspecialchars($row['prenom']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Classe</label>
                                    <select class="form-control" name="classe" required>
                                        <option value="">Sélectionner une classe</option>
                                        <?php
                                        $query = "SELECT id, nom FROM classes WHERE ecole_id = ? ORDER BY id";
                                        $stmt = $con->prepare($query);
                                        $stmt->execute([$ecole_id]);
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<option value='" . intval($row['id']) . "'>" . 
                                                htmlspecialchars($row['nom']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <input type="hidden" name="annee_scolaire" value="<?= $annee['id'] ?>">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                <button type="submit" class="btn btn-primary">Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>