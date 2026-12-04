<?php
require_once('./function_call.php');
try {
    $res = $con->query('SELECT * FROM teste_eleve LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    echo "TESTE_ELEVE DATA:\n";
    print_r($res);
    
    $res2 = $con->query('SELECT * FROM matieres LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    echo "MATIERES DATA:\n";
    print_r($res2);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
