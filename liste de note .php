<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$ecole_id = $_SESSION['ecole_id'] ?? 1;
$stmt = $con->prepare("
    SELECT c.*, n.type_niveau as niveau_nom
    FROM classes c
    LEFT JOIN nivaux n ON c.niveau_id = n.id
    WHERE c.ecole_id = ?
      AND c.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1)
    ORDER BY CASE
        WHEN c.nom LIKE '6è%' THEN 1
        WHEN c.nom LIKE '5è%' THEN 2
        WHEN c.nom LIKE '4è%' THEN 3
        WHEN c.nom LIKE '3è%' THEN 4
        WHEN c.nom LIKE '2nd%' THEN 5
        WHEN c.nom LIKE '1èr%' THEN 6
        WHEN c.nom LIKE 'Tle%' THEN 7
        ELSE 8
    END,
    CASE
        WHEN c.nom LIKE '%S%' THEN 1
        WHEN c.nom LIKE '%L%' THEN 2
        ELSE 0
    END,
    c.nom
");
$stmt->execute([$ecole_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Fiches de notes';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Liste des fiches de notes</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Téléchargez la fiche de notes vierge (PDF) pour chaque classe.</p>
    </div>
    <span class="badge-ep badge-ep-info"><?= count($classes) ?> classe(s)</span>
</div>

<div class="row">
    <?php foreach ($classes as $classe): ?>
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card-ep h-100">
                <div class="card-ep-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-center justify-between mb-2">
                            <h5 class="fw-bold mb-0"><?= htmlspecialchars($classe['nom']) ?></h5>
                            <span class="badge-ep badge-ep-info"><?= htmlspecialchars($classe['niveau_nom'] ?? '') ?></span>
                        </div>
                        <p class="text-muted small mb-3">Fiche de relevé de notes de la classe</p>
                    </div>
                    <a href="./src/note.php?classe_id=<?= (int)$classe['id'] ?>" class="btn-ep btn-ep-primary w-100" style="padding: 0.55rem 1rem; font-size: 0.88rem;">
                        <i class="fa fa-file-pdf"></i> Fiche de note
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>