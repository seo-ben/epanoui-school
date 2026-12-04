<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Security: Only SuperAdmin can access
$user_type = $_SESSION['user_type'] ?? '';
if ($user_type !== 'SuperAdmin') {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

// --- LOGIC: DELETE ---
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid > 0 && $uid != $_SESSION['user_id']) {
        $stmt = $con->prepare("DELETE FROM utilisateurs WHERE id = ?");
        $stmt->execute([$uid]);
        header("Location: add-utilisateur.php?msg=deleted");
        exit;
    }
}

// --- LOGIC: CREATE ---
if (isset($_POST['create_now'])) {
    $name = trim($_POST['full_name'] ?? '');
    $mail = trim($_POST['email_addr'] ?? '');
    $pass = $_POST['pass_val'] ?? '';
    $role = $_POST['role_val'] ?? 'secretaire';
    $eid  = (int)($_POST['ecole_id_val'] ?? 0);

    if (!$name || !$mail || !$pass || $eid === 0) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        $check = $con->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->execute([$mail]);
        if ($check->rowCount() > 0) {
            $error = "Cet email est déjà utilisé par un autre compte.";
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $con->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, ecole_id) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $mail, $hashed, $role, $eid])) {
                $success = "Compte créé avec succès pour $name.";
            } else {
                $error = "Erreur lors de l'insertion en base de données.";
            }
        }
    }
}

// --- LOGIC: UPDATE ---
if (isset($_POST['update_now'])) {
    $uid   = (int)$_POST['target_uid'];
    $name  = trim($_POST['edit_name'] ?? '');
    $mail  = trim($_POST['edit_mail'] ?? '');
    $role  = $_POST['edit_role'] ?? 'Directeur';
    $eid   = (int)($_POST['edit_eid'] ?? 0);
    $pass  = $_POST['edit_pass'] ?? '';

    if ($uid > 0) {
        try {
            $con->beginTransaction();
            
            // 1. Basic Update
            $u1 = $con->prepare("UPDATE utilisateurs SET nom=?, email=?, role=? WHERE id=?");
            $u1->execute([$name, $mail, $role, $uid]);

            // 2. School Assignment (The Critical One)
            if ($eid > 0) {
                $u2 = $con->prepare("UPDATE utilisateurs SET ecole_id = ? WHERE id = ?");
                $u2->execute([(int)$eid, (int)$uid]);
            }

            // 3. Password
            if (!empty($pass)) {
                if (strlen($pass) < 8) throw new Exception("Mot de passe trop court.");
                $h = password_hash($pass, PASSWORD_DEFAULT);
                $u3 = $con->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?");
                $u3->execute([$h, $uid]);
            }

            $con->commit();
            $success = "Mise à jour réussie pour $name.";
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollback();
            $error = $e->getMessage();
        }
    }
}

// --- DATA FETCH ---
$ecoles_list = $con->query("SELECT id, Ecole FROM ecole ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($user_type === 'SuperAdmin') {
    $q = "SELECT u.*, e.Ecole as school_name 
          FROM utilisateurs u 
          LEFT JOIN ecole e ON u.ecole_id = e.id 
          ORDER BY u.role DESC, u.nom ASC";
    $users_list = $con->query($q)->fetchAll(PDO::FETCH_ASSOC);
} else {
    $eid_sess = $_SESSION['ecole_id'] ?? 1;
    $stmt = $con->prepare("SELECT u.*, e.Ecole as school_name 
                           FROM utilisateurs u 
                           LEFT JOIN ecole e ON u.ecole_id = e.id 
                           WHERE u.ecole_id = ? 
                           ORDER BY u.role DESC, u.nom ASC");
    $stmt->execute([$eid_sess]);
    $users_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') $success = "Compte supprimé.";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Direction des Accès - EPANOUI</title>
    <?php require_once('./link.php') ?>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.9);
            --glass-border: rgba(255, 255, 255, 0.2);
            --brand-primary: #4f46e5;
            --brand-accent: #f43f5e;
            --card-radius: 24px;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f2f5; }
        .content-body { padding-top: 20px; }
        
        .premium-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--card-radius);
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .premium-card:hover { transform: translateY(-5px); }
        
        .premium-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 25px;
            border-radius: var(--card-radius) var(--card-radius) 0 0;
        }
        
        .form-control-custom {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            height: auto;
            background: #f8fafc;
            transition: all 0.3s;
        }
        .form-control-custom:focus {
            border-color: var(--brand-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }
        
        .badge-role {
            padding: 6px 14px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-SuperAdmin { background: #fee2e2; color: #ef4444; }
        .role-Directeur { background: #dcfce7; color: #16a34a; }
        .role-secretaire { background: #dbeafe; color: #2563eb; }
        .role-Adjoin { background: #fef9c3; color: #ca8a04; }

        .btn-modern {
            padding: 12px 25px;
            border-radius: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary-modern {
            background: var(--brand-primary);
            color: white;
            border: none;
        }
        .btn-primary-modern:hover {
            box-shadow: 0 8px 15px rgba(79, 70, 229, 0.3);
            background: #4338ca;
        }

        .user-row { vertical-align: middle !important; }
        .school-tag {
            font-size: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Stats row */
        .stat-box {
            text-align: center;
            padding: 20px;
            border-radius: 18px;
            background: white;
            border: 1px solid #edf2f7;
        }
        .stat-val { font-size: 24px; font-weight: 800; color: #1e293b; }
        .stat-label { font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    
    <div class="content-body">
        <div class="container-fluid">
            
            <!-- Welcome Header -->
            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <h2 class="font-weight-800" style="color: #0f172a; margin: 0;">Gestion des Comptes</h2>
                    <p class="text-muted">Gérez les accès administratifs et les directions d'écoles.</p>
                </div>
                <div class="col-md-6 text-right">
                    <div class="d-flex justify-content-end gap-3">
                        <div class="stat-box px-4 mr-2">
                            <div class="stat-val"><?= count($users_list) ?></div>
                            <div class="stat-label">Utilisateurs</div>
                        </div>
                        <div class="stat-box px-4">
                            <div class="stat-val"><?= count($ecoles_list) ?></div>
                            <div class="stat-label">Sites</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 15px;">
                    <i class="la la-check-circle mr-2"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 15px;">
                    <i class="la la-exclamation-triangle mr-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- PANEL: CREATE -->
                <div class="col-xl-4 col-lg-5">
                    <div class="premium-card">
                        <div class="premium-header">
                            <h4 class="mb-0 text-white"><i class="la la-user-plus mr-2"></i>Nouveau Directeur</h4>
                        </div>
                        <div class="card-body">
                            <form action="" method="POST">
                                <div class="form-group">
                                    <label class="font-weight-600">Nom Complet</label>
                                    <input type="text" name="full_name" class="form-control-custom w-100" placeholder="Ex: Jean Dupont" required>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-600">Email Professionnel</label>
                                    <input type="email" name="email_addr" class="form-control-custom w-100" placeholder="Ex: direction@ecole.com" required>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-600">Mot de passe provisoire</label>
                                    <input type="password" name="pass_val" class="form-control-custom w-100" minlength="8" required>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-600">Affectation École</label>
                                    <select name="ecole_id_val" class="form-control-custom w-100" required>
                                        <option value="">Sélectionner un site...</option>
                                        <?php foreach ($ecoles_list as $e): ?>
                                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['Ecole']) ?> (ID: <?= $e['id'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-600">Responsabilité</label>
                                    <select name="role_val" class="form-control-custom w-100" required>
                                        <option value="Directeur">Directeur Général</option>
                                        <option value="Adjoin">Directeur Adjoint</option>
                                        <option value="secretaire">Secrétariat</option>
                                        <?php if($user_type === 'SuperAdmin'): ?>
                                            <option value="SuperAdmin">SuperAdmin (Fondateur)</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <button type="submit" name="create_now" class="btn btn-primary-modern btn-block mt-4 py-3">
                                    Activer ce nouveau compte
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- PANEL: LIST -->
                <div class="col-xl-8 col-lg-7">
                    <div class="premium-card">
                        <div class="card-header bg-white border-0 pt-4 px-4">
                            <h4 class="font-weight-700">Utilisateurs Enregistrés</h4>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr style="background: #f8fafc;">
                                            <th class="border-0 px-4">Membre</th>
                                            <th class="border-0">Rôle</th>
                                            <th class="border-0">Site assigné</th>
                                            <th class="border-0 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users_list as $u): ?>
                                            <tr class="user-row">
                                                <td class="px-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm mr-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                            <i class="la la-user text-primary" style="font-size: 20px;"></i>
                                                        </div>
                                                        <div>
                                                            <div class="font-weight-700 text-dark"><?= htmlspecialchars($u['nom']) ?></div>
                                                            <div class="small text-muted"><?= htmlspecialchars($u['email']) ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-role role-<?= $u['role'] ?>">
                                                        <?= $u['role'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="school-tag">
                                                        <i class="la la-university"></i>
                                                        <span><?= htmlspecialchars($u['school_name'] ?? 'Inconnu') ?></span>
                                                        <code class="ml-1 bg-light px-1 rounded">(ID: <?= $u['ecole_id'] ?>)</code>
                                                    </div>
                                                </td>
                                                <td class="text-right px-4">
                                                    <button class="btn btn-light btn-sm rounded-pill p-3 lh-1" data-toggle="modal" data-target="#modal_<?= $u['id'] ?>">
                                                        <i class="la la-edit text-primary" style="font-size: 18px;"></i>
                                                    </button>
                                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                                        <a href="?delete=<?= $u['id'] ?>" class="btn btn-light btn-sm rounded-pill p-3 lh-1 ml-2" onclick="return confirm('Confirmer la suppression ?')">
                                                            <i class="la la-trash text-danger" style="font-size: 18px;"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>

                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Collection des Modals (Placés ici pour éviter les bugs d'affichage/z-index) -->
    <?php foreach ($users_list as $u): ?>
        <div class="modal fade" id="modal_<?= $u['id'] ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow-lg border-0" style="border-radius: 20px;">
                    <form method="POST">
                        <div class="modal-header border-0 bg-light p-4" style="border-radius: 20px 20px 0 0;">
                            <h5 class="modal-title font-weight-800">Modifier Profil</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body p-4">
                            <input type="hidden" name="target_uid" value="<?= $u['id'] ?>">
                            
                            <div class="form-group">
                                <label class="font-weight-600 text-muted small">NOM COMPLET</label>
                                <input type="text" name="edit_name" class="form-control-custom w-100" value="<?= htmlspecialchars($u['nom']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-600 text-muted small">EMAIL</label>
                                <input type="email" name="edit_mail" class="form-control-custom w-100" value="<?= htmlspecialchars($u['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-600 text-muted small">NOUVEAU MOT DE PASSE (Optionnel)</label>
                                <input type="password" name="edit_pass" class="form-control-custom w-100" placeholder="Laissez vide pour ne pas changer">
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-600 text-muted small">RÔLE</label>
                                        <select name="edit_role" class="form-control-custom w-100">
                                            <option value="Directeur" <?= $u['role'] === 'Directeur' ? 'selected' : '' ?>>Directeur</option>
                                            <option value="Adjoin" <?= $u['role'] === 'Adjoin' ? 'selected' : '' ?>>Adjoint</option>
                                            <option value="secretaire" <?= $u['role'] === 'secretaire' ? 'selected' : '' ?>>Secrétaire</option>
                                            <?php if($user_type === 'SuperAdmin'): ?>
                                                <option value="SuperAdmin" <?= $u['role'] === 'SuperAdmin' ? 'selected' : '' ?>>SuperAdmin</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-600 text-muted small">SITE (ACTUEL: <?= $u['ecole_id'] ?>)</label>
                                        <select name="edit_eid" class="form-control-custom w-100">
                                            <?php foreach ($ecoles_list as $e): ?>
                                                <option value="<?= $e['id'] ?>" <?= (int)$u['ecole_id'] === (int)$e['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($e['Ecole']) ?> (ID: <?= $e['id'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-4">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-dismiss="modal">Annuler</button>
                            <button type="submit" name="update_now" class="btn btn-primary-modern rounded-pill px-4">Sauvegarder</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>
