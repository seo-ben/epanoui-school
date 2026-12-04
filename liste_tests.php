<?php
session_start();
require_once('./config/config.php');
require './vendor/autoload.php';
require './src/tFPDF-master/tfpdf.php';
class TestResultManager {
    private $con;
    private $currentYear;
    private $errors = [];

    public function __construct($con) {
        $this->con = $con;
        $this->setCurrentYear();
    }

    private function setCurrentYear() {
        try {
            $stmt = $this->con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
            $stmt->execute();
            $this->currentYear = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
        }
    }

    public function getClasses() {
        try {
            $ecole_id = $_SESSION['ecole_id'] ?? 1;
            $stmt = $this->con->prepare("SELECT id, nom FROM classes WHERE annee_id = ? AND ecole_id = ? ORDER BY nom");
            $stmt->execute([$this->currentYear['id'], $ecole_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return [];
        }
    }

    public function getTestsForClass($classe_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT DISTINCT 
                    t.numero_test,
                    COUNT(DISTINCT t.matiere_id) as total_matieres,
                    ROUND(AVG(rt.moyenne_generale), 2) as moyenne_classe
                FROM teste_eleve t
                LEFT JOIN resultats_tests rt ON rt.numero_test = t.numero_test 
                    AND rt.classe_id = t.classe_id
                WHERE t.classe_id = ? AND t.annee_id = ?
                GROUP BY t.numero_test
                ORDER BY t.numero_test DESC
            ");
            $stmt->execute([$classe_id, $this->currentYear['id']]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return [];
        }
    }

    public function generateTestPDF($classe_id, $numero_test) {
        try {
            // Récupérer les informations de la classe
            $stmt = $this->con->prepare("SELECT nom FROM classes WHERE id = ?");
            $stmt->execute([$classe_id]);
            $classe = $stmt->fetch(PDO::FETCH_ASSOC);

            // Récupérer les résultats des élèves
            $stmt = $this->con->prepare("
                SELECT 
                    e.matricule, e.nom, e.prenom,
                    rt.moyenne_generale,
                    rt.rang,
                    rt.appreciation
                FROM resultats_tests rt
                JOIN eleves e ON rt.eleve_id = e.id
                WHERE rt.classe_id = ? 
                AND rt.numero_test = ?
                AND rt.annee_id = ?
                ORDER BY rt.rang
            ");
            $stmt->execute([$classe_id, $numero_test, $this->currentYear['id']]);
            $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Créer le PDF
            $pdf = new FPDF();
            $pdf->AddPage();
            $pdf->SetFont('Arial', 'B', 16);
             // Obtenez les dimensions de la page
             $pageWidth = $pdf->GetPageWidth();
             $pageHeight = $pdf->GetPageHeight();
 
             // Dimensions de l'image (ajustez selon votre besoin)
             $imageWidth = 400; // Largeur en mm
             $imageHeight = 400; // Hauteur en mm
 
             // Coordonnées pour centrer l'image
             $x = ($pageWidth - $imageWidth) / 2;
             $y = ($pageHeight - $imageHeight) / 2;
             // Ajout de l'image
             $pdf->Image('./src/imge/1.png', $x, $y, $imageWidth, $imageHeight);
 
 
            // En-tête
            $pdf->Cell(0, 10, utf8_decode('Résultats du Test N°' . $numero_test), 0, 1, 'C');
            $pdf->Cell(0, 10, utf8_decode('Classe: ' . $classe['nom']), 0, 1, 'C');
            $pdf->Ln(10);

            // En-têtes du tableau
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(30, 7, 'Matricule', 1);
            $pdf->Cell(110, 7, utf8_decode('Nom et Prénom'), 1);
            $pdf->Cell(30, 7, 'Moyenne', 1);
            $pdf->Cell(20, 7, 'Rang', 1);
            $pdf->Ln();

            // Données
            $pdf->SetFont('Arial', '', 10);
            foreach ($resultats as $eleve) {
                $pdf->Cell(30, 6, $eleve['matricule'], 1);
                $pdf->Cell(110, 6, utf8_decode($eleve['nom'] .' ' .$eleve['prenom']), 1);
                $pdf->Cell(30, 6, number_format($eleve['moyenne_generale'], 2), 1);
                $pdf->Cell(20, 6, ($eleve['rang'] == 1) ? $eleve['rang'] .' er' : $eleve['rang'] .utf8_decode(' ème') , 1);
                $pdf->Ln();
            }

            $pdf->Output('I', 'Resultats_Test_' . $numero_test . '_' . $classe['nom'] . '.pdf');
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
        }
    }

    public function getErrors() {
        return $this->errors;
    }
}

$testManager = new TestResultManager($con);
$classes = $testManager->getClasses();

// Traitement de la génération PDF
if (isset($_GET['generate_pdf'])) {
    $testManager->generateTestPDF($_GET['classe_id'], $_GET['numero_test']);
    exit;
}

// Traitement AJAX pour obtenir les tests
if (isset($_GET['get_tests'])) {
    $tests = $testManager->getTestsForClass($_GET['classe_id']);
    echo json_encode($tests);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Résultats des Tests</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once('./link.php') ?>

    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --background-color: #f8f9fc;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color);
            margin: 0;
            padding: 20px;
        }

        .container-fluid {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .card-title {
            margin: 0;
            color: #333;
            font-size: 1.5rem;
        }

        .card-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-control {
           
           box-shadow: none;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--secondary-color);
            font-weight: 500;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal.show {
            display: block;
        }

        .modal-dialog {
            max-width: 800px;
            margin: 40px auto;
        }

        .modal-content {
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--secondary-color);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background-color: #f8f9fc;
            color: var(--secondary-color);
            font-weight: 600;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2e53bc;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    
    <div class="content-body">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Résultats des Tests par Classe</h4>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="classe_select">Sélectionner une classe</label>
                                <select class="form-control shadow-none" id="classe_select">
                                    <option value="">Choisir une classe</option>
                                    <?php foreach($classes as $classe): ?>
                                        <option value="<?= $classe['id'] ?>"><?= htmlspecialchars($classe['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal des tests -->
    <div class="modal fade" id="testsModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tests Disponibles</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>N° Test</th>
                                <th>Matières évaluées</th>
                                <th>Moyenne Classe</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tests-list"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = document.getElementById('testsModal');
                const classeSelect = document.getElementById('classe_select');
                const testsList = document.getElementById('tests-list');
                const closeBtn = modal.querySelector('.close');

                // Fonction pour ouvrir le modal
                function showModal() {
                    modal.classList.add('show');
                }

                // Fonction pour fermer le modal
                function hideModal() {
                    modal.classList.remove('show');
                }

                // Gestionnaire de changement de classe
                classeSelect.addEventListener('change', function() {
                    const classe_id = this.value;
                    if (classe_id) {
                        fetch(`liste_tests.php?get_tests=1&classe_id=${classe_id}`)
                            .then(response => response.json())
                            .then(tests => {
                                let html = '';
                                if (tests.length > 0) {
                                    tests.forEach(test => {
                                        html += `
                                            <tr>
                                                <td>Test N°${test.numero_test}</td>
                                                <td>${test.total_matieres} matière(s)</td>
                                                <td>${test.moyenne_classe || '0.00'}</td>
                                                <td>
                                                    <a href="liste_tests.php?generate_pdf=1&classe_id=${classe_id}&numero_test=${test.numero_test}" 
                                                    class="btn btn-primary btn-sm" target="_blank">
                                                        Voir PDF
                                                    </a>
                                                </td>
                                            </tr>`;
                                    });
                                } else {
                                    html = '<tr><td colspan="4" class="text-center">Aucun test disponible pour cette classe</td></tr>';
                                }
                                testsList.innerHTML = html;
                                showModal();
                            })
                            .catch(error => {
                                console.error('Erreur:', error);
                                alert('Erreur lors du chargement des tests');
                            });
                    }
                });

                // Fermer le modal quand on clique sur le bouton fermer
                closeBtn.addEventListener('click', hideModal);

                // Fermer le modal quand on clique en dehors
                window.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        hideModal();
                    }
                });
            });
        </script>
</body>
</html>