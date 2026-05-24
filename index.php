<?php
// ============================================================
// index.php – Tableau de Bord (Dashboard)
// MODIFICATIONS :
//   LOT 5 : Refonte complète de l'interface UI/UX
//           - Bandeau KPI (5 métriques)
//           - Graphiques Chart.js (Doughnut × 2, Line)
//           - Top 5 Clients avec barres de progression
//           - 4 dernières factures avec badges colorés
//           - Panneau de filtres Année / Mois
// ============================================================

// ── CHARGEMENT DE COMPOSER (POUR PHPSPREADSHEET) ──
// On charge l'autoloader ici pour s'assurer que l'importation Excel fonctionne partout
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db = getDB();
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── Filtres temporels (LOT 5)
$filterYear  = isset($_GET['year'])  && ctype_digit($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
$filterMonth = isset($_GET['month']) && ctype_digit($_GET['month']) ? (int)$_GET['month'] : 0; // 0 = tous les mois

// Construit la condition SQL pour les filtres
$whereYear  = "YEAR(date_doc) = :year";
$paramsFilt = ['year' => $filterYear];
if ($filterMonth > 0) {
    $whereMonth  = " AND MONTH(date_doc) = :month";
    $paramsFilt['month'] = $filterMonth;
} else {
    $whereMonth = '';
}
$whereBase = "type='facture' AND $whereYear$whereMonth";

// ── KPI 1 : Chiffre d'affaires HT
$stmtHT = $db->prepare("SELECT COALESCE(SUM(montant_ht),0) FROM documents WHERE $whereBase");
$stmtHT->execute($paramsFilt);
$caHT = (float)$stmtHT->fetchColumn();

// ── KPI 2 : Total TVA collectée
$stmtTVA = $db->prepare("SELECT COALESCE(SUM(tva),0) FROM documents WHERE $whereBase");
$stmtTVA->execute($paramsFilt);
$totalTVA = (float)$stmtTVA->fetchColumn();

// ── KPI 3 : Chiffre d'affaires TTC
$caTTC = $caHT + $totalTVA;

// ── KPI 4 : Total encaissé (Payée)
$stmtEnc = $db->prepare("SELECT COALESCE(SUM(montant_ttc),0) FROM documents WHERE $whereBase AND etat_paiement='Payée'");
$stmtEnc->execute($paramsFilt);
$totalEncaisse = (float)$stmtEnc->fetchColumn();

// ── KPI 5 : Total à recouvrer (Impayée + Partielle)
$stmtRec = $db->prepare("SELECT COALESCE(SUM(montant_ttc),0) FROM documents WHERE $whereBase AND etat_paiement IN ('Impayée','Partielle')");
$stmtRec->execute($paramsFilt);
$totalRecouvrer = (float)$stmtRec->fetchColumn();

// ── Données Doughnut 1 : CA par état de paiement
$stmtEtat = $db->prepare("SELECT etat_paiement, COALESCE(SUM(montant_ttc),0) AS total FROM documents WHERE $whereBase GROUP BY etat_paiement");
$stmtEtat->execute($paramsFilt);
$dataEtat = $stmtEtat->fetchAll();

// ── Données Doughnut 2 : CA par mode de paiement
$stmtMode = $db->prepare("SELECT COALESCE(mode_paiement,'Non défini') AS mode_paiement, COALESCE(SUM(montant_ttc),0) AS total FROM documents WHERE $whereBase GROUP BY mode_paiement");
$stmtMode->execute($paramsFilt);
$dataMode = $stmtMode->fetchAll();

// ── Données Line : tendance mensuelle (évolution janvier–décembre)
$stmtLine = $db->prepare("SELECT MONTH(date_doc) AS mois, COALESCE(SUM(montant_ttc),0) AS total FROM documents WHERE type='facture' AND YEAR(date_doc)=:year GROUP BY MONTH(date_doc) ORDER BY mois");
$stmtLine->execute(['year' => $filterYear]);
$rawLine = $stmtLine->fetchAll();
// Remplissage du tableau 12 mois (index 1–12)
$lineData = array_fill(1, 12, 0);
foreach ($rawLine as $r) { $lineData[(int)$r['mois']] = (float)$r['total']; }

// ── Top 5 Clients
$stmtTop = $db->prepare("SELECT client_nom, COALESCE(SUM(montant_ttc),0) AS ca FROM documents WHERE $whereBase GROUP BY client_nom ORDER BY ca DESC LIMIT 5");
$stmtTop->execute($paramsFilt);
$top5 = $stmtTop->fetchAll();
$maxCA = !empty($top5) ? (float)$top5[0]['ca'] : 1;

// ── 4 Dernières factures (avec filtres)
$stmtLast = $db->prepare("SELECT * FROM documents WHERE $whereBase ORDER BY date_doc DESC, id DESC LIMIT 4");
$stmtLast->execute($paramsFilt);
$lastDocs = $stmtLast->fetchAll();

// ── Années disponibles pour le filtre
$stmtYears = $db->query("SELECT DISTINCT YEAR(date_doc) AS yr FROM documents WHERE type='facture' ORDER BY yr DESC");
$availYears = $stmtYears->fetchAll(PDO::FETCH_COLUMN);
if (empty($availYears)) $availYears = [(int)date('Y')];

$moisLabels = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];

ob_start();
?>

<style>
/* ── Bandeau KPI ── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 1200px) { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 768px)  { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }

.kpi-card {
    background: #fff;
    border-radius: 14px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,.07);
    border-left: 4px solid var(--kpi-color, #1e40af);
    transition: transform .15s, box-shadow .15s;
}
.kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.12); }
.kpi-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    background: var(--kpi-bg, #eff6ff);
    color: var(--kpi-color, #1e40af);
    flex-shrink: 0;
}
.kpi-label { font-size: 11px; color: #64748b; font-weight: 500; margin-bottom: 3px; }
.kpi-value { font-size: 17px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.kpi-sub   { font-size: 10px; color: #94a3b8; margin-top: 2px; }

/* ── Layout graphiques + filtres ── */
.dashboard-body {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 20px;
    align-items: start;
}
@media (max-width: 900px) { .dashboard-body { grid-template-columns: 1fr; } }

/* ── Panneau filtres ── */
.filter-panel {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
    position: sticky;
    top: 16px;
}
.filter-panel h3 { font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
.filter-group { margin-bottom: 14px; }
.filter-group label { font-size: 11px; font-weight: 600; color: #64748b; display: block; margin-bottom: 5px; text-transform: uppercase; letter-spacing: .5px; }
.filter-panel .form-control { width: 100%; font-size: 13px; }

/* ── Grille graphiques ── */
.charts-col { display: flex; flex-direction: column; gap: 20px; }
.charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 700px) { .charts-row { grid-template-columns: 1fr; } }

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}
.chart-card h3 { font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
.chart-canvas-wrap { position: relative; height: 200px; }

/* ── Top 5 Clients ── */
.top5-item { margin-bottom: 12px; }
.top5-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
.top5-name  { font-size: 12px; font-weight: 600; color: #1e293b; max-width: 65%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.top5-amount { font-size: 11px; font-weight: 700; color: #1e40af; }
.top5-bar-bg { background: #e2e8f0; border-radius: 6px; height: 8px; overflow: hidden; }
.top5-bar    { height: 8px; border-radius: 6px; background: linear-gradient(90deg,#3b82f6,#1e40af); transition: width .5s ease; }

/* ── 4 Dernières factures ── */
.last-invoices-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.last-invoices-table th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 10px; letter-spacing: .5px; padding: 8px 12px; border-bottom: 1px solid #e2e8f0; }
.last-invoices-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
.last-invoices-table tr:last-child td { border-bottom: none; }
.last-invoices-table tr:hover td { background: #f8fafc; }
.badge-payee     { background: #dcfce7; color: #15803d; border-radius: 6px; padding: 2px 9px; font-size: 10px; font-weight: 700; }
.badge-impayee   { background: #fee2e2; color: #b91c1c; border-radius: 6px; padding: 2px 9px; font-size: 10px; font-weight: 700; }
.badge-partielle { background: #fef9c3; color: #854d0e; border-radius: 6px; padding: 2px 9px; font-size: 10px; font-weight: 700; }
</style>

<div class="kpi-grid">
    <div class="kpi-card" style="--kpi-color:#1e40af;--kpi-bg:#eff6ff">
        <div class="kpi-icon"><i class="fas fa-chart-bar"></i></div>
        <div>
            <div class="kpi-label">CA Hors Taxes</div>
            <div class="kpi-value"><?= number_format($caHT, 2, ',', ' ') ?></div>
            <div class="kpi-sub">MAD HT</div>
        </div>
    </div>
    <div class="kpi-card" style="--kpi-color:#7c3aed;--kpi-bg:#f5f3ff">
        <div class="kpi-icon"><i class="fas fa-percent"></i></div>
        <div>
            <div class="kpi-label">TVA collectée</div>
            <div class="kpi-value"><?= number_format($totalTVA, 2, ',', ' ') ?></div>
            <div class="kpi-sub">MAD TVA</div>
        </div>
    </div>
    <div class="kpi-card" style="--kpi-color:#0891b2;--kpi-bg:#ecfeff">
        <div class="kpi-icon"><i class="fas fa-file-invoice-dollar"></i></div>
        <div>
            <div class="kpi-label">CA Toutes Taxes</div>
            <div class="kpi-value"><?= number_format($caTTC, 2, ',', ' ') ?></div>
            <div class="kpi-sub">MAD TTC</div>
        </div>
    </div>
    <div class="kpi-card" style="--kpi-color:#16a34a;--kpi-bg:#f0fdf4">
        <div class="kpi-icon"><i class="fas fa-check-circle"></i></div>
        <div>
            <div class="kpi-label">Total encaissé</div>
            <div class="kpi-value"><?= number_format($totalEncaisse, 2, ',', ' ') ?></div>
            <div class="kpi-sub">MAD payé</div>
        </div>
    </div>
    <div class="kpi-card" style="--kpi-color:#dc2626;--kpi-bg:#fef2f2">
        <div class="kpi-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div>
            <div class="kpi-label">À recouvrer</div>
            <div class="kpi-value"><?= number_format($totalRecouvrer, 2, ',', ' ') ?></div>
            <div class="kpi-sub">MAD impayé</div>
        </div>
    </div>
</div>

<div class="dashboard-body">

    <div class="filter-panel">
        <h3><i class="fas fa-filter" style="color:#1e40af"></i> Filtres</h3>
        <form method="get" action="">
            <div class="filter-group">
                <label>Année</label>
                <select name="year" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($availYears as $yr): ?>
                    <option value="<?= $yr ?>" <?= $yr == $filterYear ? 'selected':'' ?>><?= $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Mois</label>
                <select name="month" class="form-control" onchange="this.form.submit()">
                    <option value="0" <?= $filterMonth===0?'selected':'' ?>>Tous les mois</option>
                    <?php for ($m=1; $m<=12; $m++): ?>
                    <option value="<?= $m ?>" <?= $filterMonth===$m?'selected':'' ?>><?= $moisLabels[$m] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <a href="index.php" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;margin-top:4px">
                <i class="fas fa-redo"></i> Réinitialiser
            </a>
        </form>

        <div style="margin-top:24px">
            <h3 style="font-size:13px;font-weight:700;color:#1e293b;margin-bottom:14px">
                <i class="fas fa-trophy" style="color:#f59e0b"></i> Top 5 Clients
            </h3>
            <?php if (empty($top5)): ?>
                <p style="font-size:12px;color:#94a3b8">Aucune donnée.</p>
            <?php else: ?>
            <?php foreach ($top5 as $i => $c): ?>
            <?php
                $pct     = $maxCA > 0 ? ($c['ca'] / $maxCA * 100) : 0;
                $colors  = ['#1e40af','#3b82f6','#60a5fa','#93c5fd','#bfdbfe'];
                $barColor = $colors[$i] ?? '#1e40af';
            ?>
            <div class="top5-item">
                <div class="top5-header">
                    <span class="top5-name" title="<?= htmlspecialchars($c['client_nom'] ?: 'N/A') ?>">
                        <?= htmlspecialchars($c['client_nom'] ?: '—') ?>
                    </span>
                    <span class="top5-amount"><?= number_format((float)$c['ca'], 0, ',', ' ') ?> DH</span>
                </div>
                <div class="top5-bar-bg">
                    <div class="top5-bar" style="width:<?= round($pct) ?>%;background:<?= $barColor ?>"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="charts-col">

        <div class="charts-row">
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie" style="color:#1e40af"></i> CA par état de paiement</h3>
                <div class="chart-canvas-wrap">
                    <canvas id="chartEtat"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-credit-card" style="color:#7c3aed"></i> CA par mode de paiement</h3>
                <div class="chart-canvas-wrap">
                    <canvas id="chartMode"></canvas>
                </div>
            </div>
        </div>

        <div class="chart-card">
            <h3><i class="fas fa-chart-line" style="color:#0891b2"></i>
                Tendance des ventes — <?= $filterYear ?>
            </h3>
            <div class="chart-canvas-wrap" style="height:220px">
                <canvas id="chartLine"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <h3 style="margin:0"><i class="fas fa-list" style="color:#1e40af"></i> 4 dernières factures</h3>
                <a href="pages/documents.php?type=facture" class="btn btn-sm btn-outline" style="font-size:11px">
                    Voir tout <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php if (empty($lastDocs)): ?>
                <p style="text-align:center;color:#94a3b8;padding:20px;font-size:12px">Aucune facture pour la période.</p>
            <?php else: ?>
            <table class="last-invoices-table">
                <thead>
                    <tr>
                        <th>N° Facture</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th style="text-align:right">Montant TTC</th>
                        <th style="text-align:center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lastDocs as $doc): ?>
                <tr>
                    <td style="font-weight:700"><?= htmlspecialchars($doc['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($doc['date_doc'])) ?></td>
                    <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                        <?= htmlspecialchars($doc['client_nom'] ?: '—') ?>
                    </td>
                    <td style="text-align:right;font-weight:700"><?= number_format($doc['montant_ttc'], 2, ',', ' ') ?> MAD</td>
                    <td style="text-align:center">
                        <?php
                        $e   = $doc['etat_paiement'];
                        $cls = $e === 'Payée' ? 'badge-payee' : ($e === 'Impayée' ? 'badge-impayee' : 'badge-partielle');
                        ?>
                        <span class="<?= $cls ?>"><?= htmlspecialchars($e) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
/* ── Données PHP → JS ── */
const dataEtat = <?= json_encode(array_values($dataEtat)) ?>;
const dataMode = <?= json_encode(array_values($dataMode)) ?>;
const lineData  = <?= json_encode(array_values($lineData)) ?>;

/* ── Palette de couleurs ── */
const paletteDoughnut1 = ['#16a34a','#dc2626','#f59e0b'];
const paletteDoughnut2 = ['#1e40af','#0891b2','#7c3aed','#f59e0b','#94a3b8'];
const moisLabels = ['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];

/* ── Options communes Doughnut ── */
const doughnutOpts = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 12 } },
        tooltip: {
            callbacks: {
                label: ctx => ' ' + Number(ctx.parsed).toLocaleString('fr-MA', { minimumFractionDigits:2 }) + ' MAD'
            }
        }
    },
    cutout: '60%'
};

/* ── Doughnut 1 : CA par état de paiement ── */
const labelsEtat   = dataEtat.map(d => d.etat_paiement || 'N/A');
const totauxEtat   = dataEtat.map(d => parseFloat(d.total));
new Chart(document.getElementById('chartEtat'), {
    type: 'doughnut',
    data: {
        labels: labelsEtat,
        datasets: [{ data: totauxEtat, backgroundColor: paletteDoughnut1, borderWidth: 2, borderColor: '#fff', hoverOffset: 8 }]
    },
    options: doughnutOpts
});

/* ── Doughnut 2 : CA par mode de paiement ── */
const labelsMode  = dataMode.map(d => d.mode_paiement || 'Non défini');
const totauxMode  = dataMode.map(d => parseFloat(d.total));
new Chart(document.getElementById('chartMode'), {
    type: 'doughnut',
    data: {
        labels: labelsMode,
        datasets: [{ data: totauxMode, backgroundColor: paletteDoughnut2, borderWidth: 2, borderColor: '#fff', hoverOffset: 8 }]
    },
    options: doughnutOpts
});

/* ── Line : Tendance mensuelle ── */
new Chart(document.getElementById('chartLine'), {
    type: 'line',
    data: {
        labels: moisLabels,
        datasets: [{
            label: 'CA TTC (MAD)',
            data: lineData,
            borderColor: '#1e40af',
            backgroundColor: 'rgba(30,64,175,.08)',
            borderWidth: 2.5,
            pointBackgroundColor: '#1e40af',
            pointRadius: 4,
            pointHoverRadius: 7,
            fill: true,
            tension: 0.35
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => ' ' + Number(ctx.parsed.y).toLocaleString('fr-MA', { minimumFractionDigits:2 }) + ' MAD'
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#f1f5f9' },
                ticks: { font: { size: 11 }, callback: v => v.toLocaleString('fr-MA') }
            },
            x: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
</script>

<?php
$content = ob_get_clean();
$topbarActions = '<a href="pages/document_edit.php?type=facture" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle facture</a>';
require __DIR__ . '/includes/header.php';
echo $content;
require __DIR__ . '/includes/footer.php';