<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>En-tête de Tableau</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid black;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .nested-header {
            text-align: center;
        }
        .nested-table th, .nested-table td {
            border: 1px solid black;
            padding: 5px;
        }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                
                <th>Matière Professeur</th>
                <th colspan="3" class="nested-header">Note de Classe
                    <table class="nested-table">
                        <tr style="border-bottom:none;">
                            <th style="border-left:none; border-bottom:none;">Int. 1</th>
                            <th style="border-bottom:none;">Int. 2</th>
                            <th style="border-right:none; border-bottom:none;">Devoir</th>
                        </tr>
                    </table>
                </th>
                <th>Moy. Class</th>
                <th>Note Compo</th>
                <th>Moy. Trim.</th>
                <th>Coef.</th>
                <th>Notes définitives</th>
                <th>Rang</th>
                <th>Appréciation</th>
                <th>Signature</th>
            </tr>
        </thead>
        <tbody>
            <!-- Contenu des lignes du tableau -->
        </tbody>
    </table>
</body>
</html>
