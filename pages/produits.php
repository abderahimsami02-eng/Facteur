<?php
// produits.php — LOT 6 : Correction "Undefined array key" lignes 10, 31, 39, 40
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();
$pageTitle  = 'Produits';
$activePage = 'produits';

// LOT 6 – Sécurisation $_GET['action'] et $_GET['id']
$action = $_GET['action'] ?? '';
$getid  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'delete' && $getid) {
    $db->prepare("DELETE FROM produits WHERE id=?")->execute([$getid]);
    header('Location: produits.php?msg=deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $ref  = trim($_POST['reference']  ?? '');
    $des  = trim($_POST['designation'] ?? '');
    $prix = (float)($_POST['prix']    ?? 0);
    if ($des) {
        if ($id) {
            $db->prepare("UPDATE produits SET reference=?,designation=?,prix=? WHERE id=?")
               ->execute([$ref, $des, $prix, $id]);
        } else {
            $db->prepare("INSERT INTO produits (reference,designation,prix) VALUES (?,?,?)")
               ->execute([$ref, $des, $prix]);
        }
        header('Location: produits.php?msg=saved'); exit;
    }
}

$edit = null;
if ($action === 'edit' && $getid) {
    $s = $db->prepare("SELECT * FROM produits WHERE id=?");
    $s->execute([$getid]);
    $edit = $s->fetch();
}

// LOT 6 – Sécurisation $_GET['msg']
$msg = $_GET['msg'] ?? '';

$produits = $db->query("SELECT * FROM produits ORDER BY designation")->fetchAll();

ob_start();
?>
<?php if ($msg === 'saved'): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Produit enregistré.</div>
<?php endif; ?>
<?php if ($msg === 'deleted'): ?>
<div class="alert alert-danger"><i class="fas fa-trash"></i> Produit supprimé.</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-boxes"></i> Catalogue produits (<?= count($produits) ?>)</span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Désignation</th>
                        <th class="text-right">Prix (MAD)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($produits as $p): ?>
                <tr>
                    <td><span class="badge badge-info"><?= htmlspecialchars($p['reference']) ?></span></td>
                    <td class="fw-bold"><?= htmlspecialchars($p['designation']) ?></td>
                    <td class="text-right"><?= number_format($p['prix'], 2) ?></td>
                    <td class="actions-col">
                        <a href="produits.php?action=edit&id=<?= $p['id'] ?>"
                           class="btn btn-sm btn-outline btn-icon">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button class="btn btn-sm btn-danger btn-icon"
                            onclick="confirmDelete('produits.php?action=delete&id=<?= $p['id'] ?>',
                            '<?= htmlspecialchars($p['designation']) ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($produits)): ?>
                <tr><td colspan="4" class="text-center text-muted" style="padding:30px">Aucun produit.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-<?= $edit ? 'edit':'plus' ?>"></i>
                <?= $edit ? 'Modifier' : 'Nouveau produit' ?>
            </span>
            <?php if ($edit): ?>
            <a href="produits.php" class="btn btn-sm btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
        <form method="post" action="">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">Référence</label>
                <input type="text" name="reference" class="form-control"
                    value="<?= htmlspecialchars($edit['reference'] ?? '') ?>"
                    placeholder="Ex: F1">
            </div>
            <div class="form-group" style="margin-bottom:12px">
                <label class="form-label">Désignation *</label>
                <input type="text" name="designation" class="form-control"
                    value="<?= htmlspecialchars($edit['designation'] ?? '') ?>" required>
            </div>
            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">Prix unitaire (MAD) *</label>
                <input type="number" step="0.01" name="prix" class="form-control"
                    value="<?= $edit['prix'] ?? 0 ?>" required>
            </div>
            <button type="submit" class="btn btn-primary"
                style="width:100%;justify-content:center">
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
