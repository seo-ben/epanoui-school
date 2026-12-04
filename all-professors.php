<?php 
	session_start();
    require_once('./session.php');

	require_once ('./function_call.php');
	
	$professeur = enseignants($con);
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
					
					<div class="col-lg-12">
						<div class="row tab-content">
							<div id="list-view" class="tab-pane fade active show col-lg-12">
								<div class="card">
									<div class="card-header">
										<h4 class="card-title">Tout professeurs</h4>
										<a href="./add-professor.php" class="btn btn-primary">+ Ajouter un professeur</a>
									</div>
									
									<div class="card-body">
										<div class="table-responsive">
											<table id="example3" class="display" style="min-width: 845px">
												<thead>
													<tr>
														<th></th>
														<th>N°</th>
														<th>Nom</th>
														<th>Prenom</th>
														<th>Genre</th>
														<th>Email</th>
														<th>Code Login</th>
														<th></th>
													</tr>
												</thead>
												<tbody>
													<?php $professeurcount = 1;
														foreach ($professeur as $professeurs) : ?>
															<tr>
																<td><img class="rounded-circle" width="35" src="./images/profile/profile.jpeg" alt=""></td>
																<td><strong><?= $professeurcount ++ ?></strong></td>
																<td><?= $professeurs['nom'] ?></td>
																<td><?= $professeurs['prenom'] ?></td>
																<td><strong><?= $professeurs['genre'] ?></strong></td>
																<td><strong><?= $professeurs['email'] ?></strong></td>
																<td><span class="badge badge-primary" style="font-size: 14px;"><?= $professeurs['password_show'] ?></span></td>
                                                                <td class="d-flex justify-content-center align-content-center">
                                                                    <div class="dropdown">
                                                                        <button class="btn btn-link" type="button" data-toggle="dropdown">
                                                                            <i class="fa fa-ellipsis-v fs--1 font-weight-bolder"></i>
                                                                        </button>
                                                                        <div class="dropdown-menu dropdown-menu-right border py-0">
                                                                            <div class="py-2">
                                                                                <a class="dropdown-item" href="./edite-le-professeur.php?id=<?= $professeurs['user_id'] ?>"><strong class=" btn btn-info w-100"><i class="la la-pencil"></i> Éditer les informations</strong></a>
                                                                                <a class="dropdown-item text-danger delete-professor pointer-event"  href="./supprimer-le-professeur.php?id=<?= $professeurs['user_id'] ?>"><strong class=" btn btn-danger w-100"><i class="la la-trash-o"></i> Supprimer</strong></a>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </td>
																
															</tr>
													<?php endforeach ?>
												</tbody>
											</table>
										</div>
									</div>
                                </div>
                            </div>

						</div>
					</div>
				</div>
            </div>
        </div>

        <?php  require_once('./footer.php') ?>

    </div>

	<?php require_once('./scriptjs.php') ?>

   
</body>
</html>
