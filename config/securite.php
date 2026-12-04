<?php

// securiser les entrer dans les inputs

function input_securite($data) {
    if (is_null($data)) return "";
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}



function capitalizeFirstLetter($input) {
    return ucfirst($input);
}

/**
 * Génère un jeton CSRF et l'enregistre en session
 */
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie si le jeton CSRF fourni est valide
 */
function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}
/**
 * Enregistre une action dans le journal d'audit
 */
function log_action($con, $user_id, $action, $table_name = null, $record_id = null, $details = null) {
    try {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, details) VALUES (?, ?, ?, ?, ?)";
        $stmt = $con->prepare($sql);
        $stmt->execute([$user_id, $action, $table_name, $record_id, $details]);
    } catch (PDOException $e) {
        error_log("Audit Log Error: " . $e->getMessage());
    }
}

//generer un mots de pass en fonction de certaint critere de securite

function genererMotDePasse($nom, $prenom) {

    $deuxPremieresLettresNom = substr($nom, 0, 2);

    $deuxPremieresLettresPrenom = strtoupper(substr($prenom, 1, 2));

    $nombre = rand(20,150);



    // Concaténer les parties pour former le mot de passe

    $motDePasses = $deuxPremieresLettresNom . $deuxPremieresLettresPrenom . $nombre;

    $motDePassemelange = str_shuffle($motDePasses);

    $motDePasse = ''.$motDePassemelange ;

    return $motDePasse;

}

//generer un mots de pass en fonction de certaint critere de securite

function genererMotDePasseadmin($nom) {

    $deuxPremieresLettresNom = substr($nom, 0, 3);

    // $deuxPremieresLettresPrenom = strtoupper(substr($prenom, 1, 3));

    $nombre = rand(20,150);



    // Concaténer les parties pour former le mot de passe

    $motDePasse ='VOLONTE'. $deuxPremieresLettresNom . $nombre;

    // $motDePasse = str_shuffle($motDePasses);



    return $motDePasse;

}



function fetchUsersByType($con,$table,$type_utilisateur) {

    $sql = "SELECT users.* , $table.*

            FROM users

            JOIN $table ON users.id = $table.user_id

            WHERE users.type_utilisateur = ? ";

    $stmt = $con->prepare($sql);

    $stmt->execute([$type_utilisateur]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);

}

function fetchUsersetudiant($con, $id = null){
    $ecole_id = $_SESSION['ecole_id'] ?? 1;

    $sql = "SELECT 
            eleves.id AS user_id,
            eleves.matricule,
            eleves.nom,
            eleves.prenom ,
            eleves.genre ,
            eleves.date_naissance,
            eleves.address , 
            eleves.lieu_naissance,
            eleves.nom_tuteur,
            eleves.numero_tuteur,
            eleves.classe_id ,
            classes.nom as classe_nom
            FROM eleves
            LEFT JOIN classes ON eleves.classe_id = classes.id
            LEFT JOIN annees_scolaires ON eleves.annee_id = annees_scolaires.id";
    
    if ($id !== null) {
        $sql .= " WHERE eleves.id = ? AND eleves.ecole_id = ?";
        $stmt = $con->prepare($sql);
        $stmt->execute([$id, $ecole_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $sql .= " WHERE annees_scolaires.statut = 1 AND eleves.ecole_id = ? ORDER BY eleves.created_at DESC";
    $stmt = $con->prepare($sql);
    $stmt->execute([$ecole_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}



function enseignants($con) {
    $ecole_id = $_SESSION['ecole_id'] ?? 1;
    $sql = "SELECT 
        enseignants.id AS user_id,
        enseignants.nom,
        enseignants.prenom,
        enseignants.telephone,
        enseignants.email,
        enseignants.genre,
        enseignants.password_show
    FROM enseignants 
    JOIN annees_scolaires ON enseignants.annee = annees_scolaires.id 
    WHERE annees_scolaires.statut = 1 AND enseignants.ecole_id = ?" ;

    $stmt = $con->prepare($sql);
    $stmt->execute([$ecole_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// function generateMatricule($etablissementCode, $lastMatricule = null) {
//     if ($lastMatricule) {
//         // Extraire le numéro du dernier matricule
//         preg_match('/(\d+)$/', $lastMatricule, $matches);
//         $lastNumber = isset($matches[0]) ? (int)$matches[0] : 0;
//         $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT); // Incrémenter le dernier numéro
//     } else {
//         $newNumber = '00101'; // Commencer à partir de 1 si aucun matricule précédent
//     }

//     // Créer le matricule sous le format "EtablissementCode-Année-Suffixe"
//     $matricule = strtoupper($etablissementCode) . '' . $newNumber;

//     return $matricule;
// }

function generateMatricule() {
    $chiffres = [];

    // Générer 6 chiffres aléatoires entre 1 et 9
    for ($i = 0; $i < 6; $i++) {
        $chiffres[] = rand(0, 9);
    }

    // Mélanger les chiffres pour une distribution aléatoire
    shuffle($chiffres);

    // Retourner le matricule sous forme de chaîne
    return implode('', $chiffres);
}

/**
 * Récupère toutes les classes ordonnées par niveau
 */
function fetchClasses($con) {
    $ecole_id = $_SESSION['ecole_id'] ?? 1;
    $query = "SELECT c.*, n.type_niveau as niveau_nom 
              FROM classes c 
              LEFT JOIN nivaux n ON c.niveau_id = n.id 
              WHERE c.ecole_id = ?
              ORDER BY CASE 
                  WHEN c.nom LIKE '6è%' THEN 1
                  WHEN c.nom LIKE '5è%' THEN 2
                  WHEN c.nom LIKE '4è%' THEN 3
                  WHEN c.nom LIKE '3è%' THEN 4
                  WHEN c.nom LIKE '2nd%' THEN 5
                  WHEN c.nom LIKE '1èr%' THEN 6
                  WHEN c.nom LIKE 'Tle%' THEN 7
                  ELSE 8
              END,
              CASE 
                  WHEN c.nom LIKE '%S%' THEN 1
                  WHEN c.nom LIKE '%L%' THEN 2
                  ELSE 0
              END,
              c.nom";
    $stmt = $con->prepare($query);
    $stmt->execute([$ecole_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les élèves d'une classe spécifique pour l'année scolaire active
 */
function fetchElevesParClasse($con, $classe_id) {
    $query = "SELECT eleves.id as user_id, eleves.matricule, eleves.nom, eleves.prenom, eleves.genre 
              FROM eleves 
              LEFT JOIN annees_scolaires ON eleves.annee_id = annees_scolaires.id
              WHERE eleves.classe_id = ? AND annees_scolaires.statut = 1
              ORDER BY eleves.nom ASC";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}