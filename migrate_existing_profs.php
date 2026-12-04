<?php
require_once('./config/config.php');

try {
    // 1. Récupérer les professeurs n'ayant pas de compte utilisateur
    $stmt = $con->prepare("SELECT id, nom, prenom, email, ecole_id FROM enseignants WHERE user_id IS NULL OR user_id = 0");
    $stmt->execute();
    $profs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Traitement de " . count($profs) . " professeurs...\n";

    foreach ($profs as $p) {
        // Générer un code à 6 chiffres aléatoire
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $fullName = $p['nom'] . ' ' . $p['prenom'];
        
        // S'assurer que l'email est valide (sinon utiliser un email par défaut basé sur le nom)
        $email = !empty($p['email']) ? $p['email'] : strtolower($p['nom'] . $p['id'] . "@epanoui.com");

        // Vérifier si un utilisateur existe déjà avec cet email
        $check = $con->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            continue; // Eviter les doublons
        }

        // Créer l'utilisateur
        $stmt_u = $con->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, ecole_id) VALUES (?, ?, ?, 'professeur', ?)");
        $stmt_u->execute([$fullName, $email, $hash, $p['ecole_id']]);
        $user_id = $con->lastInsertId();

        // Mettre à jour l'enseignant avec user_id et le mot de passe en clair
        $stmt_e = $con->prepare("UPDATE enseignants SET user_id = ?, password_show = ?, email = ? WHERE id = ?");
        $stmt_e->execute([$user_id, $code, $email, $p['id']]);
        
        echo "Succes: {$fullName} -> Pass: {$code}\n";
    }

    echo "Migration des professeurs terminee !";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
