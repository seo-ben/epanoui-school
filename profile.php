<?php 
	session_start();
	require_once('./session.php');
	require_once('./function_call.php');

	$admin_id = $_SESSION['user_id'];
    $sql = "SELECT users.* , admin.*
            FROM users
            JOIN admin ON users.id = admin.user_id
            WHERE users.type_utilisateur = ? ";
    $stmt = $con->prepare($sql);
    $stmt->execute(["admin"]);
    $admin_data = $stmt->fetch(PDO::FETCH_ASSOC);

// 	$admin_data = fetchUsers($con,'admin ','admin');

	if(isset($_POST['modifier'])){
		$nom = input_securite(capitalizeFirstLetter($_POST['nom'])); 
		$prenom = input_securite(capitalizeFirstLetter($_POST['prenom']));
		$date_naissance = input_securite($_POST['date_naissance']);
		$telephone = input_securite($_POST['telephone']);
		$email = input_securite($_POST['email']);
		$genre = input_securite($_POST['sexe']);
		
		if (empty($nom) OR empty($prenom) OR empty($date_naissance) OR empty($telephone) OR empty($email) OR empty($genre)) {
			$erreur = 'Veuillez remplir tous les champs';
		} else {
			$update = $con->prepare("UPDATE users SET nom=?, prenom=?, date_naissance=?, telephone=?, email=?, genre=? WHERE id=?");
			$update->execute([$nom, $prenom, $date_naissance, $telephone, $email, $genre, $admin_id]);

			if ($update) {
				$response = "Profil mis à jour avec succès.";
			} else {
				$erreur = "echec de la mise à jour du profil, veuillez reessayer.";
			}
		}
	}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once('../link.php') ?>

</head>
<body>
<?php require_once('./navbar-sidebar.php') ?>

<div class="content-body">
    <div class="container-fluid">

        <main class="col-md-12 ms-sm-auto col-lg-12 px-md-4">
            <!-- Dashboard Header -->
            <div class="dashboard-header mt-4 text-end">
                <h1 class="bg-secondary-alt text-dark text-end ">Profile</h1>
            </div>

            <!-- Profile Section -->
            <div class="profile-section mt-4 p-4 shadow-sm">
                <?php if (isset($erreur)) { ?>
                    <div class="alert alert-danger text-dark"><?= $erreur ?></div>
                <?php } elseif (isset($response)) { ?>
                    <div class="alert alert-success text-dark"><?= $response ?></div>
                <?php } ?>

                <div class="row">
                    <div class="col-md-4 text-center">
                        <!-- Admin's profile image -->
                        <img src="https://th.bing.com/th/id/R.19fa7497013a87bd77f7adb96beaf768?rik=144XvMigWWj2bw&riu=http%3a%2f%2fwww.pngall.com%2fwp-content%2fuploads%2f5%2fUser-Profile-PNG-High-Quality-Image.png&ehk=%2bat%2brmqQuJrWL609bAlrUPYgzj%2b%2f7L1ErXRTN6ZyxR0%3d&risl=&pid=ImgRaw&r=0" style="width: 150px; height:150px;" alt="Photo de profil" class="profile-img mb-3">
                    </div>
                    <div class="col-md-8">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($admin_data['nom']) ?>">
                            </div>
                            <div class="mb-3">
                                <label for="prenom" class="form-label">Prenom</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($admin_data['prenom']) ?>">
                            </div>
                            <div class="mb-3">
                                <label for="date_naissance" class="form-label">Date de naissance</label>
                                <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?= $admin_data['date_naissance'] ?>">
                            </div>
                            <div class="mb-3">
                                <label for="telephone" class="form-label">Telephone</label>
                                <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($admin_data['telephone']) ?>">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($admin_data['email']) ?>">
                            </div>
                            <div class="mb-3">
                                <label for="sexe" class="form-label">Genre</label>
                                <select class="form-select w-100" id="sexe" name="sexe">
                                    <option value="masculin" <?= ($admin_data['genre'] == 'masculin') ? 'selected' : '' ?>>Masculin</option>
                                    <option value="feminin" <?= ($admin_data['genre'] == 'feminin') ? 'selected' : '' ?>>Feminin</option>
                                </select>
                            </div>
                            <button type="submit" name="modifier" class="btn btn-primary">Mettre a jour</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require_once('./footer.php') ?>
<?php require_once('../scriptjs.php') ?>

<!-- Bootstrap JS -->
</body>
</html>
