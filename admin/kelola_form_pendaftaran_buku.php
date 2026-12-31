<?php
/*
 * admin/kelola_form_pendaftaran_buku.php
 * Form Builder Buku ISBN — pengelolaan pertanyaan Lampiran A, B, dan Pelengkap.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}
mysqli_report(MYSQLI_REPORT_OFF);

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function goForm(string $q = ''): void {
    header('Location: kelola_form_pendaftaran_buku.php' . ($q !== '' ? '?' . $q : ''));
    exit;
}
function flashForm(string $m, string $t = 'success'): void {
    $_SESSION['flash_form_buku'] = ['message'=>$m, 'type'=>$t];
}
function tableExists(mysqli $db, string $table): bool {
    $safe = mysqli_real_escape_string($db, $table);
    $r = mysqli_query($db, "SHOW TABLES LIKE '$safe'");
    return $r && mysqli_num_rows($r) > 0;
}
function optionsList(string $raw): array {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []), static fn($v)=>$v !== ''));
}

$sections = [
    'A'=>['name'=>'Lampiran A','title'=>'Surat Pernyataan','desc'=>'Identitas pengusul, data naskah, dan pernyataan.','table'=>'form_pertanyaan_buku_a','icon'=>'fa-file-signature','tone'=>'blue'],
    'B'=>['name'=>'Lampiran B','title'=>'Biodata Penulis','desc'=>'Identitas penulis, pendidikan, kontak, dan riwayat.','table'=>'form_pertanyaan_buku_b','icon'=>'fa-users','tone'=>'purple'],
    'PELENGKAP'=>['name'=>'Lampiran Pelengkap','title'=>'Dokumen Pendukung','desc'=>'Informasi dan pertanyaan dokumen pendukung.','table'=>'form_pertanyaan_buku_pelengkap','icon'=>'fa-paperclip','tone'=>'green']
];
$types = [
    'text'=>'Teks singkat','textarea'=>'Paragraf','number'=>'Angka',
    'select'=>'Pilihan jawaban (Dropdown)','heading'=>'Judul bagian'
];
if (empty($_SESSION['csrf_form_buku'])) $_SESSION['csrf_form_buku'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_form_buku'];

foreach ($sections as $s) {
    if (!tableExists($koneksi, $s['table'])) {
        http_response_code(500);
        exit('Tabel ' . h($s['table']) . ' belum tersedia. Pastikan struktur database Form Builder Buku ISBN sudah dibuat.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $token)) {
        http_response_code(403);
        exit('Token keamanan tidak valid. Muat ulang halaman dan coba kembali.');
    }
    $action = (string)($_POST['action'] ?? '');
    $section = (string)($_POST['section'] ?? '');
    if (!isset($sections[$section])) {
        flashForm('Bagian formulir tidak valid.', 'danger');
        goForm();
    }
    $table = $sections[$section]['table'];

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) { flashForm('ID pertanyaan tidak valid.','danger'); goForm('section='.$section); }
        $st = mysqli_prepare($koneksi, "DELETE FROM `$table` WHERE id=?");
        if (!$st) { flashForm('Gagal menyiapkan penghapusan: '.mysqli_error($koneksi),'danger'); goForm('section='.$section); }
        mysqli_stmt_bind_param($st,'i',$id);
        $ok = mysqli_stmt_execute($st);
        $affected = mysqli_stmt_affected_rows($st);
        $err = mysqli_stmt_error($st);
        mysqli_stmt_close($st);
        flashForm($ok && $affected ? 'Pertanyaan berhasil dihapus.' : ($err ?: 'Pertanyaan tidak ditemukan.'), $ok && $affected ? 'success':'danger');
        goForm('section='.$section);
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $label = trim((string)($_POST['label'] ?? ''));
        $type = (string)($_POST['type'] ?? 'text');
        $required = isset($_POST['required']) ? 1 : 0;
        $options = trim((string)($_POST['options'] ?? ''));
        $order = max(1, min(9999, (int)($_POST['order'] ?? 1)));
        $active = isset($_POST['active']) ? 1 : 0;

        if ($label === '') { flashForm('Label pertanyaan wajib diisi.','danger'); goForm(($id?'edit='.$id.'&':'').'section='.$section.'#editor'); }
        if (!isset($types[$type])) { flashForm('Jenis input tidak valid.','danger'); goForm('section='.$section); }
        if ($type === 'select' && !optionsList($options)) {
            flashForm('Pilihan jawaban harus diisi, satu pilihan per baris.','danger');
            goForm(($id?'edit='.$id.'&':'').'section='.$section.'#editor');
        }
        if ($type === 'heading') { $required=0; $options=''; }
        if (!$type === 'select') $options='';

        if ($id > 0) {
            $st = mysqli_prepare($koneksi, "UPDATE `$table` SET label_pertanyaan=?, tipe_input=?, wajib=?, opsi=?, urutan=?, aktif=? WHERE id=?");
            if (!$st) { flashForm('Gagal menyiapkan perubahan: '.mysqli_error($koneksi),'danger'); goForm('section='.$section); }
            mysqli_stmt_bind_param($st,'ssisiii',$label,$type,$required,$options,$order,$active,$id);
        } else {
            $st = mysqli_prepare($koneksi, "INSERT INTO `$table` (label_pertanyaan,tipe_input,wajib,opsi,urutan,aktif) VALUES (?,?,?,?,?,?)");
            if (!$st) { flashForm('Gagal menyiapkan penyimpanan: '.mysqli_error($koneksi),'danger'); goForm('section='.$section); }
            mysqli_stmt_bind_param($st,'ssisii',$label,$type,$required,$options,$order,$active);
        }
        $ok = mysqli_stmt_execute($st);
        $err = mysqli_stmt_error($st);
        mysqli_stmt_close($st);
        flashForm($ok ? ($id?'Perubahan pertanyaan berhasil disimpan.':'Pertanyaan berhasil ditambahkan.') : 'Gagal menyimpan: '.$err, $ok?'success':'danger');
        goForm('section='.$section);
    }

    flashForm('Aksi tidak dikenal.','danger');
    goForm();
}

$selected = (string)($_GET['section'] ?? 'A');
if (!isset($sections[$selected])) $selected='A';
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        $table = $sections[$selected]['table'];
        $st = mysqli_prepare($koneksi, "SELECT * FROM `$table` WHERE id=? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st,'i',$id);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            $edit = $rs ? mysqli_fetch_assoc($rs) : null;
            mysqli_stmt_close($st);
        }
    }
    if (!$edit) { flashForm('Pertanyaan yang dipilih tidak ditemukan.','warning'); goForm('section='.$selected); }
}

$data=[]; $stats=['total'=>0,'active'=>0,'inactive'=>0,'heading'=>0];
foreach ($sections as $key=>$section) {
    $data[$key]=[];
    $rs=mysqli_query($koneksi,"SELECT * FROM `{$section['table']}` ORDER BY urutan ASC,id ASC");
    if ($rs) {
        while($row=mysqli_fetch_assoc($rs)) {
            $data[$key][]=$row; $stats['total']++;
            if((int)$row['aktif']===1)$stats['active']++; else $stats['inactive']++;
            if($row['tipe_input']==='heading')$stats['heading']++;
        }
        mysqli_free_result($rs);
    }
}
$flash=$_SESSION['flash_form_buku']??null;
unset($_SESSION['flash_form_buku']);
include __DIR__.'/header.php';
?>
<style>
.fb{--ink:#24364b;--muted:#8190a2;--line:#e8eef4;--blue:#249ac8;color:var(--ink);padding-bottom:45px}
.fb .hero{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;flex-wrap:wrap;margin-bottom:20px}
.fb h2{font-size:25px;font-weight:800;letter-spacing:-.6px;margin:0 0 6px;color:var(--ink)}
.fb .sub{font-size:12px;line-height:1.7;color:var(--muted);max-width:720px;margin:0}
.fb .actions{display:flex;gap:8px;flex-wrap:wrap}
.fb .btnx{display:inline-flex;align-items:center;justify-content:center;gap:7px;border-radius:9px;padding:10px 14px;font-size:12px;font-weight:700;text-decoration:none;border:1px solid #dce6ef;background:#fff;color:#53657b}
.fb .btnx.primary{background:var(--blue);border-color:var(--blue);color:#fff}
.fb .info{background:#f1f9fd;border:1px solid #d8edf7;color:#477d96;padding:13px 15px;border-radius:11px;font-size:12px;line-height:1.7;margin-bottom:18px}
.fb .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:20px}
.fb .stat,.fb .panel{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 3px 14px #26364a06}
.fb .stat{padding:16px}.fb .num{font-size:27px;font-weight:800;margin-top:10px}.fb .muted{font-size:11px;color:var(--muted)}
.fb .panel{overflow:hidden;margin-bottom:20px}.fb .panelhead{padding:16px 19px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.fb .panelbody{padding:20px}.fb .paneltitle{font-size:14px;font-weight:800;margin:0}.fb label{font-size:11px;font-weight:750;color:#4b5d72;margin-bottom:6px}
.fb .form-control,.fb .form-select{font-size:12px;min-height:41px;border-radius:9px;border-color:#dfe7ef;box-shadow:none!important}
.fb textarea.form-control{min-height:100px}.fb .hint{font-size:10px;color:#96a2b0;margin-top:5px}
.fb .tabs{display:flex;gap:8px;flex-wrap:wrap;padding:13px 18px;border-bottom:1px solid var(--line)}
.fb .tab{padding:8px 12px;border-radius:8px;background:#f5f8fb;color:#607187;text-decoration:none;font-size:11px;font-weight:750}
.fb .tab.active{background:#eaf7fc;color:#167da9}
.fb table{font-size:11px;margin:0;color:#46576d}.fb thead th{font-size:9px;text-transform:uppercase;letter-spacing:.4px;color:#8997a7;background:#f8fafc;padding:12px;border-bottom:1px solid var(--line);white-space:nowrap}
.fb tbody td{padding:12px;vertical-align:middle;border-color:#f0f3f6}.fb .question{font-weight:700;line-height:1.5;min-width:180px}
.fb .pill{display:inline-block;padding:5px 8px;border-radius:6px;background:#f0f3f7;color:#65768b;font-size:9px;font-weight:750}
.fb .pill.on{background:#e8f7ef;color:#16885f}.fb .pill.off{background:#f0f2f5;color:#8994a2}
.fb .empty{text-align:center;padding:30px!important;color:#9aa6b4}
.fb .foot{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid var(--line);padding-top:16px;margin-top:18px}
@media(max-width:900px){.fb .stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:575px){.fb .stats{gap:8px}.fb .stat{padding:12px}.fb h2{font-size:21px}}
</style>
<div class="container-fluid py-4 fb">
 <div class="hero">
  <div><h2>Kelola Form Pendaftaran Buku ISBN</h2><p class="sub">Atur pertanyaan yang tampil pada formulir dosen. Perubahan label, jenis jawaban, kewajiban, urutan, dan status pertanyaan dikelola dari halaman ini.</p></div>
  <div class="actions"><a class="btnx" href="preview_form_pendaftaran_buku.php" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Preview Form Dosen</a><a class="btnx" href="kelola_form_pendaftaran.php"><i class="fas fa-arrow-left"></i> Kembali</a></div>
 </div>
 <div class="info"><strong><i class="fas fa-circle-info me-1"></i> Catatan pengelolaan</strong><br>Gunakan satu pilihan per baris untuk Dropdown dan Pilihan radio. Pertanyaan nonaktif tetap tersimpan dan tidak ditampilkan pada form. Judul bagian hanya menjadi pemisah visual, bukan kolom jawaban. Setelah menyimpan perubahan, periksa halaman preview.</div>
 <?php if($flash): ?><div class="alert alert-<?php echo h($flash['type']); ?> alert-dismissible fade show" role="alert"><?php echo h($flash['message']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
 <div class="stats">
  <div class="stat"><div class="muted"><i class="fas fa-list me-1"></i> Total Pertanyaan</div><div class="num"><?php echo number_format($stats['total']); ?></div></div>
  <div class="stat"><div class="muted"><i class="fas fa-check-circle me-1"></i> Aktif</div><div class="num"><?php echo number_format($stats['active']); ?></div></div>
  <div class="stat"><div class="muted"><i class="fas fa-eye-slash me-1"></i> Nonaktif</div><div class="num"><?php echo number_format($stats['inactive']); ?></div></div>
  <div class="stat"><div class="muted"><i class="fas fa-heading me-1"></i> Judul Bagian</div><div class="num"><?php echo number_format($stats['heading']); ?></div></div>
 </div>
 <section class="panel" id="editor">
  <div class="panelhead"><div><h5 class="paneltitle"><?php echo $edit?'Edit Pertanyaan':'Tambah Pertanyaan'; ?></h5><div class="muted mt-1"><?php echo $edit?'Ubah konfigurasi pertanyaan terpilih.':'Buat pertanyaan baru untuk bagian formulir yang dipilih.'; ?></div></div><span class="pill"><?php echo $edit?'MODE EDIT':'DATA BARU'; ?></span></div>
  <div class="panelbody">
   <form method="post" action="kelola_form_pendaftaran_buku.php#editor" autocomplete="off">
    <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int)($edit['id']??0); ?>">
    <div class="row g-3">
     <div class="col-md-4"><label for="section">Bagian formulir</label><select class="form-select" name="section" id="section"><?php foreach($sections as $key=>$s): ?><option value="<?php echo h($key); ?>" <?php echo $selected===$key?'selected':''; ?>><?php echo h($s['name'].' — '.$s['title']); ?></option><?php endforeach; ?></select></div>
     <div class="col-md-8"><label for="label">Label pertanyaan / judul bagian</label><input class="form-control" id="label" name="label" maxlength="1000" required value="<?php echo h($edit['label_pertanyaan']??''); ?>" placeholder="Contoh: Nama lengkap pengusul"></div>
     <div class="col-md-4"><label for="type">Jenis input</label><select class="form-select" name="type" id="type"><?php foreach($types as $key=>$name): ?><option value="<?php echo h($key); ?>" <?php echo ($edit['tipe_input']??'text')===$key?'selected':''; ?>><?php echo h($name); ?></option><?php endforeach; ?></select></div>
     <div class="col-md-4"><label for="order">Urutan tampil</label><input class="form-control" type="number" min="1" max="9999" id="order" name="order" value="<?php echo (int)($edit['urutan']??1); ?>"></div>
     <div class="col-md-4"><label>Pengaturan</label><div class="d-flex gap-3 flex-wrap pt-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="required" id="required" <?php echo !isset($edit['wajib'])||(int)$edit['wajib']===1?'checked':''; ?>><label class="form-check-label" for="required">Wajib diisi</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="active" id="active" <?php echo !isset($edit['aktif'])||(int)$edit['aktif']===1?'checked':''; ?>><label class="form-check-label" for="active">Aktif</label></div></div></div>
     <div class="col-12" id="optionsWrap"><label for="options">Pilihan jawaban</label><textarea class="form-control" id="options" name="options" placeholder="Ya&#10;Tidak"><?php echo h($edit['opsi']??''); ?></textarea><div class="hint">Satu pilihan pada setiap baris. Digunakan untuk Dropdown dan Pilihan radio.</div></div>
    </div>
    <div class="foot"><div class="muted"><i class="fas fa-shield-alt me-1"></i> Data disimpan pada tabel bagian formulir yang dipilih.</div><div class="d-flex gap-2"><?php if($edit): ?><a class="btnx" href="kelola_form_pendaftaran_buku.php?section=<?php echo h($selected); ?>#editor">Batal</a><?php endif; ?><button class="btnx primary" type="submit"><i class="fas fa-save"></i> <?php echo $edit?'Simpan Perubahan':'Tambah Pertanyaan'; ?></button></div></div>
   </form>
  </div>
 </section>
 <section class="panel">
  <div class="panelhead"><div><h5 class="paneltitle">Daftar Pertanyaan</h5><div class="muted mt-1">Pertanyaan dikelompokkan berdasarkan lampiran.</div></div></div>
  <div class="tabs"><?php foreach($sections as $key=>$s): ?><a class="tab <?php echo $selected===$key?'active':''; ?>" href="?section=<?php echo h($key); ?>"><?php echo h($s['name']); ?> <span>(<?php echo count($data[$key]); ?>)</span></a><?php endforeach; ?></div>
  <div class="panelhead"><div><h6 class="paneltitle"><?php echo h($sections[$selected]['name'].' — '.$sections[$selected]['title']); ?></h6><div class="muted mt-1"><?php echo h($sections[$selected]['desc']); ?></div></div></div>
  <div class="table-responsive"><table class="table"><thead><tr><th style="width:55px">No.</th><th style="width:75px">Urutan</th><th>Pertanyaan</th><th style="width:140px">Jenis</th><th style="width:75px">Wajib</th><th style="width:90px">Status</th><th style="width:100px" class="text-center">Aksi</th></tr></thead><tbody>
  <?php if(!$data[$selected]): ?><tr><td colspan="7" class="empty">Belum ada pertanyaan pada bagian ini.</td></tr><?php else: foreach($data[$selected] as $i=>$row): ?>
   <tr><td><?php echo $i+1; ?></td><td><span class="pill"><?php echo (int)$row['urutan']; ?></span></td><td><div class="question"><?php echo h($row['label_pertanyaan']); ?></div><?php if($row['tipe_input']==='select'): ?><div class="muted mt-1"><?php echo nl2br(h($row['opsi'])); ?></div><?php endif; ?></td><td><span class="pill"><?php echo h($types[$row['tipe_input']]??$row['tipe_input']); ?></span></td><td><?php echo $row['tipe_input']==='heading'?'—':((int)$row['wajib']?'Ya':'Tidak'); ?></td><td><span class="pill <?php echo (int)$row['aktif']?'on':'off'; ?>"><?php echo (int)$row['aktif']?'Aktif':'Nonaktif'; ?></span></td><td class="text-center text-nowrap"><a class="btn btn-sm btn-outline-primary" title="Edit" href="?section=<?php echo h($selected); ?>&edit=<?php echo (int)$row['id']; ?>#editor"><i class="fas fa-pen"></i></a> <form method="post" class="d-inline" onsubmit="return confirm('Hapus pertanyaan ini?');"><input type="hidden" name="csrf" value="<?php echo h($csrf); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="section" value="<?php echo h($selected); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button></form></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
 </section>
</div>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const type=document.getElementById('type'),wrap=document.getElementById('optionsWrap'),options=document.getElementById('options'),required=document.getElementById('required');
 function sync(){const needs=type.value==='select';wrap.style.display=needs?'block':'none';options.required=needs;if(type.value==='heading')required.checked=false;required.disabled=type.value==='heading';}
 type.addEventListener('change',sync);sync();
});
</script>
<?php include __DIR__.'/footer.php'; ?>
