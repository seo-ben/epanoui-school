<?php

// Fonction pour calculer la moyenne d'une matière
function getMoyenneMatiere($eleveId, $matiereId, $periode, $annee) {
    global $con;
    $stmt = $con->prepare("SELECT calculer_moyenne_generale_matiere(?, ?, ?, ?)");
    $stmt->execute([$eleveId, $matiereId, $periode, $annee]);
    return $stmt->fetchColumn();
}

// Fonction pour calculer la moyenne générale
function getMoyenneGenerale($eleveId, $periode, $annee) {
    global $con;
    $stmt = $con->prepare("SELECT calculer_moyenne_eleve(?, ?, ?)");
    $stmt->execute([$eleveId, $periode, $annee]);
    return $stmt->fetchColumn();
}

// Fonction pour calculer les rangs d'une classe
function calculerRangsClasse($classeId, $periode, $annee) {
    global $con;
    $stmt = $con->prepare("CALL calculer_rangs(?, ?, ?)");
    return $stmt->execute([$classeId, $periode, $annee]);
}

// Exemple d'utilisation
try {
    $moyenneMatiere = getMoyenneMatiere(1, 1, 1, 1);
    $moyenneGenerale = getMoyenneGenerale(1, 1, 1);
    calculerRangsClasse(1, 1, 1);
    
    echo "Moyenne matière: " . number_format($moyenneMatiere, 2);
    echo "Moyenne générale: " . number_format($moyenneGenerale, 2);
} catch(PDOException $e) {
    echo "Erreur: " . $e->getMessage();
}





// Fonction pour générer le bulletin


function genererBulletin($eleveId, $periode, $annee) {
    global $con;
    
    $stmt = $con->prepare("
        SELECT m.nom as matiere, m.coefficient,
            calculer_moyenne_generale_matiere(?, m.id, ?, ?) as moyenne
        FROM eleves e
        JOIN matiere_classe mc ON mc.classe = e.classe_id
        JOIN matieres m ON mc.matiere = m.id
        WHERE e.id = ?
    ");
    
    $stmt->execute([$eleveId, $periode, $annee, $eleveId]);
    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $moyenneGenerale = getMoyenneGenerale($eleveId, $periode, $annee);
    
    return [
        'matieres' => $matieres,
        'moyenne_generale' => $moyenneGenerale
    ];
}






// 

class LyceeCalculator {
   private $con;

   public function __construct(PDO $con) {
       $this->con = $con;
   }

   // Calcul moyenne des interrogations
   public function getMoyenneInterro($eleveId, $matiereId, $periode, $annee) {
       $stmt = $this->con->prepare("
           SELECT AVG(note) 
           FROM notes_lycees 
           WHERE eleve_id = ? 
           AND matiere_id = ? 
           AND periode = ?
           AND annee = ?
           AND type_note IN ('interro1','interro2','interro3')
       ");
       $stmt->execute([$eleveId, $matiereId, $periode, $annee]);
       return $stmt->fetchColumn() ?: 0;
   }

   // Calcul moyenne de classe
   public function getMoyenneClasse($eleveId, $matiereId, $periode, $annee) {
       $moyInterro = $this->getMoyenneInterro($eleveId, $matiereId, $periode, $annee);
       
       $stmt = $this->con->prepare("
           SELECT note 
           FROM notes_lycees 
           WHERE eleve_id = ? 
           AND matiere_id = ? 
           AND periode = ?
           AND annee = ?
           AND type_note = 'devoir'
       ");
       $stmt->execute([$eleveId, $matiereId, $periode, $annee]);
       $devoir = $stmt->fetchColumn() ?: 0;
       
       return ($moyInterro + $devoir) / 2;
   }

   // Calcul moyenne générale par matière
   public function getMoyenneMatiereGenerale($eleveId, $matiereId, $periode, $annee) {
       $moyClasse = $this->getMoyenneClasse($eleveId, $matiereId, $periode, $annee);
       
       $stmt = $this->con->prepare("
           SELECT note 
           FROM notes_lycees 
           WHERE eleve_id = ? 
           AND matiere_id = ? 
           AND periode = ?
           AND annee = ?
           AND type_note = 'composition'
       ");
       $stmt->execute([$eleveId, $matiereId, $periode, $annee]);
       $compo = $stmt->fetchColumn() ?: 0;

       return ($moyClasse + $compo) / 2;
   }

   // Calcul moyenne coefficiée
   public function getMoyenneCoef($eleveId, $periode, $annee) {
       $stmt = $this->con->prepare("
           SELECT SUM(m.coefficient * :calc_func) / SUM(m.coefficient) as moyenne
           FROM eleves e
           JOIN matiere_classe mc ON mc.classe = e.classe_id 
           JOIN matieres m ON mc.matiere = m.id
           WHERE e.id = :eleve
       ");

       $stmt->bindValue(':eleve', $eleveId);
       $stmt->bindValue(':calc_func', $this->getMoyenneMatiereGenerale($eleveId, 'm.id', $periode, $annee));
       $stmt->execute();
       
       return $stmt->fetchColumn() ?: 0;
   }

   // Génération bulletin
   public function genererBulletin($eleveId, $periode, $annee) {
       // Récupérer les notes par matière
       $stmt = $this->con->prepare("
           SELECT 
               m.nom as matiere,
               m.coefficient,
               ml.moy_20 as moyenne_sur_20,
               ml.moy_coef as moyenne_coefficient,
               ml.appreciation
           FROM moyennes_lycee ml
           JOIN matieres m ON ml.matiere_id = m.id 
           WHERE ml.eleve_id = ?
           AND ml.periode_id = ?
           AND ml.annee_id = ?
       ");
       
       $stmt->execute([$eleveId, $periode, $annee]);
       $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

       // Moyenne générale
       $moyenneGenerale = $this->getMoyenneCoef($eleveId, $periode, $annee);

       return [
           'matieres' => $matieres,
           'moyenne_generale' => $moyenneGenerale
       ];
   }

   // Calcul rangs
   public function calculerRangs($classeId, $periode, $annee) {
       $this->con->prepare("CALL calculer_rangs(?, ?, ?)")->execute([$classeId, $periode, $annee]);
   }
}

// Utilisation
try {
   $calculator = new LyceeCalculator($con);
   
   // Générer bulletin
   $bulletin = $calculator->genererBulletin(1, 1, 1);
   
   // Calculer rang
   $calculator->calculerRangs(1, 1, 1);
   
} catch(PDOException $e) {
   error_log("Erreur: " . $e->getMessage());
}