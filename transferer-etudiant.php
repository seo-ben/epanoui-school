<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

if (!isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'Directeur' && $_SESSION['user_type'] !== 'SuperAdmin')) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: all-students.php");
    exit;
}

$eleve_id = intval($_GET['id']);

// Fetch student info
$stmt = $con->prepare("SELECT e.id, e.nom, e.prenom, e.matricule, e.ecole_id, e.classe_id, c.nom as classe_nom, ec.Ecole as ecole_nom 
                       FROM eleves e 
                       LEFT JOIN classes c ON e.classe_id = c.id 
                       LEFT JOIN ecole ec ON e.ecole_id = ec.id 
                       WHERE e.id = ?");
$stmt->execute([$eleve_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Élève non trouvé.");
}

// Handle Form Submission
if (isset($_POST['transfer'])) {
    $new_ecole_id = isset($_POST['ecole_dest']) ? intval($_POST['ecole_dest']) : 0;
    $new_classe_id = isset($_POST['classe_dest']) ? intval($_POST['classe_dest']) : 0;

    if ($new_ecole_id > 0 && $new_classe_id > 0) {
        try {
            $stmt_update = $con->prepare("UPDATE eleves SET ecole_id = ?, classe_id = ? WHERE id = ?");
            if ($stmt_update->execute([$new_ecole_id, $new_classe_id, $eleve_id])) {
                $success = "L'élève a été transféré avec succès vers sa nouvelle école et classe !";
                // Update local variable for diplay
                $student['ecole_id'] = $new_ecole_id;
                $student['classe_id'] = $new_classe_id;
            } else {
                $error = "Erreur lors du transfert de l'élève.";
            }
        } catch (PDOException $e) {
            $error = "Erreur BDD : " . $e->getMessage();
        }
    } else {
        $error = "Veuillez sélectionner un établissement cible et une classe cible.";
    }
}

// Get all schools
$stmt_ecoles = $con->prepare("SELECT id, Ecole FROM ecole");
$stmt_ecoles->execute();
$ecoles = $stmt_ecoles->fetchAll(PDO::FETCH_ASSOC);

$step2 = false;
$ecole_dest_id = 0;
if (isset($_POST['step1']) || isset($_GET['ecole_dest'])) {
    $step2 = true;
    $ecole_dest_id = isset($_POST['ecole_dest']) ? intval($_POST['ecole_dest']) : intval($_GET['ecole_dest']);
    
    // Get classes for this specific target school
    $stmt_classes_dest = $con->prepare("SELECT id, nom FROM classes WHERE ecole_id = ? ORDER BY nom ASC");
    $stmt_classes_dest->execute([$ecole_dest_id]);
    $classes_dest = $stmt_classes_dest->fetchAll(PDO::FETCH_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Transférer Élève - EPANOUI</title>
    <?php require_once('./link.php') ?>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    
    <div class="content-body">
        <div class="container-fluid">
            <!-- Breadcrumbs -->
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Transférer un élève vers un autre établissement</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="all-students.php">Élèves</a></li>
                        <li class="breadcrumb-item active"><a href="#">Transfert</a></li>
                    </ol>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-xl-8 col-lg-8 col-md-12">
                    <div class="card">
                        <div class="card-header bg-warning text-white">
                            <h4 class="card-title text-white"><i class="la la-exchange"></i> Mutation : <?= htmlspecialchars($student['nom'] . ' ' . $student['prenom']) ?></h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($error)) { ?>
                                <div class="alert alert-danger" role="alert"><?= $error ?></div>
                            <?php } ?>
                            <?php if (!empty($success)) { ?>
                                <div class="alert alert-success" role="alert"><?= $success ?></div>
                                <a href="all-students.php" class="btn btn-primary mt-3">Retour à la liste</a>
                            <?php } else { ?>
                            
                            <div class="mb-4 p-3 bg-light rounded">
                                <strong>École actuelle :</strong> <?= htmlspecialchars($student['ecole_nom']) ?> <br>
                                <strong>Classe actuelle :</strong> <?= htmlspecialchars($student['classe_nom']) ?> <br>
                                <strong>Matricule :</strong> <?= htmlspecialchars($student['matricule']) ?> 
                            </div>

                            <p class="text-muted">En transférant cet élève, toutes ses notes, absences et bulletins seront automatiquement liés à ce nouveau profil dans la nouvelle école choisie.</p>
                            
                            <hr>
                            
                            <?php if(!$step2) { ?>
                                <!-- ETAPE 1 : CHOIX ECOLE -->
                                <form action="" method="post">
                                    <div class="form-group row">
                                        <label class="col-sm-3 col-form-label">Sélectionner l'établissement d'accueil</label>
                                        <div class="col-sm-9">
                                            <select class="form-control" name="ecole_dest" required>
                                                <option value="" disabled selected>-- Choisissez une école --</option>
                                                <?php foreach ($ecoles as $ec) { ?>
                                                    <?php if ($ec['id'] != $student['ecole_id']): ?>
                                                        <option value="<?= $ec['id'] ?>"><?= htmlspecialchars($ec['Ecole']) ?></option>
                                                    <?php endif; ?>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-sm-12 text-right">
                                            <button type="submit" name="step1" class="btn btn-warning">Suivant >></button>
                                        </div>
                                    </div>
                                </form>

                            <?php } else { ?>
                                <!-- ETAPE 2 : CHOIX CLASSE -->
                                <form action="" method="post">
                                    <input type="hidden" name="ecole_dest" value="<?= $ecole_dest_id ?>">
                                    
                                    <div class="form-group row">
                                        <label class="col-sm-3 col-form-label">Établissement cible</label>
                                        <div class="col-sm-9">
                                            <?php 
                                            $nom_ecole_cible = "";
                                            foreach ($ecoles as $ec) { if($ec['id']==$ecole_dest_id) $nom_ecole_cible = $ec['Ecole']; }
                                            ?>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($nom_ecole_cible) ?>" readonly>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label class="col-sm-3 col-form-label">Classe d'accueil</label>
                                        <div class="col-sm-9">
                                            <select class="form-control" name="classe_dest" required>
                                                <option value="" disabled selected>-- Quelle classe va l'accueillir ? --</option>
                                                <?php if(empty($classes_dest)) { ?>
                                                    <option value="" disabled>Attention, aucune classe définie dans cette école</option>
                                                <?php } else { ?>
                                                    <?php foreach ($classes_dest as $cls) { ?>
                                                        <option value="<?= $cls['id'] ?>"><?= htmlspecialchars($cls['nom']) ?></option>
                                                    <?php } ?>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group row mt-4">
                                        <div class="col-sm-6 text-left">
                                            <a href="transferer-etudiant.php?id=<?= $eleve_id ?>" class="btn btn-secondary">Annuler / Retour</a>
                                        </div>
                                        <div class="col-sm-6 text-right">
                                            <button type="submit" name="transfer" class="btn btn-success" 
                                            onclick="return confirm('Êtes-vous sûr de vouloir transférer cet élève ?')">
                                            Confirmer le transfert <i class="la la-check"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            <?php } ?>
                            
                            <?php } // end if success ?>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>
