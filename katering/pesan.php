<?php
include("connection.php");

// Daftar menu dan harga per porsi (disimpan di server agar aman dari manipulasi browser)
$daftar_menu = [
    "Ayam Bakar + Nasi + Lalapan" => 18000,
    "Nasi Box Ayam Goreng Kremes" => 20000,
    "Nasi Box Empal / Rendang" => 25000,
    "Paket Tumpeng Mini" => 35000,
];

$pesan_error = "";
$pesan_sukses = "";

$nama_pembeli = "";
$no_hp = "";
$menu_dipilih = "";
$jumlah = 1;
$harga_satuan = 0;
$total_harga = 0;
$tanggal_kirim = "";
$alamat = "";
$catatan = "";

if (isset($_POST["submit"])) {
    $nama_pembeli = htmlentities(strip_tags(trim($_POST["nama_pembeli"])));
    $no_hp = htmlentities(strip_tags(trim($_POST["no_hp"])));
    $menu_dipilih = isset($_POST["menu"]) ? htmlentities(strip_tags(trim($_POST["menu"]))) : "";
    $jumlah = (int) $_POST["jumlah"];
    $tanggal_kirim = htmlentities(strip_tags(trim($_POST["tanggal_kirim"])));
    $alamat = htmlentities(strip_tags(trim($_POST["alamat"])));
    $catatan = htmlentities(strip_tags(trim($_POST["catatan"])));

    if (empty($nama_pembeli)) {
        $pesan_error .= "Nama Pembeli belum diisi. <br>";
    }
    if (empty($no_hp)) {
        $pesan_error .= "No. HP / WhatsApp belum diisi. <br>";
    }
    if (!array_key_exists($menu_dipilih, $daftar_menu)) {
        $pesan_error .= "Silakan pilih menu yang tersedia. <br>";
    }
    if ($jumlah < 1) {
        $pesan_error .= "Jumlah pesanan minimal 1. <br>";
    }
    if (empty($tanggal_kirim)) {
        $pesan_error .= "Tanggal & jam kirim belum diisi. <br>";
    }
    if (empty($alamat)) {
        $pesan_error .= "Alamat pengiriman belum diisi. <br>";
    }

    if ($pesan_error === "") {
        $harga_satuan = (int) $daftar_menu[$menu_dipilih];
        $total_harga = $harga_satuan * $jumlah;

        // Buat ID sementara unik (maksimal 10 karakter sesuai VARCHAR(10)) hingga admin memberi ID resmi
        do {
            $id_pembeli = "P" . strtoupper(substr(uniqid(), -7));
            $id_cek = mysqli_real_escape_string($link, $id_pembeli);
            $cek_q = mysqli_query($link, "SELECT id_pembeli FROM pesanan WHERE id_pembeli = '$id_cek'");
            $ada = ($cek_q && mysqli_num_rows($cek_q) > 0);
            if ($cek_q) {
                mysqli_free_result($cek_q);
            }
        } while ($ada);

        $id_esc = mysqli_real_escape_string($link, $id_pembeli);
        $nama_esc = mysqli_real_escape_string($link, $nama_pembeli);
        $hp_esc = mysqli_real_escape_string($link, $no_hp);
        $menu_esc = mysqli_real_escape_string($link, $menu_dipilih);

        $tgl_formatted = str_replace("T", " ", $tanggal_kirim);
        if (strlen($tgl_formatted) == 16) {
            $tgl_formatted .= ":00";
        }
        $tgl_esc = mysqli_real_escape_string($link, $tgl_formatted);

        $alamat_esc = mysqli_real_escape_string($link, $alamat);
        $catatan_esc = mysqli_real_escape_string($link, $catatan);
        $catatan_sql = ($catatan_esc === "") ? "NULL" : "'$catatan_esc'";

        $query = "INSERT INTO pesanan
            (id_pembeli, nama_pembeli, no_hp, menu, jumlah, harga, total_harga, tanggal_kirim, alamat, catatan, status_pesanan)
            VALUES
            ('$id_esc', '$nama_esc', '$hp_esc', '$menu_esc', $jumlah, $harga_satuan, $total_harga, '$tgl_esc', '$alamat_esc', $catatan_sql, 'Menunggu Konfirmasi')";

        $result = mysqli_query($link, $query);

        if (!$result) {
            die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
        }

        $total_rp = "Rp " . number_format($total_harga, 0, ",", ".");
        $pesan_sukses = "Pesanan atas nama <strong>$nama_pembeli</strong> (Menu: <strong>$menu_dipilih</strong>, Total: <strong>$total_rp</strong>) berhasil dikirim dengan status <strong>Menunggu Konfirmasi</strong>. ID pembeli akan ditetapkan dan dikonfirmasi oleh admin.";

        $nama_pembeli = "";
        $no_hp = "";
        $menu_dipilih = "";
        $jumlah = 1;
        $harga_satuan = 0;
        $total_harga = 0;
        $tanggal_kirim = "";
        $alamat = "";
        $catatan = "";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pemesanan Katering</title>
    <link rel="stylesheet" href="tampilan.css">
</head>
<body>
<div class="container">
    <h1>Form Pemesanan</h1>
    <p class="subtitle">Isi detail pesananmu—status awal akan tercatat sebagai <strong>Menunggu Konfirmasi</strong>.</p>

    <?php if ($pesan_error !== ""): ?>
        <div class="error"><?php echo $pesan_error; ?></div>
    <?php endif; ?>

    <?php if ($pesan_sukses !== ""): ?>
        <div class="sukses"><?php echo $pesan_sukses; ?></div>
    <?php endif; ?>

    <form action="pesan.php" method="post">
        <div class="form-group">
            <label for="nama_pembeli">Nama Lengkap</label>
            <input type="text" name="nama_pembeli" id="nama_pembeli" placeholder="Masukkan nama kamu" maxlength="100" value="<?php echo $nama_pembeli; ?>">
        </div>

        <div class="form-group">
            <label for="no_hp">No. HP / WhatsApp</label>
            <input type="text" name="no_hp" id="no_hp" placeholder="Contoh: 081234567890" maxlength="20" value="<?php echo $no_hp; ?>">
        </div>

        <div class="form-group">
            <label for="menu">Pilih Menu</label>
            <select name="menu" id="menu" onchange="hitungEstimasi()">
                <option value="" data-harga="0">-- Pilih Menu --</option>
                <?php foreach ($daftar_menu as $nama_m => $harga_m): ?>
                    <option value="<?php echo htmlentities($nama_m); ?>" data-harga="<?php echo (int) $harga_m; ?>" <?php echo ($menu_dipilih === $nama_m) ? "selected" : ""; ?>>
                        <?php echo htmlentities($nama_m); ?> — Rp <?php echo number_format($harga_m, 0, ",", "."); ?>/porsi
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jumlah">Jumlah Paket / Porsi</label>
            <input type="number" name="jumlah" id="jumlah" min="1" value="<?php echo $jumlah; ?>" oninput="hitungEstimasi()">
        </div>

        <div class="form-group">
            <label>Rincian Harga</label>
            <div class="harga-box" id="info_harga">
                Harga Satuan: <strong>Rp 0</strong><br>
                Total Harga: <strong>Rp 0</strong>
            </div>
        </div>

        <div class="form-group">
            <label for="tanggal_kirim">Tanggal & Jam Kirim</label>
            <input type="datetime-local" name="tanggal_kirim" id="tanggal_kirim" value="<?php echo $tanggal_kirim; ?>">
        </div>

        <div class="form-group">
            <label for="alamat">Alamat Pengiriman</label>
            <textarea name="alamat" id="alamat" placeholder="Tulis alamat lengkap pengiriman"><?php echo $alamat; ?></textarea>
        </div>

        <div class="form-group">
            <label for="catatan">Catatan Tambahan (opsional)</label>
            <textarea name="catatan" id="catatan" placeholder="Contoh: level pedas sedang, tanpa bawang"><?php echo $catatan; ?></textarea>
        </div>

        <button type="submit" name="submit" class="btn-submit">Kirim Pesanan</button>
    </form>

    <div class="footer-link">
        <a href="login.php">Login Admin</a>
    </div>
</div>

<script>
function hitungEstimasi() {
    const selectMenu = document.getElementById("menu");
    const jumlahInput = document.getElementById("jumlah");
    const infoBox = document.getElementById("info_harga");

    const selectedOption = selectMenu.options[selectMenu.selectedIndex];
    const harga = parseInt(selectedOption.getAttribute("data-harga") || "0", 10);
    const jumlah = Math.max(1, parseInt(jumlahInput.value || "1", 10));
    const total = harga * jumlah;

    infoBox.innerHTML =
        "Harga Satuan: <strong>Rp " + harga.toLocaleString("id-ID") + "</strong><br>" +
        "Total Harga: <strong>Rp " + total.toLocaleString("id-ID") + "</strong>";
}

window.addEventListener("DOMContentLoaded", hitungEstimasi);
</script>
</body>
</html>
<?php
mysqli_close($link);
?>