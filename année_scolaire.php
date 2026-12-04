<?php 
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Récupération des années scolaires
$sql = "SELECT id, annee, debut, fin, statut FROM annees_scolaires ORDER BY debut";
$stmt = $con->prepare($sql);
$stmt->execute();
$annees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gestion de l'activation d'une année
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annee_id'])) {
    $annee_id = intval($_POST['annee_id']);

    $con->beginTransaction();
    try {
        // Désactiver toutes les autres années
        $con->exec("UPDATE annees_scolaires SET statut = 0");
        
        // Activer l'année sélectionnée
        $stmt = $con->prepare("UPDATE annees_scolaires SET statut = 1 WHERE id = ?");
        $stmt->execute([$annee_id]);

        // Suppression de la mise à jour globale des classes (DANGEREUX)
        // Les classes doivent rester liées à leur année d'origine pour garder l'historique.
        $con->commit();
        header('Location: ./année_scolaire.php?success=activation');
    } catch(Exception $e) {
        $con->rollback();
        $error = "Erreur lors de l'activation de l'année scolaire";
    }
}

// Gestion de l'ajout/modification d'une année scolaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['ajouter']) || isset($_POST['modifier']))) {
    $annee = htmlspecialchars($_POST['annee']) ;
    $debut = htmlspecialchars($_POST['debut']);
    $fin = htmlspecialchars($_POST['fin']);
    
    if(empty($annee) || empty($debut) || empty($fin)){
        $error = "Veuillez remplir tous les champs";
    } else {
        // Vérifier si l'année existe déjà
        $stmt = $con->prepare("SELECT id FROM annees_scolaires WHERE annee = ? AND id != ?");
        $stmt->execute([$annee, isset($_POST['annee']) ? $_POST['annee'] : 0]);
        
        if($stmt->rowCount() > 0) {
            $error = "Cette année scolaire existe déjà";
        } else {
            if(isset($_POST['modifier'])) {
                // Modification
                $stmt = $con->prepare("UPDATE annees_scolaires SET debut = ?, fin = ? WHERE id = ?");
                $stmt->execute([$debut, $fin, $_POST['annee']]);
                $success = "Année scolaire modifiée avec succès";
            } else {
                // Ajout
                $stmt = $con->prepare("INSERT INTO annees_scolaires (annee, debut, fin, statut) VALUES (?, ?, ?, ?)");
                $stmt->execute([$annee, $debut, $fin, 0]);
                $success = "Année scolaire ajoutée avec succès";
            }
            header('Location: ./année_scolaire.php?success=' . urlencode($success));
        }
    }
}

// LOGIQUE DE CLONAGE DES CLASSES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cloner_classes'])) {
    $source_id = intval($_POST['source_year_id']);
    $target_id = intval($_POST['target_year_id']);
    $ecole_id = $_SESSION['ecole_id'] ?? 1;

    try {
        // 1. Récupérer les classes de l'année source pour cette école
        $stmt = $con->prepare("SELECT * FROM classes WHERE annee_id = ? AND ecole_id = ?");
        $stmt->execute([$source_id, $ecole_id]);
        $classes_to_clone = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cloned_count = 0;
        foreach ($classes_to_clone as $classe) {
            // Vérifier si une classe avec le même nom existe déjà dans l'année cible pour cette école
            $check = $con->prepare("SELECT id FROM classes WHERE nom = ? AND annee_id = ? AND ecole_id = ?");
            $check->execute([$classe['nom'], $target_id, $ecole_id]);
            
            if ($check->rowCount() == 0) {
                // Insérer la nouvelle classe
                $insert = $con->prepare("INSERT INTO classes (nom, niveau_classe_id, niveau_id, ecole_id, annee_id) VALUES (?, ?, ?, ?, ?)");
                $insert->execute([
                    $classe['nom'],
                    $classe['niveau_classe_id'] ?? null,
                    $classe['niveau_id'] ?? null,
                    $ecole_id,
                    $target_id
                ]);
                $cloned_count++;
            }
        }
        $success = "$cloned_count classes ont été importées avec succès pour cette école !";
        header('Location: ./année_scolaire.php?success=' . urlencode($success));
    } catch (Exception $e) {
        $error = "Erreur lors du clonage : " . $e->getMessage();
    }
}

// Récupération des informations pour modification
$annee_to_edit = null;
if(isset($_GET['edit'])) {
    $stmt = $con->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $annee_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Trouver l'année activée
$activeYearId = null;
foreach ($annees as $annee) {
    if ($annee['statut']) {
        $activeYearId = $annee['id'];
        break;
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
        .active-indicator { width: 10px; height: 10px; background-color: green; border-radius: 50%; display: inline-block; }
        .desactive-indicator { width: 10px; height: 10px; background-color: red; border-radius: 50%; display: inline-block; }
        .after-indicator { width: 10px; height: 10px; background-color: blue; border-radius: 50%; display: inline-block; }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title"><?= isset($annee_to_edit) ? 'Modifier' : 'Configurer' ?> l'année scolaire</h5>
                        </div>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
                        <?php endif; ?>
                        <div class="card-body">
                            <form action="" method="post">
                                <?php if(isset($annee_to_edit)): ?>
                                    <input type="hidden" name="annee" value="<?= $annee_to_edit['id'] ?>">
                                <?php endif; ?>
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Année scolaire</label>
                                            <select class="form-control" name="annee" <?= isset($annee_to_edit) ? 'disabled' : '' ?>>
                                                <option selected disabled>Sélectionnez une année scolaire</option>
                                                <?php
                                                for($i = 2023; $i <= 2044; $i++) {
                                                    $yearRange = $i . '-' . ($i + 1);
                                                    $selected = (isset($annee_to_edit) && $annee_to_edit['annee'] == $yearRange) ? 'selected' : '';
                                                    echo "<option value='$yearRange' $selected>$yearRange</option>";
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
                                            <input type="date" name="debut" class="form-control" 
                                                value="<?= isset($annee_to_edit) ? $annee_to_edit['debut'] : '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Fin</label>
                                            <input type="date" name="fin" class="form-control"
                                                value="<?= isset($annee_to_edit) ? $annee_to_edit['fin'] : '' ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="w-100 d-flex justify-content-center">
                                    <button type="submit" class="btn btn-primary px-5 btn-lg" 
                                        name="<?= isset($annee_to_edit) ? 'modifier' : 'ajouter' ?>">
                                        <?= isset($annee_to_edit) ? 'Modifier' : 'Enregistrer' ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-header row">
                            <div class="col-md-6">
                                <h5 class="card-title">Liste des années scolaires</h5>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#exampleModalCenter">
                                    Lancer une année
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Année</th>
                                        <th>Début</th>
                                        <th>Fin</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($annees as $annee): 
                                        $statusLabel = $annee['statut'] 
                                            ? "<span class='active-indicator'></span> En cours"
                                            : ($annee['id'] < $activeYearId 
                                                ? "<span class='desactive-indicator'></span> Année antérieure"
                                                : "<span class='after-indicator'></span> Année à venir");
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($annee['annee']) ?></td>
                                            <td><?= htmlspecialchars($annee['debut']) ?></td>
                                            <td><?= htmlspecialchars($annee['fin']) ?></td>
                                            <td><?= $statusLabel ?></td>
                                            <td>
                                                <a href="?edit=<?= $annee['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
                                                <?php if (!$annee['statut']): ?>
                                                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#cloneModal<?= $annee['id'] ?>">
                                                        Importer classes
                                                    </button>
                                                <?php endif; ?>

                                                <!-- Modal de Clonage pour cette année -->
                                                <div class="modal fade" id="cloneModal<?= $annee['id'] ?>">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Importer les classes vers <?= htmlspecialchars($annee['annee']) ?></h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <form method="post">
                                                                <div class="modal-body">
                                                                    <p>Choisissez l'année source (dont vous voulez copier les classes) :</p>
                                                                    <input type="hidden" name="target_year_id" value="<?= $annee['id'] ?>">
                                                                    <select name="source_year_id" class="form-control" required>
                                                                        <option value="">-- Sélectionner l'année source --</option>
                                                                        <?php foreach ($annees as $src): ?>
                                                                            <?php if ($src['id'] != $annee['id']): ?>
                                                                                <option value="<?= $src['id'] ?>"><?= htmlspecialchars($src['annee']) ?></option>
                                                                            <?php endif; ?>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                    <small class="text-muted d-block mt-2">Note: Seules les classes de votre établissement actuel seront copiées.</small>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="submit" name="cloner_classes" class="btn btn-primary">Lancer l'importation</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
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
    </div>

    <!-- Modal pour l'activation d'une année -->
    <div class="modal fade" id="exampleModalCenter">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Activer une année scolaire</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Année</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($annees as $annee): ?>
                                <tr>
                                    <td><?= htmlspecialchars($annee['annee']) ?></td>
                                    <td>
                                        <?= $annee['statut'] 
                                            ? "<span class='active-indicator'></span> En cours" 
                                            : "<span class='desactive-indicator'></span> Désactivé" ?>
                                    </td>
                                    <td>
                                        <form method="post">
                                            <input type="hidden" name="annee_id" value="<?= $annee['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm" 
                                                <?= $annee['statut'] ? 'disabled' : '' ?>>
                                                <?= $annee['statut'] ? 'Activée' : 'Activer' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>