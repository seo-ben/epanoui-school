<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Security: Only SuperAdmin can access
$user_type = $_SESSION['user_type'] ?? '';
if ($user_type !== 'SuperAdmin') {
    header("Location: ./dashboard.php");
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
        header("Location: ./add-utilisateur.php?msg=deleted");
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

            $u1 = $con->prepare("UPDATE utilisateurs SET nom=?, email=?, role=? WHERE id=?");
            $u1->execute([$name, $mail, $role, $uid]);

            if ($eid > 0) {
                $u2 = $con->prepare("UPDATE utilisateurs SET ecole_id = ? WHERE id = ?");
                $u2->execute([(int)$eid, (int)$uid]);
            }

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

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $success = "Compte supprimé.";
}

// --- PAGE CONTENT (output buffering) ---
ob_start();
?>

    <!-- Stats en-tête -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="text-ep-dark fw-bold">Gestion des Comptes</h2>
            <p class="text-ep-gray">Gérez les accès administratifs et les directions d'écoles.</p>
        </div>
        <div class="col-md-6 d-flex justify-content-end gap-3">
            <div class="card-ep text-center p-3">
                <div class="text-ep-primary fw-bold" style="font-size: 1.75rem;"><?= count($users_list) ?></div>
                <div class="text-ep-gray fw-semibold" style="font-size: 0.8rem;">Utilisateurs</div>
            </div>
            <div class="card-ep text-center p-3">
                <div class="text-ep-primary fw-bold" style="font-size: 1.75rem;"><?= count($ecoles_list) ?></div>
                <div class="text-ep-gray fw-semibold" style="font-size: 0.8rem;">Sites</div>
            </div>
        </div>
    </div>

    <!-- Alertes -->
    <?php if ($success): ?>
        <div class="alert-ep alert-ep-success mb-4">
            <i class="fa fa-check-circle me-2"></i> <?= $success ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-ep alert-ep-error mb-4">
            <i class="fa fa-exclamation-triangle me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- PANEL: CREATE -->
        <div class="col-xl-4 col-lg-5">
            <div class="card-ep">
                <div class="card-ep-header">
                    <h5 class="card-ep-title">
                        <i class="fa fa-user-plus mr-2 text-ep-primary"></i>Nouveau Compte
                    </h5>
                </div>
                <div class="card-ep-body">
                    <form action="" method="POST">
                        <div class="form-ep-group">
                            <label class="form-ep-label">Nom Complet</label>
                            <input type="text" name="full_name" class="form-ep-control" placeholder="Ex: Jean Dupont" required>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Email Professionnel</label>
                            <input type="email" name="email_addr" class="form-ep-control" placeholder="Ex: direction@ecole.com" required>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Mot de passe provisoire</label>
                            <input type="password" name="pass_val" class="form-ep-control" minlength="8" required>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Affectation École</label>
                            <select name="ecole_id_val" class="form-ep-control" required>
                                <option value="">Sélectionner un site...</option>
                                <?php foreach ($ecoles_list as $e): ?>
                                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['Ecole']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Responsabilité</label>
                            <select name="role_val" class="form-ep-control" required>
                                <option value="Directeur">Directeur Général</option>
                                <option value="Adjoin">Directeur Adjoint</option>
                                <option value="secretaire">Secrétariat</option>
                                <?php if ($user_type === 'SuperAdmin'): ?>
                                    <option value="SuperAdmin">SuperAdmin (Fondateur)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <button type="submit" name="create_now" class="btn-ep btn-ep-primary w-100 mt-3">
                            Activer ce nouveau compte
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- PANEL: LIST -->
        <div class="col-xl-8 col-lg-7">
            <div class="card-ep">
                <div class="card-ep-header">
                    <h5 class="card-ep-title">Utilisateurs Enregistrés</h5>
                </div>
                <div class="card-ep-body">
                    <div class="table-responsive">
                        <table class="table-ep">
                            <thead>
                                <tr>
                                    <th>Membre</th>
                                    <th>Rôle</th>
                                    <th>Site assigné</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users_list as $u): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fa fa-user text-ep-primary"></i>
                                            </div>
                                            <div class="ms-3">
                                                <div class="fw-semibold text-ep-dark"><?= htmlspecialchars($u['nom']) ?></div>
                                                <div class="small text-ep-gray"><?= htmlspecialchars($u['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-ep badge-ep-dark" style="font-size: 0.8rem;">
                                            <?= htmlspecialchars($u['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fa fa-university text-ep-gray" style="font-size: 0.9rem;"></i>
                                            <span><?= htmlspecialchars($u['school_name'] ?? 'Inconnu') ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn-ep btn-ep-outline" style="padding:0.4rem 0.8rem; font-size:0.85rem;" data-bs-toggle="modal" data-bs-target="#modal_<?= $u['id'] ?>">
                                            <i class="fa fa-pen"></i>
                                        </button>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= $u['id'] ?>" class="btn-ep btn-ep-danger" style="padding:0.4rem 0.8rem; font-size:0.85rem;" onclick="return confirm('Confirmer la suppression ?')">
                                            <i class="fa fa-trash"></i>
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

    <!-- Modals d'édition -->
    <?php foreach ($users_list as $u): ?>
    <div class="modal fade" id="modal_<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Modifier Profil</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Fermer" style="border:none; background:none; font-size:1.4rem; cursor:pointer;">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="target_uid" value="<?= $u['id'] ?>">

                        <div class="form-ep-group">
                            <label class="form-ep-label">Nom Complet</label>
                            <input type="text" name="edit_name" class="form-ep-control" value="<?= htmlspecialchars($u['nom']) ?>" required>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Email</label>
                            <input type="email" name="edit_mail" class="form-ep-control" value="<?= htmlspecialchars($u['email']) ?>" required>
                        </div>
                        <div class="form-ep-group">
                            <label class="form-ep-label">Nouveau Mot de Passe (Optionnel)</label>
                            <input type="password" name="edit_pass" class="form-ep-control" placeholder="Laissez vide pour ne pas changer">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-ep-group mb-0">
                                    <label class="form-ep-label">Rôle</label>
                                    <select name="edit_role" class="form-ep-control">
                                        <option value="Directeur" <?= $u['role'] === 'Directeur' ? 'selected' : '' ?>>Directeur</option>
                                        <option value="Adjoin" <?= $u['role'] === 'Adjoin' ? 'selected' : '' ?>>Adjoint</option>
                                        <option value="secretaire" <?= $u['role'] === 'secretaire' ? 'selected' : '' ?>>Secrétaire</option>
                                        <option value="professeur" <?= $u['role'] === 'professeur' ? 'selected' : '' ?>>Professeur</option>
                                        <?php if ($user_type === 'SuperAdmin'): ?>
                                            <option value="SuperAdmin" <?= $u['role'] === 'SuperAdmin' ? 'selected' : '' ?>>SuperAdmin</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-ep-group mb-0">
                                    <label class="form-ep-label">Site (actuel)</label>
                                    <select name="edit_eid" class="form-ep-control">
                                        <?php foreach ($ecoles_list as $e): ?>
                                            <option value="<?= $e['id'] ?>" <?= (int)$u['ecole_id'] === (int)$e['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($e['Ecole']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-ep btn-ep-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update_now" class="btn-ep btn-ep-primary">Sauvegarder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

<?php
$page_content = ob_get_clean();
$page_title = 'Gestion des Comptes';
require_once('./include/layout.php');
