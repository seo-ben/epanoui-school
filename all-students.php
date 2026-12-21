<?php
    session_start();
    require_once('./session.php');
    require_once('./function_call.php');
    $etudiant = fetchUsersetudiant($con);

// Contenu de la page (output buffering)
ob_start();
?>

    <div class="row page-titles mx-0 mb-4">
        <div class="col-sm-6 p-md-0">
            <div class="welcome-text">
                <h4 class="card-ep-title">Tous les étudiants</h4>
            </div>
        </div>
        <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')): ?>
            <a href="./add-student.php" class="btn-ep btn-ep-primary">+ Ajouter un élève</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-ep">
                <div class="card-ep-header">
                    <h5 class="card-ep-title">Liste des étudiants</h5>
                </div>
                <div class="card-ep-body">
                    <div class="table-responsive">
                        <table class="table-ep" id="example3" style="min-width: 100%">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>Matricule</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Classe</th>
                                    <th>Genre</th>
                                    <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')): ?>
                                    <th>Action</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $etudiantcount = 1; foreach ($etudiant as $etudiants) : ?>
                                <tr id="row-<?= $etudiants['user_id'] ?>">
                                    <td><img class="rounded-ep" width="35" src="./images/profile/profile.jpeg" alt=""></td>
                                    <td><strong><?= htmlspecialchars($etudiants['matricule']) ?></strong></td>
                                    <td><?= htmlspecialchars($etudiants['nom']) ?></td>
                                    <td><?= htmlspecialchars($etudiants['prenom']) ?></td>
                                    <td><strong><?= htmlspecialchars($etudiants['classe_nom']) ?></strong></td>
                                    <td><strong><?= htmlspecialchars(($etudiants['genre'] == 'Masculin') ? 'M' : 'F') ?></strong></td>
                                    <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')): ?>
                                    <td class="d-flex justify-content-center align-items-center">
                                        <div class="dropdown">
                                            <button class="btn-ep btn-ep-outline" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="padding:0.4rem 0.8rem; font-size:0.85rem;">
                                                <i class="fa fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end" style="border:1px solid var(--ep-border); border-radius:var(--ep-radius); z-index:1055;">
                                                <a class="dropdown-item" href="./etudiant-profile.php?id=<?= $etudiants['user_id'] ?>">
                                                    <i class="la la-eye me-2"></i> Informations
                                                </a>
                                                <a class="dropdown-item" href="./edit-etudiant.php?id=<?= $etudiants['user_id'] ?>">
                                                    <i class="la la-pencil me-2"></i> Éditer
                                                </a>
                                                <a class="dropdown-item" href="./transferer-etudiant.php?id=<?= $etudiants['user_id'] ?>">
                                                    <i class="la la-exchange me-2"></i> Transférer
                                                </a>
                                                <a class="dropdown-item text-danger" href="./supprimer-etudiant.php?id=<?= $etudiants['user_id'] ?>" onclick="return confirm('Voulez-vous vraiment supprimer cet élève ?');">
                                                    <i class="la la-trash-o me-2"></i> Supprimer
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$page_content = ob_get_clean();
$page_title = 'Tous les étudiants';
$page_scripts = <<<'HTML'
<script>
document.addEventListener('show.bs.dropdown', function (e) {
    var tr = e.target.closest('.table-responsive');
    if (tr) tr.style.overflow = 'visible';
});
document.addEventListener('hidden.bs.dropdown', function (e) {
    var tr = e.target.closest('.table-responsive');
    if (tr) tr.style.overflow = '';
});
</script>
HTML;
require_once('./include/layout.php');
