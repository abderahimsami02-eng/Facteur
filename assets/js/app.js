// ============================================================
// assets/js/app.js
// MODIFICATIONS :
//   LOT 2 : addLine() génère les colonnes Unité + Qté séparées
//            calcLine() utilise uniquement le champ qty numérique
//   LOT 3 : calcTotals() lit le taux TVA depuis le select #taux-tva-select
// ============================================================

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// ---- Auto-dismiss alerts ----
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => el.style.opacity = '0', 4000);
    setTimeout(() => el.remove(), 4500);
});

// ---- Lines editor ----
let lineCount = 0;

/**
 * LOT 2 : addLine() génère maintenant deux colonnes séparées pour
 * l'unité (select) et la quantité (input[type=number]).
 */
function addLine(tableId, products) {
    const tbody = document.querySelector('#' + tableId + ' tbody');
    lineCount++;
    const idx = lineCount;

    const productOptions = (products || []).map(p =>
        `<option value="${p.reference}" data-prix="${p.prix}" data-designation="${p.designation}">`
        + `${p.reference} — ${p.designation}</option>`
    ).join('');

    // LOT 2 : Liste des unités de mesure disponibles
    const uniteOptions = ['U','Kg','Pièce','m²','m³','L','T','Forfait','Heure','Jour']
        .map(u => `<option value="${u}">${u}</option>`).join('');

    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <select class="form-control form-control-sm ref-select"
                onchange="fillFromProduct(this, ${idx})">
                <option value="">-- Saisir --</option>
                ${productOptions}
            </select>
        </td>
        <td>
            <input type="text" class="form-control form-control-sm"
                name="lines[${idx}][reference]" id="ref_${idx}" placeholder="Réf.">
        </td>
        <td style="word-wrap:break-word;word-break:break-all;white-space:normal;max-width:200px">
            <input type="text" class="form-control form-control-sm"
                name="lines[${idx}][designation]" id="des_${idx}"
                placeholder="Désignation" required>
        </td>
        <td>
            <input type="number" step="0.01" class="form-control form-control-sm"
                name="lines[${idx}][prix]" id="prix_${idx}"
                placeholder="0.00" oninput="calcLine(${idx})" value="0">
        </td>
        <!-- LOT 2 : Sélecteur d'unité -->
        <td>
            <select class="form-control form-control-sm"
                name="lines[${idx}][unite]" id="unite_${idx}"
                onchange="calcLine(${idx})">
                ${uniteOptions}
            </select>
        </td>
        <!-- LOT 2 : Input numérique pour la quantité -->
        <td>
            <input type="number" step="0.001" min="0" class="form-control form-control-sm"
                name="lines[${idx}][quantite]" id="qty_${idx}"
                placeholder="1" oninput="calcLine(${idx})" value="1">
        </td>
        <td>
            <input type="number" step="0.01" class="form-control form-control-sm"
                name="lines[${idx}][total]" id="tot_${idx}"
                placeholder="0.00" readonly value="0">
        </td>
        <td>
            <button type="button" class="remove-line"
                onclick="this.closest('tr').remove(); calcTotals()">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(row);
    calcLine(idx);
}

function fillFromProduct(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) return;
    document.getElementById('ref_'  + idx).value = opt.value;
    document.getElementById('des_'  + idx).value = opt.dataset.designation || '';
    document.getElementById('prix_' + idx).value = opt.dataset.prix || 0;
    calcLine(idx);
}

/**
 * LOT 2 : calcLine() refactorisé
 * La quantité provient désormais exclusivement du champ numérique #qty_N.
 * L'unité (select #unite_N) n'intervient pas dans le calcul financier
 * mais est transmise au backend via name="lines[N][unite]".
 * Formule : Total = Prix Unitaire × Quantité
 */
function calcLine(idx) {
    const prix = parseFloat(document.getElementById('prix_' + idx)?.value) || 0;
    const qty  = parseFloat(document.getElementById('qty_'  + idx)?.value) || 0;
    const tot  = document.getElementById('tot_' + idx);
    if (tot) tot.value = (prix * qty).toFixed(2);
    calcTotals();
}

/**
 * LOT 3 : calcTotals() refactorisé
 * Le taux de TVA est lu dynamiquement depuis le select #taux-tva-select.
 * Si le select n'existe pas (page sans formulaire), on utilise 20% par défaut.
 * Événement : onchange sur #taux-tva-select déclenche calcTotals() directement.
 */
function calcTotals() {
    // Somme de tous les totaux de lignes
    let ht = 0;
    document.querySelectorAll('[id^="tot_"]').forEach(el => {
        ht += parseFloat(el.value || 0);
    });

    // LOT 3 : lecture du taux TVA depuis le sélecteur (10, 15 ou 20)
    const tauxSelect = document.getElementById('taux-tva-select');
    const tauxPct    = tauxSelect ? parseFloat(tauxSelect.value) : 20;
    const tva        = ht * (tauxPct / 100);
    const ttc        = ht + tva;

    const safe = v => isNaN(v) ? '0.00' : v.toFixed(2);
    const set  = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.textContent = safe(v) + ' MAD';
    };

    set('total-ht',  ht);
    set('total-tva', tva);
    set('total-ttc', ttc);

    // Mise à jour des champs cachés pour la soumission du formulaire
    const hiddenHT  = document.getElementById('hidden-ht');
    const hiddenTTC = document.getElementById('hidden-ttc');
    if (hiddenHT)  hiddenHT.value  = safe(ht);
    if (hiddenTTC) hiddenTTC.value = safe(ttc);
}

// ---- Confirm delete ----
function confirmDelete(url, label) {
    if (confirm('Supprimer ' + (label || 'cet élément') + ' ? Cette action est irréversible.')) {
        window.location = url;
    }
}

// ---- Print invoice ----
function printDoc() { window.print(); }

// ---- Search filter (inline) ----
const searchInput = document.getElementById('search-input');
if (searchInput) {
    searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
