<?php 
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT id, nom, role, can_switch_school FROM utilisateurs WHERE id = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    $sql = "SELECT id, annee as an FROM annees_scolaires WHERE statut = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([true]);
    $annee = $stmt->fetch(PDO::FETCH_ASSOC);

    $ecole_id = $_SESSION['ecole_id'] ?? 1;
    $stmt = $con->prepare("SELECT Ecole FROM ecole WHERE id = ?");
    $stmt->execute([$ecole_id]);
    $current_ecole = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch all ecoles for the switcher
    $stmt = $con->prepare("SELECT id, Ecole FROM ecole");
    $stmt->execute();
    $all_ecoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


    <!--**********************************
        Main wrapper start
    ***********************************-->
    <div id="main-wrapper">

        <!--**********************************
            Nav header start
        ***********************************-->
        <div class="nav-header">
            <a href="./dashboard.php" class="brand-logo bg-white">
                <img class="logo-abbr" src="./src/imge/1.png" alt="" >
                <img class="logo-compact" src="./src/imge/1.png" alt="">
                <h1 class="brand-title pt-2" style="font-size: 14px;">EPANOUÏ</h1>
            </a>

            <div class="nav-control">
                <div class="hamburger">
                    <span class="line"></span><span class="line"></span><span class="line"></span>
                </div>
            </div>
        </div>
        <!--**********************************
            Nav header end
        ***********************************-->

        <!--**********************************
            Header start
        ***********************************-->
        <div class="header">
            <div class="header-content">
                <nav class="navbar navbar-expand">
                    <div class="collapse navbar-collapse justify-content-between">
                        <div class="header-left">
                            <div class="search_bar dropdown">
                                
                                <div class="dropdown-menu p-0 m-0">
                                   
                                </div>
                            </div>
                        </div>

                        <ul class="navbar-nav header-right">
                            <?php if($admin['role'] === 'SuperAdmin'): ?>
                            <li class="nav-item dropdown notification_dropdown">
                                <a class="nav-link bell ai-icon" href="#" role="button" data-toggle="dropdown">
                                    <button class="btn btn-primary d-flex align-items-center">
                                        <i class="la la-building mr-2"></i> 
                                        <?= htmlspecialchars($current_ecole['Ecole'] ?? 'Changer École') ?>
                                        <i class="fa fa-caret-down ml-2"></i>
                                    </button>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <ul class="list-unstyled">
                                        <?php foreach ($all_ecoles as $ec): ?>
                                            <li class="dropdown-item">
                                                <form action="switch_school.php" method="POST" style="margin:0;">
                                                    <input type="hidden" name="ecole_id" value="<?= $ec['id'] ?>">
                                                    <button type="submit" class="btn btn-link text-dark text-left w-100 p-0" style="text-decoration:none;">
                                                        <i class="la <?= $ecole_id == $ec['id'] ? 'la-check text-success' : 'la-building-o' ?> mr-2"></i>
                                                        <?= htmlspecialchars($ec['Ecole']) ?>
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </li>
                            <?php endif; ?>
                            <li class="nav-item dropdown notification_dropdown">
                                <a class="nav-link bell ai-icon" href="#" role="button" data-toggle="dropdown">
                                    <button class="btn btn-success"> <i class="fa fa-calendar"> </i> <?= $annee['an'] ?></button>
                                </a>
                            </li>
                            <li class="nav-item dropdown notification_dropdown">
                                <a class="nav-link bell ai-icon" href="#" role="button" data-toggle="dropdown">
                                    <svg id="icon-user" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-bell">
										<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
										<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
									</svg>
                                    <div class="pulse-css"></div>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <ul class="list-unstyled">
                                        <li class="media dropdown-item">
                                            <span class="success"><i class="ti-user"></i></span>
                                            <div class="media-body">
                                                <a href="#">
                                                    <p><strong>Martin</strong> has added a <strong>customer</strong> Successfully
                                                    </p>
                                                </a>
                                            </div>
                                            <span class="notify-time">3:20 am</span>
                                        </li>
                                        
                                    </ul>
                                    <a class="all-notification" href="#">See all notifications <i class="ti-arrow-right"></i></a>
                                </div>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0)" onclick="toggleDarkMode()">
                                    <i class="la la-moon-o" style="font-size: 24px;"></i>
                                </a>
                            </li>
                            <li class="nav-item dropdown header-profile">
                                <a class="nav-link" href="#" role="button" data-toggle="dropdown">
                                    <i class="fa fa-user"width="20" ></i>
                                    <span class="ml-2"><?= $admin['nom'] ?></span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right">
                                    
                                    <a href="./log-out.php" class="dropdown-item ai-icon">
                                        <svg id="icon-logout" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-log-out"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                        <span class="ml-2">Deconnexion </span>
                                    </a>
                                </div>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>
        <!--**********************************
            Header end ti-comment-alt
        ***********************************-->

        <!--**********************************
            Sidebar start
        ***********************************-->
        <div class="dlabnav">
            <div class="dlabnav-scroll">
                <ul class="metismenu" id="menu">
                    <li class="nav-label first text-center ">Menu</li>
                    <li><a class="has-icon" href="./dashboard.php" aria-expanded="false">
							<i class="la la-home"></i>
							<span class="nav-text">Dashboard</span>
						</a>
                    </li>

                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'professeur') { ?>
                    <li><a class="has-icon" href="./prof-note.php" aria-expanded="false">
							<i class="la la-graduation-cap"></i>
							<span class="nav-text">Saisir mes notes</span>
						</a>
                    </li>
                    <?php } ?>

					<?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false">
							<i class="la la-building"></i>
							<span class="nav-text">Ecole</span>
						</a>
                        <ul aria-expanded="false">
                            <li><a href="./administration.php">Administration</a></li>
                            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin') { ?>
                            <li><a href="./add-utilisateur.php">Ajouter un compte</a></li>
                            <?php } ?>
                            <?php if($_SESSION['user_type'] === 'SuperAdmin') { ?>
                            <li><a href="./gestion_droits.php">Gestion des Droits</a></li>
                            <?php } ?>
                            <li><a href="./année_scolaire.php">Gestion des années</a></li>
                            <li><a href="trimestre.php">Gestion des trimestre</a></li>
                            <li><a href="./statistique.php">Statiques</a></li>
                        </ul>
                    </li>
                    
					<li>
                        <a class="has-arrow" href="javascript:void()" aria-expanded="false">
							<i class="la la-user"></i>
							<span class="nav-text">gestion des classe</span>
						</a>
                        <ul aria-expanded="false">
                            <li><a href="./classe.php">Classe</a></li>
                            <li><a href="./matiere.php">Matiere</a></li>
                            <li><a href="./matieres.php">List des Matieres</a></li>
                            <li><a href="titulaire.php">Titulaire</a></li>
                        </ul>
                    </li>
					<li>
                        <a class="has-arrow" href="javascript:void()" aria-expanded="false">
							<i class="la la-user"></i>
							<span class="nav-text">Professeurs</span>
						</a>
                        
                        <ul aria-expanded="false">
                            <li><a href="./all-professors.php">Liste des Professeur</a></li>
                            <li><a href="./add-professor.php">Ajouter Professeur</a></li>
                            <li><a href="./professeur-matiere.php">Matières à enseiger</a></li>
                            <li><a href="./retirer-matiere.php">Retirer les matières</a></li>
                        </ul>
                    </li>
                    <?php } ?>

					<?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'professeur') { ?>
					<li><a class="has-arrow" href="javascript:void()" aria-expanded="false">
							<i class="la la-users"></i>
							<span class="nav-text">Gestion des eleves</span>
						</a>
                        <ul aria-expanded="false">
                            <li><a href="./all-students.php">Liste des élèves</a></li>
                            <li><a href="./classes-eleves.php">Eleves par Classe</a></li>
                            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'Adjoin' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                            <li><a href="./add-student.php">Ajouter un élève</a></li>
                            <?php } ?>
                            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin') { ?>
                            <li><a href="./promotion.php">Promotions (Passage)</a></li>
                            <?php } ?>
                        </ul>
                    </li>
                    <?php } ?>

                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'professeur') { ?>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false">
							<i class="la la-star "></i>
							<span class="nav-text">Gestion des note</span>
						</a>
                        <ul aria-expanded="false">
                            <li><a href="./liste de note .php">Fiche de note</a></li>
                            <li><a href="./noteg.php">Enregistrer notes</a></li>
                            <li><a href="./note_test.php">Examen</a></li>
                            <li><a href="./liste_tests.php">Liste d'examen</a></li>
                            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'Adjoin' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                                <li><a href="./modifier-note.php">Modification des notes</a></li>
                                <li><a href="./all-note.php">Voir les notes</a></li>
                                <li><a href="./releve.php">Bulletins</a></li>
                            <?php } ?>
                        </ul>
                    </li>
                    <?php } ?>
				</ul>					
            </div>
        </div>
        <!--**********************************
            Sidebar end
        ***********************************-->
