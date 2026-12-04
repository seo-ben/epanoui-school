<?php 
    session_start();
    require_once('./session.php');
    require_once('./function_call.php');
    // var_dump($_SESSION['user_type']);
    $etudiant = fetchUsersetudiant($con);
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
    <?php require_once('./link.php'); ?>
</head>

<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <div class="content-body">
        <div class="container-fluid">

            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Etudiants</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                        <li class="breadcrumb-item active"><a href="./all-students.php">Tous les Etudiants</a></li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Tous les étudiants</h4>
                            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                                <a href="./add-student.php" class="btn btn-primary">+ Ajouter un élève</a>
                            <?php } ?>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="example3" class="display" style="min-width: 100%">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th>Matricule</th>
                                            <th>Nom</th>
                                            <th>Prenom</th>
                                            <th>classe</th>
                                            <th>Genre</th>
                                            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                                                <th>Action</th>
                                            <?php } ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $etudiantcount = 1; foreach ($etudiant as $etudiants) : ?>
                                            <tr id="row-<?= $etudiants['user_id'] ?>">
                                                <td><img class="rounded-circle" width="35" src="./images/profile/profile.jpeg" alt=""></td>
                                                <td><strong><?= htmlspecialchars($etudiants['matricule']) ?></strong></td>
                                                <td><?= htmlspecialchars($etudiants['nom']) ?></td>
                                                <td><?= htmlspecialchars($etudiants['prenom']) ?></td>
                                                <td><strong><?= htmlspecialchars($etudiants['classe_nom']) ?></strong></td>
                                                <td><strong><?= htmlspecialchars(($etudiants['genre'] == 'Masculin')?'M':'F') ?></strong></td>
                                                <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                                                    <td class="d-flex justify-content-center align-content-center">
                                                        <div class="dropdown">
                                                            <button class="btn btn-link" type="button" data-toggle="dropdown">
                                                                <i class="fa fa-ellipsis-v fs--1 font-weight-bolder"></i>
                                                            </button>
                                                            <div class="dropdown-menu dropdown-menu-right border py-0">
                                                                <div class="py-2">
                                                                    <a class="dropdown-item" href="./etudiant-profile.php?id=<?= $etudiants['user_id'] ?>"><strong class=" btn btn-info w-100"><i class="la la-eye"></i>informations</strong></a>
                                                                    <a class="dropdown-item" href="./edit-etudiant.php?id=<?= $etudiants['user_id'] ?>"><strong class=" btn btn-info w-100"><i class="la la-pencil"></i> Éditer les informations</strong></a>
                                                                    <a class="dropdown-item" href="./transferer-etudiant.php?id=<?= $etudiants['user_id'] ?>"><strong class=" btn btn-warning w-100"><i class="la la-exchange"></i> Transférer (changer école)</strong></a>
                                                                    <a class="dropdown-item text-danger delete-professor pointer-event"  href="./supprimer-etudiant.php?id=<?= $etudiants['user_id'] ?>"><strong class=" btn btn-danger w-100"><i class="la la-trash-o"></i> Supprimer</strong></a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                <?php } ?>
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

    <?php require_once('./footer.php'); ?>
    <?php require_once('./scriptjs.php'); ?>

</body>

</html>
