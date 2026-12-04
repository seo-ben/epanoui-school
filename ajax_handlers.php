<?php
require_once './function_call.php';
require_once './include/TestManager.php';

$action = $_GET['action'] ?? '';
$testManager = new TestManager($con);

switch ($action) {
    case 'get_matieres':
        $classe_id = $_GET['classe_id'] ?? 0;
        try {
            $stmt = $con->prepare("
                SELECT DISTINCT m.id, m.nom
                FROM matieres m
                JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
                WHERE c.id = ?
                ORDER BY m.nom
            ");
            $stmt->execute([$classe_id]);
            
            echo '<option value="">Sélectionner une matière</option>';
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<option value='{$row['id']}'>{$row['nom']}</option>";
            }
        } catch (Exception $e) {
            echo '<option value="">Erreur lors du chargement</option>';
        }
        break;

    case 'get_available_tests':
        $classe_id = $_GET['classe_id'] ?? 0;
        $matiere_id = $_GET['matiere_id'] ?? 0;
        $data = $testManager->getAvailableTests($classe_id, $matiere_id);
        
        foreach ($data['list'] as $test) {
            $num = $test['numero_test'];
            $status = $test['exists'] ? " (Saisi - Modifier)" : " (Vide - Nouveau)";
            $selected = ($num == $data['next']) ? 'selected' : '';
            echo "<option value='{$num}' {$selected}>Test N° {$num} {$status}</option>";
        }
        break;

    case 'get_test_notes':
        $classe_id = $_GET['classe_id'] ?? 0;
        $matiere_id = $_GET['matiere_id'] ?? 0;
        $numero_test = $_GET['numero_test'] ?? 0;
        
        $students = $testManager->getStudentsForTest($classe_id, $matiere_id, $numero_test);
        
        foreach ($students as $student) {
            $note = isset($student['note']) ? $student['note'] : '';
            $moyenne = number_format($student['moyenne_generale'], 2);
            $rang = $student['rang'] ? $student['rang'] : '-';
            $nomComplet = htmlspecialchars($student['nom'] . ' ' . $student['prenom']);
            
            echo "
                <tr>
                    <td>{$student['matricule']}</td>
                    <td><strong>{$nomComplet}</strong></td>
                    <td class='text-center'>
                        <input type='number' 
                            name='notes[{$student['id']}]' 
                            class='form-control text-center mx-auto note-input' 
                            value='{$note}' 
                            min='0' 
                            max='20' 
                            step='0.25'
                            style='width: 100px; font-weight: bold;'>
                    </td>
                    <td class='text-center'><span class='badge light badge-info'>{$moyenne}</span></td>
                    <td class='text-center'><span class='badge light badge-primary'>{$rang}</span></td>
                </tr>";
        }
        break;

    default:
        echo 'Action non reconnue';
        break;
}
?>
