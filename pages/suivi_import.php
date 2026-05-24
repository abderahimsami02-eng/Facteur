<?php
// ============================================================
// suivi_import.php — Reçoit les lignes JSON de SheetJS
// SheetJS lit le fichier Excel côté navigateur et envoie
// les lignes en JSON. Ce script les insère en base MySQL.
// Aucune dépendance Composer / PhpSpreadsheet requise.
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db    = getDB();
$table = $_POST['table'] ?? '';

// Whitelist stricte
$allowedTables = ['suivi_general','depenses','suivi_factures','khramz'];
if (!in_array($table, $allowedTables)) {
    echo json_encode(['ok'=>false, 'msg'=>'Table invalide.']); exit;
}

// ── Réception des lignes JSON envoyées par SheetJS ──────────
$rawJson = $_POST['rows'] ?? '';
if (empty($rawJson)) {
    echo json_encode(['ok'=>false, 'msg'=>'Aucune donnée reçue. Vérifiez votre fichier Excel.']); exit;
}

$rows = json_decode($rawJson, true);
if (!is_array($rows) || empty($rows)) {
    echo json_encode(['ok'=>false, 'msg'=>'Format JSON invalide ou tableau vide.']); exit;
}

// ════════════════════════════════════════════════════════════
// MAPPING : clés JSON (en-têtes Excel) → colonnes MySQL
// Les clés viennent directement de sheet_to_json de SheetJS
// ════════════════════════════════════════════════════════════
$columnMaps = [
    'suivi_general' => [
        'DATE'         => 'date_voyage',
        'N°DE VOYAGE'  => 'nb_voyage',
        'N DE VOYAGE'  => 'nb_voyage',
        'N° VOYAGE'    => 'nb_voyage',
        'CLIENT'       => 'client',
        'DESIGNATION'  => 'designation',
        'DÉSIGNATION'  => 'designation',
        'MATRICULE'    => 'matricule',
        'PROJET'       => 'projet',
        'REMARQUE'     => 'remarque',
        'DEMANDEUR'    => 'demandeur',
    ],
    'depenses' => [
        'DATE'         => 'date_depense',
        'MATRICULE'    => 'matricule',
        'AVANCE'       => 'avance',
        'CHARGE'       => 'charge',
        'DESCRIPTION'  => 'description',
        'REMARQUE'     => 'remarque',
        'GASOIL'       => 'gasoil',
        'CAISSE'       => 'caisse',
    ],
    'suivi_factures' => [
        'DATE'           => 'date_facture',
        'N°BC'           => 'num_bc',
        'NBC'            => 'num_bc',
        'N° BC'          => 'num_bc',
        'CLIENT'         => 'client',
        'DEMANDEUR'      => 'demandeur',
        'N°F'            => 'num_facture',
        'NF'             => 'num_facture',
        'N° F'           => 'num_facture',
        'PROJET'         => 'projet',
        'DESCRIPTION'    => 'description',
        'QTY COMMANDEE'  => 'qty_commandee',
        'QTY COMMANDÉE'  => 'qty_commandee',
        'QTY LIVREE'     => 'qty_livree',
        'QTY LIVRÉE'     => 'qty_livree',
        'RESTE A LVR'    => 'reste_a_livrer',
        'RESTE A LIVRER' => 'reste_a_livrer',
        'SITUATION'      => 'situation',
    ],
    'khramz' => [
        'DATE'         => 'date_operation',
        'VOYAGE'       => 'voyage',
        'CAMION'       => 'camion',
        'DESCRIPTION'  => 'description',
        'CLIENT'       => 'client',
        'REMARQUE'     => 'remarque',
    ],
];
$map = $columnMaps[$table];

// ── Colonne de date principale (obligatoire par table) ──────
$dateDbCol = match($table) {
    'suivi_general'  => 'date_voyage',
    'depenses'       => 'date_depense',
    'suivi_factures' => 'date_facture',
    'khramz'         => 'date_operation',
};

// Colonnes numériques décimales
$numericCols = ['avance','charge','gasoil','caisse','nb_voyage','reste_a_livrer'];
// Colonnes entières
$intCols     = ['voyage'];
// Colonnes de date
$dateCols    = ['date_voyage','date_depense','date_facture','date_operation'];

// ════════════════════════════════════════════════════════════
// Convertit une valeur de date en YYYY-MM-DD
// SheetJS avec dateNF:'yyyy-mm-dd' envoie déjà "2025-01-17"
// Mais on gère aussi les formats alternatifs par sécurité
// ════════════════════════════════════════════════════════════
function toMysqlDate($val): ?string {
    if ($val === null || trim((string)$val) === '') return null;
    $v = trim((string)$val);

    // Déjà au format YYYY-MM-DD ✅
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;

    // Numéro série Excel (ex: 45658)
    if (is_numeric($v) && (int)$v > 1000 && (int)$v < 100000) {
        $days = (int)$v;
        if ($days >= 60) $days--; // Correction bug Lotus 1900
        $ts = mktime(0,0,0,1,1,1900) + ($days - 1) * 86400;
        return date('Y-m-d', $ts);
    }

    // Format M/D/YYYY (US)
    if (preg_match('#^(\d{1,2})[/\-](\d{1,2})[/\-](\d{2,4})$#', $v, $m)) {
        $y = strlen($m[3]) === 2 ? '20'.$m[3] : $m[3];
        if ((int)$m[1] > 12) return sprintf('%04d-%02d-%02d', $y, $m[2], $m[1]);
        return sprintf('%04d-%02d-%02d', $y, $m[1], $m[2]);
    }

    // Objet Date sérialisé en string (fallback)
    $ts = @strtotime($v);
    if ($ts && $ts > 0) return date('Y-m-d', $ts);

    return null;
}

// ════════════════════════════════════════════════════════════
// RÉSOLUTION DES CLÉS JSON → COLONNES MySQL
// Les clés JSON sont les en-têtes Excel (ex: "N°DE VOYAGE")
// ════════════════════════════════════════════════════════════

// Récupère les clés de la première ligne pour faire le mapping
$firstRow    = $rows[0];
$jsonKeys    = array_keys($firstRow); // ex: ["DATE","N°DE VOYAGE","CLIENT",...]
$resolvedMap = []; // dbCol => jsonKey

foreach ($jsonKeys as $jsonKey) {
    $keyUpper = strtoupper(trim(preg_replace('/\s+/', ' ', $jsonKey)));
    foreach ($map as $excelHeader => $dbCol) {
        if ($keyUpper === strtoupper($excelHeader)) {
            if (!isset($resolvedMap[$dbCol])) {
                $resolvedMap[$dbCol] = $jsonKey; // Premier match gagne
            }
        }
    }
}

if (empty($resolvedMap)) {
    $found = implode(' | ', array_slice($jsonKeys, 0, 8));
    echo json_encode(['ok'=>false,
        'msg'=>"Aucune colonne reconnue. Colonnes reçues : $found"]); exit;
}

if (!isset($resolvedMap[$dateDbCol])) {
    echo json_encode(['ok'=>false,
        'msg'=>"Colonne DATE non trouvée dans les données envoyées."]); exit;
}

// ════════════════════════════════════════════════════════════
// INSERTION EN TRANSACTION
// ════════════════════════════════════════════════════════════
$dbCols = array_keys($resolvedMap);
$cols   = implode(', ', array_map(fn($c) => "`$c`", $dbCols));
$plh    = implode(', ', array_map(fn($c) => ":$c", $dbCols));
$stmt   = $db->prepare("INSERT INTO `$table` ($cols) VALUES ($plh)");

$inserted  = 0;
$skipped   = 0;
$errorsLog = [];

$db->beginTransaction();
try {
    foreach ($rows as $lineNum => $row) {

        // Ignore les lignes entièrement vides
        $nonEmpty = array_filter(array_map('trim', array_map('strval', $row)));
        if (empty($nonEmpty)) { $skipped++; continue; }

        $values = [];
        $skip   = false;

        foreach ($resolvedMap as $dbCol => $jsonKey) {
            $raw = trim((string)($row[$jsonKey] ?? ''));

            if (in_array($dbCol, $dateCols)) {
                $val = toMysqlDate($raw);
                // Date obligatoire absente → ignore la ligne
                if ($val === null && $dbCol === $dateDbCol) {
                    $skip = true; break;
                }
            } elseif (in_array($dbCol, $numericCols)) {
                $cleaned = str_replace([' ', "\xc2\xa0", ','], ['', '', '.'], $raw);
                $val = ($cleaned !== '' && is_numeric($cleaned)) ? (float)$cleaned : null;
            } elseif (in_array($dbCol, $intCols)) {
                $val = $raw !== '' ? (int)$raw : 1;
            } else {
                $val = $raw !== '' ? $raw : null;
            }

            $values[$dbCol] = $val;
        }

        if ($skip) { $skipped++; continue; }

        try {
            $stmt->execute($values);
            $inserted++;
        } catch (\PDOException $e) {
            $errorsLog[] = "Ligne ".($lineNum+1)." : ".$e->getMessage();
            if (count($errorsLog) >= 5) break;
        }
    }

    $db->commit();

    $msg = "$inserted ligne(s) importée(s) avec succès.";
    if ($skipped > 0) $msg .= " ($skipped ignorée(s) : vides ou sans date).";

    echo json_encode([
        'ok'       => true,
        'msg'      => $msg,
        'inserted' => $inserted,
        'skipped'  => $skipped,
        'errors'   => $errorsLog,
    ]);

} catch (\Exception $e) {
    $db->rollBack();
    echo json_encode(['ok'=>false, 'msg'=>'Erreur transaction : '.$e->getMessage()]);
}
