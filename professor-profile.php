<?php 
session_start();
require_once('./session.php');

require_once('./function_call.php');
        
    if (isset($_GET['id'])) {
        $id = $_GET['id'];

            // Récupérer les informations actuelles du professeur
                $sql = "SELECT 
                    users.id AS user_id,
                    users.nom,
                    users.prenom,
                    users.date_naissance,
                    users.telephone,
                    users.email,
                    users.genre,
                    users.password_show,
                    professeurs.id AS professeur_id,
                    professeur_matiere.matiere_id,
                    matieres.nom_matiere as matiere ,
                    niveaux.niveau,
                    matiere_filiere.filiere_id,
                    filieres.nom as filiere_nom
                    FROM
                        users
                    LEFT JOIN professeurs ON users.id = professeurs.user_id 
                    LEFT JOIN professeur_matiere ON professeurs.id = professeur_matiere.professeur_id
                    LEFT JOIN matieres ON matieres.id = professeur_matiere.matiere_id
                    JOIN matiere_filiere ON matieres.id = matiere_filiere.matiere_id
                    JOIN filieres ON matiere_filiere.filiere_id = filieres.id
                    JOIN niveaux  ON matieres.niveau_id = niveaux.id
                    

                    WHERE 
                    users.type_utilisateur = 'professeur' AND users.id = ?";
                $stmt = $con->prepare($sql);
                $stmt->execute([$id]);
                $prof = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prof) {
            $erreur = "Professeur non trouvé.";
            header('location: ./error.php');
            exit;
        }
    } else {
        $erreur = "ID du professeur manquant.";
        exit;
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
    <?php require_once('../link.php') ?>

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
                            <h4><?= $prof['nom'] ?> <?= $prof['prenom'] ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                            <li class="breadcrumb-item active"><a href="./all-professors.php">Tout Professeus</a></li>
                            <li class="breadcrumb-item active"><a href=""><?= $prof['nom'] ?> <?= $prof['prenom'] ?></a></li>
                            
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
											<img src="images/profile/profile.png" width="100" class="img-fluid rounded-circle" alt="">
										</div>
										<h3 class="mt-3 mb-1 text-white"><?= $prof['nom'] ?> <?= $prof['prenom'] ?></h3>
										<p class="text-white mb-0"></p>
									</div>
									
									<div class="card-footer text-center border-0 mt-0">								
                                        <!-- <a href="#my-posts" data-toggle="tab" class="nav-link btn btn-warning btn-rounded px-4">Discussion</a> -->

									</div>
								</div>
							</div>
                            <div class="col-lg-12">
								<div class="card">
									<div class="card-header d-block border-bottom">
										<h3 class="card-title">Connexion</h3>
									</div>
									<div class="card-body">
                                            <div>
                                                <h3>
                                                <strong>Email :</strong><p class="mb-0"><?= $prof['email'] ?></p>

                                                </h3>
                                            </div>
                                            <div>
                                                <h3>
                                                <strong>password :</strong><p class="mb-0"><?= $prof['password_show'] ?></p>

                                                </h3>
                                            </div>
									</div>
								</div>
							</div>
							
							<div class="col-lg-12">
								<div class="card">
									<div class="card-header d-block">
										<h4 class="card-title">Address </h4>
									</div>
									<div class="card-body">
										<p class="mb-0"></p>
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
                                            <li class="nav-item"><a href="#about-me" data-toggle="tab" class="nav-link active show">A propos</a></li>
                                            <li class="nav-item"><a href="#my-posts" data-toggle="tab" class="nav-link">Discussion</a></li>
                                        </ul>
                                        <div class="tab-content">
                                            <div id="about-me" class="tab-pane fade active show">
                                                <div class="profile-about-me">
                                                        <div class="pt-4 border-bottom-1 pb-4">
                                                            
                                                        <div class="profile-personal-info">
                                                        <h4 class="text-primary mb-4">Information personnel</h4>
                                                        <div class="row mb-4">
                                                            <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                                <h5 class="f-w-500">Nom <span class="pull-right">:</span>
                                                                </h5>
                                                            </div>
                                                            <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span> <?= $prof['nom'] ?> <?= $prof['prenom'] ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-4">
                                                            <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                                <h5 class="f-w-500">Email <span class="pull-right">:</span>
                                                                </h5>
                                                            </div>
                                                            <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span> <?= $prof['email'] ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-4">
                                                            <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                                <h5 class="f-w-500">Travail <span class="pull-right">:</span></h5>
                                                            </div>
                                                            <div class="col-lg-9 col-md-8 col-sm-6 col-6"><span>Des heurs</span>
                                                            </div>
                                                        </div>
                                                    
                                                </div>
                                                 
                                                <div class="profile-skills pt-2 border-bottom-1 pb-2">
                                                    <h4 class="text-primary mb-4">Les matières enseigner</h4>
                                                    <?php $professeur_id = $prof['professeur_id'];
                                                        $sql = "SELECT 
                                                                professeurs.id,
                                                                matieres.nom_matiere as nom_matiere
                                                                FROM professeurs
                                                                LEFT JOIN professeur_matiere ON professeur_matiere.professeur_id = professeurs.id
                                                                LEFT JOIN matieres ON professeur_matiere.matiere_id = matieres.id
                                                                WHERE professeurs.id = ?;"
                                                                ;
                                                        $stmt = $con->prepare($sql);
                                                        $stmt->execute([$professeur_id]);
                                                        $matiere = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                        if (count($matiere) > 0 ) {
                                                            foreach($matiere as $matieres){ ?>
                                                                 <h4><?= $matieres['nom_matiere'] ?></h4>
                                                        <?php }
                                                        } else { ?>
                                                            <h3>
                                                                <?= $prof['nom']?>
                                                                n'enseigne pas de matiere
                                                                <a href="./professeur-matiere.php" class="btn btn-outline-dark btn-rounded px-4 my-3 my-sm-0 mr-3 m-b-10">
                                                                    Assigner lui une matiere
                                                                </a> 
                                                            </h3>
                                                        <?php } 
                                                    ?>
                                                    
                                                </div>
                                                <div class="profile-lang pt-5 border-bottom-1 pb-5">
                                                    <h4 class="text-primary mb-4">Language</h4>
                                                    <a href="javascript:void()" class="text-muted pr-3 f-s-16"><i class="flag-icon flag-icon-us"></i> Anglais</a>
                                                    <a href="javascript:void()" class="text-muted pr-3 f-s-16"><i class="flag-icon flag-icon-fr"></i> Français</a>
                                                    <a href="javascript:void()" class="text-muted pr-3 f-s-16"><i class="flag-icon flag-icon-bd"></i> Ewe</a>
                                                </div>
                                            </div>
                                            </div>
											<div id="my-posts" class="tab-pane fade">
                                                <div class="my-post-content pt-3">
                                                    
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
	<?php require_once('../scriptjs.php') ?>
</body>
</html>