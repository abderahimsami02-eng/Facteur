<?php
// ============================================================
// clients.php
// MODIFICATIONS :
//   LOT 1 : Ajout champ ICE (sauvegarde + formulaire)
//   LOT 6 : Correction des erreurs "Undefined array key"
//           Lignes 12, 35, 43, 44 → isset() / ?? sur les vars $_GET
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();
$pageTitle = 'Clients';
$activePage = 'clients';
$msg = '';

// LOT 6 – Ligne 12 : sécurisation de $_GET['action'] et $_GET['id']
// Avant : if ($_GET['action'] === 'delete' && $_GET['id'])  → Undefined array key
// Après : utilisation de l'opérateur ?? pour valeur par défaut
$action = $_GET['action'] ?? '';
$getid  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Delete
if ($action === 'delete' && $getid) {
    $db->prepare("DELETE FROM clients WHERE id=?")->execute([$getid]);
    header('Location: clients.php?msg=deleted'); exit;
}

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id'] ?? 0);
    $nom   = trim($_POST['nom'] ?? '');
    $adr   = trim($_POST['adresse'] ?? '');
    $tel   = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    // LOT 1 : récupération du champ ICE
    $ice   = trim($_POST['ice'] ?? '');

    if ($nom) {
        if ($id) {
            // LOT 1 : mise à jour avec le champ ice
            $db->prepare("UPDATE clients SET nom=?,adresse=?,telephone=?,email=?,ice=? WHERE id=?")
               ->execute([$nom, $adr, $tel, $email, $ice, $id]);
        } else {
            // LOT 1 : insertion avec le champ ice
            $db->prepare("INSERT INTO clients (nom,adresse,telephone,email,ice) VALUES (?,?,?,?,?)")
               ->execute([$nom, $adr, $tel, $email, $ice]);
        }
        header('Location: clients.php?msg=saved'); exit;
    }
}

// LOT 6 – Ligne 35 : sécurisation de la récupération en édition
// Avant : if ($_GET['action'] === 'edit' && $_GET['id'])  → Undefined array key
// Après : utilisation de $action et $getid déjà sécurisés
$edit = null;
if ($action === 'edit' && $getid) {
    $s = $db->prepare("SELECT * FROM clients WHERE id=?");
    $s->execute([$getid]);
    $edit = $s->fetch();
}

// LOT 6 – Lignes 43, 44 : sécurisation de $_GET['msg']
// Avant : if ($_GET['msg'] === 'saved')  → Undefined array key
// Après : utilisation de ?? ''
$msg = $_GET['msg'] ?? '';

$clients = $db->query("SELECT * FROM clients ORDER BY nom")->fetchAll();

ob_start();
?>
<?php if ($msg === 'saved'): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Client enregistré.</div>
<?php endif; ?>
<?php if ($msg === 'deleted'): ?>
<div class="alert alert-danger"><i class="fas fa-trash"></i> Client supprimé.</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start">
    <!-- Liste des clients -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-users"></i> Liste des clients (<?= count($clients) ?>)</span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>ICE</th><!-- LOT 1 : affichage colonne ICE -->
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Adresse</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td class="fw-bold"><?= htmlspecialchars($c['nom']) ?></td>
                    <!-- LOT 1 : affichage de l'ICE dans la liste -->
                    <td><span style="font-family:monospace;font-size:11px"><?= htmlspecialchars($c['ice'] ?? '—') ?></span></td>
                    <td><?= htmlspecialchars($c['telephone'] ?: '—') ?></td>
                    <td><?= htmlspecialchars($c['email'] ?: '—') ?></td>
                    <td><?= htmlspecialchars($c['adresse'] ?: '—') ?></td>
                    <td class="actions-col">
                        <a href="clients.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline btn-icon"><i class="fas fa-edit"></i></a>
                        <button class="btn btn-sm btn-danger btn-icon"
                            onclick="confirmDelete('clients.php?action=delete&id=<?= $c['id'] ?>', '<?= htmlspecialchars($c['nom']) ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($clients)): ?>
                <tr><td colspan="6" class="text-center text-muted" style="padding:30px">Aucun client.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Formulaire -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-<?= $edit ? 'edit' : 'user-plus' ?>"></i>
                <?= $edit ? 'Modifier' : 'Nouveau client' ?>
            </span>
            <?php if ($edit): ?>
            <a href="clients.php" class="btn btn-sm btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
        <form method="post" action="">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">

            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">Nom *</label>
                <input type="text" name="nom" class="form-control"
                    value="<?= htmlspecialchars($edit['nom'] ?? '') ?>" required>
            </div>

            <!-- LOT 1 : Champ ICE Client dans le formulaire -->
            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">
                    ICE Client
                    <span style="font-size:10px;color:#64748b;font-weight:400">(Identifiant Commun de l'Entreprise)</span>
                </label>
                <input type="text" name="ice" class="form-control"
                    value="<?= htmlspecialchars($edit['ice'] ?? '') ?>"
                    placeholder="Ex : 002212345600023"
                    maxlength="20"
                    style="font-family:monospace">
            </div>

            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">Adresse</label>
                <input type="text" name="adresse" class="form-control"
                    value="<?= htmlspecialchars($edit['adresse'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" class="form-control"
                    value="<?= htmlspecialchars($edit['telephone'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                    value="<?= htmlspecialchars($edit['email'] ?? '') ?>">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                <i class="fas fa-save"></i> Enregistrer
            </button>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/header.php';
echo $content;
require __DIR__ . '/../includes/footer.php';
