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

    $stmt = $con->prepare("SELECT id, Ecole FROM ecole");
    $stmt->execute();
    $all_ecoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $current_page = basename($_SERVER['PHP_SELF']);
    $is_active = function($files) use ($current_page) {
        return in_array($current_page, (array)$files, true);
    };
?>

<!-- Wrapper principal -->
<div class="main-wrapper-ep">

    <!-- Header -->
    <header class="header-ep">
        <div class="d-flex align-center justify-between w-100">
            <div class="d-flex align-center gap-3">
                <button type="button" class="btn-ep btn-ep-outline d-lg-none" style="padding:0.4rem 0.75rem;" onclick="document.querySelector('.sidebar-ep').classList.toggle('show-mobile')">
                    <i class="fa fa-bars"></i>
                </button>
                <span class="text-ep-dark fw-bold" style="font-size: 1.1rem;"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Tableau de bord' ?></span>
            </div>

            <div class="d-flex align-center gap-2">
                <?php
                $can_switch = (
                    strcasecmp(trim($admin['role'] ?? ''), 'SuperAdmin') === 0 ||
                    strcasecmp(trim($_SESSION['user_type'] ?? ''), 'SuperAdmin') === 0 ||
                    !empty($admin['can_switch_school'])
                );
                if ($can_switch):
                ?>
                <div class="ep-dropdown">
                    <button type="button" class="btn-ep btn-ep-outline ep-dropdown-toggle" style="padding:0.45rem 0.9rem; font-size:0.85rem;">
                        <i class="fa fa-building"></i> <?= htmlspecialchars($current_ecole['Ecole'] ?? 'École') ?> <i class="fa fa-chevron-down" style="font-size:0.7rem;"></i>
                    </button>
                    <div class="ep-dropdown-menu">
                        <?php foreach ($all_ecoles as $ec): ?>
                        <form action="switch_school.php" method="POST" style="margin:0;">
                            <input type="hidden" name="ecole_id" value="<?= $ec['id'] ?>">
                            <button type="submit" class="ep-dropdown-item">
                                <i class="fa <?= $ecole_id == $ec['id'] ? 'fa-check text-success' : 'fa-building' ?>"></i>
                                <span><?= htmlspecialchars($ec['Ecole']) ?></span>
                            </button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="ep-dropdown">
                    <button type="button" class="btn-ep btn-ep-outline ep-dropdown-toggle" style="padding:0.45rem 0.9rem; font-size:0.85rem;">
                        <i class="fa fa-calendar"></i> <?= htmlspecialchars($annee['an'] ?? '') ?> <i class="fa fa-chevron-down" style="font-size:0.7rem;"></i>
                    </button>
                    <div class="ep-dropdown-menu">
                        <div class="px-3 py-2 text-muted" style="font-size:0.8rem; border-bottom:1px solid var(--ep-border);">
                            Année active : <strong><?= htmlspecialchars($annee['an'] ?? 'Non définie') ?></strong>
                        </div>
                        <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')): ?>
                        <a href="./année_scolaire.php" class="ep-dropdown-item">
                            <i class="fa fa-cog"></i> Gérer les années
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ep-dropdown">
                    <button type="button" class="btn-ep btn-ep-outline ep-dropdown-toggle position-relative" style="padding:0.45rem 0.85rem; font-size:0.85rem;">
                        <i class="fa fa-bell"></i>
                        <span class="badge-ep badge-ep-danger" style="position:absolute; top:-5px; right:-5px; font-size:0.65rem; padding:0.15rem 0.35rem;">•</span>
                    </button>
                    <div class="ep-dropdown-menu" style="min-width: 240px;">
                        <div class="px-3 py-2 fw-semibold" style="font-size:0.85rem; border-bottom:1px solid var(--ep-border);">Notifications</div>
                        <div class="px-3 py-3 text-muted text-center" style="font-size:0.84rem;">
                            Aucune nouvelle notification
                        </div>
                    </div>
                </div>

                <a href="javascript:void(0)" onclick="toggleDarkMode()" title="Mode sombre / clair" class="text-ep-gray px-2" style="font-size:1.25rem;">
                    <i class="fa fa-moon" id="darkModeIcon"></i>
                </a>

                <div class="ep-dropdown">
                    <a href="javascript:void(0)" class="text-ep-dark fw-semibold d-flex align-center gap-2 ep-dropdown-toggle px-2 py-1" style="font-size:0.92rem;">
                        <i class="fa fa-user-circle" style="font-size:1.2rem;"></i>
                        <span><?= htmlspecialchars($admin['nom'] ?? 'Utilisateur') ?></span>
                        <i class="fa fa-chevron-down" style="font-size:0.7rem;"></i>
                    </a>
                    <div class="ep-dropdown-menu">
                        <a href="./profile.php" class="ep-dropdown-item">
                            <i class="fa fa-user"></i> Mon Profil
                        </a>
                        <div style="border-top:1px solid var(--ep-border); margin:0.25rem 0;"></div>
                        <a href="./log-out.php" class="ep-dropdown-item" style="color:var(--ep-danger);">
                            <i class="fa fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Sidebar -->
    <aside class="sidebar-ep">
        <div class="brand">
            <img src="./src/imge/1.png" alt="Logo" style="width:48px; height:48px; border-radius:10px; margin-bottom:0.5rem; background:#fff; padding:4px;">
            <h1>EPANOUÏ</h1>
        </div>
        <ul>
            <li><a class="<?= $is_active('dashboard.php') ? 'active' : '' ?>" href="./dashboard.php"><i class="fa fa-home"></i><span class="nav-text">Dashboard</span></a></li>

            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'professeur') { ?>
            <li><a class="<?= $is_active('prof-note.php') ? 'active' : '' ?>" href="./prof-note.php"><i class="fa fa-graduation-cap"></i><span class="nav-text">Saisir mes notes</span></a></li>
            <?php } ?>

            <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'SuperAdmin')) {
                $ecole_pages = ['administration.php', 'add-utilisateur.php', 'gestion_droits.php', 'année_scolaire.php', 'trimestre.php', 'statistique.php', 'attestation.php'];
            ?>
            <li class="has-submenu <?= $is_active($ecole_pages) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="submenu-toggle"><i class="fa fa-building"></i><span class="nav-text">École</span><i class="fa fa-chevron-right submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a class="<?= $is_active('administration.php') ? 'active' : '' ?>" href="./administration.php">Administration</a></li>
                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin') { ?>
                    <li><a class="<?= $is_active('add-utilisateur.php') ? 'active' : '' ?>" href="./add-utilisateur.php">Ajouter un compte</a></li>
                    <li><a class="<?= $is_active('gestion_droits.php') ? 'active' : '' ?>" href="./gestion_droits.php">Gestion des Droits</a></li>
                    <?php } ?>
                    <li><a class="<?= $is_active('année_scolaire.php') ? 'active' : '' ?>" href="./année_scolaire.php">Gestion des années</a></li>
                    <li><a class="<?= $is_active('trimestre.php') ? 'active' : '' ?>" href="trimestre.php">Gestion des trimestres</a></li>
                    <li><a class="<?= $is_active('statistique.php') ? 'active' : '' ?>" href="./statistique.php">Statistiques</a></li>
                    <li><a class="<?= $is_active('attestation.php') ? 'active' : '' ?>" href="./attestation.php">Attestation</a></li>
                </ul>
            </li>
            <?php } ?>

            <?php $classe_pages = ['classe.php', 'matiere.php', 'matieres.php', 'titulaire.php']; ?>
            <li class="has-submenu <?= $is_active($classe_pages) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="submenu-toggle"><i class="fa fa-school"></i><span class="nav-text">Classes</span><i class="fa fa-chevron-right submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a class="<?= $is_active('classe.php') ? 'active' : '' ?>" href="./classe.php">Gérer les classes</a></li>
                    <li><a class="<?= $is_active('matiere.php') ? 'active' : '' ?>" href="./matiere.php">Matières</a></li>
                    <li><a class="<?= $is_active('matieres.php') ? 'active' : '' ?>" href="./matieres.php">Liste des matières</a></li>
                    <li><a class="<?= $is_active('titulaire.php') ? 'active' : '' ?>" href="titulaire.php">Titulaires</a></li>
                </ul>
            </li>

            <?php $prof_pages = ['all-professors.php', 'add-professor.php', 'professeur-matiere.php', 'retirer-matiere.php']; ?>
            <li class="has-submenu <?= $is_active($prof_pages) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="submenu-toggle"><i class="fa fa-users"></i><span class="nav-text">Professeurs</span><i class="fa fa-chevron-right submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a class="<?= $is_active('all-professors.php') ? 'active' : '' ?>" href="./all-professors.php">Liste des professeurs</a></li>
                    <li><a class="<?= $is_active('add-professor.php') ? 'active' : '' ?>" href="./add-professor.php">Ajouter un professeur</a></li>
                    <li><a class="<?= $is_active('professeur-matiere.php') ? 'active' : '' ?>" href="./professeur-matiere.php">Matières à enseigner</a></li>
                    <li><a class="<?= $is_active('retirer-matiere.php') ? 'active' : '' ?>" href="./retirer-matiere.php">Retirer des matières</a></li>
                </ul>
            </li>

            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'professeur') {
                $eleve_pages = ['all-students.php', 'classes-eleves.php', 'add-student.php', 'reinscription.php', 'promotion.php'];
            ?>
            <li class="has-submenu <?= $is_active($eleve_pages) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="submenu-toggle"><i class="fa fa-child"></i><span class="nav-text">Élèves</span><i class="fa fa-chevron-right submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a class="<?= $is_active('all-students.php') ? 'active' : '' ?>" href="./all-students.php">Liste des élèves</a></li>
                    <li><a class="<?= $is_active('classes-eleves.php') ? 'active' : '' ?>" href="./classes-eleves.php">Élèves par classe</a></li>
                    <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'Adjoin' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                    <li><a class="<?= $is_active('add-student.php') ? 'active' : '' ?>" href="./add-student.php">Ajouter un élève</a></li>
                    <li><a class="<?= $is_active('reinscription.php') ? 'active' : '' ?>" href="./reinscription.php">Réinscrire un élève</a></li>
                    <?php } ?>
                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin') { ?>
                    <li><a class="<?= $is_active('promotion.php') ? 'active' : '' ?>" href="./promotion.php">Promotions (Passage)</a></li>
                    <?php } ?>
                </ul>
            </li>
            <?php } ?>

            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'professeur') {
                $note_pages = ['liste de note .php', 'noteg.php', 'note_test.php', 'liste_tests.php', 'modifier-note.php', 'all-note.php', 'releve.php'];
            ?>
            <li class="has-submenu <?= $is_active($note_pages) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="submenu-toggle"><i class="fa fa-star"></i><span class="nav-text">Notes</span><i class="fa fa-chevron-right submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a class="<?= $is_active('liste de note .php') ? 'active' : '' ?>" href="./liste de note .php">Fiche de note</a></li>
                    <li><a class="<?= $is_active('noteg.php') ? 'active' : '' ?>" href="./noteg.php">Enregistrer des notes</a></li>
                    <li><a class="<?= $is_active('note_test.php') ? 'active' : '' ?>" href="./note_test.php">Examens</a></li>
                    <li><a class="<?= $is_active('liste_tests.php') ? 'active' : '' ?>" href="./liste_tests.php">Liste des examens</a></li>
                    <?php if(isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'Directeur' || $_SESSION['user_type'] === 'Adjoin' || $_SESSION['user_type'] === 'SuperAdmin')) { ?>
                    <li><a class="<?= $is_active('modifier-note.php') ? 'active' : '' ?>" href="./modifier-note.php">Modifier les notes</a></li>
                    <li><a class="<?= $is_active('all-note.php') ? 'active' : '' ?>" href="./all-note.php">Voir les notes</a></li>
                    <li><a class="<?= $is_active('releve.php') ? 'active' : '' ?>" href="./releve.php">Bulletins</a></li>
                    <?php } ?>
                </ul>
            </li>
            <?php } ?>
        </ul>
    </aside>

    <script>
        // Sidebar accordéon
        document.querySelectorAll('.sidebar-ep .submenu-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                var parent = this.parentElement;
                var wasOpen = parent.classList.contains('open');
                document.querySelectorAll('.sidebar-ep .has-submenu.open').forEach(function(item) {
                    item.classList.remove('open');
                });
                if (!wasOpen) parent.classList.add('open');
            });
        });

        // Navbar dropdowns
        document.querySelectorAll('.ep-dropdown-toggle').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var menu = this.parentElement.querySelector('.ep-dropdown-menu');
                var isOpen = menu.classList.contains('show');
                document.querySelectorAll('.ep-dropdown-menu.show').forEach(function(m) {
                    m.classList.remove('show');
                });
                if (!isOpen) menu.classList.add('show');
            });
        });
        document.addEventListener('click', function() {
            document.querySelectorAll('.ep-dropdown-menu.show').forEach(function(m) {
                m.classList.remove('show');
            });
        });

        // Mode sombre
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            var isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('ep_dark_mode', isDark ? '1' : '0');
            var icon = document.getElementById('darkModeIcon');
            if (icon) {
                icon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
            }
        }
        if (localStorage.getItem('ep_dark_mode') === '1') {
            document.body.classList.add('dark-mode');
            var icon = document.getElementById('darkModeIcon');
            if (icon) icon.className = 'fa fa-sun';
        }
    </script>

    <?php if (isset($page_content)): ?>
    <!-- Contenu principal (rempli par $page_content) -->
    <div class="content-body-ep">
        <?= $page_content ?>
    </div>
    <?php endif; ?>

</div>
