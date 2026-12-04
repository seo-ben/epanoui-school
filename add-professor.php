<?php 
	session_start();
	require_once('./session.php');
	require_once('./function_call.php');
	$sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
	$stmt = $con->prepare($sql);
	$stmt->execute();
	$annee = $stmt->fetch(PDO::FETCH_ASSOC);
	if($_SERVER['REQUEST_METHOD'] == 'POST'){
		$nom = input_securite(capitalizeFirstLetter($_POST['nom'])) ; 
		$prenom = input_securite(capitalizeFirstLetter($_POST['prenom']));
		$telephone = input_securite($_POST['telephone']);
		$email = input_securite($_POST['email']);
		$genre = (isset($_POST['sexe'])) ? input_securite($_POST['sexe']) : "" ;
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
		$password_show = genererMotDePasse($nom,$prenom);
		$password_hash = password_hash($password_show,PASSWORD_BCRYPT);
		$type_utilisateur = $_POST['type_utilisateur'];
		if (empty($nom)) {
			$erreur = 'veiller remplir tout les champs';

		}else {
			// voir si le professeur est deja dans l'atablissement 
			$verificate_email = "SELECT telephone FROM enseignants where nom = ? AND prenom = ? AND ecole_id = ?";
			$verify = $con->prepare($verificate_email);
			$verify->execute([$nom, $prenom, $ecole_id]);	
			$all_email = $verify->fetchALL(PDO::FETCH_ASSOC);
			if (count($all_email) == 0) {
				// 1. Créer le compte de connexion
				$role = 'professeur';
				$insert_user = $con->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, ecole_id) VALUES (?, ?, ?, ?, ?)");
				$insert_user->execute([$nom . ' ' . $prenom, $email, $password_hash, $role, $ecole_id]);
				$user_id = $con->lastInsertId();

				// 2. Insérer le professeur avec le lien user_id
				$insert = $con->prepare("INSERT INTO enseignants (user_id, nom, prenom, genre, telephone, email, annee, ecole_id, password_show)
										VALUES(?,?,?,?,?,?,?,?,?)");
				$user_isset = $insert->execute([
					$user_id,
					$nom,
					$prenom,
					$genre,
					$telephone,
					$email,
					$annee['id'],
					$ecole_id,
					$password_show
				]);
				if($user_isset) {
					$response= 'Professur '.$nom.' '.$prenom .' est inscrit avec succès. <br>Identifiants : <br>Email: '.$email.'<br>Pass: '.$password_show;
				}
			}else {
				$erreur = "le profeseur est déja dans l'établissement";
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
								<h5 class="card-title">Information du professeur</h5>
							</div>
							<?php if(isset($erreur)){ ?>
								<div class="d-flex justify-content-center  align-content-center ">
									<div class="alert alert-warning alert-dismissible alert-alt fade show font-weight-bold text-black">
										<button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close"><span><i class="mdi mdi-close"></i></span>
										</button>
										<strong>Error!</strong> <?= $erreur ?> .
									</div>
								</div>
								
							<?php }elseif (isset($response)) { ?>
								<div class="d-flex justify-content-center   align-content-center ">
									<div class="alert alert-success alert-dismissible alert-alt fade show font-weight-bold text-black">
										<button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close"><span><i class="mdi mdi-close"></i></span>
										</button>
										<strong>success !</strong> <?= $response ?> .
									</div>
								</div>
							<?php }  ?>
								
							<div class="card-body">
                                <form action="" method="post">
									<div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Nom du professeur</label>
												<input type="text" class="form-control" name="nom">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Prenom du professeur</label>
												<input type="text" class="form-control" name="prenom">
											</div>
										</div>
										
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Téléphone du professeur</label>
												<input type="text" class="form-control" name="telephone" placeholder="90000000">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Email du professeur</label>
												<input type="email" class="form-control" name="email">
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12">
											<div class="form-group">
												<label class="form-label">Genre</label>
												<select class="form-control border" name="sexe">
													<option selected disabled>Genre</option>
													<option value="masculin" >Masculin</option>
													<option value="feminin" >Feminin</option>

												</select>
											</div>
										</div>
										<div class="col-lg-6 col-md-6 col-sm-12 " hidden>
											<div class="form-group">
												<label class="form-label">type</label>
												<input type="text" name="type_utilisateur" id="" class="form-control" value="professeur">
											</div>
										</div>
										<div class="col-lg-12 col-md-12 col-sm-12 d-flex justify-content-center align-items-center">
											<button type="submit" class="btn btn-primary rounded w-50 font-weight-bolder" style="height: 40px;">Enregister</button>
										</div>
									</div>
								</form>
                            </div>
                        </div>
                    </div>
				</div>

            </div>
        </div>

        <?php  require_once('./footer.php') ?>

        <!-- Required vendors -->
        <?php require_once('./scriptjs.php') ?>
        <style>
		.form-control{
			border: 1px solid black;
            height: 40px;
		}
		.form-label{
			color:black;
		}
        </style>
</body>
</html>