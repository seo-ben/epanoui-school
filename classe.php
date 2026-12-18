<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Initialize messages array
$messages = [
    'error' => [],
    'warning' => [],
    'success' => []
];

$ecole_id = $_SESSION['ecole_id'] ?? 1;

try {
    // Get active school year
    $stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
    $stmt->execute();
    $annees = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get niveau_classes with their corresponding niveau names
    $niveau_classes_query = $con->prepare("
        SELECT nc.id, nc.nom as niveau_classe_nom, n.type_niveau 
        FROM niveau_classes nc
        JOIN nivaux n ON nc.niveau_id = n.id
        WHERE nc.annee_id = ?
        ORDER BY nc.id ASC
    ");
    $niveau_classes_query->execute([$annees['id']]);
    $niveau_classes = $niveau_classes_query->fetchAll(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['nom'], $_POST['niveau_classe_id'], $_POST['annee_id'])) {
            $nom = capitalizeFirstLetter(trim($_POST['nom']));
            $niveau_classe_id = intval($_POST['niveau_classe_id']);
            $annee_id = intval($_POST['annee_id']);

            if (!empty($nom) && $niveau_classe_id > 0 && $annee_id > 0) {
                // Vérifier si la classe existe déjà pour cette école et année
                $check_stmt = $con->prepare("SELECT COUNT(*) FROM classes WHERE nom = ? AND niveau_classe_id = ? AND annee_id = ? AND ecole_id = ?");
                $check_stmt->execute([$nom, $niveau_classe_id, $annee_id, $ecole_id]);
                
                if ($check_stmt->fetchColumn()) {
                    $messages['warning'][] = 'La classe ' . htmlspecialchars($nom) . ' existe déjà pour cet établissement.';
                } else {
                    // Get niveau_classe information
                    $stmt = $con->prepare("SELECT nc.niveau_id, nc.nom as niveau_nom FROM niveau_classes nc WHERE nc.id = ?");
                    $stmt->execute([$niveau_classe_id]);
                    $niveau_data = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Vérifier la correspondance entre le niveau de classe et la classe
                    $classe_niveau = substr($nom, 0, 2);
                    $niveau_classe_nom = $niveau_data['niveau_nom'];

                    if (strpos($niveau_classe_nom, $classe_niveau) === false) {
                        $messages['warning'][] = "Le niveau de la classe (" . htmlspecialchars($nom) . ") ne correspond pas au niveau sélectionné (" . htmlspecialchars($niveau_classe_nom) . ").";
                    } else {
                        // Si tout est OK, insérer la classe pour cette école
                        $stmt = $con->prepare("
                            INSERT INTO classes (nom, niveau_id, niveau_classe_id, annee_id, ecole_id) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$nom, $niveau_data['niveau_id'], $niveau_classe_id, $annee_id, $ecole_id]);
                        header('Location: ./classe.php?success=1');
                        exit;
                    }
                }
            } else {
                $messages['warning'][] = 'Veuillez remplir tous les champs correctement.';
            }
        } else {
            $messages['warning'][] = 'Données du formulaire incomplètes.';
        }
    }

    if (isset($_GET['success'])) {
        $messages['success'][] = 'Classe ajoutée avec succès.';
    }

    // Get classes by niveau for current school
    $classes_by_niveau = [];
    foreach ($niveau_classes as $niveau_classe) {
        $classes_query = $con->prepare("
            SELECT c.id, c.nom as classe_nom
            FROM classes c
            WHERE c.niveau_classe_id = ? AND c.annee_id = ? AND c.ecole_id = ?
            ORDER BY c.nom ASC
        ");
        $classes_query->execute([$niveau_classe['id'], $annees['id'], $ecole_id]);
        $classes = $classes_query->fetchAll(PDO::FETCH_ASSOC);
        
        $classes_by_niveau[$niveau_classe['type_niveau']][] = [
            'niveau_classe' => $niveau_classe,
            'classes' => $classes
        ];
    }

} catch (PDOException $e) {
    $messages['error'][] = "Erreur de connexion : " . htmlspecialchars($e->getMessage());
}
$page_title = 'Gestion des classes';
ob_start();
?>

<div class="mb-4">
    <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Gestion des classes</h2>
    <p class="text-muted mb-0" style="font-size: 0.9rem;">Ajoutez et visualisez les classes de votre établissement pour l'année <?= htmlspecialchars($annees['annee'] ?? '') ?>.</p>
</div>

<?php foreach ($messages as $type => $type_messages): ?>
    <?php foreach ($type_messages as $message):
        $alert_cls = $type === 'success' ? 'alert-ep-success' : ($type === 'warning' ? 'alert-ep-warning' : 'alert-ep-error');
    ?>
        <div class="alert-ep <?= $alert_cls ?> mb-3">
            <i class="fa fa-info-circle"></i> <?= $message ?>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<div class="row">
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card-ep">
            <div class="card-ep-header">
                <h5 class="card-ep-title">Ajouter une classe</h5>
            </div>
            <div class="card-ep-body">
                <form method="post" action="">
                    <div class="form-ep-group">
                        <label for="nom" class="form-ep-label">Nom de la classe</label>
                        <select name="nom" id="nom" class="form-ep-control" required>
                            <option value="" selected disabled>Sélectionnez une classe</option>
                            <option value="6è A">6è A</option>
                            <option value="6è B">6è B</option>
                            <option value="6è C">6è C</option>
                            <option value="6è D">6è D</option>
                            <option value="5è A">5è A</option>
                            <option value="5è B">5è B</option>
                            <option value="5è C">5è C</option>
                            <option value="5è D">5è D</option>
                            <option value="4è A">4è A</option>
                            <option value="4è B">4è B</option>
                            <option value="4è C">4è C</option>
                            <option value="4è D">4è D</option>
                            <option value="3è A">3è A</option>
                            <option value="3è B">3è B</option>
                            <option value="3è C">3è C</option>
                            <option value="3è D">3è D</option>
                            <option value="2nd L">2nd L</option>
                            <option value="2nd L A">2nd L A</option>
                            <option value="2nd L B">2nd L B</option>
                            <option value="2nd L C">2nd L C</option>
                            <option value="2nd S">2nd S</option>
                            <option value="2nd S A">2nd S A</option>
                            <option value="2nd S B">2nd S B</option>
                            <option value="2nd S C">2nd S C</option>
                            <option value="1èr L">1èr L</option>
                            <option value="1èr L A">1èr L A</option>
                            <option value="1èr L B">1èr L B</option>
                            <option value="1èr S">1èr S</option>
                            <option value="1èr S A">1èr S A</option>
                            <option value="1èr S B">1èr S B</option>
                            <option value="Tle L">Tle L</option>
                            <option value="Tle L A">Tle L A</option>
                            <option value="Tle L B">Tle L B</option>
                            <option value="Tle S">Tle S</option>
                            <option value="Tle S A">Tle S A</option>
                            <option value="Tle S B">Tle S B</option>
                        </select>
                    </div>

                    <div class="form-ep-group">
                        <label for="niveau_classe" class="form-ep-label">Niveau de classe</label>
                        <select id="niveau_classe" name="niveau_classe_id" class="form-ep-control" required>
                            <option value="">-- Sélectionnez un niveau --</option>
                            <?php foreach ($niveau_classes as $niveau_classe): ?>
                                <option value="<?= (int)$niveau_classe['id'] ?>">
                                    <?= htmlspecialchars($niveau_classe['niveau_classe_nom']) ?> (<?= htmlspecialchars($niveau_classe['type_niveau']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <input type="hidden" name="annee_id" value="<?= (int)($annees['id'] ?? 0) ?>">

                    <button type="submit" class="btn-ep btn-ep-primary w-100">
                        <i class="fa fa-plus"></i> Ajouter la classe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card-ep">
            <div class="card-ep-header">
                <h5 class="card-ep-title">Liste des classes par niveau</h5>
            </div>
            <div class="card-ep-body">
                <div class="row">
                    <?php foreach (['Collège', 'Lycée'] as $niveau_type): ?>
                        <?php if (isset($classes_by_niveau[$niveau_type])): ?>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 rounded-ep" style="border: 1px solid var(--ep-border); background: var(--ep-light); height: 100%;">
                                    <h5 class="fw-bold mb-3 pb-2 border-bottom">
                                        <i class="fa fa-school mr-2 text-ep-primary"></i> <?= $niveau_type ?>
                                    </h5>
                                    <?php foreach ($classes_by_niveau[$niveau_type] as $niveau_data): ?>
                                        <div class="mb-3 pb-2 border-bottom">
                                            <div class="fw-semibold mb-2 text-ep-dark">
                                                <?= htmlspecialchars($niveau_data['niveau_classe']['niveau_classe_nom']) ?>
                                            </div>
                                            <?php if (empty($niveau_data['classes'])): ?>
                                                <span class="text-muted small">Aucune classe</span>
                                            <?php else: ?>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php foreach ($niveau_data['classes'] as $classe): ?>
                                                        <span class="badge-ep badge-ep-info"><?= htmlspecialchars($classe['classe_nom']) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
require_once('./include/layout.php');
?>