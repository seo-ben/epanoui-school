<?php
session_start();
require_once('./session.php');

require_once('./function_call.php');

// Récupérer tous les classe
$ecole_id = $_SESSION['ecole_id'] ?? 1;
$sql = "SELECT * FROM classes WHERE ecole_id = ?";
$stmt = $con->prepare($sql);
$stmt->execute([$ecole_id]);
$all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);


$classe_id = "";
if($_SERVER['REQUEST_METHOD'] == 'POST'){
	$verificate_matricule = "SELECT matricule FROM eleves ORDER BY matricule DESC LIMIT 1";
	$verify = $con->prepare($verificate_matricule);
	$verify->execute();
	$lastMatricule = $verify->fetch(PDO::FETCH_ASSOC);
	
	$lastMatricule = $lastMatricule ? $lastMatricule['matricule'] : null;

	$matricule = generateMatricule( ); // Le matricule peut être NULL
    $nom = input_securite(capitalizeFirstLetter($_POST['nom']))??"";
    $prenom = input_securite(capitalizeFirstLetter($_POST['prenom']))??"";
    $tuteur = input_securite(capitalizeFirstLetter($_POST['tuteur']))??"";
    $numero = $_POST['numero'] ?? "";
    $adress = input_securite(capitalizeFirstLetter($_POST['adress']))??"";
    $date_naissance = input_securite($_POST['date_naissance']) ?? "";
	$genre = $_POST['sexe'] ?? "";
    $classe_id = $_POST['classe_id'] ??"";
    $annee_id = $annee['id'];

	if (empty($nom) OR empty($prenom) OR empty($classe_id)) {
		$erreur = 'veiller remplir tout les champs';

	}else {
			$verificate_prenom = "SELECT nom, prenom,classe_id FROM eleves where classe_id = ? AND nom = ? AND prenom = ? ";
			$verify = $con->prepare($verificate_prenom);
			$verify->execute([$classe_id, $nom, $prenom]);	
			$all_prenom = $verify->fetchALL(PDO::FETCH_ASSOC);
			if (count($all_prenom) == 0) {
						$insert = $con->prepare("INSERT INTO eleves(matricule, nom, prenom,genre, date_naissance, classe_id,nom_tuteur,numero_tuteur,address, annee_id, ecole_id)
														VALUES(?,?,?,?,?,?,?,?,?,?,?)");
					$user_isset = $insert->execute([
									$matricule,
									$nom,
									$prenom,
									$genre,
									$date_naissance,
									$classe_id,
									$tuteur,
									$numero,
									$adress,
									$annee_id,
                                    $ecole_id
								]);
								$response = "Eleve ajouté avec succès";

			}else {
				$erreur = ' l\'étudiant '.$nom.' '.$prenom .' est deja incris dans l\'établissement';
			}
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
</head>

<body>


    <?php  require_once('./navbar-sidebar.php') ?>


		
        <!--**********************************
            Content body start
        ***********************************-->
        <div class="content-body">
            <!-- row -->
            <div class="container-fluid">			
				<div class="row">
					<div class="col-xl-12 col-xxl-12 col-sm-12">
                        <div class="card">
                            <div class="card-header">
								<h5 class="card-title">Information</h5>
							</div>
							<?php if(isset($erreur)){ ?>
								<div class="d-flex justify-content-center  align-content-center ">
									<div class="alert alert-warning alert-dismissible alert-alt fade show font-weight-bold text-black">
										<button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close"><span><i class="mdi mdi-close"></i></span>
										</button>
										<strong>Error!</strong> <?= $erreur ?> .
									</div>
								</div>
								
							<?php }elseif(isset($response)) { ?>
								<div class="d-flex justify-content-center   align-content-center ">
									<div class="alert alert-success alert-dismissible alert-alt fade show font-weight-bold text-black">
										<button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close"><span><i class="mdi mdi-close"></i></span>
										</button>
										 <?= $response ?> .
									</div>
								</div>
							<?php }  ?>
								
							<div class="card-body">
                                <form action="#" method="post">
									<div class="row">
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Nom de l'étudiant</label>
												<input type="text" class="form-control" name="nom" value="">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Prenom de l'étudiant</label>
												<input type="text" class="form-control" name="prenom" value="">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Date de naissance</label>
												<input name="date_naissance" type="date" class="date form-control" id="datepicker" name="date_naissance"value="">
											</div>
										</div>
										
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Genre</label>
												<select class="form-control border" name="sexe">
													<option selected disabled <?= isset($genre) && $genre == '' ? 'selected' : '' ?>>Genre</option>
													<option value="Masculin" <?= isset($genre) && $genre == 'Masculin' ? 'selected' : '' ?>>Masculin</option>
													<option value="Féminin" <?= isset($genre) && $genre == 'Féminin' ? 'selected' : '' ?>>Féminin</option>
												</select>
											</div>
										</div>
										
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">classe</label>
												<select class="form-control border" name="classe_id" id="classeSelect">
													<option selected disabled>Sélectionner le classe</option>
													<?php 
														if(count($all_classe) > 0) {
															foreach ($all_classe as $classe) { ?>
																<option value="<?php echo $classe['id']; ?> "<?= isset($classe['id']) && $classe_id == $classe['id'] ? 'selected ' : '' ?>><?php echo $classe['nom']; ?></option>
															<?php }
														} else { ?>
																<option selected disabled>Veuillez entrer les années</option>
														<?php } ?>	
												</select>
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Nom du tuteur </label>
												<input type="text" class="form-control" name="tuteur" value="<?= isset($tuteur) ? $tuteur : '' ?>">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Numero</label>
												<input type="text" class="form-control" name="numero" value="<?= isset($numeo) ? $numero : '' ?>">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Adress</label>
												<input type="text" class="form-control" name="adress" value="<?= isset($adress) ? $adress : '' ?>">
											</div>
										</div>
										<div class="col-lg-12 col-md-12 col-sm-12 d-flex justify-content-center align-items-center">
											<button type="submit" class="btn btn-primary w-50 font-weight-bolder" style="height: 40px; ">Submit</button>
										</div>
									</div>
								</form>
                            </div>
                        </div>
                    </div>
				</div>
                
            </div>
        </div>

        <?php require_once('./footer.php') ?>



    </div>

	<?php require_once('./scriptjs.php') ?>

	<style>
		.form-control{
			border: 1px solid black;
			height: 35px;

		}
		.form-label{
			color:black;
		}
		
	</style>
</body>
</html>