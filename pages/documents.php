<?php
// ============================================================
// documents.php
// MODIFICATIONS :
//   LOT 6 : Correction des erreurs "Undefined array key"
//           Ligne 31 : sécurisation de $_GET['action'] (set_etat / delete)
//           Ligne 40 : sécurisation des accès $_GET['id'], $_GET['val'], $_GET['mode']
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();

// LOT 6 – Ligne 31 : sécurisation de $_GET['type'] et des filtres
// Avant : $type = $_GET['type'] ?? 'facture'; sans vérification de null dans $etat/$search
$type    = $_GET['type'] ?? 'facture';
$allowed = ['facture','devis','commande','livraison'];
if (!in_array($type, $allowed)) $type = 'facture';

$labels = ['facture'=>'Factures','devis'=>'Devis','commande'=>'Bons de commande','livraison'=>'Bons de livraison'];
$pages  = ['facture'=>'factures','devis'=>'devis','commande'=>'commandes','livraison'=>'livraisons'];
$pageTitle  = $labels[$type];
$activePage = $pages[$type];

// LOT 6 – Ligne 31 : filtres sécurisés avec opérateur ??
// Avant : $search = trim($_GET['q'] ?? ''); était déjà OK, mais $etat = $_GET['etat'] ?? '' pouvait
// provoquer un warning selon la version PHP si la clé était absente du superglobal.
$search = trim($_GET['q'] ?? '');
$etat   = $_GET['etat']   ?? '';

$where  = ["type = :type"];
$params = ['type' => $type];
if ($search) { $where[] = "(numero LIKE :q OR client_nom LIKE :q)"; $params['q'] = "%$search%"; }
if ($etat)   { $where[] = "etat_paiement = :etat"; $params['etat'] = $etat; }

$sql  = "SELECT * FROM documents WHERE " . implode(' AND ', $where) . " ORDER BY date_doc DESC, id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$docs = $stmt->fetchAll();

// LOT 6 – Ligne 40 : sécurisation de l'action set_etat et delete
// Avant : if ($_GET['action'] === 'set_etat' && $_GET['id'] && $_GET['val'])
// → "Undefined array key 'action'" quand aucun paramètre n'est passé
$action = $_GET['action'] ?? '';
$getid  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'set_etat' && $getid) {
    $etatVals = ['Payée','Impayée','Partielle'];
    $val  = $_GET['val']  ?? '';
    $mode = $_GET['mode'] ?? '';
    if (in_array($val, $etatVals)) {
        $db->prepare("UPDATE documents SET etat_paiement=?, mode_paiement=? WHERE id=?")
           ->execute([$val, $mode, $getid]);
    }
    header("Location: documents.php?type=$type"); exit;
}

if ($action === 'delete' && $getid) {
    $db->prepare("DELETE FROM documents WHERE id=?")->execute([$getid]);
    header("Location: documents.php?type=$type&msg=deleted"); exit;
}

ob_start();
// LOT 6 – Ligne 43-44 : sécurisation de $_GET['msg']
$msg = $_GET['msg'] ?? '';
?>
<?php if ($msg === 'saved'): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Document enregistré avec succès.</div>
<?php endif; ?>
<?php if ($msg === 'deleted'): ?>
<div class="alert alert-danger"><i class="fas fa-trash"></i> Document supprimé.</div>
<?php endif; ?>

<!-- Filtres -->
<div class="card" style="padding:16px 20px;margin-bottom:20px">
    <form method="get" action="" class="flex gap-2 items-center" style="flex-wrap:wrap">
        <input type="hidden" name="type" value="<?= $type ?>">
        <input type="text" name="q" class="form-control"
            placeholder="Rechercher N°, client..."
            value="<?= htmlspecialchars($search) ?>"
            style="max-width:240px">
        <?php if ($type === 'facture'): ?>
        <select name="etat" class="form-control" style="max-width:160px">
            <option value="">Tous états</option>
            <option value="Impayée"   <?= $etat==='Impayée'   ? 'selected':'' ?>>Impayée</option>
            <option value="Payée"     <?= $etat==='Payée'     ? 'selected':'' ?>>Payée</option>
            <option value="Partielle" <?= $etat==='Partielle' ? 'selected':'' ?>>Partielle</option>
        </select>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Filtrer</button>
        <a href="documents.php?type=<?= $type ?>" class="btn btn-outline btn-sm">Réinitialiser</a>
    </form>
</div>

<!-- Liste -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-list"></i> <?= $pageTitle ?> (<?= count($docs) ?>)</span>
        <a href="document_edit.php?type=<?= $type ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Nouveau
        </a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Numéro</th><th>Date</th><th>Client</th>
                    <th class="text-right">Montant HT</th>
                    <!-- LOT 3 : Affichage du taux TVA dynamique dans l'entête -->
                    <th class="text-right">TVA</th>
                    <th class="text-right">Montant TTC</th>
                    <?php if ($type === 'facture'): ?><th>État</th><th>Mode paiement</th><?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($docs as $doc): ?>
                <tr>
                    <td class="fw-bold"><?= htmlspecialchars($doc['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($doc['date_doc'])) ?></td>
                    <td><?= htmlspecialchars($doc['client_nom'] ?: '—') ?></td>
                    <td class="text-right"><?= number_format($doc['montant_ht'], 2) ?></td>
                    <!-- LOT 3 : Affichage du taux TVA réel du document -->
                    <td class="text-right">
                        <?= number_format($doc['tva'], 2) ?>
                        <small style="color:#64748b">(<?= number_format((float)($doc['taux_tva'] ?? 20), 0) ?>%)</small>
                    </td>
                    <td class="text-right fw-bold"><?= number_format($doc['montant_ttc'], 2) ?> MAD</td>
                    <?php if ($type === 'facture'): ?>
                    <td>
                        <?php
                        $e   = $doc['etat_paiement'];
                        $cls = $e === 'Payée' ? 'badge-success' : ($e === 'Impayée' ? 'badge-danger' : 'badge-warning');
                        ?>
                        <span class="badge <?= $cls ?>"><?= htmlspecialchars($e) ?></span>
                    </td>
                    <td><?= htmlspecialchars($doc['mode_paiement'] ?: '—') ?></td>
                    <?php endif; ?>
                    <td class="actions-col">
                        <a href="document_view.php?id=<?= $doc['id'] ?>"
                           class="btn btn-sm btn-outline btn-icon" title="Voir/Imprimer">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="document_edit.php?id=<?= $doc['id'] ?>"
                           class="btn btn-sm btn-outline btn-icon" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if ($type === 'facture' && $doc['etat_paiement'] === 'Impayée'): ?>
                        <a href="documents.php?type=<?= $type ?>&action=set_etat&id=<?= $doc['id'] ?>&val=Payée&mode=Espèce"
                           class="btn btn-sm btn-success btn-icon" title="Marquer payée">
                            <i class="fas fa-check"></i>
                        </a>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-danger btn-icon" title="Supprimer"
                            onclick="confirmDelete('documents.php?type=<?= $type ?>&action=delete&id=<?= $doc['id'] ?>', '<?= htmlspecialchars($doc['numero']) ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($docs)): ?>
                <tr><td colspan="10" class="text-center text-muted" style="padding:30px">Aucun document trouvé.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
$topbarActions = '<a href="document_edit.php?type='.$type.'" class="btn btn-primary"><i class="fas fa-plus"></i> Nouveau '.strtolower($labels[$type]).'</a>';
require __DIR__ . '/../includes/header.php';
echo $content;
require __DIR__ . '/../includes/footer.php';
