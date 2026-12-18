<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer l'année scolaire active
$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);
$annee_id = $annee['id'] ?? null;
$annee_nom = $annee['annee'] ?? '';

if (!$annee_id) {
    die("Aucune année scolaire active trouvée.");
}

// Récupérer toutes les périodes de l'année active pour les modals
$stmt = $con->prepare("SELECT id, nom FROM periodes WHERE annee_scolaire_id = ? ORDER BY nom");
$stmt->execute([$annee_id]);
$all_periodes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Séparer Trimestres et Semestres
$trimestres = array_filter($all_periodes, function($p) { return strpos($p['nom'], 'Trimestre') !== false; });
$semestres = array_filter($all_periodes, function($p) { return strpos($p['nom'], 'Semestre') !== false; });
$page_title = 'Statistiques';

function renderPeriodeList($trimestres, $semestres, $mode) {
    if (!empty($trimestres)): ?>
        <div class="text-uppercase fw-bold small text-muted mb-2">Collège (Trimestres)</div>
        <?php foreach ($trimestres as $p): ?>
            <div class="periode-item" onclick="viewStats(<?= (int)$p['id'] ?>, '<?= $mode ?>')">
                <span class="fw-semibold"><?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $p['nom'])) ?></span>
                <i class="fa fa-arrow-right"></i>
            </div>
        <?php endforeach; ?>
    <?php endif;

    if (!empty($semestres)): ?>
        <div class="mt-3">
            <div class="text-uppercase fw-bold small text-muted mb-2">Lycée (Semestres)</div>
            <?php foreach ($semestres as $p): ?>
                <div class="periode-item" onclick="viewStats(<?= (int)$p['id'] ?>, '<?= $mode ?>')">
                    <span class="fw-semibold"><?= htmlspecialchars($p['nom']) ?></span>
                    <i class="fa fa-arrow-right"></i>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif;
}

ob_start();
?>

<style>
    .stats-card {
        background: #fff;
        border-radius: 16px;
        padding: 2rem;
        text-align: center;
        box-shadow: var(--ep-shadow);
        transition: var(--ep-transition);
        height: 100%;
        border: 1px solid var(--ep-border);
    }
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--ep-shadow-lg);
        border-color: var(--ep-primary);
    }
    .stats-icon {
        width: 76px;
        height: 76px;
        background: #eef2ff;
        color: var(--ep-primary);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 1.25rem;
    }
    .periode-item {
        padding: 0.9rem 1.1rem;
        border: 1px solid var(--ep-border);
        border-radius: 12px;
        margin-bottom: 0.65rem;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .periode-item:hover {
        background: #eef2ff;
        border-color: var(--ep-primary);
        color: var(--ep-primary);
    }
</style>

<div class="text-center mb-5">
    <h2 class="fw-bold mb-1" style="font-size: 1.75rem;">Centre de Statistiques</h2>
    <p class="text-muted mb-0">Analyse des performances pour l'année <?= htmlspecialchars($annee_nom) ?></p>
</div>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4 mb-4">
        <div class="stats-card d-flex flex-column justify-content-between">
            <div>
                <div class="stats-icon">
                    <i class="fa fa-chart-bar"></i>
                </div>
                <h3 class="fw-bold mb-2">Globales</h3>
                <p class="text-muted mb-4">Tableau récapitulatif G/F/T de toutes les classes.</p>
            </div>
            <button type="button" class="btn-ep btn-ep-outline w-100" data-bs-toggle="modal" data-bs-target="#globalModal">
                Consulter les classements
            </button>
        </div>
    </div>

    <div class="col-md-5 col-lg-4 mb-4">
        <div class="stats-card d-flex flex-column justify-content-between">
            <div>
                <div class="stats-icon">
                    <i class="fa fa-calendar-check"></i>
                </div>
                <h3 class="fw-bold mb-2">Par Période</h3>
                <p class="text-muted mb-4">Résultats détaillés par matière pour chaque classe.</p>
            </div>
            <button type="button" class="btn-ep btn-ep-primary w-100" data-bs-toggle="modal" data-bs-target="#periodeModal">
                Choisir une période
            </button>
        </div>
    </div>
</div>

<!-- Modal Sélection Période (Détaillées) -->
<div class="modal fade" id="periodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Statistiques Détaillées</h5>
                <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Choisissez la période pour les rapports détaillés par matière.</p>
                <?php renderPeriodeList($trimestres, $semestres, 'detail'); ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sélection Période (Globales) -->
<div class="modal fade" id="globalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--ep-radius-lg); border: none;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Statistiques Globales</h5>
                <button type="button" class="close" data-bs-dismiss="modal" style="border:none; background:none; font-size:1.4rem;">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Choisissez la période pour afficher le tableau récapitulatif global (Admis/Recalés).</p>
                <?php renderPeriodeList($trimestres, $semestres, 'global'); ?>
            </div>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
$page_scripts = '<script>
function viewStats(id, mode) {
    var anneeId = "' . (int)$annee_id . '";
    var url = mode === "detail"
        ? "./src/statistique.php?annee_id=" + anneeId + "&periode_id=" + id
        : "./src/statistiqueclasse.php?annee_id=" + anneeId + "&periode_id=" + id;
    window.location.href = url;
}
</script>';
require_once('./include/layout.php');
?>