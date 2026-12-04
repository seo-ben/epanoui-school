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

try {
    // Get active school year
    $stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1");
    $stmt->execute();
    $annees = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get niveau_classes with their corresponding niveau names
    $niveau_classes_query = $con->prepare("
        SELECT nc.id, nc.nom as niveau_classe_nom, n.type_niveau 
        FROM niveau_classes nc
        JOIN nivaux n ON nc.niveau_id = n.id
        WHERE nc.annee_id = ?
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
                // Vérifier si la classe existe déjà
                $check_stmt = $con->prepare("SELECT COUNT(*) FROM classes WHERE nom = ? AND niveau_classe_id = ? AND annee_id = ?");
                $check_stmt->execute([$nom, $niveau_classe_id, $annee_id]);
                
                if ($check_stmt->fetchColumn()) {
                    $messages['warning'][] = 'Cette classe '.$nom.' existe déjà pour ';
                } else {
                    // Get niveau_classe information
                    $stmt = $con->prepare("SELECT nc.niveau_id, nc.nom as niveau_nom FROM niveau_classes nc WHERE nc.id = ?");
                    $stmt->execute([$niveau_classe_id]);
                    $niveau_data = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Vérifier la correspondance entre le niveau de classe et la classe
                    $classe_niveau = substr($nom, 0, 2);
                    $niveau_classe_nom = $niveau_data['niveau_nom'];

                    if (strpos($niveau_classe_nom, $classe_niveau) === false) {
                        $messages['warning'][] = "Le niveau de la classe ($nom) ne correspond pas au niveau sélectionné ($niveau_classe_nom).";
                    } else {
                        // Si tout est OK, insérer la classe
                        $stmt = $con->prepare("
                            INSERT INTO classes (nom, niveau_id, niveau_classe_id, annee_id) 
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([$nom, $niveau_data['niveau_id'], $niveau_classe_id, $annee_id]);
                        $messages['success'][] = 'Classe ajoutée avec succès.';
                        
                        if (empty($messages['error']) && empty($messages['warning'])) {
                            header('Location:./classe.php');
                            exit;
                        }
                    }
                }
            } else {
                $messages['warning'][] = 'Veuillez remplir tous les champs correctement.';
            }
        } else {
            $messages['warning'][] = 'Données du formulaire incomplètes.';
        }
    }

    // Get classes by niveau
    $classes_by_niveau = [];
    foreach ($niveau_classes as $niveau_classe) {
        $classes_query = $con->prepare("
            SELECT c.nom as classe_nom
            FROM classes c
            WHERE c.niveau_classe_id = ? AND c.annee_id = ?
        ");
        $classes_query->execute([$niveau_classe['id'], $annees['id']]);
        $classes = $classes_query->fetchAll(PDO::FETCH_ASSOC);
        
        $classes_by_niveau[$niveau_classe['type_niveau']][] = [
            'niveau_classe' => $niveau_classe,
            'classes' => $classes
        ];
    }

} catch (PDOException $e) {
    $messages['error'][] = "Erreur de connexion : " . htmlspecialchars($e->getMessage());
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
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <!-- Display messages -->
            <?php foreach ($messages as $type => $type_messages): ?>
                <?php foreach ($type_messages as $message): ?>
                    <div class="alert alert-<?= $type ?> text-center mt-3">
                        <?= $message ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <div class="row">
                <!-- Form Section -->
                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="container mt-5">
                                <h1 class="text-center">Ajouter une classe</h1>
                                <form method="post" action="" class="mt-4">
                                    <div class="mb-3">
                                        <label for="nom" class="form-label">Nom de la classe :</label>
                                        <select name="nom" id="nom" class="form-control multi-select" required>
                                            <option selected disabled>select</option>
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

                                    <div class="mb-3">
                                        <label for="niveau_classe" class="form-label">Niveau de classe :</label>
                                        <select id="niveau_classe" name="niveau_classe_id" class="form-select form-control" required>
                                            <option value="">-- Sélectionnez un niveau de classe --</option>
                                            <?php foreach ($niveau_classes as $niveau_classe): ?>
                                                <option value="<?= htmlspecialchars($niveau_classe['id']) ?>">
                                                    <?= htmlspecialchars($niveau_classe['niveau_classe_nom']) ?> 
                                                    
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <input type="hidden" name="annee_id" value="<?= htmlspecialchars($annees['id']) ?>">

                                    <div class="w-100 d-flex justify-content-center align-items-lg-center">
                                        <button type="submit" class="btn btn-primary btn-rounded px-5 btn-lg">Ajouter la classe</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- List Section -->
                <div class="col-xl-6 col-xxl-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Liste des classes</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach (['Collège', 'Lycée'] as $niveau_type): ?>
                                    <?php if (isset($classes_by_niveau[$niveau_type])): ?>
                                        <div class="col-md-6 col-sm-6 card">
                                            <h3 class="text-center card-header border-bottom"><?= $niveau_type ?></h3>
                                            <?php foreach ($classes_by_niveau[$niveau_type] as $niveau_data): ?>
                                                <div class="niveau-classe-group mb-3 row border-bottom">
                                                    <div class="col-sm-6 col-lg-6">
                                                        <h4 class="mt-3 mb-2">
                                                            <?= htmlspecialchars($niveau_data['niveau_classe']['niveau_classe_nom']) ?> 
                                                            <i class="fa fa-arrow-right"></i>
                                                        </h4>
                                                    </div>
                                                    <div class="col-sm-6 col-lg-6">
                                                        <ul class="list-unstyled ms-3">
                                                            <?php foreach ($niveau_data['classes'] as $classe): ?>
                                                                <li>
                                                                    <i class="fa fa-file-powerpoint-o"></i>
                                                                    <?= htmlspecialchars($classe['classe_nom']) ?>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
</body>
<?php require_once('./scriptjs.php') ?>
</html>