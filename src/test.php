 <?php 
  // ... existing code ...
        
        $requet = "SELECT mention FROM bulletins WHERE eleve_id =  ? AND periode_id = ? AND annee_id = ? ";
        $mention=$con->prepare($requet);
        $mention->execute([$resultats['eleve_id'],$periode_id, $annee_id]);
        $resultat = $mention->fetch(PDO::FETCH_ASSOC);

        // var_dump($resultat);
        $pdf->SetFont('Arial','',13);
        $pdf->SetXY(83,257);
        $pdf->cell(($largeur_page/4)-5,8,'Travail '.utf8_decode($resultat['mention']),0,0,);
        $pdf->SetFont('Arial','',8);
        $pdf->SetXY(87,263);
        $pdf->cell(($largeur_page/4)-5,8,utf8_decode($resultats['prenom']),0,0,);

        if($resultat['mention'] == "Passable"){
            $pdf->SetFont('Arial','',10);
            $pdf->SetXY(86,273);
            $pdf->cell(($largeur_page/4)-5,0,'Tu peux faire mieux',0,0);

        }elseif ($resultat['mention'] == "Insuffisant") {
            $pdf->SetFont('Arial','',10);
            $pdf->SetXY(86,273);
            $pdf->cell(($largeur_page/4)-5,0,utf8_decode('Redouble d\'éffort'),0,0);
        }elseif ($resultat['mention'] == "Assez Bien"){
            $pdf->SetFont('Arial','',10);
            $pdf->SetXY(86,273);
            $pdf->cell(($largeur_page/4)-5,0,utf8_decode('Redouble d\'éffort'),0,0);
        }elseif (($resultat['mention'] == "Bien") OR ($resultat['mention'] == ("Très Bien")) OR ($resultat['mention'] == "Excellent")){
            $pdf->SetFont('Arial','',10);
            $pdf->SetXY(86,273);
            $pdf->cell(($largeur_page/4)-5,0,'Courage',0,0);
        }

        // Vérifier si c'est le troisième trimestre et si la moyenne est supérieure à 10
        if ($allniveau['nom'] == "Trimestre 3") {
            // Récupérer la moyenne du troisième trimestre
            $sql_moyenne_t3 = "SELECT moyenne_generale 
                              FROM bulletins 
                              WHERE eleve_id = ? 
                              AND periode_id = ? 
                              AND annee_id = ?";
            $stmt_moyenne_t3 = $con->prepare($sql_moyenne_t3);
            $stmt_moyenne_t3->execute([$resultats['eleve_id'], $periode_id, $annee_id]);
            $moyenne_t3 = $stmt_moyenne_t3->fetchColumn();
            
            if ($moyenne_t3 > 10) {
                // Ajouter le texte en rouge pour indiquer le passage en classe supérieure
                $pdf->SetTextColor(255, 0, 0); // Rouge
                $pdf->SetFont('Arial', 'B', 12);
                $pdf->SetXY(140, 220);
                $pdf->Cell(60, 10, utf8_decode('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
                $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
            }
        }

        setlocale(LC_TIME, 'fr_FR.UTF-8'); // Définit la locale en français
        // ... existing code ...