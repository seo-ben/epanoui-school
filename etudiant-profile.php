<?php 
session_start();
require_once('./session.php');
require_once('./function_call.php');

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // First query for student information
    $sql = "SELECT DISTINCT 
    e.id AS eleve_id,
    e.matricule,
    e.nom,
    e.prenom,
    e.genre,
    e.date_naissance,
    e.nom_tuteur,
    e.numero_tuteur,
    e.address,
    e.classe_id,
    c.nom as classe_nom,
    c.id as classe_id,
    n.type_niveau,
    n.id as niveau_id
    FROM eleves e
    INNER JOIN classes c ON e.classe_id = c.id
    INNER JOIN nivaux n ON c.niveau_id = n.id
    INNER JOIN periodes p ON n.id = p.niveau
    WHERE e.id = ?";

    $stmt = $con->prepare($sql);
    $stmt->execute([$id]); // OK car vous passez déjà un tableau
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

    // Deuxième requête - À corriger
    $sniveau = "SELECT niveau_classes.id as nc_id 
        FROM classes 
        JOIN niveau_classes 
        ON classes.niveau_classe_id = ?";
    $classes = $con->prepare($sniveau);
    // Correction ici - Mettre la valeur dans un tableau
    $classes->execute([$etudiant['classe_id']]); // Au lieu de $classe->execute($etudiant['classe_id']);
    $classe = $classes->fetch(PDO::FETCH_ASSOC);

    // Get current academic year and period
    $sql_current = "SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1";
    $stmt_year = $con->prepare($sql_current);
    $stmt_year->execute();
    $current_year = $stmt_year->fetchColumn();

    $sql = "SELECT id FROM periodes WHERE niveau = ? AND active = 1 LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$etudiant['niveau_id']]);
    $current = $stmt->fetchColumn();


    // On modifie d'abord la requête pour récupérer les notes avec les bonnes matières
    $sql_notes = "SELECT DISTINCT
    m.id as matiere_id,
    m.nom as matiere_nom,
    m.coefficient,
    n.interro1,
    n.interro2,
    n.intero3 as interro3,
    n.devoir,
    n.composition,
    n.moy_interro,
    n.moy_classe,
    n.appreciation,
    n.note_general,
    cm.nom as categorie_matiere
    FROM matieres m
    LEFT JOIN notes n ON n.matiere_id = m.id 
    AND n.eleve_id = ? 
    AND n.classe_id = ? 
    AND n.annee = ?
    AND n.periode = ?
    LEFT JOIN categories_matieres cm ON m.categorie_id = cm.id
    WHERE m.niveau_classe_id = (
    SELECT niveau_classe_id 
    FROM classes 
    WHERE id = ?
    )
    ORDER BY cm.nom, m.nom";

    // On récupère d'abord la période active
    $sql_periode = "SELECT id FROM periodes WHERE niveau = ? AND active = 1 LIMIT 1";
    $stmt_periode = $con->prepare($sql_periode);
    $stmt_periode->execute([$etudiant['niveau_id']]);
    $periode_active = $stmt_periode->fetchColumn();

    // Ensuite on exécute la requête principale avec les bons paramètres
    $stmt_notes = $con->prepare($sql_notes);
    $stmt_notes->execute([
    $id,                        // eleve_id
    $etudiant['classe_id'],     // classe_id
    $current_year,              // annee
    $periode_active,            // periode
    $etudiant['classe_id']      // pour le WHERE m.niveau_classe_id
    ]);
    $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);
}

function getNoteByType($notes, $matiere_id, $type) {
    foreach($notes as $note) {
        if($note['matiere_id'] == $matiere_id) {
            return $note[$type] ?? '-'; 
        }
    }
    return '-';
}

function calculateAverage($notes, $matiere_id) {
    foreach($notes as $note) {
        if($note['matiere_id'] == $matiere_id) {
            return $note['note_general'] ?? '-';
        }
    }
    return '-';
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

   
        <?php  require_once('./navbar-sidebar.php') ?>
        <!--**********************************
            Content body start
        ***********************************-->
        <div class="content-body">
            <!-- row -->
            <div class="container-fluid">
			
                <div class="row page-titles mx-0">
                    <div class="col-sm-6 p-md-0">
                        <div class="welcome-text">
                            <h4><?= $etudiant['nom'] ?> <?= $etudiant['prenom'] ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                        <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                            <li class="breadcrumb-item active"><a href="./all-students.php">Tout étudiant</a></li>
                            <li class="breadcrumb-item active"><a href=""><?= $etudiant['nom'] ?> <?= $etudiant['prenom'] ?></a></li>
                        </ol>
                    </div>
                </div>
				
				<div class="row">
					<div class="col-xl-3 col-xxl-4 col-lg-4">
						<div class="row">
							<div class="col-lg-12">
                                <div class="card">
									<div class="text-center p-3 overlay-box" style="background-image: url(images/big/img1.jpg);">
										<div class="profile-photo">
											<img src="images/profile/profile.jpeg" width="100" class="img-fluid rounded-circle" alt="">
										</div>
										<h3 class="mt-3 mb-1 text-white "><?= $etudiant['nom'] ?> <?= $etudiant['prenom'] ?></h3>
										<h4 class="mt-3 mb-1 text-white"><?= $etudiant['type_niveau'] ?></h4>
										<p class="text-white mb-0"></p>
									</div>
									
								</div>
							</div>
							
							<div class="col-lg-12">
								<div class="card">
									<div class="card-header d-block border-bottom">
										<h4 class="card-title">Address </h4>
									</div>
									<div class="card-body">
										<p class="mb-0"><?= $etudiant['address'] ?></p>
									</div>
								</div>
							</div>
							
						</div>
					</div>
					<div class="col-xl-9 col-xxl-8 col-lg-8">
						<div class="card">
                            <div class="card-body">
                                <div class="profile-tab">
                                    <div class="custom-tab-1">
                                        <ul class="nav nav-tabs">
                                            <li class="nav-item"><a href="#about-me" data-toggle="tab" class="nav-link active show">informations personnel</a></li>
                                        </ul>
                                        <div class="tab-content">
                                            <div id="about-me" class="tab-pane fade active show">
                                                <div class="profile-personal-info pt-4">
                                                    <h4 class="text-primary mb-4">Information personnelle</h4>
                                                    <div class="row mb-4">
                                                        <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                            <h5 class="f-w-500">Nom <span class="pull-right">:</span>
                                                            </h5>
                                                        </div>
                                                        <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span><?= $etudiant['nom'] ?> <?= $etudiant['prenom'] ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-4">
                                                        <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                            <h5 class="f-w-500">Tuteur <span class="pull-right">:</span>
                                                            </h5>
                                                        </div>
                                                        <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span><?= $etudiant['nom_tuteur'] ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-4">
                                                        <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                            <h5 class="f-w-500">Numero tuteur <span class="pull-right">:</span>
                                                            </h5>
                                                        </div>
                                                        <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span><?= $etudiant['numero_tuteur'] ?></span>
                                                        </div>
                                                    </div>
													<div class="row mb-4">
                                                        <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                            <h5 class="f-w-500">Date de naissance  <span class="pull-right">:</span>
                                                            </h5>
                                                        </div>
                                                        <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span><?= $etudiant['date_naissance'] ?></span>
                                                        </div>
                                                    </div>
													<div class="row mb-4">
                                                        <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                            <h5 class="f-w-500">Genre  <span class="pull-right">:</span>
                                                            </h5>
                                                        </div>
                                                        <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span><?= $etudiant['genre'] ?></span>
                                                        </div>
                                                    </div>
                                                   
                                                </div>
												<div class="profile-skills pt-2 border-bottom-1 pb-2">
                                                    <h4 class="text-primary mb-4">les matiere</h4>
                                                </div>
                                                <div class="profile-skills pt-2 border-bottom-1 pb-2">
                                                        <h4 class="text-primary mb-4"></h4>
                                                        <div class="table-responsive">
                                                            <table class="table table-bordered table-striped">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Matière</th>
                                                                        <th>Coefficient</th>
                                                                        <th>Interro 1</th>
                                                                        <th>Interro 2</th>
                                                                        <th>Interro 3</th>
                                                                        <th>Devoir</th>
                                                                        <th>Composition</th>
                                                                        <th>Moyenne</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php
                                                                    $current_category = '';
                                                                    $matiere_id = '';
                                                                    foreach($notes as $note) {
                                                                        if($current_category != $note['categorie_matiere']) {
                                                                            $current_category = $note['categorie_matiere'];
                                                                            echo "<tr class='bg-info text-white'><td colspan='8'><strong>{$note['categorie_matiere']}</strong></td></tr>";
                                                                        }
                                                                        $matiere_id = $note['matiere_id'];
                                                                        ?>
                                                                        <tr>
                                                                            <td><?= $note['matiere_nom'] ?></td>
                                                                            <td><?= $note['coefficient'] ?></td>
                                                                            <td><?= getNoteByType($notes, $matiere_id, 'interro1') ?></td>
                                                                            <td><?= getNoteByType($notes, $matiere_id, 'interro2') ?></td>
                                                                            <td><?= getNoteByType($notes, $matiere_id, 'intero3') ?></td>
                                                                            <td><?= getNoteByType($notes, $matiere_id, 'devoir') ?></td>
                                                                            <td><?= getNoteByType($notes, $matiere_id, 'composition') ?></td>
                                                                            <td><?= calculateAverage($notes, $matiere_id) ?></td>
                                                                        </tr>
                                                                    <?php } ?>
                                                                </tbody>                                                            </table>
                                                        </div>
                                                    </div>

                                                    <!-- Boutons pour les actions -->
                                                    <!-- <div class="mt-4 text-center">
                                                        <?php //if($etudiant['type_niveau'] == 'Collège'): ?>
                                                            <a href="bulletin_college.php?id=<?= $id ?>" class="btn btn-primary">Bulletin 1er Trimestre</a>
                                                            <a href="carnet_notes_college.php?id=<?= $id ?>" class="btn btn-success">Carnet 2e Trimestre</a>
                                                            <a href="livret_scolaire_college.php?id=<?= $id ?>" class="btn btn-info">Livret 3e Trimestre</a>
                                                        <?php //elseif($etudiant['type_niveau'] == 'Lycée'): ?>
                                                            <a href="bulletin_lycee.php?id=<?= $id ?>" class="btn btn-primary">Bulletin 1er semestre</a>
                                                            <a href="bulletin_lycee.php?id=<?= $id ?>" class="btn btn-primary">Bulletin 2e semestre</a>
                                                        <?php //endif; ?>
                                                    </div>
												 -->
                                            </div>
											
                                        </div>
                                    </div>
                                </div>
                            </div>
						</div>
					</div>
				</div>

            </div>
        </div>
        <!--**********************************
            Content body end
        ***********************************-->


        <!--**********************************
            Footer start
        ***********************************-->
        <?php  require_once('./footer.php') ?>

        <!--**********************************
            Footer end
        ***********************************-->



    </div>
    <!--**********************************
        Main wrapper end
    ***********************************-->

    <!--**********************************
        Scripts
    ***********************************-->
    <!-- Required vendors -->
	<?php require_once('./scriptjs.php') ?>
</body>
</html>