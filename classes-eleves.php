<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$classes = fetchClasses($con);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <?php require_once('./link.php'); ?>
    <title>EPANOUI - Liste des Classes</title>
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }
        .table-card {
            border-radius: 20px;
            overflow: hidden;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        .table thead th {
            background-color: #f8fafc;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            font-weight: 700;
            border-bottom: 2px solid #e2e8f0;
            color: #64748b;
        }
        .class-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
        }
        .badge-niveau {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            background: rgba(99, 102, 241, 0.1);
            color: #6366f1;
        }
        .btn-modern {
            border-radius: 10px;
            padding: 8px 16px;
            transition: all 0.2s ease;
            font-weight: 600;
        }
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }
        .modal-modern {
            border-radius: 25px;
            border: none;
        }
        .modal-modern .modal-header {
            background: var(--primary-gradient);
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0 align-items-center">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h2 class="font-weight-bold text-dark mb-1">Répertoire des Classes</h2>
                        <p class="mb-0 text-muted">Aperçu interactif et gestion des effectifs</p>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb" style="background: transparent;">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-primary">Dashboard</a></li>
                        <li class="breadcrumb-item active">Classes</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card table-card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table id="classesTable" class="table table-hover mb-0" style="min-width: 845px">
                                    <thead>
                                        <tr>
                                            <th class="pl-4">#</th>
                                            <th>Classe</th>
                                            <th>Niveau Scolaire</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $count = 1; foreach ($classes as $classe): ?>
                                            <tr>
                                                <td class="pl-4 font-weight-bold text-muted"><?= sprintf("%02d", $count++) ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="mr-3 p-2 bg-light rounded-lg text-primary">
                                                            <i class="la la-school fs-20"></i>
                                                        </div>
                                                        <span class="class-name"><?= htmlspecialchars($classe['nom']) ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-niveau"><?= htmlspecialchars($classe['niveau_nom']) ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <button type="button" class="btn btn-primary btn-modern btn-sm show-students" 
                                                                data-id="<?= $classe['id'] ?>" 
                                                                data-name="<?= htmlspecialchars($classe['nom']) ?>">
                                                            <i class="la la-users mr-1"></i> Élèves
                                                        </button>
                                                        
                                                        <div class="dropdown ml-2">
                                                            <button class="btn btn-light btn-modern btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                                <i class="la la-print"></i>
                                                            </button>
                                                            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0">
                                                                <a class="dropdown-item py-2" href="./src/attestation.php?classe_id=<?= $classe['id'] ?>" target="_blank">
                                                                    <i class="la la-certificate mr-2 text-warning"></i> Attestation
                                                                </a>
                                                                <a class="dropdown-item py-2" href="./src/liste.php?classe_id=<?= $classe['id'] ?>" target="_blank">
                                                                    <i class="la la-file-alt mr-2 text-info"></i> Liste de Classe
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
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

    <!-- Modal Moderne -->
    <div class="modal fade" id="studentsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-modern">
                <div class="modal-header border-0" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); border-radius: var(--ep-radius-lg) var(--ep-radius-lg) 0 0;">
                    <h4 class="modal-title fw-bold text-white mb-0" id="modalTitle">Liste des élèves</h4>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Fermer" style="opacity: 1; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
                </div>
                <div class="modal-body p-4" style="max-height: 72vh; overflow-y: auto;">
                    <div id="loader" class="text-center py-5">
                        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                        <h5 class="mt-3 text-muted">Préparation de la liste...</h5>
                    </div>
                    <div id="studentsContent" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless" id="studentsTable">
                                <thead>
                                    <tr class="bg-light">
                                        <th class="rounded-left">Matricule</th>
                                        <th>Nom & Prénoms</th>
                                        <th>Genre</th>
                                        <th class="text-right rounded-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsList">
                                    <!-- AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php'); ?>
    <?php require_once('./scriptjs.php'); ?>

    <script>
        $(document).ready(function() {
            // Initialisation avec vérification
            if ($.fn.DataTable) {
                $('#classesTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
                    },
                    pageLength: 10,
                    dom: '<"d-flex justify-content-between align-items-center p-3"f>t<"d-flex justify-content-between align-items-center p-3"ip>',
                    columnDefs: [
                        { orderable: false, targets: 3 }
                    ]
                });
            }

            // Délégation d'événement importante pour DataTables
            $(document).on('click', '.show-students', function(e) {
                e.preventDefault();
                const classeId = $(this).data('id');
                const classeName = $(this).data('name');
                
                $('#modalTitle').html('<i class="la la-users mr-2"></i> ' + classeName);
                $('#studentsContent').hide();
                $('#loader').show();
                $('#studentsModal').modal('show');

                $.ajax({
                    url: 'ajax_get_eleves.php',
                    type: 'GET',
                    data: { classe_id: classeId },
                    cache: false,
                    success: function(response) {
                        try {
                            if (response.success) {
                                let html = '';
                                if (response.eleves.length === 0) {
                                    html = '<tr><td colspan="4" class="text-center text-muted py-4">Aucun élève inscrit dans cette classe.</td></tr>';
                                } else {
                                    response.eleves.forEach(function(eleve) {
                                        let actionHtml = '';
                                        if (response.user_type === 'Directeur' || response.user_type === 'SuperAdmin') {
                                            actionHtml = `
                                                <div class="dropdown text-right">
                                                    <button type="button" class="btn btn-sm btn-light text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <i class="fa fa-ellipsis-h"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-end shadow border-0">
                                                        <a class="dropdown-item text-dark" href="./etudiant-profile.php?id=${eleve.user_id}"><i class="fa fa-eye text-info mr-2"></i> Profil</a>
                                                        <a class="dropdown-item text-dark" href="./edit-etudiant.php?id=${eleve.user_id}"><i class="fa fa-pencil text-warning mr-2"></i> Modifier</a>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item text-danger" href="./supprimer-etudiant.php?id=${eleve.user_id}" onclick="return confirm('Supprimer cet élève ?')"><i class="fa fa-trash mr-2"></i> Supprimer</a>
                                                    </div>
                                                </div>`;
                                        }

                                        html += `
                                            <tr class="align-middle">
                                                <td><span class="badge-ep badge-ep-info text-dark" style="font-weight:600;">${eleve.matricule}</span></td>
                                                <td><div class="fw-bold text-dark">${eleve.nom}</div><small class="text-dark">${eleve.prenom}</small></td>
                                                <td><span class="text-dark">${eleve.genre === 'Masculin' ? 'M' : 'F'}</span></td>
                                                <td>${actionHtml}</td>
                                            </tr>`;
                                    });
                                }
                                $('#studentsList').html(html);
                                $('#loader').hide();
                                $('#studentsContent').fadeIn();
                            } else {
                                alert(response.error || 'Erreur serveur');
                                $('#studentsModal').modal('hide');
                            }
                        } catch (err) {
                            console.error(err);
                            alert('Erreur lors du traitement des données');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        alert('Impossible de contacter le serveur. Code: ' + status);
                        $('#studentsModal').modal('hide');
                    }
                });
            });
        });
    </script>
</body>
</html>