<?php
// ============================================================
// pages/suivi.php — Module Suivi (4 onglets)
// CORRECTIONS :
//   - jQuery chargé en premier (fix "$ is not defined")
//   - Import Excel via SheetJS JS (fix "PhpSpreadsheet introuvable")
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle  = 'Suivi';
$activePage = 'suivi';
ob_start();
?>

<!-- ══ CDN : jQuery AVANT DataTables ══ -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<!-- SheetJS pour lire Excel côté navigateur (remplace PhpSpreadsheet) -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>

<style>
.suivi-tabs{display:flex;gap:2px;flex-wrap:wrap;margin-bottom:0}
.suivi-tab-btn{padding:9px 22px;border:none;border-radius:8px 8px 0 0;background:#e2e8f0;
    color:#475569;font-weight:600;font-size:13px;cursor:pointer;
    transition:background .15s,color .15s;border-bottom:3px solid transparent}
.suivi-tab-btn.active{background:#fff;color:#1e40af;border-bottom:3px solid #1e40af}
.suivi-tab-btn:hover:not(.active){background:#cbd5e1}
.suivi-tab-panel{display:none}
.suivi-tab-panel.active{display:block}

.filter-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;
    background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;
    padding:12px 16px;margin-bottom:14px}
.filter-bar label{font-size:11px;font-weight:600;color:#64748b;
    text-transform:uppercase;display:block;margin-bottom:3px}

.swv-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);
    z-index:9999;align-items:center;justify-content:center}
.swv-modal-overlay.open{display:flex}
.swv-modal{background:#fff;border-radius:14px;width:760px;max-width:96vw;
    max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.25)}
.swv-modal-header{display:flex;align-items:center;justify-content:space-between;
    padding:16px 22px;border-bottom:1px solid #e2e8f0;
    background:#1e40af;border-radius:14px 14px 0 0}
.swv-modal-header h3{color:#fff;font-size:16px;margin:0}
.swv-modal-close{background:none;border:none;color:#fff;font-size:22px;cursor:pointer}
.swv-modal-body{padding:22px}
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:640px){.form-grid-2{grid-template-columns:1fr}}

/* DataTables */
#dt-suivi thead th,#dt-depenses thead th,
#dt-factures thead th,#dt-khramz thead th{
    background:#1e40af;color:#fff;white-space:nowrap;font-size:11px}
.dt-totals td{font-weight:700;background:#f0f4ff;color:#1e40af}
.badge-done{background:#dcfce7;color:#15803d;border-radius:5px;padding:2px 8px;font-size:10px;font-weight:700}
.badge-pending{background:#fef9c3;color:#92400e;border-radius:5px;padding:2px 8px;font-size:10px}

.tab-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.btn-import{background:#059669 !important;color:#fff !important;border:none}
.btn-import:hover{background:#047857 !important}

/* ── Bouton Télécharger Excel ── */
.btn-export{background:#1d6f42 !important;color:#fff !important;border:none;display:flex;align-items:center;gap:5px}
.btn-export:hover{background:#155233 !important}

/* ── Bouton Corbeille (vider table) ── */
.btn-clear{background:#fff !important;color:#dc2626 !important;
    border:1.5px solid #dc2626 !important;display:flex;align-items:center;gap:5px}
.btn-clear:hover{background:#fee2e2 !important}

/* ── Séparateur entre groupes de boutons ── */
.btn-sep{width:1px;height:28px;background:#e2e8f0;margin:0 2px}

/* Import progress */
.import-bar-wrap{height:8px;background:#e2e8f0;border-radius:4px;overflow:hidden;margin:10px 0}
.import-bar-fill{height:8px;background:#059669;width:0%;transition:width .4s;border-radius:4px}

#swv-toast{position:fixed;bottom:28px;right:28px;z-index:99999;
    background:#1e293b;color:#fff;padding:12px 22px;border-radius:10px;
    font-size:13px;box-shadow:0 6px 24px rgba(0,0,0,.25);
    opacity:0;transform:translateY(12px);
    transition:opacity .25s,transform .25s;pointer-events:none}
#swv-toast.show{opacity:1;transform:translateY(0)}
#swv-toast.success{border-left:4px solid #22c55e}
#swv-toast.error{border-left:4px solid #ef4444}
</style>

<div id="swv-toast"></div>

<div class="card" style="padding:0;overflow:hidden">
<div style="padding:16px 20px 0;background:#f8fafc;border-bottom:1px solid #e2e8f0">
    <div class="suivi-tabs">
        <button class="suivi-tab-btn active" onclick="switchTab('suivi')">
            <i class="fas fa-truck"></i> Suivi Général
        </button>
        <button class="suivi-tab-btn" onclick="switchTab('depenses')">
            <i class="fas fa-coins"></i> Dépenses
        </button>
        <button class="suivi-tab-btn" onclick="switchTab('factures')">
            <i class="fas fa-file-invoice"></i> Factures
        </button>
        <button class="suivi-tab-btn" onclick="switchTab('khramz')">
            <i class="fas fa-clipboard-list"></i> Khramz
        </button>
    </div>
</div>
<div style="padding:20px">

<!-- ══ ONGLET 1 — SUIVI GÉNÉRAL ══ -->
<div id="tab-suivi" class="suivi-tab-panel active">
    <div class="tab-actions">
        <button class="btn btn-primary btn-sm" onclick="openForm('suivi_general')">
            <i class="fas fa-plus"></i> Nouveau
        </button>
        <button class="btn btn-sm btn-import" onclick="openImport('suivi_general')">
            <i class="fas fa-file-excel"></i> Importer Excel
        </button>
        <!-- Nouveau : Télécharger Excel -->
        <button class="btn btn-sm btn-export" onclick="exportToExcel('suivi_general')" title="Télécharger les données en Excel">
            <i class="fas fa-download"></i> Télécharger Excel
        </button>
        <div class="btn-sep"></div>
        <!-- Nouveau : Vider la table -->
        <button class="btn btn-sm btn-clear" onclick="clearAllRows('suivi_general')" title="Supprimer toutes les lignes">
            <i class="fas fa-trash-alt"></i> Vider
        </button>
        <span style="margin-left:auto;font-size:12px;color:#64748b" id="count-suivi_general"></span>
    </div>
    <div class="filter-bar">
        <div><label>Date du</label>
            <input type="date" class="form-control" id="f-suivi-from" onchange="loadTable('suivi_general')"></div>
        <div><label>au</label>
            <input type="date" class="form-control" id="f-suivi-to" onchange="loadTable('suivi_general')"></div>
        <div><label>Recherche</label>
            <input type="text" class="form-control" id="f-suivi-q" placeholder="Client, matricule, projet..."
                oninput="debouncedLoad('suivi_general')"></div>
        <button class="btn btn-outline btn-sm" style="align-self:flex-end"
            onclick="resetFilters('suivi','suivi_general')">
            <i class="fas fa-redo"></i> Réinitialiser
        </button>
    </div>
    <div style="overflow-x:auto">
        <table id="dt-suivi" class="display compact" style="width:100%">
            <thead><tr>
                <th>Date</th><th>N° Voyage</th><th>Client</th><th>Désignation</th>
                <th>Matricule</th><th>Projet</th><th>Remarque</th><th>Demandeur</th>
                <th style="width:75px">Actions</th>
            </tr></thead>
            <tfoot><tr class="dt-totals">
                <td>TOTAL</td><td id="tot-suivi_general-nb_voyage">—</td>
                <td colspan="7"></td>
            </tr></tfoot>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- ══ ONGLET 2 — DÉPENSES ══ -->
<div id="tab-depenses" class="suivi-tab-panel">
    <div class="tab-actions">
        <button class="btn btn-primary btn-sm" onclick="openForm('depenses')">
            <i class="fas fa-plus"></i> Nouveau
        </button>
        <button class="btn btn-sm btn-import" onclick="openImport('depenses')">
            <i class="fas fa-file-excel"></i> Importer Excel
        </button>
        <button class="btn btn-sm btn-export" onclick="exportToExcel('depenses')" title="Télécharger les données en Excel">
            <i class="fas fa-download"></i> Télécharger Excel
        </button>
        <div class="btn-sep"></div>
        <button class="btn btn-sm btn-clear" onclick="clearAllRows('depenses')" title="Supprimer toutes les lignes">
            <i class="fas fa-trash-alt"></i> Vider
        </button>
        <span style="margin-left:auto;font-size:12px;color:#64748b" id="count-depenses"></span>
    </div>
    <div class="filter-bar">
        <div><label>Date du</label>
            <input type="date" class="form-control" id="f-depenses-from" onchange="loadTable('depenses')"></div>
        <div><label>au</label>
            <input type="date" class="form-control" id="f-depenses-to" onchange="loadTable('depenses')"></div>
        <div><label>Recherche</label>
            <input type="text" class="form-control" id="f-depenses-q" placeholder="Matricule, description..."
                oninput="debouncedLoad('depenses')"></div>
        <button class="btn btn-outline btn-sm" style="align-self:flex-end"
            onclick="resetFilters('depenses','depenses')">
            <i class="fas fa-redo"></i>
        </button>
    </div>
    <div style="overflow-x:auto">
        <table id="dt-depenses" class="display compact" style="width:100%">
            <thead><tr>
                <th>Date</th><th>Matricule</th><th>Avance</th><th>Charge</th>
                <th>Description</th><th>Remarque</th><th>Gasoil</th><th>Caisse</th>
                <th style="width:75px">Actions</th>
            </tr></thead>
            <tfoot><tr class="dt-totals">
                <td colspan="2">TOTAL</td>
                <td id="tot-depenses-avance">—</td>
                <td id="tot-depenses-charge">—</td>
                <td colspan="2"></td>
                <td id="tot-depenses-gasoil">—</td>
                <td id="tot-depenses-caisse">—</td>
                <td></td>
            </tr></tfoot>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- ══ ONGLET 3 — FACTURES ══ -->
<div id="tab-factures" class="suivi-tab-panel">
    <div class="tab-actions">
        <button class="btn btn-primary btn-sm" onclick="openForm('suivi_factures')">
            <i class="fas fa-plus"></i> Nouveau
        </button>
        <button class="btn btn-sm btn-import" onclick="openImport('suivi_factures')">
            <i class="fas fa-file-excel"></i> Importer Excel
        </button>
        <button class="btn btn-sm btn-export" onclick="exportToExcel('suivi_factures')" title="Télécharger les données en Excel">
            <i class="fas fa-download"></i> Télécharger Excel
        </button>
        <div class="btn-sep"></div>
        <button class="btn btn-sm btn-clear" onclick="clearAllRows('suivi_factures')" title="Supprimer toutes les lignes">
            <i class="fas fa-trash-alt"></i> Vider
        </button>
        <span style="margin-left:auto;font-size:12px;color:#64748b" id="count-suivi_factures"></span>
    </div>
    <div class="filter-bar">
        <div><label>Date du</label>
            <input type="date" class="form-control" id="f-suivi_factures-from" onchange="loadTable('suivi_factures')"></div>
        <div><label>au</label>
            <input type="date" class="form-control" id="f-suivi_factures-to" onchange="loadTable('suivi_factures')"></div>
        <div><label>Recherche</label>
            <input type="text" class="form-control" id="f-suivi_factures-q" placeholder="Client, projet, N°..."
                oninput="debouncedLoad('suivi_factures')"></div>
        <button class="btn btn-outline btn-sm" style="align-self:flex-end"
            onclick="resetFilters('suivi_factures','suivi_factures')">
            <i class="fas fa-redo"></i>
        </button>
    </div>
    <div style="overflow-x:auto">
        <table id="dt-factures" class="display compact" style="width:100%">
            <thead><tr>
                <th>Date</th><th>N°BC</th><th>Client</th><th>Demandeur</th>
                <th>N° Facture</th><th>Projet</th><th>Description</th>
                <th>Qté Cmd.</th><th>Qté Livrée</th><th>Reste</th><th>Situation</th>
                <th style="width:75px">Actions</th>
            </tr></thead>
            <tfoot><tr class="dt-totals">
                <td colspan="9">TOTAL</td>
                <td id="tot-suivi_factures-reste_a_livrer">—</td>
                <td colspan="2"></td>
            </tr></tfoot>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- ══ ONGLET 4 — KHRAMZ ══ -->
<div id="tab-khramz" class="suivi-tab-panel">
    <div class="tab-actions">
        <button class="btn btn-primary btn-sm" onclick="openForm('khramz')">
            <i class="fas fa-plus"></i> Nouveau
        </button>
        <button class="btn btn-sm btn-import" onclick="openImport('khramz')">
            <i class="fas fa-file-excel"></i> Importer Excel
        </button>
        <button class="btn btn-sm btn-export" onclick="exportToExcel('khramz')" title="Télécharger les données en Excel">
            <i class="fas fa-download"></i> Télécharger Excel
        </button>
        <div class="btn-sep"></div>
        <button class="btn btn-sm btn-clear" onclick="clearAllRows('khramz')" title="Supprimer toutes les lignes">
            <i class="fas fa-trash-alt"></i> Vider
        </button>
        <span style="margin-left:auto;font-size:12px;color:#64748b" id="count-khramz"></span>
    </div>
    <div class="filter-bar">
        <div><label>Date du</label>
            <input type="date" class="form-control" id="f-khramz-from" onchange="loadTable('khramz')"></div>
        <div><label>au</label>
            <input type="date" class="form-control" id="f-khramz-to" onchange="loadTable('khramz')"></div>
        <div><label>Recherche</label>
            <input type="text" class="form-control" id="f-khramz-q" placeholder="Camion, client..."
                oninput="debouncedLoad('khramz')"></div>
        <button class="btn btn-outline btn-sm" style="align-self:flex-end"
            onclick="resetFilters('khramz','khramz')">
            <i class="fas fa-redo"></i>
        </button>
    </div>
    <div style="overflow-x:auto">
        <table id="dt-khramz" class="display compact" style="width:100%">
            <thead><tr>
                <th>Date</th><th>Voyage</th><th>Camion</th>
                <th>Description</th><th>Client</th><th>Remarque</th>
                <th style="width:75px">Actions</th>
            </tr></thead>
            <tfoot><tr class="dt-totals">
                <td>TOTAL</td><td id="tot-khramz-voyage">—</td>
                <td colspan="5"></td>
            </tr></tfoot>
            <tbody></tbody>
        </table>
    </div>
</div>

</div><!-- /card body -->
</div><!-- /card -->

<!-- ══ MODAL FORMULAIRE ══ -->
<div class="swv-modal-overlay" id="form-modal">
    <div class="swv-modal">
        <div class="swv-modal-header">
            <h3 id="modal-title"><i class="fas fa-edit"></i> Enregistrement</h3>
            <button class="swv-modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="swv-modal-body" id="modal-body"></div>
    </div>
</div>

<!-- ══ MODAL IMPORT EXCEL ══ -->
<div class="swv-modal-overlay" id="import-modal">
    <div class="swv-modal" style="width:500px">
        <div class="swv-modal-header" style="background:#059669">
            <h3><i class="fas fa-file-excel"></i> Importer depuis Excel</h3>
            <button class="swv-modal-close" onclick="closeImportModal()">&times;</button>
        </div>
        <div class="swv-modal-body">
            <p style="font-size:13px;color:#475569;margin-bottom:6px">
                Sélectionnez votre fichier <strong>.xlsx</strong> ou <strong>.xls</strong>.<br>
                Le fichier est lu directement dans le navigateur — aucun Composer requis.
            </p>

            <!-- Sélecteur onglet Excel si plusieurs feuilles -->
            <div class="form-group" style="margin-bottom:10px" id="sheet-selector-wrap" style="display:none">
                <label class="form-label" style="font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase">
                    Feuille Excel
                </label>
                <select class="form-control" id="sheet-selector" style="font-size:12px"></select>
            </div>

            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label" style="font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase">
                    Fichier Excel
                </label>
                <input type="file" id="import-file" class="form-control"
                    accept=".xlsx,.xls,.csv" onchange="onFileSelected(this)">
            </div>

            <!-- Aperçu -->
            <div id="import-preview" style="display:none;margin-bottom:12px;
                font-size:11px;background:#f8fafc;border:1px solid #e2e8f0;
                border-radius:6px;padding:10px;color:#475569"></div>

            <!-- Barre de progression -->
            <div id="import-progress" style="display:none;margin-bottom:12px">
                <div class="import-bar-wrap">
                    <div class="import-bar-fill" id="import-bar"></div>
                </div>
                <div id="import-status" style="font-size:12px;color:#64748b;text-align:center"></div>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button class="btn btn-outline" onclick="closeImportModal()">Annuler</button>
                <button class="btn btn-import" id="btn-do-import" onclick="doImport()" disabled
                    style="padding:8px 20px;border-radius:8px;font-weight:600;cursor:pointer">
                    <i class="fas fa-upload"></i> Importer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ DataTables JS (après jQuery) ══ -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
/* ════════════════════════════════════════════════
   VARIABLES GLOBALES
════════════════════════════════════════════════ */
const API_URL    = 'suivi_api.php';
const IMPORT_URL = 'suivi_import.php';
let currentTab   = 'suivi_general';
let currentImportTable = '';
let dtInstances  = {};
let debTimers    = {};
let importWorkbook = null;  // SheetJS workbook en mémoire

/* ════════════════════════════════════════════════
   ONGLETS
════════════════════════════════════════════════ */
function switchTab(name) {
    const tabKeys = ['suivi','depenses','factures','khramz'];
    document.querySelectorAll('.suivi-tab-btn').forEach((b,i) => {
        b.classList.toggle('active', i === tabKeys.indexOf(name));
    });
    document.querySelectorAll('.suivi-tab-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-'+name).classList.add('active');
    const tableMap = {suivi:'suivi_general',depenses:'depenses',
                      factures:'suivi_factures',khramz:'khramz'};
    currentTab = tableMap[name] || name;
    loadTable(currentTab);
}

/* ════════════════════════════════════════════════
   CHARGEMENT DONNÉES
════════════════════════════════════════════════ */
function debouncedLoad(table) {
    clearTimeout(debTimers[table]);
    debTimers[table] = setTimeout(() => loadTable(table), 400);
}

function loadTable(table) {
    const tabName = table === 'suivi_general' ? 'suivi'
                  : table === 'suivi_factures' ? 'suivi_factures' : table;
    const from = (document.getElementById('f-'+tabName+'-from')||{}).value||'';
    const to   = (document.getElementById('f-'+tabName+'-to')  ||{}).value||'';
    const q    = (document.getElementById('f-'+tabName+'-q')   ||{}).value||'';
    const url  = `${API_URL}?action=list&table=${table}&date_from=${from}&date_to=${to}&q=${encodeURIComponent(q)}`;

    fetch(url).then(r=>r.json()).then(res=>{
        if (!res.ok) { showToast(res.msg,'error'); return; }
        renderTable(table, res.data, res.totals);
        const el = document.getElementById('count-'+table);
        if (el) el.textContent = res.count+' enregistrement(s)';
    }).catch(e=>showToast('Erreur réseau: '+e.message,'error'));
}

/* ════════════════════════════════════════════════
   RENDU DATATABLE
════════════════════════════════════════════════ */
function renderTable(table, data, totals) {
    const dtId = {suivi_general:'dt-suivi',depenses:'dt-depenses',
                  suivi_factures:'dt-factures',khramz:'dt-khramz'}[table];
    if (!dtId) return;
    if ($.fn.DataTable.isDataTable('#'+dtId)) $('#'+dtId).DataTable().destroy();
    $('#'+dtId+' tbody').empty();

    const rows = data.map(r => buildRow(table,r));
    dtInstances[table] = $('#'+dtId).DataTable({
        data: rows,
        order: [[0,'asc']],
        pageLength: 25,
        language: { url:'https://cdn.datatables.net/plug-ins/1.13.8/i18n/fr-FR.json' },
        columnDefs: [
            { targets: -1, orderable:false, searchable:false },
            { targets: 0,  type:'html' }
        ],
        dom: '<"d-flex justify-content-between align-items-center mb-2"lf>rtip',
    });
    updateTotals(table, totals);
}

function buildRow(table, r) {
    const actions = `
        <button class="btn btn-sm btn-outline btn-icon" onclick='openFormEdit("${table}",${JSON.stringify(r)})' title="Modifier">
            <i class="fas fa-edit"></i>
        </button>
        <button class="btn btn-sm btn-danger btn-icon" onclick="deleteRow('${table}',${r.id})" title="Supprimer">
            <i class="fas fa-trash"></i>
        </button>`;
    const fmt  = v => (v!=null&&v!=='') ? parseFloat(v).toLocaleString('fr-MA') : '—';
    const fStr = v => v||'—';
    // Date : affiche DD/MM/YYYY (avec le jour) mais trie sur YYYY-MM-DD
    // Le span hidden contient YYYY-MM-DD pour tri chronologique correct par DataTables
    const fDt  = v => {
        if (!v) return '—';
        const parts = v.split('-'); // ['2026','01','17']
        if (parts.length < 3) return v;
        const sortKey = v;                                        // YYYY-MM-DD pour tri
        const display = parts[2]+'/'+parts[1]+'/'+parts[0];      // DD/MM/YYYY affiché
        return `<span style="display:none">${sortKey}</span>${display}`;
    };
    const badge= v => {
        if (!v) return '—';
        if (v.toUpperCase()==='DONE') return `<span class="badge-done">${v}</span>`;
        return `<span class="badge-pending">${v}</span>`;
    };
    switch(table) {
        case 'suivi_general':  return [fDt(r.date_voyage),fmt(r.nb_voyage),fStr(r.client),fStr(r.designation),fStr(r.matricule),fStr(r.projet),fStr(r.remarque),fStr(r.demandeur),actions];
        case 'depenses':       return [fDt(r.date_depense),fStr(r.matricule),fmt(r.avance),fmt(r.charge),fStr(r.description),fStr(r.remarque),fmt(r.gasoil),fmt(r.caisse),actions];
        case 'suivi_factures': return [fDt(r.date_facture),fStr(r.num_bc),fStr(r.client),fStr(r.demandeur),fStr(r.num_facture),fStr(r.projet),fStr(r.description),fStr(r.qty_commandee),fStr(r.qty_livree),fmt(r.reste_a_livrer),badge(r.situation),actions];
        case 'khramz':         return [fDt(r.date_operation),r.voyage,fStr(r.camion),fStr(r.description),fStr(r.client),fStr(r.remarque),actions];
    }
}

function updateTotals(table, totals) {
    Object.entries(totals||{}).forEach(([col,val]) => {
        const el = document.getElementById('tot-'+table+'-'+col);
        if (el) el.textContent = parseFloat(val).toLocaleString('fr-MA',{minimumFractionDigits:2});
    });
}

function resetFilters(prefix, table) {
    ['from','to','q'].forEach(s => {
        const el = document.getElementById('f-'+prefix+'-'+s);
        if (el) el.value='';
    });
    loadTable(table);
}

/* ════════════════════════════════════════════════
   FORMULAIRES CRUD
════════════════════════════════════════════════ */
const formDefs = {
    suivi_general:{title:'Suivi Général',fields:[
        {name:'date_voyage', label:'Date *',        type:'date',   required:true},
        {name:'nb_voyage',   label:'N° Voyage',     type:'number', step:'0.1'},
        {name:'client',      label:'Client *',      type:'text',   required:true,full:true},
        {name:'designation', label:'Désignation *', type:'text',   required:true,full:true},
        {name:'matricule',   label:'Matricule',     type:'text'},
        {name:'projet',      label:'Projet',        type:'text'},
        {name:'demandeur',   label:'Demandeur',     type:'text'},
        {name:'remarque',    label:'Remarque',      type:'text'},
    ]},
    depenses:{title:'Dépense',fields:[
        {name:'date_depense', label:'Date *',      type:'date',   required:true},
        {name:'matricule',    label:'Matricule',   type:'text'},
        {name:'avance',       label:'Avance',      type:'number', step:'0.01'},
        {name:'charge',       label:'Charge',      type:'number', step:'0.01'},
        {name:'gasoil',       label:'Gasoil',      type:'number', step:'0.01'},
        {name:'caisse',       label:'Caisse',      type:'number', step:'0.01'},
        {name:'description',  label:'Description', type:'text',   full:true},
        {name:'remarque',     label:'Remarque',    type:'text',   full:true},
    ]},
    suivi_factures:{title:'Facture Suivi',fields:[
        {name:'date_facture',   label:'Date *',          type:'date', required:true},
        {name:'num_bc',         label:'N° BC',           type:'text'},
        {name:'client',         label:'Client *',        type:'text', required:true},
        {name:'demandeur',      label:'Demandeur',       type:'text'},
        {name:'num_facture',    label:'N° Facture *',    type:'text', required:true},
        {name:'projet',         label:'Projet',          type:'text'},
        {name:'description',    label:'Description',     type:'text', full:true},
        {name:'qty_commandee',  label:'Qté Commandée',   type:'text'},
        {name:'qty_livree',     label:'Qté Livrée',      type:'text'},
        {name:'reste_a_livrer', label:'Reste à livrer',  type:'number',step:'0.01'},
        {name:'situation',      label:'Situation',       type:'text', placeholder:'DONE...'},
    ]},
    khramz:{title:'Khramz',fields:[
        {name:'date_operation', label:'Date *',      type:'date',   required:true},
        {name:'voyage',         label:'Voyage',      type:'number'},
        {name:'camion',         label:'Camion',      type:'text'},
        {name:'client',         label:'Client',      type:'text'},
        {name:'description',    label:'Description', type:'text',   full:true},
        {name:'remarque',       label:'Remarque',    type:'text',   full:true},
    ]},
};
let activeFormTable=''; let editId=0;

function openForm(table) { activeFormTable=table; editId=0; renderForm(table,{}); }
function openFormEdit(table,data) { activeFormTable=table; editId=data.id; renderForm(table,data); }

function renderForm(table,data) {
    const def=formDefs[table];
    document.getElementById('modal-title').innerHTML=
        `<i class="fas fa-edit"></i> ${editId?'Modifier':'Nouveau'} — ${def.title}`;
    let html=`<form id="crud-form"><input type="hidden" name="id" value="${editId}">`;
    let i=0;
    const fields=def.fields;
    while(i<fields.length){
        const f=fields[i];
        if(f.full){
            html+=`<div class="form-group" style="margin-bottom:12px">${fieldHtml(f,data)}</div>`;
            i++;
        } else {
            const next=(i+1<fields.length&&!fields[i+1].full)?fields[i+1]:null;
            if(next){
                html+=`<div class="form-grid-2" style="margin-bottom:12px">
                    <div class="form-group">${fieldHtml(f,data)}</div>
                    <div class="form-group">${fieldHtml(next,data)}</div>
                </div>`;
                i+=2;
            } else {
                html+=`<div class="form-group" style="margin-bottom:12px">${fieldHtml(f,data)}</div>`;
                i++;
            }
        }
    }
    html+=`<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px">
        <button type="button" class="btn btn-outline" onclick="closeModal()">Annuler</button>
        <button type="button" class="btn btn-primary" onclick="submitForm()">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </div></form>`;
    document.getElementById('modal-body').innerHTML=html;
    document.getElementById('form-modal').classList.add('open');
}

function fieldHtml(f,data){
    const val=data[f.name]!=null?String(data[f.name]):'';
    const req=f.required?'required':'';
    const step=f.step?`step="${f.step}"`:'';
    const ph=f.placeholder||'';
    return `<label class="form-label">${f.label}</label>
        <input type="${f.type}" name="${f.name}" class="form-control"
            value="${esc(val)}" ${req} ${step} placeholder="${ph}">`;
}
function esc(s){return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;');}
function closeModal(){document.getElementById('form-modal').classList.remove('open');}

function submitForm(){
    const form=document.getElementById('crud-form');
    const data=new FormData(form);
    data.append('action','save'); data.append('table',activeFormTable);
    fetch(API_URL,{method:'POST',body:data})
        .then(r=>r.json()).then(res=>{
            showToast(res.msg,res.ok?'success':'error');
            if(res.ok){closeModal();loadTable(activeFormTable);}
        });
}

function deleteRow(table,id){
    if(!confirm('Supprimer cette ligne ? Action irréversible.')) return;
    const fd=new FormData();
    fd.append('action','delete');fd.append('table',table);fd.append('id',id);
    fetch(API_URL,{method:'POST',body:fd})
        .then(r=>r.json()).then(res=>{
            showToast(res.msg,res.ok?'success':'error');
            if(res.ok) loadTable(table);
        });
}

/* ════════════════════════════════════════════════
   IMPORT EXCEL — SHEETJS (aucun Composer requis)
════════════════════════════════════════════════ */
function openImport(table){
    currentImportTable=table;
    importWorkbook=null;
    document.getElementById('import-file').value='';
    document.getElementById('import-progress').style.display='none';
    document.getElementById('import-preview').style.display='none';
    document.getElementById('sheet-selector-wrap') &&
        (document.getElementById('sheet-selector-wrap').style.display='none');
    document.getElementById('btn-do-import').disabled=true;
    document.getElementById('import-modal').classList.add('open');
}

function closeImportModal(){
    document.getElementById('import-modal').classList.remove('open');
}

// Lit le fichier avec SheetJS et affiche un aperçu
function onFileSelected(input){
    const file=input.files[0];
    if(!file){document.getElementById('btn-do-import').disabled=true;return;}
    const reader=new FileReader();
    reader.onload=function(e){
        try{
            // cellDates:false = les dates restent en numéro série Excel (ex: 45658)
            // évite la conversion en objet JS Date qui donne "Fri Jan 17 2025 00:00..."
            importWorkbook=XLSX.read(e.target.result,{type:'array',cellDates:false});
            // Affiche le sélecteur de feuilles si plusieurs
            const sheets=importWorkbook.SheetNames;
            const wrap=document.getElementById('sheet-selector-wrap');
            const sel=document.getElementById('sheet-selector');
            sel.innerHTML=sheets.map(s=>`<option value="${esc(s)}">${s}</option>`).join('');
            // Pré-sélectionne la feuille correspondant à l'onglet actif
            const preferred={suivi_general:'SUIVI',depenses:'DEPENSE',
                              suivi_factures:'FACTURES',khramz:'KHRAMZ'};
            const pref=preferred[currentImportTable]||'';
            sheets.forEach((s,i)=>{if(s.toUpperCase()===pref.toUpperCase())sel.selectedIndex=i;});
            if(sheets.length>1) wrap.style.display='block';
            else wrap.style.display='none';
            sel.onchange=()=>previewSheet();
            previewSheet();
            document.getElementById('btn-do-import').disabled=false;
        }catch(err){
            showToast('Impossible de lire le fichier : '+err.message,'error');
        }
    };
    reader.readAsArrayBuffer(file);
}

// Aperçu des 3 premières lignes de données
function previewSheet(){
    if(!importWorkbook)return;
    const sheetName=document.getElementById('sheet-selector').value
        ||importWorkbook.SheetNames[0];
    const ws=importWorkbook.Sheets[sheetName];
    const jsonRows=XLSX.utils.sheet_to_json(ws,{header:1,defval:'',blankrows:false});
    // Trouve la ligne d'en-tête
    let headerIdx=0;
    for(let i=0;i<Math.min(jsonRows.length,6);i++){
        const row=jsonRows[i].map(c=>String(c||'').toUpperCase().trim());
        if(row.includes('DATE')){headerIdx=i;break;}
    }
    const headers=jsonRows[headerIdx]||[];
    const sample=jsonRows.slice(headerIdx+1,headerIdx+4);
    let preview=`<strong>Aperçu — ${headers.length} colonnes, ${jsonRows.length-headerIdx-1} lignes détectées</strong><br>`;
    preview+=`<small style="color:#1e40af">En-têtes : ${headers.slice(0,8).join(' | ')}</small>`;
    if(sample.length){
        preview+=`<br><small>Ex ligne 1 : ${sample[0].slice(0,5).join(' | ')}</small>`;
    }
    const el=document.getElementById('import-preview');
    el.innerHTML=preview; el.style.display='block';
}

// Lance l'import réel
function doImport(){
    if(!importWorkbook){showToast('Sélectionnez un fichier d\'abord.','error');return;}
    const sheetName=document.getElementById('sheet-selector').value
        ||importWorkbook.SheetNames[0];
    const ws=importWorkbook.Sheets[sheetName];

    // Convertit en tableau d'objets avec en-têtes comme clés
    // raw:false  = tout en string | dateNF = force le format de date YYYY-MM-DD
    // Résultat : les dates Excel (44208 → "2021-01-17") sont correctement converties
    const rawRows=XLSX.utils.sheet_to_json(ws,{raw:false,defval:'',dateNF:'yyyy-mm-dd'});

    if(!rawRows.length){showToast('Aucune donnée trouvée dans cette feuille.','error');return;}

    document.getElementById('import-progress').style.display='block';
    document.getElementById('import-bar').style.width='40%';
    document.getElementById('import-status').textContent=
        `Envoi de ${rawRows.length} lignes au serveur...`;

    const fd=new FormData();
    fd.append('table',currentImportTable);
    fd.append('rows',JSON.stringify(rawRows));

    fetch(IMPORT_URL,{method:'POST',body:fd})
        .then(r=>r.json()).then(res=>{
            document.getElementById('import-bar').style.width='100%';
            document.getElementById('import-status').textContent=res.msg;
            showToast(res.msg,res.ok?'success':'error');
            if(res.ok){
                setTimeout(()=>{closeImportModal();loadTable(currentImportTable);},1600);
            }
        }).catch(err=>{
            document.getElementById('import-status').textContent='Erreur serveur.';
            showToast('Erreur : '+err.message,'error');
        });
}

/* ════════════════════════════════════════════════
   TOAST
════════════════════════════════════════════════ */
function showToast(msg,type='success'){
    const t=document.getElementById('swv-toast');
    t.textContent=msg; t.className='show '+type;
    clearTimeout(t._t);
    t._t=setTimeout(()=>t.className='',4000);
}

/* ════════════════════════════════════════════════
   CORBEILLE — Vider toute la table
════════════════════════════════════════════════ */
const tableLabels = {
    suivi_general  : 'Suivi Général',
    depenses       : 'Dépenses',
    suivi_factures : 'Factures',
    khramz         : 'Khramz'
};

function clearAllRows(table) {
    const label = tableLabels[table] || table;
    const count = (document.getElementById('count-'+table)||{}).textContent || '';
    const confirm1 = confirm(
        `⚠️ ATTENTION\n\nVous allez supprimer TOUTES les lignes de "${label}".\n${count}\n\nCette action est IRRÉVERSIBLE.\n\nConfirmez-vous ?`
    );
    if (!confirm1) return;
    // Double confirmation pour éviter les suppressions accidentelles
    const confirm2 = confirm(`Dernière confirmation : supprimer définitivement toutes les données de "${label}" ?`);
    if (!confirm2) return;

    const fd = new FormData();
    fd.append('action', 'clear_all');
    fd.append('table', table);
    fetch(API_URL, { method:'POST', body:fd })
        .then(r => r.json())
        .then(res => {
            showToast(res.msg, res.ok ? 'success' : 'error');
            if (res.ok) loadTable(table);
        })
        .catch(e => showToast('Erreur réseau : '+e.message, 'error'));
}

/* ════════════════════════════════════════════════
   EXPORT EXCEL — Télécharger les données
   Utilise SheetJS (déjà chargé pour l'import)
════════════════════════════════════════════════ */

// Définition des en-têtes par table
const exportHeaders = {
    suivi_general  : ['Date','N° Voyage','Client','Désignation','Matricule','Projet','Remarque','Demandeur'],
    depenses       : ['Date','Matricule','Avance','Charge','Description','Remarque','Gasoil','Caisse'],
    suivi_factures : ['Date','N° BC','Client','Demandeur','N° Facture','Projet','Description','Qté Commandée','Qté Livrée','Reste à Livrer','Situation'],
    khramz         : ['Date','Voyage','Camion','Description','Client','Remarque'],
};

function exportToExcel(table) {
    // Récupère les données actuellement affichées (avec filtres appliqués)
    const tabName  = table === 'suivi_general' ? 'suivi'
                   : table === 'suivi_factures' ? 'suivi_factures' : table;
    const from = (document.getElementById('f-'+tabName+'-from')||{}).value||'';
    const to   = (document.getElementById('f-'+tabName+'-to')  ||{}).value||'';
    const q    = (document.getElementById('f-'+tabName+'-q')   ||{}).value||'';
    const url  = `${API_URL}?action=list&table=${table}&date_from=${from}&date_to=${to}&q=${encodeURIComponent(q)}`;

    showToast('Préparation du fichier Excel...', 'success');

    fetch(url).then(r => r.json()).then(res => {
        if (!res.ok || !res.data.length) {
            showToast('Aucune donnée à exporter.', 'error'); return;
        }

        const headers  = exportHeaders[table] || [];
        const dateField = {
            suivi_general  : 'date_voyage',
            depenses       : 'date_depense',
            suivi_factures : 'date_facture',
            khramz         : 'date_operation',
        }[table];

        // Construction des lignes
        const excelRows = res.data.map(r => {
            switch(table) {
                case 'suivi_general':  return [r.date_voyage, r.nb_voyage, r.client, r.designation, r.matricule, r.projet, r.remarque||'', r.demandeur||''];
                case 'depenses':       return [r.date_depense, r.matricule||'', r.avance||'', r.charge||'', r.description, r.remarque||'', r.gasoil||'', r.caisse||''];
                case 'suivi_factures': return [r.date_facture, r.num_bc||'', r.client, r.demandeur, r.num_facture, r.projet, r.description, r.qty_commandee, r.qty_livree, r.reste_a_livrer, r.situation];
                case 'khramz':         return [r.date_operation, r.voyage, r.camion, r.description, r.client, r.remarque||''];
            }
        });

        // Construction du workbook SheetJS
        const wsData    = [headers, ...excelRows];
        const ws        = XLSX.utils.aoa_to_sheet(wsData);

        // Style : largeurs de colonnes automatiques
        const colWidths = headers.map((h, i) => {
            const maxLen = Math.max(h.length, ...excelRows.map(r => String(r[i]||'').length));
            return { wch: Math.min(Math.max(maxLen + 2, 10), 40) };
        });
        ws['!cols'] = colWidths;

        // Création du fichier
        const wb       = XLSX.utils.book_new();
        const sheetName = tableLabels[table] || table;
        XLSX.utils.book_append_sheet(wb, ws, sheetName);

        // Nom du fichier avec date du jour
        const today    = new Date().toISOString().slice(0,10);
        const fileName = `${sheetName.replace(/ /g,'_')}_${today}.xlsx`;

        XLSX.writeFile(wb, fileName);
        showToast(`${res.count} ligne(s) exportée(s) → ${fileName}`, 'success');
    }).catch(e => showToast('Erreur export : '+e.message, 'error'));
}

/* ── Fermer modals avec Échap / clic extérieur ── */
document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){closeModal();closeImportModal();}
});
['form-modal','import-modal'].forEach(id=>{
    document.getElementById(id).addEventListener('click',e=>{
        if(e.target===e.currentTarget)
            id==='form-modal'?closeModal():closeImportModal();
    });
});

/* ── Chargement initial ── */
document.addEventListener('DOMContentLoaded',()=>loadTable('suivi_general'));
</script>

<?php
$content = ob_get_clean();
$topbarActions = '<a href="suivi.php" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Rafraîchir</a>';
require __DIR__ . '/../includes/header.php';
echo $content;
require __DIR__ . '/../includes/footer.php';
