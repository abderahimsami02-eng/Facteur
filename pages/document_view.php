<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ../index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM documents WHERE id=?");
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) { echo '<p>Document introuvable.</p>'; exit; }

$stmt2 = $db->prepare("SELECT * FROM lignes_document WHERE document_id=? ORDER BY id");
$stmt2->execute([$id]);
$lines = $stmt2->fetchAll();

$entreprise = getEntreprise();

/* ── Logo en Base64 (compatible PDF + localhost) ── */
$logoBase64 = '';
$logoMime   = 'image/jpeg';
if (!empty($entreprise['logo_path'])) {
    $absPath = __DIR__ . '/../' . ltrim($entreprise['logo_path'], '/');
    if (file_exists($absPath)) {
        $logoBase64 = base64_encode(file_get_contents($absPath));
        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $logoMime = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
    }
}

$typeLabels = ['facture'=>'FACTURE','devis'=>'DEVIS','commande'=>'BON DE COMMANDE','livraison'=>'BON DE LIVRAISON'];
$label      = $typeLabels[$doc['type']] ?? strtoupper($doc['type']);
$pages      = ['facture'=>'factures','devis'=>'devis','commande'=>'commandes','livraison'=>'livraisons'];
$pageTitle  = $label . ' ' . $doc['numero'];
$activePage = $pages[$doc['type']];

/* ── Taux TVA ── */
$tauxTva  = (float)($doc['taux_tva'] ?? 20);
$labelTva = 'TVA ' . number_format($tauxTva, 0) . '% :';

/* ── Lignes remplissage : le tableau affiche toujours 14 lignes minimum ── */
$totalRows   = 14;
$filledRows  = count($lines);
$emptyRows   = max(0, $totalRows - $filledRows);

ob_start();
?>

<!-- ══════════════════════════════════════════════════
     BOUTONS NO-PRINT (hors impression)
════════════════════════════════════════════════════ -->
<div class="no-print" style="margin-bottom:14px">
    <a href="documents.php?type=<?= $doc['type'] ?>" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Retour
    </a>
    <a href="document_edit.php?id=<?= $doc['id'] ?>" class="btn btn-outline" style="margin-left:8px">
        <i class="fas fa-edit"></i> Modifier
    </a>
    <button class="btn btn-primary" style="margin-left:8px" onclick="window.print()">
        <i class="fas fa-print"></i> Imprimer / PDF
    </button>
</div>

<!-- ══════════════════════════════════════════════════
     CSS — TOUT INLINE, ZERO FLEXBOX/GRID
     Compatible DomPDF / wkhtmltopdf / impression navigateur
════════════════════════════════════════════════════ -->
<style>

/* ── Reset impression ── */
@media print {
    .no-print, .sidebar, .topbar,
    .main-content > *:not(.content-area) { display: none !important; }
    body, .app-layout, .main-content, .content-area {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .inv-page {
        width: 100% !important;
        box-shadow: none !important;
        margin: 0 !important;
    }
    @page { size: A4 portrait; margin: 0; }
}

/* ══════════════════════════════
   PAGE PRINCIPALE
══════════════════════════════ */
.inv-page {
    width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    background: #ffffff;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 10.5px;
    color: #1a1a2e;
    box-shadow: 0 4px 30px rgba(0,0,0,.12);
    /* Bordure verticale bleu marine gauche — simulée par border-left */
    border-left: 7px solid #0f3057;
    box-sizing: border-box;
    position: relative;
}

/* Wrapper interne avec padding */
.inv-inner {
    padding: 12mm 12mm 32mm 10mm;
}

/* ══════════════════════════════
   EN-TÊTE
══════════════════════════════ */
.inv-header-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 8mm;
    border-bottom: 2.5px solid #0f3057;
    padding-bottom: 5mm;
}
.inv-header-table td {
    padding: 0 0 5mm 0;
    vertical-align: bottom;
}
.inv-header-logo img {
    max-width: 160px;
    max-height: 65px;
}
.inv-header-logo-text {
    font-size: 28px;
    font-weight: 900;
    color: #0f3057;
    letter-spacing: 2px;
    line-height: 1;
}
.inv-header-logo-sub {
    font-size: 11px;
    color: #0f3057;
    letter-spacing: 4px;
    text-transform: lowercase;
    margin-top: 3px;
}
.inv-header-title {
    font-size: 30px;
    font-weight: 900;
    color: #0f3057;
    text-align: right;
    letter-spacing: 1.5px;
}
.inv-header-subtitle {
    font-size: 11px;
    color: #5a7a99;
    text-align: right;
    letter-spacing: .5px;
    margin-top: 4px;
}

/* ══════════════════════════════
   BLOC INFO (DATE/N° | CLIENT)
══════════════════════════════ */
.inv-info-outer {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 7mm;
}
.inv-info-outer > tbody > tr > td {
    width: 50%;
    vertical-align: top;
    padding: 0;
}
.inv-info-outer > tbody > tr > td:first-child {
    padding-right: 4mm;
}
.inv-info-inner {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #c5cfe0;
    font-size: 10px;
}
.inv-info-inner th {
    background: #0f3057;
    color: #ffffff;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
    padding: 5px 9px;
    text-align: left;
}
.inv-info-inner td.lbl {
    background: #e8eef5;
    color: #0f3057;
    font-weight: 700;
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: .5px;
    padding: 4px 9px;
    width: 35%;
    border-right: 1px solid #c5cfe0;
    border-bottom: 1px solid #e0e7ef;
    white-space: nowrap;
}
.inv-info-inner td.val {
    padding: 4px 9px;
    border-bottom: 1px solid #e0e7ef;
    color: #1a1a2e;
    font-size: 10px;
    word-break: break-word;
}
.inv-info-inner tr:last-child td { border-bottom: none; }
.inv-info-inner td.val.bold { font-weight: 700; color: #0f3057; font-size: 11px; }
.inv-info-inner td.val.mono { font-family: 'Courier New', monospace; font-size: 10px; }

/* ══════════════════════════════
   TABLEAU DES ARTICLES
══════════════════════════════ */
.inv-lines-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 0;
    table-layout: fixed;
    /* Bordure basse du tableau pour le "fermer" visuellement */
    border-bottom: 2px solid #0f3057;
}

/* En-tête du tableau */
.inv-lines-table thead tr {
    background: #0f3057;
}
.inv-lines-table thead th {
    color: #ffffff;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
    padding: 7px 7px;
    border: 1px solid #0f3057;
    text-align: center;
}
.inv-lines-table thead th.th-des { text-align: left; }

/* Largeurs colonnes (table-layout: fixed) */
.col-ref   { width: 13%; }
.col-des   { width: 35%; }
.col-unite { width:  9%; }
.col-prix  { width: 14%; }
.col-qte   { width:  9%; }
.col-total { width: 14%; }

/* Corps du tableau — lignes remplies */
.inv-lines-table tbody td {
    border: 1px solid #d5dce8;
    padding: 5px 7px;
    font-size: 10px;
    vertical-align: top;
    height: 18px;
    /* LOT 4 : protection overflow désignation */
    word-wrap: break-word;
    word-break: break-word;
    white-space: normal;
    overflow-wrap: anywhere;
}
.inv-lines-table tbody tr:nth-child(odd)  td { background: #f7f9fc; }
.inv-lines-table tbody tr:nth-child(even) td { background: #ffffff; }

/* Lignes de remplissage (filigrane) */
.inv-lines-table tbody tr.filler-row td {
    background: #f7f9fc;
    border-color: #e4eaf3;
    color: transparent; /* cellules vides invisibles */
    height: 16px;
}
.inv-lines-table tbody tr:nth-child(even).filler-row td {
    background: #ffffff;
}

/* Alignements colonnes */
.td-ref   { text-align: left;   font-size: 9.5px; color: #5a6a80; }
.td-des   { text-align: left;   font-weight: 500; }
.td-unite { text-align: center; font-size: 10px; color: #3a4a60; }
.td-prix  { text-align: right;  font-size: 10px; }
.td-qte   { text-align: center; font-size: 10px; font-weight: 600; }
.td-total { text-align: right;  font-weight: 700; font-size: 10.5px; color: #0f3057; }

/* ══════════════════════════════
   BLOC TOTAUX + CLÔTURE
══════════════════════════════ */
.inv-bottom-outer {
    width: 100%;
    border-collapse: collapse;
    margin-top: 5mm;
}
.inv-bottom-outer > tbody > tr > td {
    vertical-align: top;
    padding: 0;
}
/* Colonne gauche : arretée + mode paiement */
.inv-bottom-left  { width: 56%; padding-right: 5mm !important; }
/* Colonne droite : totaux */
.inv-bottom-right { width: 44%; }

/* Zone clôture (lettres + mode paiement) */
.inv-arretee {
    font-size: 10px;
    font-style: italic;
    color: #2a3a50;
    line-height: 1.6;
    padding: 8px 10px;
    border: 1px solid #c5cfe0;
    border-radius: 3px;
    background: #f7f9fc;
    margin-bottom: 6px;
}
.inv-arretee strong { font-style: normal; color: #0f3057; }

.inv-mode-paiement {
    font-size: 10.5px;
    color: #1a1a2e;
    padding: 7px 10px;
    border: 1.5px solid #0f3057;
    border-radius: 3px;
    background: #eef2f8;
}
.inv-mode-paiement strong { color: #0f3057; font-weight: 700; }

/* Tableau des totaux */
.inv-totals-table {
    width: 100%;
    border-collapse: collapse;
    /* Bordure extérieure qui ferme tout le tableau des totaux */
    border: 2px solid #0f3057;
}
.inv-totals-table td {
    border: 1px solid #c5cfe0;
    padding: 6px 10px;
    font-size: 10.5px;
}
.inv-totals-table td.tot-lbl {
    background: #e8eef5;
    color: #0f3057;
    font-weight: 700;
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: .4px;
    width: 58%;
    padding: 5px 8px;
    white-space: nowrap;
}
.inv-totals-table td.tot-val {
    text-align: right;
    font-weight: 700;
    color: #1a1a2e;
    width: 42%;
    padding: 5px 8px;
}
/* Ligne TTC bleue */
.inv-totals-table tr.row-ttc td {
    background: #0f3057;
    color: #ffffff;
    font-weight: 900;
    font-size: 11px;
    border-color: #0f3057;
    border-bottom: 3px solid #0f3057;  /* ferme visuellement le bas du tableau */
    padding: 9px 8px;
    white-space: nowrap;
}
.inv-totals-table tr.row-ttc td.tot-val { color: #ffffff; font-size: 12px; }

/* ══════════════════════════════
   PIED DE PAGE — BANDEAU BLEU
══════════════════════════════ */
.inv-footer {
    position: absolute;
    bottom: 0;
    left: 0;       /* inclut la bordure gauche */
    right: 0;
    background: #0f3057;
    color: #ffffff;
    text-align: center;
    padding: 10px 14px;
    font-size: 8.5px;
    line-height: 1.7;
    box-sizing: border-box;
}
.inv-footer .ft-name {
    font-size: 11px;
    font-weight: 900;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 2px;
}
.inv-footer .ft-sep {
    color: #7aadd4;
    margin: 0 5px;
}
.inv-footer .ft-row {
    color: #c8dff0;
    font-size: 8px;
    letter-spacing: .3px;
}
</style>

<!-- ══════════════════════════════════════════════════
     DOCUMENT A4
════════════════════════════════════════════════════ -->
<div class="inv-page">
<div class="inv-inner">

    <!-- ═══════════════════════════════════════
         1. EN-TÊTE : Logo gauche | Titre droit
    ══════════════════════════════════════════ -->
    <table class="inv-header-table">
        <tbody>
            <tr>
                <!-- Logo ou texte fallback -->
                <td class="inv-header-logo" style="width:50%">
                    <?php if ($logoBase64): ?>
                        <img src="data:<?= $logoMime ?>;base64,<?= $logoBase64 ?>"
                             alt="<?= htmlspecialchars($entreprise['nom'] ?? '') ?>">
                    <?php else: ?>
                        <div class="inv-header-logo-text">
                            <?= htmlspecialchars(strtoupper(substr($entreprise['nom'] ?? 'SWV', 0, 3))) ?>
                        </div>
                        <div class="inv-header-logo-sub">transport</div>
                    <?php endif; ?>
                </td>
                <!-- Titre document -->
                <td style="width:50%">
                    <div class="inv-header-title"><?= htmlspecialchars($label) ?></div>
                    <div class="inv-header-subtitle">
                        N° <?= htmlspecialchars($doc['numero']) ?>
                        &nbsp;&bull;&nbsp;
                        <?= date('d/m/Y', strtotime($doc['date_doc'])) ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- ═══════════════════════════════════════
         2. BLOCS INFO : Date/N° | Client + ICE
    ══════════════════════════════════════════ -->
    <table class="inv-info-outer">
        <tbody>
            <tr>
                <!-- Bloc gauche : Infos document -->
                <td style="width:50%;padding-right:4mm;vertical-align:top">
                    <table class="inv-info-inner">
                        <thead>
                            <tr><th colspan="2">Informations du document</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="lbl">Type</td>
                                <td class="val"><?= htmlspecialchars($label) ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Numéro</td>
                                <td class="val bold"><?= htmlspecialchars($doc['numero']) ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Date</td>
                                <td class="val"><?= date('d/m/Y', strtotime($doc['date_doc'])) ?></td>
                            </tr>
                            <?php if (!empty($doc['etat_paiement'])): ?>
                            <tr>
                                <td class="lbl">État</td>
                                <td class="val">
                                    <?php
                                    $e   = $doc['etat_paiement'];
                                    $col = $e === 'Payée' ? '#16a34a' : ($e === 'Impayée' ? '#dc2626' : '#d97706');
                                    ?>
                                    <span style="color:<?= $col ?>;font-weight:700"><?= htmlspecialchars($e) ?></span>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($entreprise['nom'])): ?>
                            <tr>
                                <td class="lbl">Émetteur</td>
                                <td class="val"><?= htmlspecialchars($entreprise['nom']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($entreprise['ice'])): ?>
                            <tr>
                                <td class="lbl">ICE Émetteur</td>
                                <td class="val mono"><?= htmlspecialchars($entreprise['ice']) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </td>

                <!-- Bloc droit : Client + ICE -->
                <td style="width:50%;vertical-align:top">
                    <table class="inv-info-inner">
                        <thead>
                            <tr><th colspan="2">Informations client</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="lbl">Nom</td>
                                <td class="val bold"><?= htmlspecialchars($doc['client_nom'] ?? '—') ?></td>
                            </tr>
                            <?php if (!empty($doc['client_adresse'])): ?>
                            <tr>
                                <td class="lbl">Adresse</td>
                                <td class="val"><?= nl2br(htmlspecialchars($doc['client_adresse'])) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($doc['client_telephone'])): ?>
                            <tr>
                                <td class="lbl">Téléphone</td>
                                <td class="val"><?= htmlspecialchars($doc['client_telephone']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <!-- ICE CLIENT — LOT 1 -->
                            <?php if (!empty($doc['client_ice'])): ?>
                            <tr>
                                <td class="lbl">ICE</td>
                                <td class="val mono"><?= htmlspecialchars($doc['client_ice']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (empty($doc['client_adresse']) && empty($doc['client_telephone']) && empty($doc['client_ice'])): ?>
                            <tr>
                                <td class="val" colspan="2" style="color:#94a3b8;font-style:italic">
                                    Aucune information complémentaire.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- ═══════════════════════════════════════
         3. TABLEAU DES ARTICLES
    ══════════════════════════════════════════ -->
    <table class="inv-lines-table">
        <colgroup>
            <col class="col-ref">
            <col class="col-des">
            <col class="col-unite">
            <col class="col-prix">
            <col class="col-qte">
            <col class="col-total">
        </colgroup>
        <thead>
            <tr>
                <th class="col-ref">Référence</th>
                <th class="col-des th-des">Désignation</th>
                <th class="col-unite">Unité</th>
                <th class="col-prix">Prix U. (DH)</th>
                <th class="col-qte">Qté</th>
                <th class="col-total">Total HT (DH)</th>
            </tr>
        </thead>
        <tbody>
            <!-- Lignes remplies -->
            <?php foreach ($lines as $l): ?>
            <tr>
                <td class="td-ref"><?= htmlspecialchars($l['reference'] ?? '') ?></td>
                <td class="td-des"><?= nl2br(htmlspecialchars($l['designation'])) ?></td>
                <td class="td-unite"><?= htmlspecialchars($l['unite'] ?? 'U') ?></td>
                <td class="td-prix"><?= $l['prix_unitaire'] > 0 ? number_format((float)$l['prix_unitaire'], 2, ',', ' ') : '—' ?></td>
                <td class="td-qte"><?= number_format((float)$l['quantite'], 2, ',', ' ') ?></td>
                <td class="td-total"><?= $l['total'] > 0 ? number_format((float)$l['total'], 2, ',', ' ') : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            <!-- Lignes de remplissage (filigrane grille) -->
            <?php for ($i = 0; $i < $emptyRows; $i++): ?>
            <tr class="filler-row">
                <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <!-- ═══════════════════════════════════════
         4. ZONE BASSE : Clôture | Totaux
    ══════════════════════════════════════════ -->
    <table class="inv-bottom-outer">
        <tbody>
            <tr>
                <!-- Colonne gauche : arrêtée + mode paiement -->
                <td class="inv-bottom-left">

                    <?php if ($doc['type'] === 'facture'): ?>
                    <!-- Somme en toutes lettres -->
                    <div class="inv-arretee">
                        Arrêtée la présente facture à la somme de :<br>
                        <strong><?= montantEnLettres((float)$doc['montant_ttc']) ?></strong>
                    </div>
                    <?php endif; ?>

                    <!-- Mode de paiement -->
                    <?php if (!empty($doc['mode_paiement'])): ?>
                    <div class="inv-mode-paiement">
                        <strong>Mode de paiement :</strong>
                        <?= htmlspecialchars($doc['mode_paiement']) ?>
                    </div>
                    <?php elseif ($doc['type'] === 'facture'): ?>
                    <div class="inv-mode-paiement" style="color:#94a3b8;border-color:#c5cfe0">
                        <strong>Mode de paiement :</strong> Non précisé
                    </div>
                    <?php endif; ?>

                </td>

                <!-- Colonne droite : tableau des totaux -->
                <td class="inv-bottom-right">
                    <table class="inv-totals-table">
                        <tbody>
                            <tr>
                                <td class="tot-lbl">Total HT</td>
                                <td class="tot-val">
                                    <?= $doc['montant_ht'] > 0
                                        ? number_format((float)$doc['montant_ht'], 2, ',', ' ') . ' DH'
                                        : '— DH' ?>
                                </td>
                            </tr>
                            <tr>
                                <!-- LOT 3 : libellé TVA dynamique -->
                                <td class="tot-lbl"><?= htmlspecialchars($labelTva) ?></td>
                                <td class="tot-val">
                                    <?= $doc['tva'] > 0
                                        ? number_format((float)$doc['tva'], 2, ',', ' ') . ' DH'
                                        : '— DH' ?>
                                </td>
                            </tr>
                            <tr class="row-ttc">
                                <td class="tot-lbl">Total TTC</td>
                                <td class="tot-val">
                                    <?= $doc['montant_ttc'] > 0
                                        ? number_format((float)$doc['montant_ttc'], 2, ',', ' ') . ' DH'
                                        : '— DH' ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

</div><!-- /inv-inner -->

    <!-- ═══════════════════════════════════════
         5. PIED DE PAGE — BANDEAU BLEU MARINE
         (position: absolute; bottom:0)
    ══════════════════════════════════════════ -->
    <div class="inv-footer">
        <div class="ft-name"><?= htmlspecialchars($entreprise['nom'] ?? 'SWV TRANSPORT SARLAU') ?></div>
        <div><?= htmlspecialchars($entreprise['adresse'] ?? '') ?></div>
        <div class="ft-row">
            <?php if (!empty($entreprise['rc'])): ?>
            <span>RC : <?= htmlspecialchars($entreprise['rc']) ?></span>
            <span class="ft-sep">|</span>
            <?php endif; ?>
            <?php if (!empty($entreprise['patente'])): ?>
            <span>Patente : <?= htmlspecialchars($entreprise['patente']) ?></span>
            <span class="ft-sep">|</span>
            <?php endif; ?>
            <?php if (!empty($entreprise['if_number'])): ?>
            <span>IF : <?= htmlspecialchars($entreprise['if_number']) ?></span>
            <span class="ft-sep">|</span>
            <?php endif; ?>
            <?php if (!empty($entreprise['cnss'])): ?>
            <span>CNSS : <?= htmlspecialchars($entreprise['cnss']) ?></span>
            <span class="ft-sep">|</span>
            <?php endif; ?>
            <?php if (!empty($entreprise['ice'])): ?>
            <span>ICE : <?= htmlspecialchars($entreprise['ice']) ?></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($entreprise['email'])): ?>
        <div class="ft-row"><?= htmlspecialchars($entreprise['email']) ?></div>
        <?php endif; ?>
    </div>

</div><!-- /inv-page -->

<?php
$content = ob_get_clean();
$topbarActions = '<button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Imprimer / PDF</button>';
require __DIR__ . '/../includes/header.php';
echo $content;
require __DIR__ . '/../includes/footer.php';
