<?php
require_once('./config/all_fonction.php');
$error = '';
if (isset($_POST['register'])) {
    $nom = isset($_POST['nom']) ? htmlspecialchars(input_securite($_POST['nom'])) : "";
    $email = isset($_POST['email']) ? htmlspecialchars(input_securite($_POST['email'])) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    if (empty($nom) || empty($email) || empty($password)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } elseif (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } else {
        // Vérifier si l'email existe déjà
        $sql_check = "SELECT id FROM utilisateurs WHERE email = ? LIMIT 1";
        $stmt_check = $con->prepare($sql_check);
        $stmt_check->execute([$email]);
        if ($stmt_check->rowCount() > 0) {
            $error = "Cet email est déjà utilisé.";
        } else {
            // Hachage du mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insertion dans la base de données
            $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'secretaire')";
            $stmt = $con->prepare($sql);

            if ($stmt->execute([$nom, $email, $hashed_password])) {
                header("Location: ./index.php"); // Rediriger après succès
                exit;
            } else {
                $error = "Une erreur s'est produite lors de l'inscription.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EPANOUI - Inscription</title>
    <link href="./assets/css/style.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: url('src/imge/1s.png') no-repeat center center;
            background-size: cover;
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1;
        }

        .form-container {
            position: relative;
            z-index: 2;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        .form-container h1 {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="form-container">
        <h1>Inscription</h1>
        <?php if (!empty($error)) { ?>
            <div class="alert text-danger text-center" role="alert"> <?= $error ?> </div>
        <?php } ?>
        <form action="" method="post">
            <div class="mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control shadow-none" id="nom" name="nom" placeholder="Entrez votre nom" value="<?= isset($_POST['nom']) ? $_POST['nom'] : '' ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Adresse Email</label>
                <input type="email" class="form-control shadow-none" id="email" name="email" placeholder="Entrez votre email" value="<?= isset($_POST['email']) ? $_POST['email'] : '' ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Mot de Passe</label>
                <input type="password" class="form-control shadow-none" id="password" name="password" placeholder="Entrez votre mot de passe" required>
            </div>
            <button type="submit" class="btn btn-primary w-100" name="register">S'inscrire</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
