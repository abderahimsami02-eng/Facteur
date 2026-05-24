<?php
// ============================================================
// pages/suivi_api.php — API AJAX CRUD pour le module Suivi
// Accepte : POST action=save|delete  GET action=list
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db = getDB();

$action = $_REQUEST['action'] ?? '';
$table  = $_REQUEST['table']  ?? '';

// Whitelist stricte des tables autorisées
$allowedTables = ['suivi_general', 'depenses', 'suivi_factures', 'khramz'];
if (!in_array($table, $allowedTables)) {
    echo json_encode(['ok' => false, 'msg' => 'Table invalide.']); exit;
}

// ──────────────────────────────────────────────────────────
// LISTE — GET ?action=list&table=X[&date_from=&date_to=&q=]
// ──────────────────────────────────────────────────────────
if ($action === 'list') {
    $where  = ['1=1'];
    $params = [];

    // Filtre plage de dates
    $dateCol = match($table) {
        'suivi_general'  => 'date_voyage',
        'depenses'       => 'date_depense',
        'suivi_factures' => 'date_facture',
        'khramz'         => 'date_operation',
    };
    if (!empty($_GET['date_from'])) {
        $where[] = "$dateCol >= :date_from";
        $params['date_from'] = $_GET['date_from'];
    }
    if (!empty($_GET['date_to'])) {
        $where[] = "$dateCol <= :date_to";
        $params['date_to'] = $_GET['date_to'];
    }

    // Filtre texte libre (client, matricule, projet selon table)
    $q = trim($_GET['q'] ?? '');
    if ($q) {
        $searchCols = match($table) {
            'suivi_general'  => ['client','designation','matricule','projet','demandeur'],
            'depenses'       => ['matricule','description','remarque'],
            'suivi_factures' => ['client','demandeur','num_facture','projet','description'],
            'khramz'         => ['camion','description','client'],
        };
        $orParts = array_map(fn($c) => "$c LIKE :q", $searchCols);
        $where[] = '(' . implode(' OR ', $orParts) . ')';
        $params['q'] = "%$q%";
    }

    $sql  = "SELECT * FROM `$table` WHERE " . implode(' AND ', $where)
          . " ORDER BY $dateCol ASC, id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Totaux colonnes numériques
    $totals = [];
    $numericCols = match($table) {
        'suivi_general'  => ['nb_voyage'],
        'depenses'       => ['avance','charge','gasoil','caisse'],
        'suivi_factures' => ['reste_a_livrer'],
        'khramz'         => ['voyage'],
    };
    foreach ($numericCols as $col) {
        $totals[$col] = array_sum(array_column($rows, $col));
    }

    echo json_encode(['ok' => true, 'data' => $rows, 'totals' => $totals, 'count' => count($rows)]);
    exit;
}

// ──────────────────────────────────────────────────────────
// SAVE — POST action=save (insert ou update si id fourni)
// ──────────────────────────────────────────────────────────
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);

    // Construction dynamique des colonnes/valeurs selon la table
    $fields = match($table) {
        'suivi_general' => [
            'date_voyage' => trim($_POST['date_voyage'] ?? ''),
            'nb_voyage'   => (float)($_POST['nb_voyage'] ?? 1),
            'client'      => trim($_POST['client'] ?? ''),
            'designation' => trim($_POST['designation'] ?? ''),
            'matricule'   => trim($_POST['matricule'] ?? ''),
            'projet'      => trim($_POST['projet'] ?? ''),
            'remarque'    => trim($_POST['remarque'] ?? '') ?: null,
            'demandeur'   => trim($_POST['demandeur'] ?? '') ?: null,
        ],
        'depenses' => [
            'date_depense' => trim($_POST['date_depense'] ?? ''),
            'matricule'    => trim($_POST['matricule'] ?? '') ?: null,
            'avance'       => strlen(trim($_POST['avance'] ?? '')) ? (float)$_POST['avance'] : null,
            'charge'       => strlen(trim($_POST['charge'] ?? '')) ? (float)$_POST['charge'] : null,
            'description'  => trim($_POST['description'] ?? ''),
            'remarque'     => trim($_POST['remarque'] ?? '') ?: null,
            'gasoil'       => strlen(trim($_POST['gasoil'] ?? '')) ? (float)$_POST['gasoil'] : null,
            'caisse'       => strlen(trim($_POST['caisse'] ?? '')) ? (float)$_POST['caisse'] : null,
        ],
        'suivi_factures' => [
            'date_facture'   => trim($_POST['date_facture'] ?? ''),
            'num_bc'         => trim($_POST['num_bc'] ?? '') ?: null,
            'client'         => trim($_POST['client'] ?? ''),
            'demandeur'      => trim($_POST['demandeur'] ?? ''),
            'num_facture'    => trim($_POST['num_facture'] ?? ''),
            'projet'         => trim($_POST['projet'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'qty_commandee'  => trim($_POST['qty_commandee'] ?? ''),
            'qty_livree'     => trim($_POST['qty_livree'] ?? ''),
            'reste_a_livrer' => (float)($_POST['reste_a_livrer'] ?? 0),
            'situation'      => trim($_POST['situation'] ?? ''),
        ],
        'khramz' => [
            'date_operation' => trim($_POST['date_operation'] ?? ''),
            'voyage'         => (int)($_POST['voyage'] ?? 1),
            'camion'         => trim($_POST['camion'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'client'         => trim($_POST['client'] ?? ''),
            'remarque'       => trim($_POST['remarque'] ?? '') ?: null,
        ],
    };

    // Validation date obligatoire
    $dateField = array_key_first($fields);
    if (empty($fields[$dateField])) {
        echo json_encode(['ok' => false, 'msg' => 'La date est obligatoire.']); exit;
    }

    try {
        if ($id) {
            // UPDATE
            $sets = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($fields)));
            $stmt = $db->prepare("UPDATE `$table` SET $sets WHERE id = :id");
            $fields['id'] = $id;
            $stmt->execute($fields);
            echo json_encode(['ok' => true, 'msg' => 'Ligne mise à jour.', 'id' => $id]);
        } else {
            // INSERT
            $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($fields)));
            $plh  = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
            $stmt = $db->prepare("INSERT INTO `$table` ($cols) VALUES ($plh)");
            $stmt->execute($fields);
            echo json_encode(['ok' => true, 'msg' => 'Ligne ajoutée.', 'id' => $db->lastInsertId()]);
        }
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Erreur BD : ' . $e->getMessage()]);
    }
    exit;
}

// ──────────────────────────────────────────────────────────
// CLEAR ALL — POST action=clear_all  (vider toute la table)
// ──────────────────────────────────────────────────────────
if ($action === 'clear_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Compte d'abord pour le message de retour
        $count = $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $db->exec("DELETE FROM `$table`");
        // Réinitialise l'auto-increment
        $db->exec("ALTER TABLE `$table` AUTO_INCREMENT = 1");
        echo json_encode([
            'ok'  => true,
            'msg' => "$count ligne(s) supprimée(s). La table \"$table\" est maintenant vide.",
        ]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// ──────────────────────────────────────────────────────────
// DELETE — POST action=delete&id=X
// ──────────────────────────────────────────────────────────
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID manquant.']); exit; }
    try {
        $db->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Ligne supprimée.']);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
