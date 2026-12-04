<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Sécurité : Seul le SuperAdmin accède à cette page
if ($_SESSION['user_type'] !== 'SuperAdmin') {
    header('Location: ./dashboard.php');
    exit();
}

// Traitement de la mise à jour des droits
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_right'])) {
    $user_id = intval($_POST['user_id']);
    $right_value = intval($_POST['can_switch_school']);
    
    $stmt = $con->prepare("UPDATE utilisateurs SET can_switch_school = ? WHERE id = ? AND role = 'Directeur'");
    $stmt->execute([$right_value, $user_id]);
    echo json_encode(['success' => true]);
    exit();
}

// Récupérer la liste des directeurs
$sql = "SELECT u.id, u.nom, u.can_switch_school, e.Ecole as ecole_nom 
        FROM utilisateurs u 
        LEFT JOIN ecole e ON u.ecole_id = e.id 
        WHERE u.role = 'Directeur'
        ORDER BY u.nom ASC";
$stmt = $con->prepare($sql);
$stmt->execute();
$directeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Epanoui - Gestion des Droits</title>
    <?php require_once('./link.php') ?>
    <style>
        .switch { position: relative; display: inline-block; width: 60px; height: 34px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #4e5af2; }
        input:checked + .slider:before { transform: translateX(26px); }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Gestion des Droits des Directeurs</h4>
                        <p class="mb-0">Configurez les permissions pour chaque établissement</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header">
                            <h4 class="card-title">Liste des Directeurs</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Nom du Directeur</th>
                                            <th>École Principale</th>
                                            <th class="text-center">Peut changer d'école ?</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($directeurs)): ?>
                                            <tr><td colspan="3" class="text-center">Aucun directeur trouvé.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($directeurs as $d): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($d['nom']) ?></strong></td>
                                                    <td><span class="badge badge-outline-primary"><?= htmlspecialchars($d['ecole_nom'] ?? 'Aucune') ?></span></td>
                                                    <td class="text-center">
                                                        <label class="switch">
                                                            <input type="checkbox" class="right-toggle" data-user-id="<?= $d['id'] ?>" <?= $d['can_switch_school'] ? 'checked' : '' ?>>
                                                            <span class="slider"></span>
                                                        </label>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
        document.querySelectorAll('.right-toggle').forEach(toggle => {
            toggle.addEventListener('change', function() {
                const userId = this.getAttribute('data-user-id');
                const canSwitch = this.checked ? 1 : 0;
                
                const formData = new FormData();
                formData.append('update_right', '1');
                formData.append('user_id', userId);
                formData.append('can_switch_school', canSwitch);

                fetch('gestion_droits.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Optionnel : Notification silencieuse
                    } else {
                        alert("Erreur lors de la mise à jour des droits.");
                        this.checked = !this.checked; // Revenir en arrière en cas d'erreur
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    this.checked = !this.checked;
                });
            });
        });
    </script>
</body>
</html>
