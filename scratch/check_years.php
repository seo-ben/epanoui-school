<?php
require './function_call.php';
try {
    $sql = "SELECT count(*) as total FROM eleves e JOIN classes c ON e.classe_id = c.id WHERE e.annee_id != c.annee_id";
    $stmt = $con->query($sql);
    $res = $stmt->fetch();
    echo "Nombre de décalages détectés : " . $res['total'] . "\n";
    
    if($res['total'] > 0) {
        echo "Détails des années :\n";
        $sql2 = "SELECT e.annee_id as student_year, c.annee_id as class_year, count(*) as count 
                 FROM eleves e 
                 JOIN classes c ON e.classe_id = c.id 
                 WHERE e.annee_id != c.annee_id 
                 GROUP BY e.annee_id, c.annee_id";
        $stmt2 = $con->query($sql2);
        while($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
            echo "Elèves en année ".$row['student_year']." liés à des classes marquées année ".$row['class_year']." : ".$row['count']."\n";
        }
    }
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
