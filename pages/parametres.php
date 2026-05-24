<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db = getDB();
$pageTitle = 'Paramètres';
$activePage = 'parametres';
$pwdError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['section'] ?? '') === 'entreprise') {
    $db->prepare("UPDATE entreprise SET nom=?,adresse=?,telephone=?,email=?,site=?,rc=?,patente=?,if_number=?,cnss=?,ice=? WHERE id=1")
       ->execute([
           trim($_POST['nom']??''), trim($_POST['adresse']??''), trim($_POST['telephone']??''),
           trim($_POST['email']??''), trim($_POST['site']??''), trim($_POST['rc']??''),
           trim($_POST['patente']??''), trim($_POST['if_number']??''),
           trim($_POST['cnss']??''), trim($_POST['ice']??''),
       ]);
    header('Location: parametres.php?msg=saved&tab=entreprise'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['section'] ?? '') === 'password') {
    $user = currentUser();
    $cur  = $_POST['current_password'] ?? '';
    $new  = $_POST['new_password']     ?? '';
    $con  = $_POST['confirm_password'] ?? '';
    $stmt = $db->prepare("SELECT password FROM utilisateurs WHERE id=?");
    $stmt->execute([$user['id']]); $row = $stmt->fetch();
    if (!password_verify($cur, $row['password'])) {
        $pwdError = "Mot de passe actuel incorrect.";
    } elseif ($new !== $con || strlen($new) < 4) {
        $pwdError = "Les mots de passe ne correspondent pas ou trop courts (min 4).";
    } else {
        $db->prepare("UPDATE utilisateurs SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        header('Location: parametres.php?msg=pwdsaved&tab=securite'); exit;
    }
}

$e        = getEntreprise();
$logoUrl  = !empty($e['logo_path']) ? BASE_URL . $e['logo_path'] : '';
$activeTab = $_GET['tab'] ?? 'logo';
ob_start();
?>
<?php $msg = $_GET['msg'] ?? ''; ?>
<?php if ($msg==='saved'):    ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Paramètres enregistrés.</div><?php endif; ?>
<?php if ($msg==='pwdsaved'): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Mot de passe mis à jour.</div><?php endif; ?>

<style>
.tabs-bar{display:flex;gap:4px;margin-bottom:20px;border-bottom:2px solid var(--gray-200)}
.tab-btn{display:flex;align-items:center;gap:8px;padding:10px 20px;border:none;background:none;cursor:pointer;font-size:13px;font-weight:600;color:var(--gray-500);border-bottom:3px solid transparent;margin-bottom:-2px;border-radius:6px 6px 0 0;transition:all .15s}
.tab-btn:hover{color:var(--primary);background:var(--gray-50)}
.tab-btn.active{color:var(--primary);border-bottom-color:var(--primary);background:#fff}
.tab-content{display:none}.tab-content.active{display:block}
.logo-drop-zone{border:2px dashed var(--gray-300);border-radius:12px;padding:40px 20px;text-align:center;cursor:pointer;transition:all .2s;background:var(--gray-50);position:relative}
.logo-drop-zone:hover,.logo-drop-zone.drag-over{border-color:var(--primary-light);background:#eff6ff}
.logo-drop-icon{font-size:40px;color:var(--gray-300);margin-bottom:12px}
.logo-drop-zone:hover .logo-drop-icon{color:var(--primary-light)}
.logo-preview-wrap{display:flex;flex-direction:column;align-items:center;gap:14px;padding:24px;background:#f8fafc;border-radius:12px;border:1px solid var(--gray-200)}
.logo-preview-wrap img{max-width:200px;max-height:100px;object-fit:contain;border-radius:6px;border:1px solid var(--gray-200);background:repeating-conic-gradient(#e0e0e0 0% 25%,#fff 0% 50%) 0 0/20px 20px;padding:6px}
.logo-placeholder-text{font-size:22px;font-weight:900;color:var(--primary);letter-spacing:1px;padding:14px 24px;background:#eff6ff;border-radius:8px;border:1px solid #bfdbfe}
.format-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:var(--gray-100);color:var(--gray-700);margin:2px}
.upload-progress{display:none;margin-top:12px}
.progress-bar-inner{height:6px;background:var(--gray-200);border-radius:3px;overflow:hidden}
.progress-fill{height:100%;background:var(--primary-light);border-radius:3px;width:0%;transition:width .3s}
.upload-status{font-size:12px;margin-top:6px;text-align:center}
.doc-preview-mini{border:1px solid var(--gray-200);border-radius:8px;overflow:hidden;font-size:11px;background:#fff}
.doc-preview-mini .doc-top{display:flex;align-items:flex-start;justify-content:space-between;padding:12px 16px;border-bottom:1px solid var(--gray-100)}
.doc-preview-mini .doc-title{font-size:14px;font-weight:700;color:var(--primary)}
</style>

<!-- ONGLETS -->
<div class="tabs-bar">
    <button class="tab-btn <?= $activeTab==='logo'?'active':'' ?>" onclick="switchTab('logo')"><i class="fas fa-image"></i> Logo de l'entreprise</button>
    <button class="tab-btn <?= $activeTab==='entreprise'?'active':'' ?>" onclick="switchTab('entreprise')"><i class="fas fa-building"></i> Informations</button>
    <button class="tab-btn <?= $activeTab==='securite'?'active':'' ?>" onclick="switchTab('securite')"><i class="fas fa-lock"></i> Sécurité</button>
</div>

<!-- ONGLET LOGO -->
<div class="tab-content <?= $activeTab==='logo'?'active':'' ?>" id="tab-logo">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start">

  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-cloud-upload-alt"></i> Uploader un logo</span></div>
    <div class="logo-drop-zone" id="dropZone" onclick="document.getElementById('logoInput').click()">
      <input type="file" id="logoInput" accept=".png,.jpg,.jpeg" style="display:none" onchange="handleFileSelect(this.files[0])">
      <div class="logo-drop-icon"><i class="fas fa-image"></i></div>
      <div style="font-size:14px;font-weight:600;color:var(--gray-700);margin-bottom:8px">Glissez votre logo ici ou cliquez pour parcourir</div>
      <div>
        <span class="format-badge"><i class="fas fa-check"></i> PNG</span>
        <span class="format-badge"><i class="fas fa-check"></i> JPG</span>
        <span class="format-badge"><i class="fas fa-check"></i> JPEG</span>
        &nbsp;·&nbsp; Max <strong>2 Mo</strong>
      </div>
      <div style="font-size:12px;color:#94a3b8;margin-top:6px">PNG avec fond transparent recommandé</div>
    </div>
    <div class="upload-progress" id="uploadProgress">
      <div class="progress-bar-inner"><div class="progress-fill" id="progressFill"></div></div>
      <div class="upload-status" id="uploadStatus">Envoi en cours...</div>
    </div>
    <div id="uploadMsg" style="margin-top:12px;display:none"></div>
    <?php if ($logoUrl): ?>
    <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--gray-100)" id="deleteBtnWrap">
      <button class="btn btn-danger btn-sm" id="btnDeleteLogo" onclick="deleteLogo()">
        <i class="fas fa-trash"></i> Supprimer le logo actuel
      </button>
    </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-eye"></i> Aperçu en temps réel</span></div>
    <div class="logo-preview-wrap" id="logoPreviewWrap">
      <?php if ($logoUrl): ?>
        <img src="<?= htmlspecialchars($logoUrl) ?>?v=<?= time() ?>" id="logoPreviewImg" alt="Logo">
        <div style="font-size:12px;color:var(--gray-500)"><i class="fas fa-check-circle" style="color:var(--success)"></i> Logo configuré</div>
      <?php else: ?>
        <div class="logo-placeholder-text"><?= htmlspecialchars(strtoupper(substr($e['nom']??'SWV',0,3))) ?></div>
        <div style="font-size:12px;color:var(--gray-500)">Aucun logo — le nom s'affichera à la place</div>
      <?php endif; ?>
    </div>
    <div style="margin-top:18px">
      <div style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px">Rendu dans un document PDF</div>
      <div class="doc-preview-mini">
        <div class="doc-top" style="border-left:4px solid #1a3a8f">
          <div id="previewLogoArea">
            <?php if ($logoUrl): ?>
              <img src="<?= htmlspecialchars($logoUrl) ?>?v=<?= time() ?>" style="max-width:90px;max-height:40px;object-fit:contain" alt="logo">
            <?php else: ?>
              <span style="font-size:14px;font-weight:900;color:#1a3a8f"><?= htmlspecialchars($e['nom']??'SWV') ?></span>
            <?php endif; ?>
          </div>
          <div class="doc-title">Facture</div>
        </div>
        <div style="padding:8px 16px;color:var(--gray-400);font-style:italic;font-size:11px">
          DATE: <?= date('d/m/Y') ?> &nbsp;|&nbsp; N°: F<?= date('Y-m') ?>-0001
        </div>
      </div>
    </div>
  </div>

</div>
</div><!-- /tab-logo -->

<!-- ONGLET ENTREPRISE -->
<div class="tab-content <?= $activeTab==='entreprise'?'active':'' ?>" id="tab-entreprise">
<div class="card">
  <div class="card-header"><span class="card-title"><i class="fas fa-building"></i> Informations de l'entreprise</span></div>
  <form method="post" action="">
    <input type="hidden" name="section" value="entreprise">
    <div class="form-grid">
      <div class="form-group"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($e['nom']??'') ?>" required></div>
      <div class="form-group"><label class="form-label">Téléphone</label><input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($e['telephone']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($e['email']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Site web</label><input type="text" name="site" class="form-control" value="<?= htmlspecialchars($e['site']??'') ?>"></div>
      <div class="form-group" style="grid-column:span 2"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($e['adresse']??'') ?>"></div>
    </div>
    <div style="background:var(--gray-50);border-radius:8px;padding:16px;margin:16px 0">
      <div style="font-size:12px;font-weight:700;color:var(--gray-500);margin-bottom:12px;text-transform:uppercase">Numéros légaux</div>
      <div class="form-grid">
        <div class="form-group"><label class="form-label">RC</label><input type="text" name="rc" class="form-control" value="<?= htmlspecialchars($e['rc']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Patente</label><input type="text" name="patente" class="form-control" value="<?= htmlspecialchars($e['patente']??'') ?>"></div>
        <div class="form-group"><label class="form-label">IF</label><input type="text" name="if_number" class="form-control" value="<?= htmlspecialchars($e['if_number']??'') ?>"></div>
        <div class="form-group"><label class="form-label">CNSS</label><input type="text" name="cnss" class="form-control" value="<?= htmlspecialchars($e['cnss']??'') ?>"></div>
        <div class="form-group" style="grid-column:span 2"><label class="form-label">ICE</label><input type="text" name="ice" class="form-control" value="<?= htmlspecialchars($e['ice']??'') ?>"></div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
  </form>
</div>
</div>

<!-- ONGLET SECURITE -->
<div class="tab-content <?= $activeTab==='securite'?'active':'' ?>" id="tab-securite">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-lock"></i> Changer le mot de passe</span></div>
    <?php if ($pwdError): ?><div class="alert alert-danger"><?= htmlspecialchars($pwdError) ?></div><?php endif; ?>
    <form method="post" action="">
      <input type="hidden" name="section" value="password">
      <div class="form-group" style="margin-bottom:12px"><label class="form-label">Mot de passe actuel</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="form-group" style="margin-bottom:12px">
        <label class="form-label">Nouveau mot de passe</label>
        <input type="password" name="new_password" class="form-control" oninput="checkStrength(this.value)" required>
        <div id="strengthBar" style="height:4px;border-radius:2px;margin-top:6px;background:var(--gray-200);overflow:hidden"><div id="strengthFill" style="height:100%;width:0%;transition:all .3s;border-radius:2px"></div></div>
        <div id="strengthLabel" style="font-size:11px;margin-top:3px;color:var(--gray-500)"></div>
      </div>
      <div class="form-group" style="margin-bottom:20px"><label class="form-label">Confirmer</label><input type="password" name="confirm_password" class="form-control" required></div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Mettre à jour</button>
    </form>
  </div>
  <div class="card" style="background:#fffbeb;border:1px solid #fde68a">
    <div class="card-header"><span class="card-title" style="color:#92400e"><i class="fas fa-shield-alt"></i> Conseils de sécurité</span></div>
    <ul style="font-size:13px;color:#78350f;line-height:2;padding-left:18px">
      <li>Utilisez au moins 8 caractères</li>
      <li>Mélangez lettres, chiffres et symboles</li>
      <li>Ne réutilisez pas un ancien mot de passe</li>
      <li>Changez régulièrement votre mot de passe</li>
    </ul>
  </div>
</div>
</div>

<script>
function switchTab(name){
    document.querySelectorAll('.tab-content').forEach(el=>el.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(el=>el.classList.remove('active'));
    document.getElementById('tab-'+name)?.classList.add('active');
    document.querySelectorAll('.tab-btn').forEach(btn=>{if(btn.getAttribute('onclick')?.includes(name))btn.classList.add('active');});
    history.replaceState(null,'','?tab='+name);
}
const dropZone=document.getElementById('dropZone');
if(dropZone){
    ['dragenter','dragover'].forEach(ev=>dropZone.addEventListener(ev,e=>{e.preventDefault();dropZone.classList.add('drag-over');}));
    ['dragleave','drop'].forEach(ev=>dropZone.addEventListener(ev,e=>{e.preventDefault();dropZone.classList.remove('drag-over');}));
    dropZone.addEventListener('drop',e=>{const f=e.dataTransfer.files[0];if(f)handleFileSelect(f);});
}
function handleFileSelect(file){
    if(!file)return;
    if(file.size>2*1024*1024)return showMsg('danger','Fichier trop lourd (max 2 Mo).');
    if(!['image/png','image/jpeg'].includes(file.type))return showMsg('danger','Format non autorisé. Utilisez PNG ou JPG.');
    const reader=new FileReader();
    reader.onload=e=>updatePreview(e.target.result);
    reader.readAsDataURL(file);
    uploadLogo(file);
}
function uploadLogo(file){
    const form=new FormData();form.append('action','upload');form.append('logo',file);
    const prog=document.getElementById('uploadProgress'),fill=document.getElementById('progressFill'),status=document.getElementById('uploadStatus');
    prog.style.display='block';fill.style.width='10%';status.textContent='Envoi en cours...';
    const xhr=new XMLHttpRequest();xhr.open('POST','upload_logo.php');
    xhr.upload.onprogress=e=>{if(e.lengthComputable)fill.style.width=Math.round(e.loaded/e.total*90)+'%';};
    xhr.onload=()=>{
        fill.style.width='100%';
        try{
            const res=JSON.parse(xhr.responseText);
            if(res.ok){
                status.textContent='✓ Logo enregistré !';
                showMsg('success','✓ Logo mis à jour avec succès.');
                if(res.url)updatePreview(res.url+'?v='+Date.now());
                if(!document.getElementById('btnDeleteLogo')){
                    const div=document.createElement('div');
                    div.id='deleteBtnWrap';div.style.cssText='margin-top:16px;padding-top:16px;border-top:1px solid var(--gray-100)';
                    div.innerHTML='<button class="btn btn-danger btn-sm" id="btnDeleteLogo" onclick="deleteLogo()"><i class="fas fa-trash"></i> Supprimer le logo actuel</button>';
                    document.getElementById('uploadMsg').after(div);
                }
            }else{fill.style.background='#dc2626';status.textContent='✗ Erreur';showMsg('danger',res.msg||'Erreur inconnue.');}
        }catch(e){showMsg('danger','Réponse serveur invalide.');}
        setTimeout(()=>{prog.style.display='none';fill.style.width='0%';fill.style.background='';},2500);
    };
    xhr.onerror=()=>{showMsg('danger','Erreur réseau.');prog.style.display='none';};
    xhr.send(form);
}
function updatePreview(src){
    document.getElementById('logoPreviewWrap').innerHTML=`<img src="${src}" style="max-width:200px;max-height:100px;object-fit:contain;border-radius:6px;border:1px solid #e2e8f0;background:repeating-conic-gradient(#e0e0e0 0% 25%,#fff 0% 50%) 0 0/20px 20px;padding:6px" alt="Logo"><div style="font-size:12px;color:var(--gray-500)"><i class="fas fa-check-circle" style="color:#16a34a"></i> Logo configuré</div>`;
    const pa=document.getElementById('previewLogoArea');
    if(pa)pa.innerHTML=`<img src="${src}" style="max-width:90px;max-height:40px;object-fit:contain" alt="logo">`;
}
function deleteLogo(){
    if(!confirm('Supprimer le logo ?'))return;
    fetch('upload_logo.php',{method:'POST',body:new URLSearchParams({action:'delete'})})
        .then(r=>r.json()).then(res=>{
            if(res.ok){
                showMsg('success','✓ Logo supprimé.');
                const nom=<?= json_encode(strtoupper(substr($e['nom']??'SWV',0,3))) ?>;
                const full=<?= json_encode($e['nom']??'SWV') ?>;
                document.getElementById('logoPreviewWrap').innerHTML=`<div class="logo-placeholder-text">${nom}</div><div style="font-size:12px;color:var(--gray-500)">Aucun logo</div>`;
                const pa=document.getElementById('previewLogoArea');if(pa)pa.innerHTML=`<span style="font-size:14px;font-weight:900;color:#1a3a8f">${full}</span>`;
                document.getElementById('deleteBtnWrap')?.remove();
            }else showMsg('danger',res.msg);
        }).catch(()=>showMsg('danger','Erreur réseau.'));
}
function showMsg(type,text){
    const el=document.getElementById('uploadMsg');
    el.style.display='block';el.className='alert alert-'+(type==='success'?'success':'danger');el.innerHTML=text;
    setTimeout(()=>el.style.display='none',4500);
}
function checkStrength(v){
    let s=0;if(v.length>=8)s++;if(v.length>=12)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
    const colors=['#dc2626','#f97316','#eab308','#16a34a','#15803d'];
    const labels=['Très faible','Faible','Moyen','Fort','Très fort'];
    const fill=document.getElementById('strengthFill'),label=document.getElementById('strengthLabel');
    if(fill){fill.style.width=(s*20)+'%';fill.style.background=colors[s-1]||'#dc2626';}
    if(label)label.textContent=v?(labels[s-1]||'Très faible'):'';
}
</script>
<?php
$content=ob_get_clean();
require __DIR__.'/../includes/header.php';
echo $content;
require __DIR__.'/../includes/footer.php';
