<?php
session_start();

// ==========================================
// 1. CLASS INDUK (ENTITY) - MENU
// ==========================================
class Menu {
    protected $id;
    protected $nama;
    protected $harga;
    protected $stok;
    protected $jumlah;

    public function __construct($id, $nama, $harga, $jumlah = 1, $stok = true) {
        $this->id = $id;
        $this->nama = $nama;
        $this->harga = $harga;
        $this->jumlah = max(1, (int)$jumlah);
        $this->stok = $stok;
    }

    public function getId() { return $this->id; }
    public function getNama() { return $this->nama; }
    public function getHarga() { return $this->harga; }
    public function getStok() { return $this->stok; }
    public function getJumlah() { return $this->jumlah; }
    public function setJumlah($qty) { $this->jumlah = max(1, (int)$qty); }
    public function tambahJumlah($qty) { $this->jumlah += max(1, (int)$qty); }
    public function getSubtotalItem() { return $this->harga * $this->jumlah; }

    public function displayInfo() {
        return "ID: " . $this->id . " | Menu: " . $this->nama . " | Harga: Rp " . number_format($this->harga, 0, ',', '.');
    }
}

// ==========================================
// 2. CLASS TURUNAN 1 - MAKANAN
// ==========================================
class Makanan extends Menu {
    private $tingkatPedas;

    public function __construct($id, $nama, $harga, $tingkatPedas, $jumlah = 1, $stok = true) {
        parent::__construct($id, $nama, $harga, $jumlah, $stok);
        $this->tingkatPedas = $tingkatPedas;
    }

    public function getTingkatPedas() { return $this->tingkatPedas; }
    public function setTingkatPedas($tingkatPedas) { $this->tingkatPedas = $tingkatPedas; }

    public function displayInfo() {
        return parent::displayInfo() . " | Kategori: Makanan | Pedas: " . $this->tingkatPedas . " | Qty: " . $this->jumlah;
    }
}

// ==========================================
// 2. CLASS TURUNAN 2 - MINUMAN
// ==========================================
class Minuman extends Menu {
    private $ukuran;

    public function __construct($id, $nama, $harga, $ukuran, $jumlah = 1, $stok = true) {
        parent::__construct($id, $nama, $harga, $jumlah, $stok);
        $this->ukuran = $ukuran;
    }

    public function getUkuran() { return $this->ukuran; }
    public function setUkuran($ukuran) { $this->ukuran = $ukuran; }

    public function displayInfo() {
        return parent::displayInfo() . " | Kategori: Minuman | Ukuran: " . $this->ukuran . " | Qty: " . $this->jumlah;
    }
}

// ==========================================
// CLASS TRANSAKSI KANTIN
// ==========================================
class TransaksiKantin {
    private $daftarPesanan = [];

    public function tambahPesanan(Menu $menu) {
        if (!$menu->getStok()) {
            return false;
        }

        // Cek jika menu dan varian (pedas/ukuran) sama sudah ada, gabungkan jumlahnya
        foreach ($this->daftarPesanan as $existing) {
            if ($existing->getId() === $menu->getId()) {
                if ($existing instanceof Makanan && $menu instanceof Makanan && $existing->getTingkatPedas() === $menu->getTingkatPedas()) {
                    $existing->tambahJumlah($menu->getJumlah());
                    return true;
                }
                if ($existing instanceof Minuman && $menu instanceof Minuman && $existing->getUkuran() === $menu->getUkuran()) {
                    $existing->tambahJumlah($menu->getJumlah());
                    return true;
                }
            }
        }

        $this->daftarPesanan[] = $menu;
        return true;
    }

    public function hitungTotal() {
        $total = 0;
        foreach ($this->daftarPesanan as $item) {
            $total += $item->getSubtotalItem();
        }
        return $total;
    }

    public function hitungDiskon($total) {
        if ($total >= 50000) {
            return $total * 0.10;
        }
        return 0;
    }

    public function getDaftarPesanan() {
        return $this->daftarPesanan;
    }
}

// Katalog Utama Menu Kantin
$katalogUtama = [
    "MN-01" => ["nama" => "Nasi Goreng Spesial", "harga" => 20000, "kategori" => "Makanan", "stok" => true],
    "MN-02" => ["nama" => "Ayam Geprek", "harga" => 15000, "kategori" => "Makanan", "stok" => true],
    "MN-03" => ["nama" => "Sate Ayam", "harga" => 22000, "kategori" => "Makanan", "stok" => true],
    "MN-04" => ["nama" => "Mie Ayam", "harga" => 15000, "kategori" => "Makanan", "stok" => true],
    "MN-05" => ["nama" => "Es Teh Manis", "harga" => 5000, "kategori" => "Minuman", "stok" => true],
    "MN-06" => ["nama" => "Es Jeruk", "harga" => 7000, "kategori" => "Minuman", "stok" => true],
    "MN-07" => ["nama" => "Air Putih", "harga" => 3000, "kategori" => "Minuman", "stok" => true],
    "MN-08" => ["nama" => "Es Kelapa", "harga" => 10000, "kategori" => "Minuman", "stok" => false],
    "MN-09" => ["nama" => "Jus Alpukat", "harga" => 12000, "kategori" => "Minuman", "stok" => false]
];

// ==========================================
// INISIALISASI SESSION & COOKIE
// ==========================================
if (!isset($_SESSION['pesanan_input'])) {
    $_SESSION['pesanan_input'] = [];
}
if (!isset($_SESSION['uploaded_files'])) {
    $_SESSION['uploaded_files'] = [];
}

function rapikanSessionPesanan() {
    $tempTransaksi = new TransaksiKantin();
    foreach ($_SESSION['pesanan_input'] as $item) {
        $tempTransaksi->tambahPesanan($item);
    }
    $_SESSION['pesanan_input'] = $tempTransaksi->getDaftarPesanan();
}
rapikanSessionPesanan();

$namaPemesanAktif = $_SESSION['nama_pemesan'] ?? ($_COOKIE['nama_pemesan'] ?? '');
$nomorMejaAktif   = $_SESSION['nomor_meja'] ?? ($_COOKIE['nomor_meja'] ?? '');

$pesanNotif  = $_SESSION['pesan_notif'] ?? '';
$pesanUpload = $_SESSION['pesan_upload'] ?? '';
unset($_SESSION['pesan_notif'], $_SESSION['pesan_upload']);

// ==========================================
// PROSES TAMBAH PESANAN (MAKANAN + MINUMAN + IDENTITAS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pesanan'])) {
    $inputNama = isset($_POST['nama_pemesan']) ? htmlspecialchars(trim($_POST['nama_pemesan'])) : $namaPemesanAktif;
    $inputMeja = isset($_POST['nomor_meja']) ? htmlspecialchars(trim($_POST['nomor_meja'])) : $nomorMejaAktif;

    if (!empty($inputNama) && !empty($inputMeja)) {
        $_SESSION['nama_pemesan'] = $inputNama;
        $_SESSION['nomor_meja']   = $inputMeja;
        setcookie('nama_pemesan', $inputNama, time() + 86400, "/");
        setcookie('nomor_meja', $inputMeja, time() + 86400, "/");
    }

    $idMakanan  = $_POST['menu_makanan'] ?? '';
    $qtyMakanan = max(1, (int)($_POST['qty_makanan'] ?? 1));
    $levelPedas = $_POST['level_pedas'] ?? 'Level 1';

    $idMinuman  = $_POST['menu_minuman'] ?? '';
    $qtyMinuman = max(1, (int)($_POST['qty_minuman'] ?? 1));
    $ukuran     = $_POST['ukuran'] ?? 'Medium';

    $adaDitambahkan = false;

    if (!empty($idMakanan) && isset($katalogUtama[$idMakanan]) && $katalogUtama[$idMakanan]['stok'] && $katalogUtama[$idMakanan]['kategori'] === 'Makanan') {
        $itemMkn = $katalogUtama[$idMakanan];
        $_SESSION['pesanan_input'][] = new Makanan($idMakanan, $itemMkn['nama'], $itemMkn['harga'], $levelPedas, $qtyMakanan, true);
        $adaDitambahkan = true;
    }

    if (!empty($idMinuman) && isset($katalogUtama[$idMinuman]) && $katalogUtama[$idMinuman]['stok'] && $katalogUtama[$idMinuman]['kategori'] === 'Minuman') {
        $itemMnm = $katalogUtama[$idMinuman];
        $_SESSION['pesanan_input'][] = new Minuman($idMinuman, $itemMnm['nama'], $itemMnm['harga'], $ukuran, $qtyMinuman, true);
        $adaDitambahkan = true;
    }

    if ($adaDitambahkan) {
        rapikanSessionPesanan();
        $_SESSION['sudah_input'] = true;
        setcookie('jumlah_item_terakhir', count($_SESSION['pesanan_input']), time() + 86400, "/");
        $_SESSION['pesan_notif'] = "✅ Pesanan berhasil ditambahkan ke daftar!";
    } else {
        $_SESSION['pesan_notif'] = "⚠️ Pilih minimal satu menu makanan atau minuman terlebih dahulu.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ==========================================
// PROSES SIMPAN PERUBAHAN EDIT PESANAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_edit'])) {
    $idxEdit = (int)$_POST['edit_index'];
    $idMenuBaru = $_POST['edit_menu'] ?? '';
    $qtyBaru = max(1, (int)($_POST['edit_qty'] ?? 1));

    if (isset($_SESSION['pesanan_input'][$idxEdit]) && isset($katalogUtama[$idMenuBaru]) && $katalogUtama[$idMenuBaru]['stok']) {
        $itemBaru = $katalogUtama[$idMenuBaru];

        if ($itemBaru['kategori'] === 'Makanan') {
            $pedasBaru = $_POST['edit_pedas'] ?? 'Level 1';
            $_SESSION['pesanan_input'][$idxEdit] = new Makanan($idMenuBaru, $itemBaru['nama'], $itemBaru['harga'], $pedasBaru, $qtyBaru, true);
        } else {
            $ukuranBaru = $_POST['edit_ukuran'] ?? 'Medium';
            $_SESSION['pesanan_input'][$idxEdit] = new Minuman($idMenuBaru, $itemBaru['nama'], $itemBaru['harga'], $ukuranBaru, $qtyBaru, true);
        }

        rapikanSessionPesanan();
        setcookie('jumlah_item_terakhir', count($_SESSION['pesanan_input']), time() + 86400, "/");
        $_SESSION['pesan_notif'] = "✏️ Pesanan berhasil diperbarui!";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ==========================================
// PROSES UBAH JUMLAH CEPAT (+1 / -1) DI STRUK
// ==========================================
if (isset($_GET['ubah_qty']) && isset($_GET['aksi'])) {
    $idx = (int)$_GET['ubah_qty'];
    $aksi = $_GET['aksi'];

    if (isset($_SESSION['pesanan_input'][$idx])) {
        $itemSekarang = $_SESSION['pesanan_input'][$idx];
        if ($aksi === 'tambah') {
            $itemSekarang->setJumlah($itemSekarang->getJumlah() + 1);
            $_SESSION['pesan_notif'] = "➕ Jumlah <b>" . $itemSekarang->getNama() . "</b> ditambah menjadi " . $itemSekarang->getJumlah() . ".";
        } elseif ($aksi === 'kurang') {
            if ($itemSekarang->getJumlah() > 1) {
                $itemSekarang->setJumlah($itemSekarang->getJumlah() - 1);
                $_SESSION['pesan_notif'] = "➖ Jumlah <b>" . $itemSekarang->getNama() . "</b> dikurangi menjadi " . $itemSekarang->getJumlah() . ".";
            } else {
                $namaTerhapus = $itemSekarang->getNama();
                array_splice($_SESSION['pesanan_input'], $idx, 1);
                $_SESSION['pesan_notif'] = "🗑️ Item <b>" . $namaTerhapus . "</b> dihapus dari daftar pesanan.";
            }
        }
        setcookie('jumlah_item_terakhir', count($_SESSION['pesanan_input']), time() + 86400, "/");
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ==========================================
// PROSES UPLOAD FILE & GAMBAR (FOLDER TERPISAH)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_lampiran'])) {
    $folderImages = __DIR__ . '/images/';
    $folderFiles  = __DIR__ . '/files/';

    if (!is_dir($folderImages)) mkdir($folderImages, 0777, true);
    if (!is_dir($folderFiles)) mkdir($folderFiles, 0777, true);

    $ekstensiGambar    = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ekstensiFileBiasa = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'csv'];
    $hasilLog = [];

    if (isset($_FILES['file_gambar']) && $_FILES['file_gambar']['error'] === UPLOAD_ERR_OK) {
        $namaAsli = basename($_FILES['file_gambar']['name']);
        $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

        if (in_array($ext, $ekstensiGambar)) {
            $namaBaru = time() . '_img_' . preg_replace("/[^a-zA-Z0-9._-]/", "_", $namaAsli);
            if (move_uploaded_file($_FILES['file_gambar']['tmp_name'], $folderImages . $namaBaru)) {
                $_SESSION['uploaded_files'][] = [
                    'tipe' => 'Gambar',
                    'folder' => 'images/',
                    'nama_asli' => $namaAsli,
                    'path' => 'images/' . $namaBaru
                ];
                $hasilLog[] = "✅ Gambar <b>$namaAsli</b> tersimpan ke folder <code>images/</code>.";
            }
        } else {
            $hasilLog[] = "❌ Gagal: <b>$namaAsli</b> bukan format gambar valid (JPG, PNG, GIF, WEBP).";
        }
    }

    if (isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] === UPLOAD_ERR_OK) {
        $namaAsli = basename($_FILES['file_dokumen']['name']);
        $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

        if (in_array($ext, $ekstensiFileBiasa)) {
            $namaBaru = time() . '_doc_' . preg_replace("/[^a-zA-Z0-9._-]/", "_", $namaAsli);
            if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $folderFiles . $namaBaru)) {
                $_SESSION['uploaded_files'][] = [
                    'tipe' => 'Dokumen',
                    'folder' => 'files/',
                    'nama_asli' => $namaAsli,
                    'path' => 'files/' . $namaBaru
                ];
                $hasilLog[] = "✅ File <b>$namaAsli</b> tersimpan ke folder <code>files/</code>.";
            }
        } else {
            $hasilLog[] = "❌ Gagal: <b>$namaAsli</b> bukan format file biasa yang diizinkan (PDF, DOCX, TXT, XLSX).";
        }
    }

    if (empty($hasilLog)) {
        $hasilLog[] = "⚠️ Tidak ada file yang dipilih untuk diupload.";
    }

    $_SESSION['pesan_upload'] = implode("<br>", $hasilLog);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ==========================================
// PROSES SIMPAN EDIT / GANTI FILE & GAMBAR
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_edit_file'])) {
    $idxFile = (int)$_POST['edit_file_index'];

    if (isset($_SESSION['uploaded_files'][$idxFile])) {
        $dataLama = $_SESSION['uploaded_files'][$idxFile];
        $folderImages = __DIR__ . '/images/';
        $folderFiles  = __DIR__ . '/files/';

        if (!is_dir($folderImages)) mkdir($folderImages, 0777, true);
        if (!is_dir($folderFiles)) mkdir($folderFiles, 0777, true);

        $ekstensiGambar    = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ekstensiFileBiasa = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'csv'];

        if (isset($_FILES['file_pengganti']) && $_FILES['file_pengganti']['error'] === UPLOAD_ERR_OK) {
            $namaAsli = basename($_FILES['file_pengganti']['name']);
            $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

            if ($dataLama['tipe'] === 'Gambar') {
                if (in_array($ext, $ekstensiGambar)) {
                    $namaBaru = time() . '_img_' . preg_replace("/[^a-zA-Z0-9._-]/", "_", $namaAsli);
                    if (move_uploaded_file($_FILES['file_pengganti']['tmp_name'], $folderImages . $namaBaru)) {
                        // Hapus file gambar lama dari folder images/
                        $pathFisikLama = __DIR__ . '/' . $dataLama['path'];
                        if (file_exists($pathFisikLama)) {
                            @unlink($pathFisikLama);
                        }

                        $_SESSION['uploaded_files'][$idxFile] = [
                            'tipe' => 'Gambar',
                            'folder' => 'images/',
                            'nama_asli' => $namaAsli,
                            'path' => 'images/' . $namaBaru
                        ];
                        $_SESSION['pesan_upload'] = "✏️ Gambar berhasil diganti menjadi <b>$namaAsli</b> di folder <code>images/</code>.";
                    }
                } else {
                    $_SESSION['pesan_upload'] = "❌ Gagal mengganti gambar: <b>$namaAsli</b> bukan format gambar valid (JPG, PNG, GIF, WEBP).";
                }
            } else {
                if (in_array($ext, $ekstensiFileBiasa)) {
                    $namaBaru = time() . '_doc_' . preg_replace("/[^a-zA-Z0-9._-]/", "_", $namaAsli);
                    if (move_uploaded_file($_FILES['file_pengganti']['tmp_name'], $folderFiles . $namaBaru)) {
                        // Hapus file dokumen lama dari folder files/
                        $pathFisikLama = __DIR__ . '/' . $dataLama['path'];
                        if (file_exists($pathFisikLama)) {
                            @unlink($pathFisikLama);
                        }

                        $_SESSION['uploaded_files'][$idxFile] = [
                            'tipe' => 'Dokumen',
                            'folder' => 'files/',
                            'nama_asli' => $namaAsli,
                            'path' => 'files/' . $namaBaru
                        ];
                        $_SESSION['pesan_upload'] = "✏️ File dokumen berhasil diganti menjadi <b>$namaAsli</b> di folder <code>files/</code>.";
                    }
                } else {
                    $_SESSION['pesan_upload'] = "❌ Gagal mengganti file: <b>$namaAsli</b> bukan format dokumen yang diizinkan (PDF, DOCX, TXT, XLSX).";
                }
            }
        } else {
            $_SESSION['pesan_upload'] = "⚠️ Pilih file pengganti terlebih dahulu sebelum menyimpan perubahan.";
        }
    }

    header("Location: " . $_SERVER['PHP_SELF'] . "#sectionUpload");
    exit;
}

// Hapus 1 lampiran file/gambar tertentu
if (isset($_GET['hapus_file'])) {
    $idxFile = (int)$_GET['hapus_file'];
    if (isset($_SESSION['uploaded_files'][$idxFile])) {
        $dataHapus = $_SESSION['uploaded_files'][$idxFile];
        $pathFisik = __DIR__ . '/' . $dataHapus['path'];
        if (file_exists($pathFisik)) {
            @unlink($pathFisik);
        }
        array_splice($_SESSION['uploaded_files'], $idxFile, 1);
        $_SESSION['pesan_upload'] = "🗑️ Lampiran <b>" . htmlspecialchars($dataHapus['nama_asli']) . "</b> berhasil dihapus.";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "#sectionUpload");
    exit;
}

// Hapus 1 baris item dari keranjang
if (isset($_GET['hapus_item'])) {
    $idx = (int)$_GET['hapus_item'];
    if (isset($_SESSION['pesanan_input'][$idx])) {
        $namaTerhapus = $_SESSION['pesanan_input'][$idx]->getNama();
        array_splice($_SESSION['pesanan_input'], $idx, 1);
        setcookie('jumlah_item_terakhir', count($_SESSION['pesanan_input']), time() + 86400, "/");
        $_SESSION['pesan_notif'] = "🗑️ Item <b>" . $namaTerhapus . "</b> dihapus dari daftar.";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Reset pesanan saja (Identitas Nama & Meja tetap tersimpan)
if (isset($_GET['reset_pesanan'])) {
    // Bersihkan file fisik yang tersimpan pada sesi ini jika di-reset
    if (!empty($_SESSION['uploaded_files'])) {
        foreach ($_SESSION['uploaded_files'] as $f) {
            $pathFisik = __DIR__ . '/' . $f['path'];
            if (file_exists($pathFisik)) {
                @unlink($pathFisik);
            }
        }
    }
    unset($_SESSION['pesanan_input'], $_SESSION['sudah_input'], $_SESSION['uploaded_files']);
    setcookie('jumlah_item_terakhir', '', time() - 3600, "/");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Ganti pemesan / Hapus semua Session & Cookie
if (isset($_GET['ganti_pemesan'])) {
    if (!empty($_SESSION['uploaded_files'])) {
        foreach ($_SESSION['uploaded_files'] as $f) {
            $pathFisik = __DIR__ . '/' . $f['path'];
            if (file_exists($pathFisik)) {
                @unlink($pathFisik);
            }
        }
    }
    unset($_SESSION['nama_pemesan'], $_SESSION['nomor_meja'], $_SESSION['pesanan_input'], $_SESSION['sudah_input'], $_SESSION['uploaded_files']);
    setcookie('nama_pemesan', '', time() - 3600, "/");
    setcookie('nomor_meja', '', time() - 3600, "/");
    setcookie('jumlah_item_terakhir', '', time() - 3600, "/");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Cek mode edit item pesanan
$editIndex = isset($_GET['edit_item']) ? (int)$_GET['edit_item'] : -1;
$itemDiedit = ($editIndex >= 0 && isset($_SESSION['pesanan_input'][$editIndex])) ? $_SESSION['pesanan_input'][$editIndex] : null;

// Cek mode edit lampiran file/gambar
$editFileIndex = isset($_GET['edit_file']) ? (int)$_GET['edit_file'] : -1;
$fileDiedit = ($editFileIndex >= 0 && isset($_SESSION['uploaded_files'][$editFileIndex])) ? $_SESSION['uploaded_files'][$editFileIndex] : null;

$sudahInputData = !empty($_SESSION['pesanan_input']);

// Menghitung Transaksi Pesanan
$transaksi = new TransaksiKantin();
foreach ($_SESSION['pesanan_input'] as $item) {
    $transaksi->tambahPesanan($item);
}

$subtotal   = $transaksi->hitungTotal();
$diskon     = $transaksi->hitungDiskon($subtotal);
$totalBayar = $subtotal - $diskon;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pemesanan Kantin</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #f4f7f6;
            padding: 30px 15px;
        }
        .container {
            max-width: 920px;
            margin: 0 auto;
        }
        .header {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(255, 126, 95, 0.3);
            margin-bottom: 25px;
        }
        .identity-bar {
            background: #e8f4fd;
            border-left: 5px solid #3498db;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            color: #2c3e50;
            font-size: 14px;
        }
        .form-box {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        .form-box.edit-mode {
            border: 2px solid #f39c12;
            background: #fffdf7;
        }
        .form-box h3 {
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .section-sub {
            background: #fafafa;
            border: 1px solid #ececec;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .section-sub h4 {
            margin-bottom: 12px;
            color: #444;
            font-size: 15px;
        }
        .form-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .form-group {
            flex: 1;
            min-width: 180px;
            margin-bottom: 10px;
        }
        .form-group.qty-box {
            flex: 0 0 110px;
            min-width: 110px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
            font-size: 13px;
        }
        .form-group select,
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            background-color: #fff;
        }
        .hint {
            font-size: 12px;
            color: #777;
            margin-top: 4px;
            display: block;
        }
        .btn {
            background-color: #ff7e5f;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 15px;
            width: 100%;
        }
        .btn:hover { background-color: #e66b4e; }
        .btn-warning { background-color: #f39c12; }
        .btn-warning:hover { background-color: #d68910; }
        .btn-green { background-color: #27ae60; }
        .btn-green:hover { background-color: #219150; }
        .btn-reset {
            background-color: #718093;
            text-align: center;
            display: block;
            text-decoration: none;
            margin-top: 10px;
            color: white;
            padding: 10px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
        }
        .alert-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #22c55e;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #166534;
            line-height: 1.5;
        }

        /* GRID KATALOG MENU */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border-left: 5px solid #ff7e5f;
        }
        .card.minuman { border-left-color: #4facfe; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
            margin-bottom: 10px;
        }
        .badge-makanan { background-color: #ff7e5f; }
        .badge-minuman { background-color: #4facfe; }
        .badge-stok-ada { background-color: #2ed573; font-size: 11px; }
        .badge-stok-habis { background-color: #ff4757; font-size: 11px; }
        
        .card h3 { font-size: 18px; color: #333; margin-bottom: 8px; }
        .card p { color: #666; font-size: 14px; margin: 4px 0; }

        /* PREVIEW UPLOAD */
        .upload-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .upload-item {
            border: 1px solid #e1e4e8;
            border-radius: 8px;
            padding: 12px;
            background: #fafafa;
            font-size: 13px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .upload-item img {
            width: 100%;
            height: 140px;
            object-fit: cover;
            border-radius: 6px;
            margin-top: 8px;
            border: 1px solid #ddd;
        }
        .edit-file-box {
            background: #fffdf7;
            border: 2px solid #f39c12;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .edit-file-box h4 {
            color: #b9770e;
            margin-bottom: 10px;
            font-size: 15px;
        }

        /* STRUK BILL RESTO */
        .bill-box {
            background: #fff;
            border-radius: 8px;
            padding: 25px;
            max-width: 540px;
            margin: 0 auto 25px auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            font-family: 'Courier New', Courier, monospace;
            border-top: 6px solid #333;
        }
        .bill-header { text-align: center; border-bottom: 2px dashed #bbb; padding-bottom: 15px; margin-bottom: 15px; }
        .bill-header h2 { font-size: 20px; color: #222; }
        .bill-header p { font-size: 12px; color: #666; margin-top: 3px; }
        .bill-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .bill-table th { text-align: left; font-size: 13px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .bill-table td { padding: 8px 0; font-size: 13px; color: #333; vertical-align: top; border-bottom: 1px dotted #eee; }
        .bill-table td.price { text-align: right; white-space: nowrap; }
        .bill-item-detail { font-size: 11px; color: #777; display: block; margin-top: 2px; }
        .bill-actions { margin-top: 8px; display: flex; gap: 6px; align-items: center; flex-wrap: wrap; font-family: 'Segoe UI', sans-serif; }
        .qty-btn {
            display: inline-block;
            padding: 1px 7px;
            background: #ecf0f1;
            color: #2c3e50;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 12px;
        }
        .qty-btn:hover { background: #dfe6e9; }
        .edit-link {
            display: inline-block;
            padding: 3px 8px;
            background: #fef9e7;
            color: #d68910;
            border: 1px solid #f5b041;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 11px;
        }
        .edit-link:hover { background: #fcf3cf; }
        .del-link {
            display: inline-block;
            padding: 3px 8px;
            background: #fdedec;
            color: #c0392b;
            border: 1px solid #f1948a;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 11px;
        }
        .del-link:hover { background: #fadbd8; }
        .bill-divider { border-top: 2px dashed #bbb; margin: 10px 0; }
        .bill-row { display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0; }
        .bill-row.total { font-size: 16px; font-weight: bold; color: #27ae60; margin-top: 5px; }
        .bill-footer { text-align: center; margin-top: 15px; font-size: 11px; color: #888; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🍱 Sistem Pemesanan Kantin</h1>
        <p>OOP PHP • Session & Cookie • Upload File & Gambar</p>
    </div>

    <?php if (!empty($pesanNotif)): ?>
        <div class="alert-box"><?php echo $pesanNotif; ?></div>
    <?php endif; ?>

    <!-- Banner Identitas Aktif (Dari Session/Cookie) -->
    <?php if (!empty($namaPemesanAktif) && !empty($nomorMejaAktif)): ?>
    <div class="identity-bar">
        <div>
            👤 Pemesan Aktif: <strong><?php echo $namaPemesanAktif; ?></strong> | 
            🪑 Meja: <strong><?php echo $nomorMejaAktif; ?></strong>
            <span style="color:#666; font-size:12px;">(Tersimpan otomatis di Session & Cookie)</span>
        </div>
        <a href="?ganti_pemesan=true" onclick="return confirm('Ganti pemesan akan mereset pesanan saat ini. Lanjutkan?')" style="color: #e74c3c; font-weight: bold; text-decoration: none;">Ganti Pemesan</a>
    </div>
    <?php endif; ?>

    <!-- FORM KHUSUS EDIT ITEM PESANAN -->
    <?php if ($itemDiedit !== null): ?>
    <div class="form-box edit-mode" id="formEdit">
        <h3>✏️ Edit Pesanan: <?php echo $itemDiedit->getNama(); ?></h3>
        <form action="" method="POST">
            <input type="hidden" name="edit_index" value="<?php echo $editIndex; ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Ganti Menu:</label>
                    <select name="edit_menu" id="editMenuSelect" onchange="toggleEditOption()" required>
                        <?php foreach ($katalogUtama as $id => $item): ?>
                            <?php if ($item['stok']): ?>
                                <option value="<?php echo $id; ?>" 
                                        data-kategori="<?php echo $item['kategori']; ?>"
                                        <?php echo ($itemDiedit->getId() === $id) ? 'selected' : ''; ?>>
                                    [<?php echo $id; ?>] <?php echo $item['nama']; ?> (Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php 
                    $isEditMakanan = ($itemDiedit instanceof Makanan);
                    $pedasSaatIni  = $isEditMakanan ? $itemDiedit->getTingkatPedas() : 'Level 1';
                    $ukuranSaatIni = !$isEditMakanan ? $itemDiedit->getUkuran() : 'Medium';
                ?>

                <div class="form-group" id="editGroupPedas" style="display: <?php echo $isEditMakanan ? 'block' : 'none'; ?>;">
                    <label>Tingkat Pedas:</label>
                    <select name="edit_pedas">
                        <?php foreach (['Level 1', 'Level 2', 'Level 3', 'Level 4', 'Level 5'] as $lvl): ?>
                            <option value="<?php echo $lvl; ?>" <?php echo ($pedasSaatIni === $lvl) ? 'selected' : ''; ?>>
                                <?php echo $lvl; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="editGroupUkuran" style="display: <?php echo !$isEditMakanan ? 'block' : 'none'; ?>;">
                    <label>Ukuran Gelas:</label>
                    <select name="edit_ukuran">
                        <?php foreach (['Small', 'Medium', 'Large'] as $ukr): ?>
                            <option value="<?php echo $ukr; ?>" <?php echo ($ukuranSaatIni === $ukr) ? 'selected' : ''; ?>>
                                <?php echo $ukr; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group qty-box">
                    <label>Jumlah:</label>
                    <input type="number" name="edit_qty" value="<?php echo $itemDiedit->getJumlah(); ?>" min="1" max="50" required>
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 5px;">
                <button type="submit" name="simpan_edit" class="btn btn-warning" style="flex: 2;">Simpan Perubahan</button>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-reset" style="flex: 1; margin-top: 0; display: flex; align-items: center; justify-content: center;">Batal</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- FORM INPUT PESANAN LENGKAP (IDENTITAS + MAKANAN + MINUMAN + JUMLAH) -->
    <div class="form-box">
        <h3>📝 Form Pemesanan Menu</h3>
        <form action="" method="POST">

            <?php if (empty($namaPemesanAktif) || empty($nomorMejaAktif)): ?>
            <div class="section-sub" style="background: #f0f8ff; border-color: #bae6fd;">
                <h4>👤 Identitas Pemesan (Cukup isi 1x di awal)</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Pemesan:</label>
                        <input type="text" name="nama_pemesan" placeholder="Masukkan nama Anda" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor Meja:</label>
                        <input type="text" name="nomor_meja" placeholder="Contoh: Meja 04" required>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Bagian Pilih Makanan -->
            <div class="section-sub">
                <h4>🍽️ Pesan Makanan (Opsional)</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Pilih Menu Makanan:</label>
                        <select name="menu_makanan">
                            <option value="">-- Tidak Pesan Makanan --</option>
                            <?php foreach ($katalogUtama as $id => $item): ?>
                                <?php if ($item['kategori'] === 'Makanan' && $item['stok']): ?>
                                    <option value="<?php echo $id; ?>">
                                        [<?php echo $id; ?>] <?php echo $item['nama']; ?> (Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tingkat Pedas:</label>
                        <select name="level_pedas">
                            <option value="Level 1">Level 1 (Tidak Pedas)</option>
                            <option value="Level 2">Level 2 (Sedang)</option>
                            <option value="Level 3">Level 3 (Pedas)</option>
                            <option value="Level 4">Level 4 (Sangat Pedas)</option>
                            <option value="Level 5">Level 5 (Extra Pedas)</option>
                        </select>
                    </div>

                    <div class="form-group qty-box">
                        <label>Jumlah:</label>
                        <input type="number" name="qty_makanan" value="1" min="1" max="50">
                    </div>
                </div>
            </div>

            <!-- Bagian Pilih Minuman -->
            <div class="section-sub">
                <h4>🥤 Pesan Minuman (Opsional)</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Pilih Menu Minuman:</label>
                        <select name="menu_minuman">
                            <option value="">-- Tidak Pesan Minuman --</option>
                            <?php foreach ($katalogUtama as $id => $item): ?>
                                <?php if ($item['kategori'] === 'Minuman' && $item['stok']): ?>
                                    <option value="<?php echo $id; ?>">
                                        [<?php echo $id; ?>] <?php echo $item['nama']; ?> (Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Ukuran Gelas:</label>
                        <select name="ukuran">
                            <option value="Small">Small</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="Large">Large</option>
                        </select>
                    </div>

                    <div class="form-group qty-box">
                        <label>Jumlah:</label>
                        <input type="number" name="qty_minuman" value="1" min="1" max="50">
                    </div>
                </div>
            </div>

            <button type="submit" name="tambah_pesanan" class="btn">+ Tambah ke Daftar Pesanan</button>

            <?php if ($sudahInputData): ?>
                <a href="?reset_pesanan=true" class="btn-reset" onclick="return confirm('Kosongkan semua daftar pesanan?')">Kosongkan Daftar Pesanan</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- STRUK BILL RESTORAN -->
    <?php if ($sudahInputData): ?>
    <div class="bill-box">
        <div class="bill-header">
            <h2>KANTIN DIGITAL</h2>
            <p>Struk Pembayaran Pesanan</p>
            <p>Pemesan: <strong><?php echo $namaPemesanAktif; ?></strong> | Meja: <strong><?php echo $nomorMejaAktif; ?></strong></p>
            <p><?php echo date("d/m/Y H:i"); ?> WIB</p>
        </div>

        <table class="bill-table">
            <thead>
                <tr>
                    <th>Item, Varian & Aksi</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transaksi->getDaftarPesanan() as $index => $pesanan): ?>
                <tr>
                    <td>
                        <strong><?php echo $pesanan->getNama(); ?></strong> (x<?php echo $pesanan->getJumlah(); ?>)
                        <span class="bill-item-detail">
                            @ Rp <?php echo number_format($pesanan->getHarga(), 0, ',', '.'); ?> • 
                            <?php 
                                if ($pesanan instanceof Makanan) {
                                    echo "Pedas: " . $pesanan->getTingkatPedas();
                                } else {
                                    echo "Ukuran: " . $pesanan->getUkuran();
                                }
                            ?>
                        </span>
                        <div class="bill-actions">
                            <a href="?ubah_qty=<?php echo $index; ?>&aksi=kurang" class="qty-btn" title="Kurangi 1">-</a>
                            <span style="font-size: 12px; font-weight: bold;"><?php echo $pesanan->getJumlah(); ?></span>
                            <a href="?ubah_qty=<?php echo $index; ?>&aksi=tambah" class="qty-btn" title="Tambah 1">+</a>
                            <a href="?edit_item=<?php echo $index; ?>#formEdit" class="edit-link">✏️ Edit</a>
                            <a href="?hapus_item=<?php echo $index; ?>" class="del-link" onclick="return confirm('Hapus item ini?')">Hapus</a>
                        </div>
                    </td>
                    <td class="price">Rp <?php echo number_format($pesanan->getSubtotalItem(), 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="bill-divider"></div>

        <div class="bill-row">
            <span>Subtotal:</span>
            <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
        </div>
        <div class="bill-row">
            <span>Diskon (10% min. 50rb):</span>
            <span style="color: #e74c3c;">- Rp <?php echo number_format($diskon, 0, ',', '.'); ?></span>
        </div>

        <div class="bill-divider"></div>

        <div class="bill-row total">
            <span>TOTAL BAYAR:</span>
            <span>Rp <?php echo number_format($totalBayar, 0, ',', '.'); ?></span>
        </div>

        <div class="bill-footer">
            <p>*** TERIMA KASIH ***</p>
            <p>Gunakan tombol +, -, atau Edit pada struk jika ingin mengubah pesanan.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- FORM UPLOAD & EDIT FILE / GAMBAR (FOLDER TERPISAH) -->
    <div class="form-box" id="sectionUpload">
        <h3>📎 Upload Bukti Bayar & File Catatan Pesanan</h3>

        <?php if (!empty($pesanUpload)): ?>
            <div class="alert-box">
                <?php echo $pesanUpload; ?>
            </div>
        <?php endif; ?>

        <!-- FORM KHUSUS EDIT / GANTI FILE ATAU GAMBAR (Muncul saat tombol Ganti/Edit diklik) -->
        <?php if ($fileDiedit !== null): ?>
        <div class="edit-file-box" id="formEditFile">
            <h4>✏️ Ganti <?php echo $fileDiedit['tipe']; ?>: <?php echo htmlspecialchars($fileDiedit['nama_asli']); ?></h4>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_file_index" value="<?php echo $editFileIndex; ?>">
                <div class="form-group">
                    <label>
                        Pilih <?php echo $fileDiedit['tipe']; ?> Pengganti 
                        (Akan disimpan ke folder <code><?php echo $fileDiedit['folder']; ?></code> dan menghapus file lama):
                    </label>
                    <?php if ($fileDiedit['tipe'] === 'Gambar'): ?>
                        <input type="file" name="file_pengganti" accept="image/*" required>
                        <span class="hint">Format gambar valid: JPG, PNG, GIF, WEBP</span>
                    <?php else: ?>
                        <input type="file" name="file_pengganti" accept=".pdf,.doc,.docx,.txt,.xls,.xlsx,.csv" required>
                        <span class="hint">Format file valid: PDF, DOC, DOCX, TXT, XLS, XLSX, CSV</span>
                    <?php endif; ?>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 8px;">
                    <button type="submit" name="simpan_edit_file" class="btn btn-warning" style="flex: 2;">Simpan Pengganti</button>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>#sectionUpload" class="btn-reset" style="flex: 1; margin-top: 0; display: flex; align-items: center; justify-content: center;">Batal</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- FORM UPLOAD BARU -->
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Upload Gambar (Bukti Transfer / Foto):</label>
                    <input type="file" name="file_gambar" accept="image/*">
                    <span class="hint">Format: JPG, PNG, GIF, WEBP → Disimpan ke folder <b>images/</b></span>
                </div>

                <div class="form-group">
                    <label>Upload File Biasa (Catatan / Dokumen Pesanan):</label>
                    <input type="file" name="file_dokumen" accept=".pdf,.doc,.docx,.txt,.xls,.xlsx,.csv">
                    <span class="hint">Format: PDF, DOCX, TXT, XLSX → Disimpan ke folder <b>files/</b></span>
                </div>
            </div>
            <button type="submit" name="upload_lampiran" class="btn btn-green">Upload File / Gambar</button>
        </form>

        <!-- DAFTAR LAMPIRAN YANG SUDAH DIUPLOAD BESERTA TOMBOL EDIT & HAPUS -->
        <?php if (!empty($_SESSION['uploaded_files'])): ?>
            <div class="upload-list">
                <?php foreach ($_SESSION['uploaded_files'] as $idxFile => $file): ?>
                    <div class="upload-item">
                        <div>
                            <strong>[<?php echo $file['tipe']; ?>]</strong> <?php echo htmlspecialchars($file['nama_asli']); ?><br>
                            <small>Folder: <code><?php echo $file['folder']; ?></code></small>
                            <?php if ($file['tipe'] === 'Gambar'): ?>
                                <img src="<?php echo htmlspecialchars($file['path']); ?>?v=<?php echo time(); ?>" alt="Uploaded Image">
                            <?php else: ?>
                                <div style="margin-top: 12px; padding: 10px; background: #fff; border: 1px solid #e1e4e8; border-radius: 6px;">
                                    📄 <a href="<?php echo htmlspecialchars($file['path']); ?>" target="_blank" style="font-weight: bold; color: #2980b9; text-decoration: none;">Buka / Unduh File</a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="bill-actions" style="margin-top: 10px; border-top: 1px solid #eaeaea; padding-top: 8px;">
                            <a href="?edit_file=<?php echo $idxFile; ?>#formEditFile" class="edit-link">✏️ Ganti / Edit</a>
                            <a href="?hapus_file=<?php echo $idxFile; ?>" class="del-link" onclick="return confirm('Hapus file/gambar ini?')">Hapus</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- KATALOG MENU -->
    <div class="grid">
        <?php foreach ($katalogUtama as $id => $item): ?>
            <?php 
                $isMakanan = $item['kategori'] === 'Makanan';
                $kategoriClass = $isMakanan ? '' : 'minuman';
                $badgeClass = $isMakanan ? 'badge-makanan' : 'badge-minuman';
            ?>
            <div class="card <?php echo $kategoriClass; ?>">
                <div>
                    <span class="badge <?php echo $badgeClass; ?>"><?php echo $item['kategori']; ?></span>
                    <?php if ($item['stok']): ?>
                        <span class="badge badge-stok-ada">Tersedia</span>
                    <?php else: ?>
                        <span class="badge badge-stok-habis">Tidak Tersedia</span>
                    <?php endif; ?>
                </div>
                <h3>[<?php echo $id; ?>] <?php echo $item['nama']; ?></h3>
                <p><strong>Harga:</strong> Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></p>
                <p><strong>Kategori:</strong> <?php echo $item['kategori']; ?></p>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<script>
function toggleEditOption() {
    var select = document.getElementById('editMenuSelect');
    if (!select) return;
    var selectedOption = select.options[select.selectedIndex];
    var kategori = selectedOption ? selectedOption.getAttribute('data-kategori') : '';
    
    var groupPedas = document.getElementById('editGroupPedas');
    var groupUkuran = document.getElementById('editGroupUkuran');

    if (kategori === 'Makanan') {
        groupPedas.style.display = 'block';
        groupUkuran.style.display = 'none';
    } else if (kategori === 'Minuman') {
        groupPedas.style.display = 'none';
        groupUkuran.style.display = 'block';
    }
}
</script>

</body>
</html>