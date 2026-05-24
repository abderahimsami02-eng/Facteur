<?php
// ============================================
// Configuration de la base de données
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_factures');
define('DB_USER', 'root');        // Modifier selon votre config
define('DB_PASS', '');            // Modifier selon votre config
define('DB_CHARSET', 'utf8mb4');
define('APP_NAME', 'Gestion des Factures');
define('TVA_RATE', 0.20);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="color:red;padding:20px;font-family:sans-serif;">
                <h2>Erreur de connexion à la base de données</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Vérifiez les paramètres dans <code>includes/config.php</code></p>
            </div>');
        }
    }
    return $pdo;
}

// Génération numéro automatique
function genererNumero(string $type): string {
    $db = getDB();
    $prefixes = ['devis' => 'D', 'commande' => 'C', 'livraison' => 'L', 'facture' => 'F'];
    $prefix = $prefixes[$type];
    $year  = date('Y');
    $month = date('m');
    $stmt  = $db->prepare("SELECT COUNT(*) FROM documents WHERE type = ? AND YEAR(date_doc) = ? AND MONTH(date_doc) = ?");
    $stmt->execute([$type, $year, $month]);
    $count = $stmt->fetchColumn() + 1;
    return sprintf('%s%s-%s-%04d', $prefix, $year, $month, $count);
}

function getEntreprise(): array {
    return getDB()->query("SELECT * FROM entreprise LIMIT 1")->fetch() ?: [];
}

// ✅ CORRECTION : nbToWords transformée en closure (use par valeur)
//    - Supprime le "global" qui causait "Undefined variable" en PHP 8
//    - Supprime la fonction nommée imbriquée qui causait "Cannot redeclare"
function montantEnLettres(float $montant): string {

    // Tableaux définis localement — plus besoin de global
    $unites = [
        '','un','deux','trois','quatre','cinq','six','sept','huit','neuf','dix',
        'onze','douze','treize','quatorze','quinze','seize','dix-sept','dix-huit','dix-neuf'
    ];
    $dizaines = [
        '','','vingt','trente','quarante','cinquante',
        'soixante','soixante','quatre-vingt','quatre-vingt'
    ];

    // Closure récursive avec use() — remplace la fonction nommée imbriquée
    $nbToWords = null;
    $nbToWords = function(int $n) use (&$nbToWords, $unites, $dizaines): string {
        if ($n === 0) return 'zéro';
        if ($n < 20)  return $unites[$n];
        if ($n < 100) {
            $d = intdiv($n, 10); $u = $n % 10;
            if ($d === 7 || $d === 9)
                return $dizaines[$d] . ($u > 0 ? '-' . $unites[$u + 10] : ($d === 7 ? '-dix' : ''));
            return $dizaines[$d] . ($u > 0 ? ($u === 1 && $d !== 8 ? '-et-un' : '-' . $unites[$u]) : ($d === 8 ? 's' : ''));
        }
        if ($n < 1000) {
            $c = intdiv($n, 100); $r = $n % 100;
            return ($c === 1 ? 'cent' : $unites[$c] . ' cent') . ($r > 0 ? ' ' . $nbToWords($r) : ($c > 1 ? 's' : ''));
        }
        if ($n < 1000000) {
            $m = intdiv($n, 1000); $r = $n % 1000;
            return ($m === 1 ? 'mille' : $nbToWords($m) . ' mille') . ($r > 0 ? ' ' . $nbToWords($r) : '');
        }
        return (string)$n;
    };

    // Fallback de sécurité si montant invalide
    if (!is_finite($montant) || $montant < 0) {
        return 'Montant non disponible.';
    }

    $entier   = (int)floor($montant);
    $centimes = (int)round(($montant - $entier) * 100);
    $result   = ucfirst($nbToWords($entier)) . ' Dirhams';
    if ($centimes > 0) $result .= ' et ' . $nbToWords($centimes) . ' Centimes';
    return $result . '.';
}