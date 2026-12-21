<?php
/**
 * Règles centralisées pour les mentions et appréciations des bulletins EPANOUÏ.
 * Utilisé par src/pdf.php, src/college.php et src/lycee.php.
 */

if (!function_exists('ep_est_fin_annee')) {
    function ep_est_fin_annee(?string $periodeNom): bool
    {
        $p = strtolower(trim((string)$periodeNom));
        return ($p === 'trimestre 3' || $p === 'semestre 3');
    }
}

if (!function_exists('ep_determiner_mention')) {
    function ep_determiner_mention(float $moyenne): string
    {
        if ($moyenne >= 16) return 'Très Bien';
        if ($moyenne >= 14) return 'Bien';
        if ($moyenne >= 12) return 'Assez Bien';
        if ($moyenne >= 10) return 'Passable';
        return 'Insuffisant';
    }
}

if (!function_exists('ep_get_appreciation_conseil')) {
    function ep_get_appreciation_conseil(string $mention): string
    {
        switch ($mention) {
            case 'Très Bien':
            case 'Excellent':
                return 'Excellent Travail';
            case 'Bien':
                return 'Bon Travail, Continue';
            case 'Assez Bien':
                return 'Assez Bien, Peut mieux faire';
            case 'Passable':
                return 'Tu peux faire mieux';
            default:
                return "Redouble d'effort";
        }
    }
}

if (!function_exists('ep_get_moyenne_annuelle')) {
    function ep_get_moyenne_annuelle(PDO $con, int $eleveId, int $anneeId): ?float
    {
        $stmt = $con->prepare("
            SELECT AVG(moyenne_generale)
            FROM bulletins
            WHERE eleve_id = ? AND annee_id = ? AND moyenne_generale > 0
        ");
        $stmt->execute([$eleveId, $anneeId]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null) ? (float)$val : null;
    }
}

if (!function_exists('ep_get_bulletin_appreciation')) {
    /**
     * Retourne la moyenne de référence, la mention et le conseil pour le bulletin.
     * En fin d'année (Trimestre 3 / Semestre 3), se base obligatoirement sur la moyenne annuelle.
     */
    function ep_get_bulletin_appreciation(PDO $con, int $eleveId, int $periodeId, int $anneeId, ?string $periodeNom): array
    {
        $isFinAnnee = ep_est_fin_annee($periodeNom);
        $moyenneRef = null;

        if ($isFinAnnee) {
            $moyenneRef = ep_get_moyenne_annuelle($con, $eleveId, $anneeId);
        } else {
            $stmt = $con->prepare("
                SELECT moyenne_generale
                FROM bulletins
                WHERE eleve_id = ? AND periode_id = ? AND annee_id = ? AND moyenne_generale > 0
                LIMIT 1
            ");
            $stmt->execute([$eleveId, $periodeId, $anneeId]);
            $val = $stmt->fetchColumn();
            if ($val !== false && $val !== null) {
                $moyenneRef = (float)$val;
            }
        }

        if ($moyenneRef === null) {
            return [
                'moyenne' => null,
                'mention' => 'Non disponible',
                'conseil' => '',
                'is_annuel' => $isFinAnnee,
            ];
        }

        $mention = ep_determiner_mention($moyenneRef);
        return [
            'moyenne' => $moyenneRef,
            'mention' => $mention,
            'conseil' => ep_get_appreciation_conseil($mention),
            'is_annuel' => $isFinAnnee,
        ];
    }
}

if (class_exists('FPDF') && !class_exists('EpanouiFPDF')) {
    class EpanouiFPDF extends \FPDF
    {
        public function RoundedRect($x, $y, $w, $h, $r, $style = '')
        {
            $k = $this->k;
            $hp = $this->h;
            if ($style == 'F') {
                $op = 'f';
            } elseif ($style == 'FD' || $style == 'DF') {
                $op = 'B';
            } else {
                $op = 'S';
            }
            $MyArc = 4 / 3 * (sqrt(2) - 1);
            $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
            $xc = $x + $w - $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
            $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
            $xc = $x + $w - $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
            $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
            $xc = $x + $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
            $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
            $xc = $x + $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
            $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
            $this->_out($op);
        }

        protected function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
        {
            $h = $this->h;
            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c ',
                $x1 * $this->k,
                ($h - $y1) * $this->k,
                $x2 * $this->k,
                ($h - $y2) * $this->k,
                $x3 * $this->k,
                ($h - $y3) * $this->k
            ));
        }
    }
}

if (class_exists('tFPDF') && !class_exists('EpanouiTFPDF')) {
    class EpanouiTFPDF extends \tFPDF
    {
        public function RoundedRect($x, $y, $w, $h, $r, $style = '')
        {
            $k = $this->k;
            $hp = $this->h;
            if ($style == 'F') {
                $op = 'f';
            } elseif ($style == 'FD' || $style == 'DF') {
                $op = 'B';
            } else {
                $op = 'S';
            }
            $MyArc = 4 / 3 * (sqrt(2) - 1);
            $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
            $xc = $x + $w - $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
            $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
            $xc = $x + $w - $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
            $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
            $xc = $x + $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
            $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
            $xc = $x + $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
            $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
            $this->_out($op);
        }

        protected function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
        {
            $h = $this->h;
            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c ',
                $x1 * $this->k,
                ($h - $y1) * $this->k,
                $x2 * $this->k,
                ($h - $y2) * $this->k,
                $x3 * $this->k,
                ($h - $y3) * $this->k
            ));
        }
    }
}
