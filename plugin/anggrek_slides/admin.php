<?php
defined('INDEX_AUTH') or die('Direct access not allowed!');
defined('SB') or die('Direct access not allowed!');

require_once SB . 'admin/default/session.inc.php';
require_once SB . 'admin/default/session_check.inc.php';

$isRootAdmin = isset($_SESSION['uid']) && (int)$_SESSION['uid'] === 1;
if (!$isRootAdmin && !utility::havePrivilege('system', 'r')) {
    die('<div class="errorBox">Anda tidak memiliki hak akses modul System.</div>');
}
$canWrite = $isRootAdmin || utility::havePrivilege('system', 'w');

$defaultFolder = 'images/anggrek_slides';
$imagesBase = rtrim(SB, '/\\') . '/images';
$imagesBaseReal = realpath($imagesBase);

if (!isset($_SESSION['anggrek_slides_csrf'])) {
    try {
        $_SESSION['anggrek_slides_csrf'] = bin2hex(random_bytes(16));
    } catch (\Throwable $e) {
        $_SESSION['anggrek_slides_csrf'] = md5(session_id() . microtime(true));
    }
}
$csrfToken = (string)$_SESSION['anggrek_slides_csrf'];

function anggrek_slides_image_ext($file)
{
    return (bool)preg_match('/\.(jpe?g|png|webp|gif)$/i', $file);
}

/** Ukuran file yang mudah dibaca, mis. 245 KB. */
function anggrek_slides_format_size($bytes)
{
    $bytes = max(0, (int)$bytes);
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / (1024 * 1024), 2) . ' MB';
}

/**
 * Baca isi folder gambar secara rekursif (maks. 2 level).
 * Mengembalikan daftar: relPath => daftar nama file gambar.
 */
function anggrek_slides_scan($baseDir, $maxDepth = 2)
{
    $result = [];
    $baseReal = realpath($baseDir);
    if ($baseReal === false || !is_dir($baseReal)) {
        return $result;
    }

    $walk = function ($dir, $rel, $depth) use (&$walk, &$result, $baseReal, $maxDepth) {
        $entries = @scandir($dir);
        if (!$entries) {
            return;
        }
        natsort($entries);
        $images = [];
        $subdirs = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || substr($entry, 0, 1) === '.') {
                continue;
            }
            $full = $dir . '/' . $entry;
            if (is_link($full)) {
                continue;
            }
            if (is_dir($full)) {
                $subdirs[] = $entry;
            } elseif (is_file($full) && anggrek_slides_image_ext($entry)) {
                $images[] = $entry;
            }
        }
        if (!empty($images)) {
            $real = realpath($dir);
            if ($real !== false && strpos($real . DIRECTORY_SEPARATOR, $baseReal . DIRECTORY_SEPARATOR) === 0) {
                $result[$rel] = $images;
            }
        }
        if ($depth < $maxDepth) {
            foreach ($subdirs as $sub) {
                $walk($dir . '/' . $sub, $rel . '/' . $sub, $depth + 1);
            }
        }
    };

    $walk($baseReal, 'images', 0);
    ksort($result, SORT_NATURAL | SORT_FLAG_CASE);
    return $result;
}

/**
 * Pastikan folder target valid dan berada di dalam images/.
 * Mengembalikan path absolut folder, atau false jika tidak valid.
 */
function anggrek_slides_safe_dir($rel, $imagesBaseReal)
{
    global $defaultFolder;
    if ($imagesBaseReal === false) {
        return false;
    }
    $rel = trim(str_replace('\\', '/', (string)$rel), '/');
    if ($rel === '' || strpos($rel, '..') !== false || !preg_match('#^images(/[A-Za-z0-9_\- .]+)+$#', $rel)) {
        return false;
    }
    $abs = $imagesBaseReal . '/' . substr($rel, strlen('images/'));
    if (!is_dir($abs)) {
        if ($rel !== $defaultFolder) {
            return false;
        }
        if (!@mkdir($abs, 0775, true) && !is_dir($abs)) {
            return false;
        }
    }
    $real = realpath($abs);
    if ($real === false || !is_dir($real)) {
        return false;
    }
    if (strpos($real . DIRECTORY_SEPARATOR, $imagesBaseReal . DIRECTORY_SEPARATOR) !== 0) {
        return false;
    }
    return $real;
}

function anggrek_slides_get_setting($dbs, $key)
{
    $stmt = $dbs->prepare("SELECT setting_value FROM setting WHERE setting_name = 'template' LIMIT 1");
    if (!$stmt) {
        return null;
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$row) {
        return null;
    }
    $value = @unserialize(stripslashes($row['setting_value']));
    return is_array($value) ? $value : [];
}

function anggrek_slides_save_setting($dbs, $key, $folder)
{
    $stmt = $dbs->prepare("SELECT setting_value FROM setting WHERE setting_name = 'template' LIMIT 1");
    if (!$stmt) {
        return false;
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    $data = [];
    if ($row) {
        $value = @unserialize(stripslashes($row['setting_value']));
        if (is_array($value)) {
            $data = $value;
        }
    }
    $data[$key] = $folder;
    $serialized = serialize($data);

    if ($row) {
        $up = $dbs->prepare("UPDATE setting SET setting_value = ? WHERE setting_name = 'template'");
        if (!$up) {
            return false;
        }
        $up->bind_param('s', $serialized);
        $ok = $up->execute();
        $up->close();
        return (bool)$ok;
    }
    $ins = $dbs->prepare("INSERT INTO setting (setting_name, setting_value) VALUES ('template', ?)");
    if (!$ins) {
        return false;
    }
    $ins->bind_param('s', $serialized);
    $ok = $ins->execute();
    $ins->close();
    return (bool)$ok;
}

/** Nama file aman untuk diunggah; tambah akhiran jika nama sudah ada. */
function anggrek_slides_unique_name($dir, $originalName)
{
    $base = pathinfo($originalName, PATHINFO_FILENAME);
    $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
    $base = preg_replace('/[^A-Za-z0-9_\- .]+/', '-', $base);
    $base = trim(preg_replace('/\s+/', '-', $base), '-.');
    if ($base === '') {
        $base = 'slide-' . date('Ymd-His');
    }
    $name = $base . '.' . $ext;
    $i = 1;
    while (file_exists($dir . '/' . $name)) {
        $name = $base . '-' . $i . '.' . $ext;
        $i++;
    }
    return $name;
}

$dbs = $GLOBALS['dbs'] ?? null;
if (!($dbs instanceof mysqli)) {
    die('<div class="errorBox">Koneksi database tidak tersedia.</div>');
}

$folders = anggrek_slides_scan($imagesBase);
if (!isset($folders[$defaultFolder])) {
    $folders[$defaultFolder] = [];
}

$currentSetting = anggrek_slides_get_setting($dbs, 'anggrek_slide_folder');
$currentFolder = (is_array($currentSetting) && !empty($currentSetting['anggrek_slide_folder']))
    ? (string)$currentSetting['anggrek_slide_folder']
    : $defaultFolder;
if (!isset($folders[$currentFolder])) {
    $currentFolder = $defaultFolder;
}

$msg = '';
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $tokenOk = $postedToken !== '' && hash_equals($csrfToken, $postedToken);

    // Simpan pilihan folder
    if (isset($_POST['save_anggrek_slides'])) {
        if (!$tokenOk) {
            $err = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
        } elseif (!$canWrite) {
            $err = 'Anda tidak memiliki hak akses ubah (write) pada modul System.';
        } else {
            $picked = (string)($_POST['slide_folder'] ?? '');
            if (!isset($folders[$picked])) {
                $err = 'Folder tidak ditemukan di dalam folder images/.';
            } elseif (count($folders[$picked]) === 0 && $picked !== $defaultFolder) {
                $err = 'Folder tersebut tidak berisi gambar.';
            } elseif (anggrek_slides_save_setting($dbs, 'anggrek_slide_folder', $picked)) {
                $currentFolder = $picked;
                $msg = 'Folder slide berhasil disimpan: ' . $picked . '.';
            } else {
                $err = 'Gagal menyimpan pengaturan ke database.';
            }
        }
    }

    // Hapus gambar
    if (isset($_POST['delete_image'])) {
        if (!$tokenOk) {
            $err = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
        } elseif (!$canWrite) {
            $err = 'Anda tidak memiliki hak akses ubah (write) pada modul System.';
        } else {
            $delFolder = (string)($_POST['folder'] ?? '');
            $delFile = basename((string)($_POST['file'] ?? ''));
            $delDir = anggrek_slides_safe_dir($delFolder, $imagesBaseReal);
            $full = ($delDir !== false && $delFile !== '') ? $delDir . '/' . $delFile : '';
            if ($full === '' || !anggrek_slides_image_ext($delFile) || !is_file($full) || is_link($full)) {
                $err = 'Gambar yang akan dihapus tidak ditemukan.';
            } elseif (@unlink($full)) {
                $msg = 'Gambar dihapus: ' . $delFolder . '/' . $delFile . '.';
            } else {
                $err = 'Gagal menghapus gambar. Periksa izin tulis folder di server.';
            }
        }
    }

    // Unggah gambar
    if (isset($_POST['upload_images'])) {
        if (!$tokenOk) {
            $err = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
        } elseif (!$canWrite) {
            $err = 'Anda tidak memiliki hak akses ubah (write) pada modul System.';
        } else {
            $upFolder = (string)($_POST['upload_folder'] ?? '');
            $upDir = anggrek_slides_safe_dir($upFolder, $imagesBaseReal);
            if ($upDir === false) {
                $err = 'Folder tujuan tidak valid.';
            } elseif (!is_writable($upDir)) {
                $err = 'Folder tujuan tidak bisa ditulis. Periksa izin folder di server.';
            } elseif (empty($_FILES['slide_files']) || !is_array($_FILES['slide_files']['name'])) {
                $err = 'Tidak ada file yang dipilih.';
            } else {
                $maxBytes = 8 * 1024 * 1024;
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $uploaded = [];
                $failed = [];
                $names = $_FILES['slide_files']['name'];
                $tmps = $_FILES['slide_files']['tmp_name'];
                $sizes = $_FILES['slide_files']['size'];
                $errs = $_FILES['slide_files']['error'];
                foreach ($names as $i => $origName) {
                    $origName = (string)$origName;
                    if ($origName === '' && (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ((int)($errs[$i] ?? 0) !== UPLOAD_ERR_OK) {
                        $failed[] = $origName . ' (gagal diunggah)';
                        continue;
                    }
                    $size = (int)($sizes[$i] ?? 0);
                    if ($size <= 0 || $size > $maxBytes) {
                        $failed[] = $origName . ' (ukuran harus 1 Byte - 8 MB)';
                        continue;
                    }
                    $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt, true)) {
                        $failed[] = $origName . ' (tipe file tidak didukung)';
                        continue;
                    }
                    $tmp = (string)($tmps[$i] ?? '');
                    if ($tmp === '' || !is_uploaded_file($tmp)) {
                        $failed[] = $origName . ' (file sementara tidak ada)';
                        continue;
                    }
                    $info = @getimagesize($tmp);
                    if ($info === false) {
                        $failed[] = $origName . ' (bukan file gambar yang valid)';
                        continue;
                    }
                    $newName = anggrek_slides_unique_name($upDir, $origName);
                    if (@move_uploaded_file($tmp, $upDir . '/' . $newName)) {
                        @chmod($upDir . '/' . $newName, 0644);
                        $uploaded[] = $newName;
                    } else {
                        $failed[] = $origName . ' (gagal disimpan)';
                    }
                }
                if (!empty($uploaded)) {
                    $msg = count($uploaded) . ' gambar diunggah ke ' . $upFolder . ': ' . implode(', ', $uploaded) . '.';
                }
                if (!empty($failed)) {
                    $err = 'File yang tidak berhasil: ' . implode('; ', $failed) . '.';
                }
                if (empty($uploaded) && empty($failed)) {
                    $err = 'Tidak ada file yang dipilih.';
                }
            }
        }
    }

    // Muat ulang daftar folder setelah ada perubahan file.
    $folders = anggrek_slides_scan($imagesBase);
    if (!isset($folders[$defaultFolder])) {
        $folders[$defaultFolder] = [];
    }
    if (!isset($folders[$currentFolder])) {
        $currentFolder = $defaultFolder;
    }
}

$formAction = htmlspecialchars(($_SERVER['PHP_SELF'] ?? '') . '?' . ($_SERVER['QUERY_STRING'] ?? ''));
$pendingDeleteForms = [];
?>
<style>
.anggrek-slides-admin{box-sizing:border-box;max-width:980px;margin:0;padding:4px 0 24px;font-family:inherit;font-size:13px;line-height:1.45;color:#1f2937;text-align:left;}
.anggrek-slides-admin *{box-sizing:border-box;}
.anggrek-slides-admin h2{margin:0 0 6px;padding:0;font-size:18px;line-height:1.3;font-weight:700;color:#111827;text-transform:none;letter-spacing:0;border:0;background:none;}
.anggrek-slides-admin h3{margin:0 0 10px;padding:0;font-size:15px;line-height:1.3;font-weight:700;color:#111827;text-transform:none;border:0;background:none;}
.anggrek-slides-admin p{margin:0 0 10px;}
.anggrek-slides-admin code{background:#f3f4f6;border:1px solid #e5e7eb;border-radius:4px;padding:1px 5px;font-size:12px;color:#111827;}
.asa-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;margin:0 0 12px;}
.asa-note{font-size:12.5px;color:#4b5563;line-height:1.5;}
.asa-alert{padding:10px 12px;border-radius:8px;margin:0 0 12px;font-size:13px;word-break:break-word;}
.asa-ok{background:#dcfce7;border:1px solid #22c55e;color:#14532d;}
.asa-err{background:#fee2e2;border:1px solid #ef4444;color:#7f1d1d;}
.asa-active{margin:0 0 12px;font-size:13.5px;}
.asa-folder{border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin:0 0 12px;background:#fafafa;}
.asa-folder.is-active{border-color:#6366f1;background:#f5f3ff;box-shadow:0 0 0 1px #6366f1 inset;}
.asa-folder-top{display:flex;align-items:center;flex-wrap:wrap;gap:8px 10px;margin-bottom:10px;}
.asa-radio{display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;font-size:13.5px;font-weight:600;color:#111827;}
.asa-radio input{margin:0;width:16px;height:16px;}
.asa-folder-name{word-break:break-all;}
.asa-badge{display:inline-block;background:#e0e7ff;color:#3730a3;border-radius:999px;padding:1px 9px;font-size:11.5px;font-weight:600;}
.asa-thumbs{display:flex;flex-wrap:wrap;gap:10px;}
.asa-thumb{width:112px;}
.asa-thumb img{display:block;width:112px;height:78px;object-fit:cover;border:1px solid #d1d5db;border-radius:6px;background:#fff;max-width:100%;}
.asa-thumb-name{font-size:11px;line-height:1.25;color:#4b5563;margin:3px 0 2px;word-break:break-all;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.asa-thumb-size{display:block;font-size:10.5px;line-height:1.2;color:#6b7280;margin:0 0 3px;}
.asa-btn{display:inline-block;appearance:none;border:1px solid transparent;border-radius:6px;padding:7px 14px;font-size:13px;font-weight:600;line-height:1.2;cursor:pointer;background:#e5e7eb;color:#111827;text-decoration:none;box-shadow:none;text-transform:none;}
.asa-btn:hover{background:#d1d5db;}
.asa-btn-primary{background:#4f46e5;color:#fff;}
.asa-btn-primary:hover{background:#4338ca;color:#fff;}
.asa-btn-danger{display:block;width:100%;background:#fee2e2;color:#b91c1c;border-color:#fca5a5;padding:3px 6px;font-size:11px;margin-top:2px;}
.asa-btn-danger:hover{background:#fecaca;color:#991b1b;}
.asa-empty{font-size:12.5px;color:#6b7280;font-style:italic;}
.asa-upload{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;}
.asa-field{display:flex;flex-direction:column;gap:5px;margin:0;font-size:12.5px;font-weight:600;color:#374151;}
.asa-field select,.asa-field input[type=file]{padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;background:#fff;max-width:100%;height:auto;margin:0;}
.asa-field select{min-width:220px;}
@media (max-width:600px){.asa-thumb{width:calc(50% - 5px);}.asa-thumb img{width:100%;height:96px;}.asa-field{width:100%;}.asa-field select{width:100%;}}
</style>
<div class="anggrek-slides-admin">
  <div class="asa-card">
    <h2>Slide Anggrek — Kelola Gambar Slide</h2>
    <div class="asa-note">
      Pilih folder di dalam <code>images/</code> sebagai sumber slide tema Anggrek.
      Anda juga bisa mengunggah gambar baru dan menghapus gambar dari folder di bawah <code>images/</code>.
      Tipe yang didukung: <code>.jpg</code>, <code>.jpeg</code>, <code>.png</code>, <code>.webp</code>, <code>.gif</code>.
      Semua gambar di folder terpilih dipakai sebagai slide.
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="asa-alert asa-ok"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="asa-alert asa-err"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <div class="asa-card">
    <p class="asa-active"><strong>Folder slide aktif:</strong> <code><?= htmlspecialchars($currentFolder) ?></code></p>

    <?php if ($canWrite): ?>
    <div class="asa-folder" style="background:#fff;border:1px dashed #6366f1;">
      <div class="asa-folder-top">
        <strong style="font-size:13.5px;">Simpan pilihan folder</strong>
        <span class="asa-note">Centang satu folder di bawah, lalu klik tombol <strong>Simpan Pilihan Folder</strong>.</span>
      </div>
      <div style="margin:0 0 10px;">
        <?php foreach ($folders as $rel => $files): ?>
          <div style="display:flex;align-items:center;gap:8px;padding:4px 0;">
            <label class="asa-radio" style="font-weight:400;">
              <input type="radio" name="slide_folder" value="<?= htmlspecialchars($rel) ?>" <?= $rel === $currentFolder ? 'checked' : '' ?>>
              <span><?= htmlspecialchars($rel) ?></span>
            </label>
            <span class="asa-badge"><?= (int)count($files) ?> gambar</span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="asa-note" style="margin-top:8px;">Centang satu folder di atas, lalu klik <strong>Simpan Pilihan Folder</strong>.</div>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= $formAction ?>">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <input type="hidden" name="save_anggrek_slides" value="1">

      <?php foreach ($folders as $rel => $files): ?>
        <?php $count = count($files); ?>
        <div class="asa-folder<?= $rel === $currentFolder ? ' is-active' : '' ?>">
          <div class="asa-folder-top">
            <label class="asa-radio">
              <input type="radio" name="slide_folder" value="<?= htmlspecialchars($rel) ?>" <?= $rel === $currentFolder ? 'checked' : '' ?>>
              <span class="asa-folder-name"><?= htmlspecialchars($rel) ?></span>
            </label>
            <span class="asa-badge"><?= (int)$count ?> gambar</span>
            <?php if ($rel === $defaultFolder): ?><span class="asa-note">(folder bawaan tema)</span><?php endif; ?>
          </div>
          <?php if ($count === 0): ?>
            <div class="asa-empty">Tidak ada gambar. Unggah gambar lewat formulir di bawah.</div>
          <?php else: ?>
            <div class="asa-thumbs">
              <?php foreach ($files as $file): ?>
                <?php
                  $fileUrl = SWB . implode('/', array_map('rawurlencode', explode('/', $rel))) . '/' . rawurlencode($file);
                  $absFile = $imagesBase . '/' . substr($rel, strlen('images/')) . '/' . $file;
                  $fileSize = @filesize($absFile);
                  $fileSizeText = ($fileSize !== false) ? anggrek_slides_format_size($fileSize) : '-';
                  $delFormId = 'anggrek-del-' . count($pendingDeleteForms);
                  if ($canWrite) {
                      $pendingDeleteForms[$delFormId] = ['folder' => $rel, 'file' => $file];
                  }
                ?>
                <div class="asa-thumb">
                  <img src="<?= htmlspecialchars($fileUrl . '?v=' . @filemtime($imagesBase . '/' . substr($rel, strlen('images/')) . '/' . $file)) ?>"
                       alt="<?= htmlspecialchars($file) ?>" loading="lazy">
                  <div class="asa-thumb-name" title="<?= htmlspecialchars($file) ?>"><?= htmlspecialchars($file) ?></div>
                  <span class="asa-thumb-size"><?= htmlspecialchars($fileSizeText) ?></span>
                  <?php if ($canWrite): ?>
                    <button type="submit" form="<?= htmlspecialchars($delFormId) ?>" class="asa-btn asa-btn-danger"
                            onclick="return confirm('Hapus gambar <?= htmlspecialchars(addslashes($file)) ?> dari folder <?= htmlspecialchars(addslashes($rel)) ?>?')">
                      Hapus
                    </button>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <?php if ($canWrite): ?>
        <button type="submit" class="asa-btn asa-btn-primary">Simpan Pilihan Folder</button>
      <?php endif; ?>
    </form>

    <?php foreach ($pendingDeleteForms as $delFormId => $delItem): ?>
      <form id="<?= htmlspecialchars($delFormId) ?>" method="post" action="<?= $formAction ?>" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="delete_image" value="1">
        <input type="hidden" name="folder" value="<?= htmlspecialchars($delItem['folder']) ?>">
        <input type="hidden" name="file" value="<?= htmlspecialchars($delItem['file']) ?>">
      </form>
    <?php endforeach; ?>
  </div>

  <?php if ($canWrite): ?>
  <div class="asa-card">
    <h3>Unggah Gambar</h3>
    <form method="post" action="<?= $formAction ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <input type="hidden" name="upload_images" value="1">
      <div class="asa-upload">
        <label class="asa-field">
          Folder tujuan
          <select name="upload_folder">
            <?php foreach (array_keys($folders) as $rel): ?>
              <option value="<?= htmlspecialchars($rel) ?>" <?= $rel === $currentFolder ? 'selected' : '' ?>><?= htmlspecialchars($rel) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="asa-field">
          File gambar
          <input type="file" name="slide_files[]" accept=".jpg,.jpeg,.png,.webp,.gif,image/*" multiple>
        </label>
        <button type="submit" class="asa-btn asa-btn-primary">Unggah</button>
      </div>
      <div class="asa-note" style="margin-top:8px;">
        Bisa pilih beberapa file sekaligus. Maksimal 8 MB per file. Nama file yang sudah ada tidak akan ditimpa (otomatis diberi akhiran).
      </div>
    </form>
  </div>
  <?php else: ?>
    <div class="asa-card asa-note">Akun Anda hanya punya hak baca. Unggah dan hapus gambar butuh hak ubah (write) modul System.</div>
  <?php endif; ?>

  <p class="asa-note">
    Setelah menyimpan atau mengubah gambar, buka beranda OPAC lalu tekan <strong>Ctrl+F5</strong> untuk melihat slide baru.
    Urutan slide mengikuti urutan nama file.
  </p>
</div>
<script>
(function () {
  if (window.__anggrekSlidesSubmitBound) {
    return;
  }
  window.__anggrekSlidesSubmitBound = true;

  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form || !form.closest || !form.closest('.anggrek-slides-admin')) {
      return;
    }
    if (form.target && form.target !== '_self') {
      return;
    }
    ev.preventDefault();

    var wrapper = form.closest('.anggrek-slides-admin');
    var host = document.getElementById('mainContent');
    var url = form.getAttribute('action') || window.location.href;
    var data = new FormData(form);

    fetch(url, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (response) {
        return response.text();
      })
      .then(function (html) {
        if (html.indexOf('anggrek-slides-admin') !== -1) {
          if (host) {
            host.innerHTML = html;
          } else {
            wrapper.outerHTML = html;
          }
          if (window.scrollTo) {
            window.scrollTo(0, 0);
          }
        } else {
          document.open();
          document.write(html);
          document.close();
        }
      })
      .catch(function () {
        alert('Gagal memproses permintaan. Periksa koneksi lalu coba lagi.');
      });
  });
})();
</script>
