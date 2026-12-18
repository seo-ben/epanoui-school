<?php
    session_start();
    require_once('./session.php');
    require_once('./function_call.php');
    $professeur = enseignants($con);

// Contenu de la page (output buffering)
ob_start();
?>

    <div class="row page-titles mx-0 mb-4">
        <div class="col-sm-6 p-md-0">
            <div class="welcome-text">
                <h4 class="card-ep-title">Tous les professeurs</h4>
            </div>
        </div>
        <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
            <a href="./add-professor.php" class="btn-ep btn-ep-primary">+ Ajouter un professeur</a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-ep">
                <div class="card-ep-header">
                    <h5 class="card-ep-title">Liste des professeurs</h5>
                </div>
                <div class="card-ep-body">
                    <div class="table-responsive">
                        <table class="table-ep" id="example3" style="min-width: 100%">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>N°</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Genre</th>
                                    <th>Email</th>
                                    <th>Code Login</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $professeurcount = 1; foreach ($professeur as $professeurs) : ?>
                                <tr>
                                    <td><img class="rounded-ep" width="35" src="./images/profile/profile.jpeg" alt=""></td>
                                    <td><strong><?= $professeurcount++ ?></strong></td>
                                    <td><?= htmlspecialchars($professeurs['nom']) ?></td>
                                    <td><?= htmlspecialchars($professeurs['prenom']) ?></td>
                                    <td><strong><?= htmlspecialchars($professeurs['genre']) ?></strong></td>
                                    <td><strong><?= htmlspecialchars($professeurs['email']) ?></strong></td>
                                    <td><span class="badge-ep badge-ep-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($professeurs['password_show'] ?? '') ?></span></td>
                                    <td class="d-flex justify-content-center align-items-center gap-2">
                                        <a href="./edite-le-professeur.php?id=<?= $professeurs['user_id'] ?>" class="btn-ep btn-ep-outline" style="padding:0.4rem 0.8rem; font-size:0.85rem;">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        <a href="./supprimer-le-professeur.php?id=<?= $professeurs['user_id'] ?>" class="btn-ep btn-ep-danger" style="padding:0.4rem 0.8rem; font-size:0.85rem;" onclick="return confirm('Supprimer ce professeur ?')">
                                            <i class="fa fa-trash"></i>
                                        </a>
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

<?php
$page_content = ob_get_clean();
$page_title = 'Tous les professeurs';
require_once('./include/layout.php');
