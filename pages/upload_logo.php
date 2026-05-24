<?php
/**
 * upload_logo.php — Endpoint AJAX pour upload / suppression du logo
 * Appelé en POST depuis la page Paramètres
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Sécurité : connexion obligatoire
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Non autorisé']);
    exit;
}

$db  = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? 'upload';

// ── SUPPRESSION DU LOGO ──────────────────────────────────────────────────────
if ($action === 'delete') {
    $row = $db->query("SELECT logo_path FROM entreprise WHERE id=1")->fetch();
    if (!empty($row['logo_path'])) {
        $abs = __DIR__ . '/../' . ltrim($row['logo_path'], '/');
        if (file_exists($abs)) @unlink($abs);
    }
    $db->exec("UPDATE entreprise SET logo_path = NULL WHERE id = 1");
    echo json_encode(['ok' => true, 'msg' => 'Logo supprimé.']);
    exit;
}

// ── UPLOAD DU LOGO ───────────────────────────────────────────────────────────
if (empty($_FILES['logo'])) {
    echo json_encode(['ok' => false, 'msg' => 'Aucun fichier reçu.']);
    exit;
}

$file   = $_FILES['logo'];
$maxSize = 2 * 1024 * 1024; // 2 Mo
$allowed = ['image/png', 'image/jpeg', 'image/jpg'];
$exts    = ['png', 'jpg', 'jpeg'];

// Vérification taille
if ($file['size'] > $maxSize) {
    echo json_encode(['ok' => false, 'msg' => 'Fichier trop lourd (max 2 Mo).']);
    exit;
}

// Vérification type MIME réel (pas juste l'extension)
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeReal = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeReal, $allowed)) {
    echo json_encode(['ok' => false, 'msg' => 'Format non autorisé. Utilisez PNG, JPG ou JPEG.']);
    exit;
}

// Extension sécurisée
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $exts)) $ext = ($mimeReal === 'image/png') ? 'png' : 'jpg';

// Dossier de destination
$uploadDir = __DIR__ . '/../uploads/logos/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// Nom unique pour éviter les collisions et le cache navigateur
$filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destAbs  = $uploadDir . $filename;
$destRel  = 'uploads/logos/' . $filename; // chemin relatif stocké en BDD

// Supprimer l'ancien logo s'il existe
$old = $db->query("SELECT logo_path FROM entreprise WHERE id=1")->fetch();
if (!empty($old['logo_path'])) {
    $oldAbs = __DIR__ . '/../' . ltrim($old['logo_path'], '/');
    if (file_exists($oldAbs)) @unlink($oldAbs);
}

// Déplacer le fichier uploadé
if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
    echo json_encode(['ok' => false, 'msg' => 'Erreur lors de l\'enregistrement du fichier.']);
    exit;
}

// Sauvegarder en BDD
$db->prepare("UPDATE entreprise SET logo_path = ? WHERE id = 1")->execute([$destRel]);

// Retourner l'URL publique pour preview immédiat
$logoUrl = BASE_URL . $destRel;
echo json_encode(['ok' => true, 'msg' => 'Logo mis à jour.', 'url' => $logoUrl]);
