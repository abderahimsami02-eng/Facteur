<?php
// ============================================================
// document_edit.php
// MODIFICATIONS :
//   LOT 1 : Champ ICE dans le formulaire + sauvegarde BDD
//   LOT 2 : Colonnes Unité + Qté séparées (select + number)
//   LOT 3 : Sélecteur TVA 10%/15%/20% + persistance taux_tva
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();
$id   = (int)($_GET['id'] ?? 0);
$type = $_GET['type'] ?? 'facture';
$allowed = ['facture','devis','commande','livraison'];
if (!in_array($type, $allowed)) $type = 'facture';

$labels = ['facture'=>'Facture','devis'=>'Devis','commande'=>'Bon de commande','livraison'=>'Bon de livraison'];
$pages  = ['facture'=>'factures','devis'=>'devis','commande'=>'commandes','livraison'=>'livraisons'];

$doc   = null;
$lines = [];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM documents WHERE id=?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch();

    $stmt2 = $db->prepare("SELECT * FROM lignes_document WHERE document_id=? ORDER BY id");
    $stmt2->execute([$id]);
    $lines = $stmt2->fetchAll();

    $type = $doc['type'] ?? $type;
}

$clients  = $db->query("SELECT * FROM clients ORDER BY nom")->fetchAll();
$produits = $db->query("SELECT * FROM produits ORDER BY designation")->fetchAll();
$pageTitle  = ($id ? 'Modifier' : 'Nouveau') . ' ' . $labels[$type];
$activePage = $pages[$type];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero     = trim($_POST['numero'] ?? '');
    $date_doc   = $_POST['date_doc'] ?? date('Y-m-d');
    $client_id  = (int)($_POST['client_id'] ?? 0) ?: null;
    $client_nom = trim($_POST['client_nom'] ?? '');
    $client_adr = trim($_POST['client_adresse'] ?? '');
    $client_tel = trim($_POST['client_telephone'] ?? '');
    // LOT 1 : récupération de l'ICE depuis le formulaire
    $client_ice = trim($_POST['client_ice'] ?? '');
    $etat       = $_POST['etat_paiement'] ?? 'Impayée';
    $mode       = trim($_POST['mode_paiement'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');
    $montant_ht = (float)($_POST['montant_ht'] ?? 0);

    // LOT 3 : récupération du taux TVA sélectionné (10, 15 ou 20)
    $taux_tva_raw = (float)($_POST['taux_tva'] ?? 20);
    $tauxAllowed  = [10, 15, 20];
    $taux_tva     = in_array($taux_tva_raw, $tauxAllowed) ? $taux_tva_raw : 20;

    // LOT 3 : calcul TVA avec le taux dynamique (plus de constante TVA_RATE)
    $tva         = round($montant_ht * ($taux_tva / 100), 2);
    $montant_ttc = round($montant_ht + $tva, 2);

    $rawLines  = $_POST['lines'] ?? [];
    $linesData = [];
    foreach ($rawLines as $l) {
        $des = trim($l['designation'] ?? '');
        if (!$des) continue;
        $prix   = (float)($l['prix'] ?? 0);
        $qty    = (float)($l['quantite'] ?? 1);
        // LOT 2 : récupération de l'unité depuis le formulaire
        $unite  = trim($l['unite'] ?? 'U');
        $linesData[] = [
            'reference'    => trim($l['reference'] ?? ''),
            'designation'  => $des,
            'unite'        => $unite,   // LOT 2
            'prix_unitaire'=> $prix,
            'quantite'     => $qty,
            'total'        => round($prix * $qty, 2)
        ];
    }

    if (!$numero) $errors[] = "Le numéro de document est requis.";
    if (empty($linesData)) $errors[] = "Ajoutez au moins une ligne.";

    if (empty($errors)) {
        try {
            if ($id) {
                // LOT 1+3 : ajout client_ice et taux_tva dans l'UPDATE
                $db->prepare("UPDATE documents SET numero=?,date_doc=?,client_id=?,client_nom=?,client_adresse=?,client_telephone=?,client_ice=?,montant_ht=?,tva=?,taux_tva=?,montant_ttc=?,etat_paiement=?,mode_paiement=?,notes=? WHERE id=?")
                   ->execute([$numero,$date_doc,$client_id,$client_nom,$client_adr,$client_tel,$client_ice,$montant_ht,$tva,$taux_tva,$montant_ttc,$etat,$mode,$notes,$id]);
                $db->prepare("DELETE FROM lignes_document WHERE document_id=?")->execute([$id]);
            } else {
                // LOT 1+3 : ajout client_ice et taux_tva dans l'INSERT
                $db->prepare("INSERT INTO documents (numero,type,date_doc,client_id,client_nom,client_adresse,client_telephone,client_ice,montant_ht,tva,taux_tva,montant_ttc,etat_paiement,mode_paiement,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                   ->execute([$numero,$type,$date_doc,$client_id,$client_nom,$client_adr,$client_tel,$client_ice,$montant_ht,$tva,$taux_tva,$montant_ttc,$etat,$mode,$notes]);
                $id = $db->lastInsertId();
            }

            // LOT 2 : INSERT avec le champ unite
            $ins = $db->prepare("INSERT INTO lignes_document (document_id,reference,designation,unite,prix_unitaire,quantite,total) VALUES (?,?,?,?,?,?,?)");
            foreach ($linesData as $l) {
                $ins->execute([$id,$l['reference'],$l['designation'],$l['unite'],$l['prix_unitaire'],$l['quantite'],$l['total']]);
            }

            header("Location: documents.php?type=$type&msg=saved"); exit;

        } catch (PDOException $e) {
            $errors[] = "Erreur DB: " . $e->getMessage();
        }
    }
}

$defaultNumero  = $doc['numero'] ?? genererNumero($type);
$defaultDate    = $doc['date_doc'] ?? date('Y-m-d');
// LOT 3 : taux TVA par défaut = valeur enregistrée ou 20%
$defaultTauxTva = (float)($doc['taux_tva'] ?? 20);
$productsJson   = json_encode($produits);

ob_start();
?>
<?php foreach ($errors as $e): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="post" action="">
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-info-circle"></i> Informations générales</span>
    </div>
    <div class="form-grid">
        <div class="form-group">
            <label class="form-label">N° Document *</label>
            <input type="text" name="numero" class="form-control"
                value="<?= htmlspecialchars($defaultNumero) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Date *</label>
            <input type="date" name="date_doc" class="form-control"
                value="<?= htmlspecialchars($defaultDate) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Client (liste)</label>
            <select name="client_id" class="form-control" onchange="fillClient(this)">
                <option value="">-- Sélectionner --</option>
                <?php foreach ($clients as $c): ?>
                <option value="<?= $c['id'] ?>"
                    data-nom="<?= htmlspecialchars($c['nom']) ?>"
                    data-adresse="<?= htmlspecialchars($c['adresse']) ?>"
                    data-telephone="<?= htmlspecialchars($c['telephone']) ?>"
                    data-ice="<?= htmlspecialchars($c['ice'] ?? '') ?>"<!-- LOT 1 -->
                    <?= ($doc['client_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nom']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Nom client</label>
            <input type="text" name="client_nom" id="client_nom" class="form-control"
                value="<?= htmlspecialchars($doc['client_nom'] ?? '') ?>"
                placeholder="Ou saisir manuellement">
        </div>
        <div class="form-group">
            <label class="form-label">Adresse client</label>
            <input type="text" name="client_adresse" id="client_adresse" class="form-control"
                value="<?= htmlspecialchars($doc['client_adresse'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Téléphone client</label>
            <input type="text" name="client_telephone" id="client_telephone" class="form-control"
                value="<?= htmlspecialchars($doc['client_telephone'] ?? '') ?>">
        </div>

        <!-- LOT 1 : Champ ICE Client dans le bloc "Informations générales" -->
        <div class="form-group">
            <label class="form-label">
                ICE Client
                <span style="font-size:10px;color:#64748b;font-weight:400">(Identifiant Commun de l'Entreprise)</span>
            </label>
            <input type="text" name="client_ice" id="client_ice" class="form-control"
                value="<?= htmlspecialchars($doc['client_ice'] ?? '') ?>"
                placeholder="Ex : 002212345600023"
                maxlength="20"
                style="font-family:monospace">
        </div>

        <?php if ($type === 'facture'): ?>
        <div class="form-group">
            <label class="form-label">État de paiement</label>
            <select name="etat_paiement" class="form-control">
                <?php foreach (['Impayée','Payée','Partielle'] as $ev): ?>
                <option value="<?= $ev ?>" <?= ($doc['etat_paiement'] ?? 'Impayée') === $ev ? 'selected' : '' ?>>
                    <?= $ev ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Mode de paiement</label>
            <select name="mode_paiement" class="form-control">
                <option value="">--</option>
                <?php foreach (['Espèce','Chèque','Virement','Traite'] as $mv): ?>
                <option value="<?= $mv ?>" <?= ($doc['mode_paiement'] ?? '') === $mv ? 'selected' : '' ?>>
                    <?= $mv ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Lignes du document -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-list-ul"></i> Lignes</span>
        <button type="button" class="btn btn-outline btn-sm" onclick="addLine('lines-table', products)">
            <i class="fas fa-plus"></i> Ajouter une ligne
        </button>
    </div>
    <div class="table-wrapper">
        <table class="lines-table" id="lines-table">
            <thead>
                <tr>
                    <th style="width:120px">Produit</th>
                    <th style="width:100px">Référence</th>
                    <!-- LOT 4 : colonne Désignation avec protection overflow -->
                    <th style="min-width:160px">Désignation</th>
                    <th style="width:110px">Prix unit.</th>
                    <!-- LOT 2 : Colonnes Unité et Qté séparées -->
                    <th style="width:90px">Unité</th>
                    <th style="width:80px">Qté</th>
                    <th style="width:110px">Total</th>
                    <th style="width:40px"></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lines as $i => $l): ?>
                <?php $idx = $i + 1; ?>
                <tr>
                    <td><select class="form-control form-control-sm" disabled><option>—</option></select></td>
                    <td>
                        <input type="text" class="form-control form-control-sm"
                            name="lines[<?=$idx?>][reference]"
                            value="<?= htmlspecialchars($l['reference']) ?>">
                    </td>
                    <!-- LOT 4 : CSS word-break sur la désignation -->
                    <td style="word-wrap:break-word;word-break:break-all;white-space:normal;max-width:200px">
                        <input type="text" class="form-control form-control-sm"
                            name="lines[<?=$idx?>][designation]"
                            id="des_<?=$idx?>"
                            value="<?= htmlspecialchars($l['designation']) ?>" required>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm"
                            name="lines[<?=$idx?>][prix]"
                            id="prix_<?=$idx?>"
                            value="<?= $l['prix_unitaire'] ?>"
                            oninput="calcLine(<?=$idx?>)">
                    </td>
                    <!-- LOT 2 : Sélecteur d'unité de mesure -->
                    <td>
                        <select class="form-control form-control-sm"
                            name="lines[<?=$idx?>][unite]"
                            id="unite_<?=$idx?>"
                            onchange="calcLine(<?=$idx?>)">
                            <?php foreach (['U','Kg','Pièce','m²','m³','L','T','Forfait','Heure','Jour'] as $u): ?>
                            <option value="<?= $u ?>" <?= ($l['unite'] ?? 'U') === $u ? 'selected' : '' ?>>
                                <?= $u ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <!-- LOT 2 : Input Qté de type number -->
                    <td>
                        <input type="number" step="0.001" min="0" class="form-control form-control-sm"
                            name="lines[<?=$idx?>][quantite]"
                            id="qty_<?=$idx?>"
                            value="<?= $l['quantite'] ?>"
                            oninput="calcLine(<?=$idx?>)">
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm"
                            name="lines[<?=$idx?>][total]"
                            id="tot_<?=$idx?>"
                            value="<?= $l['total'] ?>" readonly>
                    </td>
                    <td>
                        <button type="button" class="remove-line"
                            onclick="this.closest('tr').remove(); calcTotals()">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <script>lineCount=<?=$idx?>;</script>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Totaux avec sélecteur TVA (LOT 3) -->
    <div style="display:flex;justify-content:flex-end;margin-top:16px">
        <table style="width:320px;border-collapse:collapse">
            <tr>
                <td style="padding:6px 12px;color:#64748b">Montant HT :</td>
                <td style="padding:6px 12px;text-align:right;font-weight:700" id="total-ht">—</td>
            </tr>
            <tr>
                <!-- LOT 3 : Sélecteur TVA interactif à la place du texte statique "TVA 20%" -->
                <td style="padding:6px 12px;color:#64748b">
                    <label style="margin:0;display:flex;align-items:center;gap:6px">
                        TVA
                        <select name="taux_tva" id="taux-tva-select"
                            class="form-control form-control-sm"
                            style="width:70px;display:inline-block"
                            onchange="calcTotals()">
                            <option value="10" <?= $defaultTauxTva == 10 ? 'selected':'' ?>>10%</option>
                            <option value="15" <?= $defaultTauxTva == 15 ? 'selected':'' ?>>15%</option>
                            <option value="20" <?= $defaultTauxTva == 20 ? 'selected':'' ?>>20%</option>
                        </select>
                        :
                    </label>
                </td>
                <td style="padding:6px 12px;text-align:right" id="total-tva">—</td>
            </tr>
            <tr style="background:#1e40af;color:#fff">
                <td style="padding:10px 12px;font-weight:700">Total TTC :</td>
                <td style="padding:10px 12px;text-align:right;font-weight:700;font-size:16px" id="total-ttc">—</td>
            </tr>
        </table>
    </div>

    <input type="hidden" name="montant_ht"  id="hidden-ht"  value="<?= $doc['montant_ht'] ?? 0 ?>">
    <input type="hidden" name="montant_ttc" id="hidden-ttc" value="<?= $doc['montant_ttc'] ?? 0 ?>">
</div>

<!-- Notes -->
<div class="card">
    <div class="form-group">
        <label class="form-label">Notes / Remarques</label>
        <textarea name="notes" class="form-control" rows="3"
            placeholder="Notes internes ou conditions..."><?= htmlspecialchars($doc['notes'] ?? '') ?></textarea>
    </div>
</div>

<!-- Boutons de soumission -->
<div class="flex gap-2" style="justify-content:flex-end;margin-top:8px">
    <a href="documents.php?type=<?= $type ?>" class="btn btn-outline">
        <i class="fas fa-times"></i> Annuler
    </a>
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Enregistrer
    </button>
</div>
</form>

<script>
const products = <?= $productsJson ?>;

// LOT 1 : fillClient() enrichi avec le champ ICE
function fillClient(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('client_nom').value       = opt.dataset.nom       || '';
    document.getElementById('client_adresse').value   = opt.dataset.adresse   || '';
    document.getElementById('client_telephone').value = opt.dataset.telephone || '';
    // LOT 1 : auto-remplissage de l'ICE depuis data-ice du client
    const iceField = document.getElementById('client_ice');
    if (iceField) iceField.value = opt.dataset.ice || '';
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    <?php foreach ($lines as $i => $l): ?>
    calcLine(<?= $i+1 ?>);
    <?php endforeach; ?>
    calcTotals();
    <?php if (empty($lines)): ?>
    addLine('lines-table', products);
    <?php endif; ?>
});
</script>

<?php
$content = ob_get_clean();
$topbarActions = '<a href="documents.php?type='.$type.'" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>';
require __DIR__ . '/../includes/header.php';
echo $content;
require __DIR__ . '/../includes/footer.php';
