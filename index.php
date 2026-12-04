<?php
session_start();
require_once('./config/all_fonction.php');
$error = '';
if (isset($db_connection_error)) {
    $error = $db_connection_error;
}
$email = "";
$password = '';

if (isset($_POST['connect'])) {
    // Sécurisation de l'email
    $email = isset($_POST['email']) ? htmlspecialchars(input_securite($_POST['email'])) : "";

    if (empty($_POST['password'])) {
        $error = 'Veuillez entrer le mot de passe';
    } else {
        $password = $_POST['password'];
    }

    if (empty($email) || empty($password)) {
        $error = 'Email ou mot de passe incorrect';
    } else if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Erreur de sécurité (CSRF). Veuillez réessayer.';
    } else if (isset($con)) {
        $sql = "SELECT id, mot_de_passe, role, ecole_id FROM utilisateurs WHERE email = ? LIMIT 1";
        $stmt = $con->prepare($sql);
        $stmt->execute([$email]);
        // Vérifier si l'utilisateur existe
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            // Vérification du mot de passe
            if (password_verify($password, $user['mot_de_passe'])) {
                    // Authentification réussie
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $user['role'];
                    $_SESSION['ecole_id'] = $user['ecole_id'];
                    
                    log_action($con, $user['id'], 'LOGIN', 'utilisateurs', $user['id'], 'Connexion réussie sur le site ID ' . $user['ecole_id']);

                    header('Location: ./dashboard.php');
                    exit;
            } else {
                // Mot de passe incorrect
                $error = 'Email ou mot de passe incorrect';
            }
        } else {
            // Authentification échouée
            $error = "Email ou mot de passe incorrects.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --brand-primary: #6366f1;
            --brand-secondary: #4f46e5;
            --bg-main: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-main);
            background-image: 
                radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), 
                radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
                radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%);
            background-attachment: fixed;
            overflow-x: hidden;
        }

        .login-wrapper {
            width: 100%;
            max-width: 480px;
            padding: 20px;
            perspective: 1000px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 45px;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            position: relative;
            z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: cardEntrance 0.8s cubic-bezier(0.2, 0.8, 0.2, 1);
        }

        @keyframes cardEntrance {
            from { opacity: 0; transform: translateY(30px) rotateX(-5deg); }
            to { opacity: 1; transform: translateY(0) rotateX(0); }
        }

        .brand-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .brand-logo {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
            border-radius: 18px;
            padding: 10px;
            background: white;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            display: inline-block;
        }

        .brand-section h1 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.025em;
            margin-bottom: 8px;
        }

        .brand-section p {
            color: var(--text-muted);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            margin-left: 4px;
        }

        .input-container {
            position: relative;
        }

        .input-container i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            transition: color 0.3s ease;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: #f1f5f9;
            border: 2px solid transparent;
            border-radius: 16px;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-dark);
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-control:focus {
            background: white;
            border-color: var(--brand-primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        .form-control:focus + i {
            color: var(--brand-primary);
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(99, 102, 241, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .footer-text {
            text-align: center;
            margin-top: 30px;
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="brand-section">
                <div class="brand-logo">
                    <img src="src/imge/1.png" alt="Logo" style="width:100%; height:100%; object-fit:contain;">
                </div>
                <h1>EPANOUÏ</h1>
                <p>Espace de Gestion Administrative</p>
            </div>

            <?php if (!empty($error)) { ?>
                <div class="alert-error" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php } ?>

            <form action="" method="post" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <div class="form-group">
                    <label class="form-label" for="email">Identifiant Email</label>
                    <div class="input-container">
                        <input type="email" class="form-control" id="email" name="email" placeholder="directeur@epanoui.com" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de Passe</label>
                    <div class="input-container">
                        <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>

                <button type="submit" class="btn-submit" name="connect">
                    Se Connecter
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>
        </div>
        <div class="footer-text">
            &copy; <?= date('Y') ?> EPANOUÏ - Tous droits réservés.
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
