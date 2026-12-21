<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($id <= 0) {
    header('Location: ./all-students.php');
    exit;
}

// Informations complètes de l'élève
$sql = "SELECT DISTINCT
    e.id AS eleve_id,
    e.matricule,
    e.nom,
    e.prenom,
    e.genre,
    e.date_naissance,
    e.lieu_naissance,
    e.nom_tuteur,
    e.numero_tuteur,
    e.address,
    e.classe_id,
    e.annee_id,
    c.nom AS classe_nom,
    c.niveau_classe_id,
    n.type_niveau,
    n.id AS niveau_id,
    a.annee AS annee_nom
    FROM eleves e
    INNER JOIN classes c ON e.classe_id = c.id
    INNER JOIN nivaux n ON c.niveau_id = n.id
    LEFT JOIN annees_scolaires a ON e.annee_id = a.id
    WHERE e.id = ?
    LIMIT 1";

$stmt = $con->prepare($sql);
$stmt->execute([$id]);
$etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etudiant) {
    header('Location: ./all-students.php');
    exit;
}

$annee_id = $etudiant['annee_id'];
if (!$annee_id) {
    $annee_id = $con->query("SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1")->fetchColumn();
}

// Périodes disponibles pour ce niveau et cette année
$stmt_p = $con->prepare("
    SELECT id, REPLACE(nom, 'Semestre', 'Trimestre') AS nom, active
    FROM periodes
    WHERE niveau = ? AND annee_scolaire_id = ?
    ORDER BY id ASC
");
$stmt_p->execute([$etudiant['niveau_id'], $annee_id]);
$periodes_list = $stmt_p->fetchAll(PDO::FETCH_ASSOC);

$selected_periode_id = filter_input(INPUT_GET, 'periode_id', FILTER_VALIDATE_INT) ?: 0;
if ($selected_periode_id <= 0 && !empty($periodes_list)) {
    foreach ($periodes_list as $p) {
        if ((int)$p['active'] === 1) {
            $selected_periode_id = (int)$p['id'];
            break;
        }
    }
    if ($selected_periode_id <= 0) {
        $selected_periode_id = (int)$periodes_list[0]['id'];
    }
}

// Notes de l'élève pour la période sélectionnée
$notes = [];
if ($selected_periode_id > 0) {
    $sql_notes = "SELECT DISTINCT
        m.id AS matiere_id,
        m.nom AS matiere_nom,
        m.coefficient,
        n.interro1,
        n.interro2,
        n.intero3 AS interro3,
        n.devoir,
        n.composition,
        n.moy_interro,
        n.moy_classe,
        n.appreciation,
        n.note_general,
        cm.nom AS categorie_matiere
        FROM matieres m
        LEFT JOIN notes n ON n.matiere_id = m.id
            AND n.eleve_id = ?
            AND n.classe_id = ?
            AND n.annee = ?
            AND n.periode = ?
        LEFT JOIN categories_matieres cm ON m.categorie_id = cm.id
        WHERE m.niveau_classe_id = ?
        ORDER BY cm.nom, m.nom";

    $stmt_notes = $con->prepare($sql_notes);
    $stmt_notes->execute([
        $id,
        $etudiant['classe_id'],
        $annee_id,
        $selected_periode_id,
        $etudiant['niveau_classe_id']
    ]);
    $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);
}

$initials = strtoupper(mb_substr(trim($etudiant['nom']), 0, 1) . mb_substr(trim($etudiant['prenom']), 0, 1));
$isFemale = stripos($etudiant['genre'] ?? '', 'f') === 0;
$dateNaiss = (!empty($etudiant['date_naissance']) && $etudiant['date_naissance'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($etudiant['date_naissance']))
    : 'Non renseignée';

$page_title = 'Profil de l\'élève';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">
            <?= htmlspecialchars(strtoupper($etudiant['nom']) . ' ' . $etudiant['prenom']) ?>
        </h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">
            <a href="./all-students.php">Élèves</a> / Profil détaillé
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="./all-students.php" class="btn-ep btn-ep-outline">
            <i class="fa fa-arrow-left"></i> Retour
        </a>
        <a href="./edit-etudiant.php?id=<?= (int)$id ?>" class="btn-ep btn-ep-outline">
            <i class="fa fa-edit"></i> Modifier
        </a>
        <a href="./src/attestation.php?eleve_id=<?= (int)$id ?>&classe_id=<?= (int)$etudiant['classe_id'] ?>" target="_blank" class="btn-ep btn-ep-primary">
            <i class="fa fa-file-pdf"></i> Attestation
        </a>
    </div>
</div>

<div class="row">
    <!-- Colonne gauche : Résumé élève (sans photo) -->
    <div class="col-xl-4 col-lg-4 mb-4">
        <div class="card-ep mb-4">
            <div class="card-ep-body text-center">
                <div class="mx-auto mb-3 rounded-circle d-flex align-center justify-content-center fw-bold"
                     style="width: 72px; height: 72px; font-size: 1.5rem; background: <?= $isFemale ? '#fce7f3' : '#e0e7ff' ?>; color: <?= $isFemale ? '#be185d' : '#4338ca' ?>;">
                    <?= htmlspecialchars($initials) ?>
                </div>
                <h4 class="fw-bold mb-1"><?= htmlspecialchars(strtoupper($etudiant['nom']) . ' ' . $etudiant['prenom']) ?></h4>
                <div class="mb-3">
                    <span class="badge-ep badge-ep-dark"><?= htmlspecialchars($etudiant['matricule'] ?: 'Sans matricule') ?></span>
                </div>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <span class="badge-ep badge-ep-info"><?= htmlspecialchars($etudiant['classe_nom']) ?></span>
                    <span class="badge-ep badge-ep-success"><?= htmlspecialchars($etudiant['type_niveau']) ?></span>
                    <?php if (!empty($etudiant['annee_nom'])): ?>
                        <span class="badge-ep badge-ep-warning"><?= htmlspecialchars($etudiant['annee_nom']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card-ep">
            <div class="card-ep-header">
                <h5 class="card-ep-title"><i class="fa fa-map-marker-alt text-ep-primary mr-2"></i> Adresse &amp; Tuteur</h5>
            </div>
            <div class="card-ep-body">
                <div class="mb-3">
                    <small class="text-muted d-block">Adresse</small>
                    <span class="fw-semibold"><?= !empty($etudiant['address']) ? htmlspecialchars($etudiant['address']) : '<span class="text-muted">Non renseignée</span>' ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Nom du tuteur</small>
                    <span class="fw-semibold"><?= !empty($etudiant['nom_tuteur']) ? htmlspecialchars($etudiant['nom_tuteur']) : '<span class="text-muted">Non renseigné</span>' ?></span>
                </div>
                <div>
                    <small class="text-muted d-block">Téléphone du tuteur</small>
                    <span class="fw-semibold"><?= !empty($etudiant['numero_tuteur']) ? htmlspecialchars($etudiant['numero_tuteur']) : '<span class="text-muted">Non renseigné</span>' ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Colonne droite : Informations personnelles & Notes -->
    <div class="col-xl-8 col-lg-8 mb-4">
        <div class="card-ep mb-4">
            <div class="card-ep-header">
                <h5 class="card-ep-title"><i class="fa fa-user text-ep-primary mr-2"></i> Informations personnelles</h5>
            </div>
            <div class="card-ep-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Nom</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['nom']) ?></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Prénom(s)</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['prenom']) ?></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Matricule</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['matricule'] ?: 'Non renseigné') ?></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Genre</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['genre'] ?: 'Non renseigné') ?></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Date de naissance</small>
                        <span class="fw-semibold"><?= htmlspecialchars($dateNaiss) ?></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Lieu de naissance</small>
                        <span class="fw-semibold"><?= !empty($etudiant['lieu_naissance']) ? htmlspecialchars($etudiant['lieu_naissance']) : '<span class="text-muted">Non renseigné</span>' ?></span>
                    </div>
                    <div class="col-md-6 mb-0">
                        <small class="text-muted d-block">Classe</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['classe_nom']) ?> (<?= htmlspecialchars($etudiant['type_niveau']) ?>)</span>
                    </div>
                    <div class="col-md-6 mb-0">
                        <small class="text-muted d-block">Année scolaire</small>
                        <span class="fw-semibold"><?= htmlspecialchars($etudiant['annee_nom'] ?? '-') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-ep">
            <div class="card-ep-header d-flex align-center justify-between flex-wrap gap-2">
                <h5 class="card-ep-title mb-0"><i class="fa fa-book text-ep-primary mr-2"></i> Matières &amp; Notes</h5>
                <?php if (!empty($periodes_list)): ?>
                    <form method="GET" class="d-flex align-center gap-2 m-0">
                        <input type="hidden" name="id" value="<?= (int)$id ?>">
                        <select name="periode_id" class="form-ep-control" style="min-height: 36px; padding: 0.3rem 0.75rem; font-size: 0.85rem; width: auto;" onchange="this.form.submit()">
                            <?php foreach ($periodes_list as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= (int)$selected_periode_id === (int)$p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nom']) ?> <?= (int)$p['active'] === 1 ? '(Active)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-ep-body p-0">
                <div class="table-responsive">
                    <table class="table-ep mb-0">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th class="text-center">Coef</th>
                                <th class="text-center">Int. 1</th>
                                <th class="text-center">Int. 2</th>
                                <th class="text-center">Int. 3</th>
                                <th class="text-center">Devoir</th>
                                <th class="text-center">Comp.</th>
                                <th class="text-center">Moyenne</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($notes)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Aucune matière ou note enregistrée pour cette période.</td>
                                </tr>
                            <?php else:
                                $current_category = null;
                                foreach ($notes as $note):
                                    if ($current_category !== $note['categorie_matiere']):
                                        $current_category = $note['categorie_matiere'];
                            ?>
                                        <tr style="background: #eef2ff;">
                                            <td colspan="8" class="fw-bold text-ep-primary" style="font-size: 0.85rem;">
                                                <?= htmlspecialchars($current_category ?: 'Autres matières') ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($note['matiere_nom']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($note['coefficient']) ?></td>
                                        <td class="text-center"><?= $note['interro1'] !== null ? number_format((float)$note['interro1'], 2) : '-' ?></td>
                                        <td class="text-center"><?= $note['interro2'] !== null ? number_format((float)$note['interro2'], 2) : '-' ?></td>
                                        <td class="text-center"><?= $note['interro3'] !== null ? number_format((float)$note['interro3'], 2) : '-' ?></td>
                                        <td class="text-center"><?= $note['devoir'] !== null ? number_format((float)$note['devoir'], 2) : '-' ?></td>
                                        <td class="text-center"><?= $note['composition'] !== null ? number_format((float)$note['composition'], 2) : '-' ?></td>
                                        <td class="text-center">
                                            <?php if ($note['note_general'] !== null): ?>
                                                <span class="badge-ep badge-ep-info"><?= number_format((float)$note['note_general'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>
