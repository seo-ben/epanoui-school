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
        $con->exec("UPDATE annees_scolaires SET statut = 0");
        $stmt = $con->prepare("UPDATE annees_scolaires SET statut = 1 WHERE id = ?");
        $stmt->execute([$annee_id]);
        $con->commit();
        header('Location: ./année_scolaire.php?success=' . urlencode('Année scolaire activée avec succès'));
        exit;
    } catch (Exception $e) {
        $con->rollBack();
        $error = "Erreur lors de l'activation de l'année scolaire";
    }
}

// Gestion de l'ajout/modification d'une année scolaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['ajouter']) || isset($_POST['modifier']))) {
    $annee = trim($_POST['annee'] ?? '');
    $debut = trim($_POST['debut'] ?? '');
    $fin = trim($_POST['fin'] ?? '');
    $edit_id = intval($_POST['id_edit'] ?? 0);

    if (empty($debut) || empty($fin) || (isset($_POST['ajouter']) && empty($annee))) {
        $error = "Veuillez remplir tous les champs.";
    } elseif ($fin <= $debut) {
        $error = "La date de fin doit être postérieure à la date de début.";
    } else {
        if (isset($_POST['modifier']) && $edit_id > 0) {
            $stmt = $con->prepare("UPDATE annees_scolaires SET debut = ?, fin = ? WHERE id = ?");
            $stmt->execute([$debut, $fin, $edit_id]);
            header('Location: ./année_scolaire.php?success=' . urlencode('Année scolaire modifiée avec succès'));
            exit;
        } else {
            $stmt = $con->prepare("SELECT id FROM annees_scolaires WHERE annee = ?");
            $stmt->execute([$annee]);
            if ($stmt->rowCount() > 0) {
                $error = "Cette année scolaire existe déjà.";
            } else {
                $stmt = $con->prepare("INSERT INTO annees_scolaires (annee, debut, fin, statut) VALUES (?, ?, ?, 0)");
                $stmt->execute([$annee, $debut, $fin]);
                header('Location: ./année_scolaire.php?success=' . urlencode('Année scolaire ajoutée avec succès'));
                exit;
            }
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
        $success = "$cloned_count classe(s) importée(s) avec succès pour cette école !";
        header('Location: ./année_scolaire.php?success=' . urlencode($success));
        exit;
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
$page_title = 'Gestion des années scolaires';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Années scolaires</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Configurez les années académiques, activez l'année en cours et importez les classes.</p>
    </div>
    <button type="button" class="btn-ep btn-ep-primary" data-bs-toggle="modal" data-bs-target="#activateYearModal">
        <i class="fa fa-rocket"></i> Lancer une année
    </button>
</div>

<?php if (isset($error)): ?>
    <div class="alert-ep alert-ep-error mb-3"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($_GET['success'])): ?>
    <div class="alert-ep alert-ep-success mb-3"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($_GET['success']) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card-ep">
            <div class="card-ep-header">
                <h5 class="card-ep-title"><?= isset($annee_to_edit) && $annee_to_edit ? 'Modifier l\'année scolaire' : 'Configurer une année scolaire' ?></h5>
            </div>
            <div class="card-ep-body">
                <form action="" method="post">
                    <?php if (isset($annee_to_edit) && $annee_to_edit): ?>
                        <input type="hidden" name="id_edit" value="<?= (int)$annee_to_edit['id'] ?>">
                    <?php endif; ?>

                    <div class="form-ep-group">
                        <label class="form-ep-label">Année scolaire</label>
                        <select class="form-ep-control" name="annee" <?= (isset($annee_to_edit) && $annee_to_edit) ? 'disabled' : 'required' ?>>
                            <option value="" disabled <?= empty($annee_to_edit) ? 'selected' : '' ?>>Sélectionnez une année</option>
                            <?php
                            for ($i = 2023; $i <= 2044; $i++) {
                                $yearRange = $i . '-' . ($i + 1);
                                $selected = (isset($annee_to_edit) && $annee_to_edit['annee'] == $yearRange) ? 'selected' : '';
                                echo "<option value='$yearRange' $selected>$yearRange</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-ep-group">
                                <label class="form-ep-label">Début</label>
                                <input type="date" name="debut" class="form-ep-control" value="<?= htmlspecialchars($annee_to_edit['debut'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-ep-group">
                                <label class="form-ep-label">Fin</label>
                                <input type="date" name="fin" class="form-ep-control" value="<?= htmlspecialchars($annee_to_edit['fin'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-ep btn-ep-primary w-100" name="<?= (isset($annee_to_edit) && $annee_to_edit) ? 'modifier' : 'ajouter' ?>">
                            <i class="fa fa-save"></i> <?= (isset($annee_to_edit) && $annee_to_edit) ? 'Mettre à jour' : 'Enregistrer' ?>
                        </button>
                        <?php if (isset($annee_to_edit) && $annee_to_edit): ?>
                            <a href="année_scolaire.php" class="btn-ep btn-ep-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card-ep">
            <div class="card-ep-header d-flex align-center justify-between">
                <h5 class="card-ep-title">Liste des années scolaires</h5>
                <span class="badge-ep badge-ep-info"><?= count($annees) ?> année(s)</span>
            </div>
            <div class="card-ep-body p-0">
                <div class="table-responsive">
                    <table class="table-ep mb-0">
                        <thead>
                            <tr>
                                <th>Année</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Statut</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($annees as $annee):
                                if ($annee['statut']) {
                                    $badge = '<span class="badge-ep badge-ep-success">En cours</span>';
                                } elseif ($activeYearId && $annee['id'] < $activeYearId) {
                                    $badge = '<span class="badge-ep badge-ep-danger">Antérieure</span>';
                                } else {
                                    $badge = '<span class="badge-ep badge-ep-info">À venir</span>';
                                }
                            ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($annee['annee']) ?></td>
                                    <td><?= htmlspecialchars($annee['debut']) ?></td>
                                    <td><?= htmlspecialchars($annee['fin']) ?></td>
                                    <td><?= $badge ?></td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="?edit=<?= (int)$annee['id'] ?>" class="btn btn-warning btn-sm"><i class="fa fa-edit"></i> Modifier</a>
                                        <?php if (!$annee['statut']): ?>
                                            <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#cloneModal<?= (int)$annee['id'] ?>">
                                                <i class="fa fa-copy"></i> Importer classes
                                            </button>
                                        <?php endif; ?>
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

<?php foreach ($annees as $annee): ?>
    <?php if (!$annee['statut']): ?>
    <div class="modal fade" id="cloneModal<?= (int)$annee['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Importer les classes vers <?= htmlspecialchars($annee['annee']) ?></h5>
                    <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <p class="text-muted">Choisissez l'année source dont vous souhaitez copier les classes :</p>
                        <input type="hidden" name="target_year_id" value="<?= (int)$annee['id'] ?>">
                        <select name="source_year_id" class="form-ep-control" required>
                            <option value="">-- Sélectionner l'année source --</option>
                            <?php foreach ($annees as $src): ?>
                                <?php if ($src['id'] != $annee['id']): ?>
                                    <option value="<?= (int)$src['id'] ?>"><?= htmlspecialchars($src['annee']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-2">Seules les classes de votre établissement actuel seront copiées.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" name="cloner_classes" class="btn-ep btn-ep-primary" style="padding: 0.5rem 1.25rem;">Lancer l'importation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<!-- Modal Activation d'une année -->
<div class="modal fade" id="activateYearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Activer une année scolaire</h5>
                <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
            </div>
            <div class="modal-body p-0">
                <table class="table-ep mb-0">
                    <thead>
                        <tr>
                            <th>Année</th>
                            <th>Statut</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($annees as $annee): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($annee['annee']) ?></td>
                                <td>
                                    <?= $annee['statut'] ? '<span class="badge-ep badge-ep-success">En cours</span>' : '<span class="badge-ep badge-ep-danger">Inactive</span>' ?>
                                </td>
                                <td style="text-align: right;">
                                    <form method="post" style="margin:0;">
                                        <input type="hidden" name="annee_id" value="<?= (int)$annee['id'] ?>">
                                        <button type="submit" class="btn btn-success btn-sm" <?= $annee['statut'] ? 'disabled' : '' ?>>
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

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>