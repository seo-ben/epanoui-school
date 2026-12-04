<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer toutes les classes selon l'école
$ecole_id = $_SESSION['ecole_id'] ?? 1;
$sql = "SELECT * FROM classes WHERE ecole_id = ?";
$stmt = $con->prepare($sql);
$stmt->execute([$ecole_id]);
$all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'année scolaire active
$sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

// Initialisation des variables
$nombre_eleves = isset($_POST['nombre_eleves']) ? intval($_POST['nombre_eleves']) : 0;
$classe_id = isset($_POST['classe_id']) ? $_POST['classe_id'] : "";
$etape = isset($_POST['etape']) ? intval($_POST['etape']) : 1;
$success_count = 0;
$error_messages = [];

// Déterminer l'étape actuelle correctement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($etape == 1 && !empty($classe_id) && $nombre_eleves > 0) {
        // Si on a soumis l'étape 1 avec des valeurs valides, passer à l'étape 2
        $etape = 2;
    } elseif ($etape == 2) {
        // Traitement du formulaire d'inscription multiple
        // Récupération des données du formulaire
        for ($i = 0; $i < $nombre_eleves; $i++) {
            if (empty($_POST['nom'][$i]) || empty($_POST['prenom'][$i])) {
                $error_messages[] = "Ligne " . ($i + 1) . ": Veuillez remplir tous les champs obligatoires (nom, prénom)";
                continue;
            }

            $matricule = generateMatricule();
            $nom = input_securite(capitalizeFirstLetter($_POST['nom'][$i])) ?? "";
            $prenom = input_securite(capitalizeFirstLetter($_POST['prenom'][$i])) ?? "";
            $tuteur = input_securite(capitalizeFirstLetter($_POST['tuteur'][$i])) ?? "";
            $numero = $_POST['numero'][$i] ?? "";
            $adress = input_securite(capitalizeFirstLetter($_POST['adress'][$i])) ?? "";
            $date_naissance = input_securite($_POST['date_naissance'][$i]) ?? "";
            $genre = $_POST['sexe'][$i] ?? "";
            $annee_id = $annee['id'];

            // Vérifier si l'élève existe déjà dans la classe
            $verificate_prenom = "SELECT nom, prenom, classe_id FROM eleves WHERE classe_id = ? AND nom = ? AND prenom = ?";
            $verify = $con->prepare($verificate_prenom);
            $verify->execute([$classe_id, $nom, $prenom]);
            $all_prenom = $verify->fetchAll(PDO::FETCH_ASSOC);

            if (count($all_prenom) == 0) {
                $insert = $con->prepare("INSERT INTO eleves(matricule, nom, prenom, genre, date_naissance, classe_id, nom_tuteur, numero_tuteur, address, annee_id, ecole_id)
                                        VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $user_isset = $insert->execute([
                    $matricule,
                    $nom,
                    $prenom,
                    $genre,
                    $date_naissance,
                    $classe_id,
                    $tuteur,
                    $numero,
                    $adress,
                    $annee_id,
                    $ecole_id
                ]);
                
                if ($user_isset) {
                    $success_count++;
                }
            } else {
                $error_messages[] = "Ligne " . ($i + 1) . ": L'étudiant " . $nom . " " . $prenom . " est déjà inscrit dans l'établissement";
            }
        }
        
        if ($success_count > 0) {
            $response = $success_count . " élève(s) ajouté(s) avec succès";
        }
    }
}

// Récupérer le nom de la classe sélectionnée
$classe_nom = "";
if (!empty($classe_id)) {
    foreach ($all_classe as $classe) {
        if ($classe['id'] == $classe_id) {
            $classe_nom = $classe['nom'];
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <?php require_once('./link.php') ?>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
        }
        
        /* Style pour l'étape 1 - Sélection de classe */
        .selection-container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            transition: all 0.3s ease;
        }
        
        .selection-container:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .select-wrapper {
            position: relative;
            margin-bottom: 25px;
        }
        
        .select-wrapper label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 16px;
        }
        
        .custom-select {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .custom-select select {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f9f9f9;
            font-size: 16px;
            transition: all 0.3s;
            appearance: none;
            cursor: pointer;
        }
        
        .custom-select:after {
            content: '\f107';
            font-family: 'FontAwesome';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            pointer-events: none;
            font-size: 18px;
        }
        
        .custom-select select:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.25);
            outline: none;
        }
        
        .number-input {
            position: relative;
        }
        
        .number-input input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f9f9f9;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .number-input input:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.25);
            outline: none;
        }
        
        .number-controls {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
        }
        
        .number-control {
            background: #f0f0f0;
            border: none;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            margin: 2px 0;
            font-weight: bold;
            color: #666;
            transition: all 0.2s;
        }
        
        .number-control:hover {
            background: #e0e0e0;
        }
        
        .btn-modern {
            padding: 12px 30px;
            border-radius: 50px;
            text-transform: uppercase;
            font-weight: 500;
            letter-spacing: 1px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            font-size: 14px;
            border: none;
        }
        
        .btn-primary.btn-modern {
            background: linear-gradient(45deg, #4e73df, #6f86e2);
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.4);
        }
        
        .btn-primary.btn-modern:hover {
            background: linear-gradient(45deg, #3e63cf, #5e76d2);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(78, 115, 223, 0.5);
        }
        
        .btn-modern:before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: all 0.6s;
        }
        
        .btn-modern:hover:before {
            left: 100%;
        }
        
        /* Style pour le tableau Excel */
        .excel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f8f9fc;
            padding: 12px 20px;
            border-bottom: 1px solid #e3e6f0;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        
        .excel-tools {
            display: flex;
            gap: 10px;
        }
        
        .excel-tool {
            padding: 6px 10px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            color: #555;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .excel-tool:hover {
            background: #f1f3f9;
            border-color: #c9cdd7;
        }
        
        .excel-tool i {
            margin-right: 5px;
        }
        
        .excel-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .table-wrapper {
            max-height: 70vh;
            overflow-y: auto;
            border: 1px solid #e3e6f0;
        }
        
        .excel-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }
        
        .excel-table th {
            background: #f2f2f2;
            color: #333;
            font-weight: 600;
            text-align: left;
            padding: 12px 10px;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 2px solid #ddd;
            white-space: nowrap;
        }
        
        .excel-table th:first-child {
            text-align: center;
            width: 40px;
            background: #e9e9e9;
        }
        
        .excel-table td {
            border: 1px solid #e6e6e6;
            padding: 0;
            height: 35px;
        }
        
        .excel-table td:first-child {
            background: #f5f5f5;
            text-align: center;
            font-weight: 500;
            color: #555;
        }
        
        .excel-table tr:hover {
            background-color: #f8f9ff;
        }
        
        .excel-table tr:nth-child(even) {
            background-color: #fcfcfc;
        }
        
        .excel-table tr:nth-child(even):hover {
            background-color: #f8f9ff;
        }
        
        .cell {
            position: relative;
            height: 100%;
        }
        
        .excel-table input, 
        .excel-table select {
            width: 100%;
            height: 100%;
            border: none;
            padding: 0 8px;
            background: transparent;
            position: relative;
            z-index: 2;
        }
        
        .excel-table input:focus, 
        .excel-table select:focus {
            outline: none;
            box-shadow: inset 0 0 0 2px #4e73df;
        }
        
        .active-cell {
            box-shadow: inset 0 0 0 2px #4e73df;
            background-color: rgba(78, 115, 223, 0.05);
        }
        
        .cell-highlight {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 6px;
            height: 6px;
            background: #4e73df;
            cursor: nwse-resize;
            z-index: 3;
            display: none;
        }
        
        .cell:hover .cell-highlight {
            display: block;
        }
        
        .error-cell {
            background-color: rgba(255, 0, 0, 0.05);
        }
        
        .required-field::after {
            content: " *";
            color: #e74a3b;
            font-weight: bold;
        }
        
        .excel-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: #f8f9fc;
            border-top: 1px solid #e3e6f0;
        }
        
        .excel-footer .status {
            color: #555;
            font-size: 13px;
        }
        
        .excel-footer .btn-group {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            padding: 8px 20px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-secondary.btn-action {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            color: #555;
        }
        
        .btn-secondary.btn-action:hover {
            background-color: #e9ecef;
            border-color: #c9cdd7;
        }
        
        .btn-primary.btn-action {
            background-color: #4e73df;
            border: 1px solid #4e73df;
            color: white;
        }
        
        .btn-primary.btn-action:hover {
            background-color: #3d62c7;
            border-color: #3d62c7;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.4s ease-out forwards;
        }
        
        /* Style pour les notifications */
        .notification {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .success-notification {
            background-color: #e6f7e9;
            border-left: 4px solid #28a745;
            color: #1e7e34;
        }
        
        .warning-notification {
            background-color: #fff8e6;
            border-left: 4px solid #ffc107;
            color: #b38600;
        }
        
        .error-notification {
            background-color: #ffeaea;
            border-left: 4px solid #e74a3b;
            color: #c0392b;
        }
        
        .notification-close {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 16px;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
        
        .notification-icon {
            margin-right: 10px;
            font-size: 18px;
        }
    </style>
</head>

<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 col-xxl-12 col-sm-12">
                    <div class="card fade-in">
                        

                        <?php if (isset($response)) { ?>
                            <div class="px-4 pt-3">
                                <div class="notification success-notification">
                                    <div>
                                        <i class="fa fa-check-circle notification-icon"></i>
                                        <?= $response ?>
                                    </div>
                                    <button type="button" class="notification-close" data-dismiss="alert">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        <?php } ?>

                        <?php if (!empty($error_messages)) { ?>
                            <div class="px-4 pt-3">
                                <?php foreach ($error_messages as $error) { ?>
                                    <div class="notification warning-notification">
                                        <div>
                                            <i class="fa fa-exclamation-triangle notification-icon"></i>
                                            <?= $error ?>
                                        </div>
                                        <button type="button" class="notification-close" data-dismiss="alert">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>

                        <div class="card-body">
                            <?php if ($etape == 1) { ?>
                                <!-- Étape 1: Sélection moderne de la classe et du nombre d'élèves -->
                                <div class="selection-container fade-in">
                                    <h5 class="mb-4 text-center">Configuration de l'inscription multiple</h5>
                                    <form action="<?= $_SERVER['PHP_SELF'] ?>" method="post" id="selectionForm">
                                        <div class="select-wrapper">
                                            <label class="required-field">Sélectionner une classe</label>
                                            <div class="custom-selec">
                                                <select name="classe_id" id="classe_id" required class="form-control">
                                                    <option value="" selected disabled>Choisir une classe</option>
                                                    <?php foreach ($all_classe as $classe) { ?>
                                                        <option value="<?= $classe['id'] ?>"><?= $classe['nom'] ?></option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="select-wrapper">
                                            <label class="required-field">Nombre d'élèves à inscrire</label>
                                            <div class="number-input">
                                                <input type="number" name="nombre_eleves" id="nombre_eleves" value="1" min="1" max="50" required>
                                                <div class="number-controls">
                                                    <button type="button" class="number-control" id="increase">+</button>
                                                    <button type="button" class="number-control" id="decrease">-</button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <input type="hidden" name="etape" value="1">
                                        
                                        <div class="text-center mt-4">
                                            <button type="submit" class="btn btn-primary btn-modern">
                                                <i class="fa fa-arrow-right mr-2"></i>Continuer
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php } else { ?>
                                <!-- Étape 2: Formulaire d'inscription multiple style Excel moderne -->
                                <div class="excel-container fade-in">
                                    <div class="excel-header">
                                        <div>
                                            <h5 class="mb-0">Inscription en masse - Classe: <span class="text-primary"><?= $classe_nom ?></span> - Nombre d'élèves: <span class="text-primary"><?= $nombre_eleves ?></span></h5>
                                        </div>
                                        <div class="excel-tools">
                                            <button type="button" class="excel-tool" id="autoFillNames" title="Remplir automatiquement les noms (démo)">
                                                <i class="fa fa-magic"></i> Auto-remplir
                                            </button>
                                            <button type="button" class="excel-tool" id="clearTable" title="Effacer toutes les données">
                                                <i class="fa fa-eraser"></i> Effacer
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <form action="<?= $_SERVER['PHP_SELF'] ?>" method="post" id="inscriptionForm">
                                        <div class="table-wrapper">
                                            <table class="excel-table" id="studentTable">
                                                <thead>
                                                    <tr>
                                                        <th></th>
                                                        <th><span class="required-field">Nom</span></th>
                                                        <th><span class="required-field">Prénom</span></th>
                                                        <th>Date de naissance</th>
                                                        <th>Genre</th>
                                                        <th>Nom du tuteur</th>
                                                        <th>Numéro</th>
                                                        <th>Adresse</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php for ($i = 0; $i < $nombre_eleves; $i++) { ?>
                                                        <tr>
                                                            <td><?= $i + 1 ?></td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="text" name="nom[]" required placeholder="Nom">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="text" name="prenom[]" required placeholder="Prénom">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="date" name="date_naissance[]">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <select name="sexe[]">
                                                                        <option value="" selected disabled>Genre</option>
                                                                        <option value="Masculin">Masculin</option>
                                                                        <option value="Féminin">Féminin</option>
                                                                    </select>
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="text" name="tuteur[]" placeholder="Tuteur">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="text" name="numero[]" placeholder="Téléphone">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="cell">
                                                                    <input type="text" name="adress[]" placeholder="Adresse">
                                                                    <div class="cell-highlight"></div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php } ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <input type="hidden" name="nombre_eleves" value="<?= $nombre_eleves ?>">
                                        <input type="hidden" name="classe_id" value="<?= $classe_id ?>">
                                        <input type="hidden" name="etape" value="2">
                                        
                                        <div class="excel-footer">
                                            <div class="status">
                                                <span id="statusText"><?= $nombre_eleves ?> élève(s) à inscrire</span>
                                            </div>
                                            <div class="btn-group">
                                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary btn-action">
                                                    <i class="fa fa-arrow-left mr-1"></i> Retour
                                                </a>
                                                <button type="submit" class="btn btn-primary btn-action">
                                                    <i class="fa fa-save mr-1"></i> Inscrire les élèves
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>

    <?php require_once('./scriptjs.php') ?>

    <script>
        $(document).ready(function() {
            // Gestion du contrôle numérique pour le nombre d'élèves
            $('#increase').click(function() {
                var value = parseInt($('#nombre_eleves').val());
                if (value < 50) {
                    $('#nombre_eleves').val(value + 1);
                }
            });
            
            $('#decrease').click(function() {
                var value = parseInt($('#nombre_eleves').val());
                if (value > 1) {
                    $('#nombre_eleves').val(value - 1);
                }
            });
            
            // Animation lors du changement de classe
            $('#classe_id').change(function() {
                if ($(this).val()) {
                    $(this).parent().addClass('selected');
                } else {
                    $(this).parent().removeClass('selected');
                }
            });
            
            // Gestion du style Excel (étape 2)
            if ($('.excel-table').length) {
                // Mettre en surbrillance la cellule active
                $('.excel-table input, .excel-table select').focus(function() {
                    // Supprimer la classe active de toutes les cellules
                    $('.cell').removeClass('active-cell');
                    // Ajouter la classe active à la cellule courante
                    $(this).parent('.cell').addClass('active-cell');
                });
                
                // Navigation avec les touches (comme Excel)
                $('.excel-table input, .excel-table select').keydown(function(e) {
                    var inputs = $('.excel-table input, .excel-table select');
                    var idx = inputs.index(this);
                    
                    if (e.which === 13) { // Enter key
                        e.preventDefault();
                        inputs.eq(inputs.index(this) + 1).focus();
                    }
                    
                    if (e.which === 9 && !e.shiftKey) { // Tab key
                        e.preventDefault();
                        inputs.eq(inputs.index(this) + 1).focus();
                    }
                    
                    if (e.which === 9 && e.shiftKey) { // Shift + Tab
                        e.preventDefault();
                        inputs.eq(inputs.index(this) - 1).focus();
                    }
                    
                    if (e.which === 38) { // Up arrow
                        e.preventDefault();
                        // Nombre de colonnes avec input/select
                        var colCount = 7; 
                        if (idx >= colCount) {
                            inputs.eq(idx - colCount).focus();
                        }
                    }
                    
                    if (e.which === 40) { // Down arrow
                        e.preventDefault();
                        // Nombre de colonnes avec input/select
                        var colCount = 7; 
                        if (idx >= colCount) {
                            inputs.eq(idx - colCount).focus();
                        }
                    }
                    
                    if (e.which === 40) { // Down arrow
                        e.preventDefault();
                        // Nombre de colonnes avec input/select
                        var colCount = 7;
                        if (idx + colCount < inputs.length) {
                            inputs.eq(idx + colCount).focus();
                        }
                    }
                });
                
                // Fonction pour auto-remplir les noms (démo)
                $('#autoFillNames').click(function() {
                    if (confirm("Cette fonction va remplir automatiquement des noms et prénoms d'exemple. Continuer?")) {
                        var firstNames = ["Jean", "Marie", "Pierre", "Sophie", "Thomas", "Camille", "Lucas", "Emma", "Hugo", "Léa", 
                                         "Mathis", "Chloé", "Louis", "Inès", "Jules", "Sarah", "Gabriel", "Jade", "Raphaël", "Louise"];
                        var lastNames = ["Martin", "Bernard", "Dubois", "Thomas", "Robert", "Richard", "Petit", "Durand", "Leroy", "Moreau",
                                        "Simon", "Laurent", "Lefebvre", "Michel", "Garcia", "David", "Bertrand", "Roux", "Vincent", "Fournier"];
                        
                        // Remplir les noms et prénoms
                        for (var i = 0; i < <?= $nombre_eleves ?>; i++) {
                            var randomFirstName = firstNames[Math.floor(Math.random() * firstNames.length)];
                            var randomLastName = lastNames[Math.floor(Math.random() * lastNames.length)];
                            
                            $('input[name="nom[]"]').eq(i).val(randomLastName);
                            $('input[name="prenom[]"]').eq(i).val(randomFirstName);
                            
                            // Ajouter aléatoirement un genre
                            var genre = Math.random() > 0.5 ? "Masculin" : "Féminin";
                            $('select[name="sexe[]"]').eq(i).val(genre);
                            
                            // Générer une date de naissance aléatoire (entre 6 et 18 ans)
                            var today = new Date();
                            var year = today.getFullYear() - Math.floor(Math.random() * 12 + 6);
                            var month = Math.floor(Math.random() * 12) + 1;
                            var day = Math.floor(Math.random() * 28) + 1;
                            
                            // Formater la date au format YYYY-MM-DD
                            var birthDate = year + '-' + 
                                           (month < 10 ? '0' + month : month) + '-' + 
                                           (day < 10 ? '0' + day : day);
                            
                            $('input[name="date_naissance[]"]').eq(i).val(birthDate);
                        }
                        
                        // Notification
                        var notification = '<div class="notification success-notification mt-2 mb-2">' +
                                          '<div><i class="fa fa-check-circle notification-icon"></i>' +
                                          'Données d\'exemple générées avec succès</div>' +
                                          '<button type="button" class="notification-close"><i class="fa fa-times"></i></button>' +
                                          '</div>';
                        
                        if ($('.notification').length) {
                            $('.notification').remove();
                        }
                        
                        $('.excel-header').after(notification);
                        
                        // Fermer la notification
                        $('.notification-close').click(function() {
                            $(this).parent().fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                    }
                });
                
                // Fonction pour effacer le tableau
                $('#clearTable').click(function() {
                    if (confirm("Êtes-vous sûr de vouloir effacer toutes les données du tableau?")) {
                        $('.excel-table input').val('');
                        $('.excel-table select').val('');
                        
                        // Notification
                        var notification = '<div class="notification warning-notification mt-2 mb-2">' +
                                          '<div><i class="fa fa-eraser notification-icon"></i>' +
                                          'Toutes les données ont été effacées</div>' +
                                          '<button type="button" class="notification-close"><i class="fa fa-times"></i></button>' +
                                          '</div>';
                        
                        if ($('.notification').length) {
                            $('.notification').remove();
                        }
                        
                        $('.excel-header').after(notification);
                        
                        // Fermer la notification
                        $('.notification-close').click(function() {
                            $(this).parent().fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                    }
                });
                
                // Validation du formulaire avant soumission
                $('#inscriptionForm').submit(function(e) {
                    var requiredFields = $('input[required]');
                    var emptyFields = 0;
                    
                    // Vérifier les champs obligatoires
                    requiredFields.each(function() {
                        if ($(this).val() === '') {
                            $(this).parent('.cell').addClass('error-cell');
                            emptyFields++;
                        } else {
                            $(this).parent('.cell').removeClass('error-cell');
                        }
                    });
                    
                    if (emptyFields > 0) {
                        e.preventDefault();
                        
                        // Notification d'erreur
                        var notification = '<div class="notification error-notification mt-2 mb-2">' +
                                          '<div><i class="fa fa-exclamation-circle notification-icon"></i>' +
                                          'Veuillez remplir tous les champs obligatoires (' + emptyFields + ' champ(s) manquant(s))</div>' +
                                          '<button type="button" class="notification-close"><i class="fa fa-times"></i></button>' +
                                          '</div>';
                        
                        if ($('.notification').length) {
                            $('.notification').remove();
                        }
                        
                        $('.excel-header').after(notification);
                        
                        // Fermer la notification
                        $('.notification-close').click(function() {
                            $(this).parent().fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                        
                        // Focus sur le premier champ vide
                        requiredFields.each(function() {
                            if ($(this).val() === '') {
                                $(this).focus();
                                return false;
                            }
                        });
                    }
                });
                
                // Fermer les notifications existantes
                $('.notification-close').click(function() {
                    $(this).parent().fadeOut(300, function() {
                        $(this).remove();
                    });
                });
                
                // Mettre à jour le statut en temps réel
                $('.excel-table input, .excel-table select').on('change keyup', function() {
                    var filledRows = 0;
                    var totalRows = <?= $nombre_eleves ?>;
                    
                    // Compter les lignes avec au moins un champ rempli
                    for (var i = 0; i < totalRows; i++) {
                        var rowInputs = $('tr').eq(i + 1).find('input, select');
                        var hasValue = false;
                        
                        rowInputs.each(function() {
                            if ($(this).val() !== '' && $(this).val() !== null) {
                                hasValue = true;
                                return false;
                            }
                        });
                        
                        if (hasValue) {
                            filledRows++;
                        }
                    }
                    
                    $('#statusText').text(filledRows + ' élève(s) prêt(s) sur ' + totalRows);
                });
            }
        });
    </script>
</body>
</html>