<?php
function etudiant_licence($con , $n){

    $sql = "SELECT 

            users.id AS user_id,

            etudiants.active, 

            niveaux.niveau, 

            COUNT(users.id) AS nombre_etudiants,

            filieres.nom as filiere_nom

            FROM users

            LEFT JOIN `etudiants` ON `etudiants`.`user_id` = `users`.`id` 

            LEFT JOIN `niveaux` ON `etudiants`.`niveaux_id` = `niveaux`.`id` 

            LEFT JOIN `filieres` ON `etudiants`.`filiere_id` = `filieres`.`id`

            WHERE users.type_utilisateur = 'etudiant' AND niveaux.niveau = ?";

    $stmt = $con->prepare($sql);

    $stmt->execute([$n]);

    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $all ;

}

function etudiant_licence_by_day($con , $n ,$day){

    $sql = "SELECT 

            users.id AS user_id,

            etudiants.active,

            niveaux.niveau, 

            COUNT(users.id) AS nombre_etudiants,

            filieres.nom as filiere_nom

            FROM users

            LEFT JOIN `etudiants` ON `etudiants`.`user_id` = `users`.`id` 

            LEFT JOIN `niveaux` ON `etudiants`.`niveaux_id` = `niveaux`.`id` 

            LEFT JOIN `filieres` ON `etudiants`.`filiere_id` = `filieres`.`id`

            WHERE users.type_utilisateur = 'etudiant' AND niveaux.niveau = ? AND created_at = ? ;";

    $stmt = $con->prepare($sql);

    $stmt->execute([$n , $day]);

    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $all ;

}



function etudiant_total($con){

    $sql = "SELECT 

            COUNT(users.id) AS nombre_etudiants

            FROM users

            WHERE users.type_utilisateur = 'etudiant'";

    $stmt = $con->prepare($sql);

    $stmt->execute();

    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $all ;

}

function matiere_total($con){

    $sql = "SELECT 

            COUNT(matieres.id) AS nombre_matiere

            FROM matieres";

    $stmt = $con->prepare($sql);

    $stmt->execute();

    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $all ;

}



function etudiant_5($con){

    $sql = "SELECT 

            users.id AS user_id,

            users.nom,

            users.prenom ,

            users.genre ,

            users.date_naissance,

            users.telephone , 

            users.email,

            users.password_show, 

            users.created_at, 

            etudiants.active as active, 

            niveaux.niveau AS licence, 

            filieres.nom as filiere_nom

            FROM users

            LEFT JOIN `etudiants` ON `etudiants`.`user_id` = `users`.`id` 

            LEFT JOIN `niveaux` ON `etudiants`.`niveaux_id` = `niveaux`.`id` 

            LEFT JOIN `filieres` ON `etudiants`.`filiere_id` = `filieres`.`id`

            WHERE users.type_utilisateur = 'etudiant' ORDER BY users.created_at DESC LIMIT 8  ; ";

    $stmt = $con->prepare($sql);

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);

}



function tronquerText($text , $longueur = 19){

    if(mb_strlen($text) > $longueur){

        return mb_substr($text , 0 ,$longueur).'...';

    }else {

        return $text;

    }

}



function ucfirst_minuscule($chaine){

    $chaine = strtolower($chaine);

    $chaine = ucfirst($chaine);

    return $chaine;

}



?>