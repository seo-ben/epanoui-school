<?php 
function nombreEnLettres($nombre) {
    $unites = array('', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf');
    $dixs = array('', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix');
    $particuliers = array(
        11 => 'onze',
        12 => 'douze',
        13 => 'treize',
        14 => 'quatorze',
        15 => 'quinze',
        16 => 'seize',
        71 => 'soixante-et-onze',
        72 => 'soixante-douze',
        73 => 'soixante-treize',
        74 => 'soixante-quatorze',
        75 => 'soixante-quinze',
        76 => 'soixante-seize',
        91 => 'quatre-vingt-onze',
        92 => 'quatre-vingt-douze',
        93 => 'quatre-vingt-treize',
        94 => 'quatre-vingt-quatorze',
        95 => 'quatre-vingt-quinze',
        96 => 'quatre-vingt-seize'
    );

    // Séparation de la partie entière et décimale
    $parties = explode('.', (string)$nombre);
    $partieEntiere = intval($parties[0]);
    $partieDecimale = isset($parties[1]) ? $parties[1] : null;

    // Conversion de la partie entière
    if ($partieEntiere === 0 && $partieDecimale === null) {
        return 'zéro';
    }

    if ($partieEntiere < 0) {
        return 'moins ' . nombreEnLettres(abs($partieEntiere));
    }

    $result = '';

    // Gestion des milliards
    if ($partieEntiere >= 1000000000) {
        $milliards = floor($partieEntiere / 1000000000);
        $result .= nombreEnLettres($milliards) . ' milliard' . ($milliards > 1 ? 's ' : ' ');
        $partieEntiere = $partieEntiere % 1000000000;
    }

    // Gestion des millions
    if ($partieEntiere >= 1000000) {
        $millions = floor($partieEntiere / 1000000);
        $result .= nombreEnLettres($millions) . ' million' . ($millions > 1 ? 's ' : ' ');
        $partieEntiere = $partieEntiere % 1000000;
    }

    // Gestion des milliers
    if ($partieEntiere >= 1000) {
        $milliers = floor($partieEntiere / 1000);
        if ($milliers == 1) {
            $result .= 'mille ';
        } else {
            $result .= nombreEnLettres($milliers) . ' mille ';
        }
        $partieEntiere = $partieEntiere % 1000;
    }

    // Gestion des centaines
    if ($partieEntiere >= 100) {
        $centaines = floor($partieEntiere / 100);
        if ($centaines == 1) {
            $result .= 'cent ';
        } else {
            $result .= $unites[$centaines] . ' cent ';
        }
        $partieEntiere = $partieEntiere % 100;
    }

    // Gestion des dizaines et unités
    if ($partieEntiere > 0) {
        if (isset($particuliers[$partieEntiere])) {
            $result .= $particuliers[$partieEntiere];
        } else {
            $dizaine = floor($partieEntiere / 10);
            $unite = $partieEntiere % 10;

            if ($dizaine > 0) {
                $result .= $dixs[$dizaine];
                if ($unite > 0) {
                    $result .= ($dizaine == 1 ? '-' : '-') . $unites[$unite];
                }
            } else {
                $result .= $unites[$unite];
            }
        }
    }

    // Ajout de la partie décimale si elle existe
    if ($partieDecimale !== null) {
        // Assurer que la partie décimale a toujours 2 chiffres
        $partieDecimale = str_pad($partieDecimale, 2, '0', STR_PAD_RIGHT);
        $partieDecimale = substr($partieDecimale, 0, 2);  // Limiter à 2 chiffres
        
        if ($result === '') {
            $result = 'zéro';
        }
        
        $result .= ' virgule ' . nombreEnLettres(intval($partieDecimale));
    }

    return trim($result);
}