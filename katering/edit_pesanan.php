<?php
session_start();
if (!isset($_SESSION["nama"])) {
    header("Location: login.php");
    exit();
}

include("connection.php");

if (!isset($_GET["id"]) && !isset($_POST["id_pembeli"])) {
    header("Location: tampil_pesanan.php");
    exit();
}

$pesan_error = "";

if (isset($_POST["submit"])) {
    $id_pembeli = htmlentities(strip_tags(trim($_POST["id_pembeli"])));
    $nama_pembeli = htmlentities(strip_tags(trim($_POST["nama_pembeli"])));
    $no_hp = htmlentities(strip_tags(trim($_POST["no_hp"])));
    $jumlah = (int) $_POST["jumlah"];
    $tanggal_kirim = htmlentities(strip_tags(trim($_POST["tanggal_kirim"])));
    $alamat = htmlentities(strip_tags(trim($_POST["alamat"])));
    $catatan = htmlentities(strip_tags(trim($_POST["catatan"])));
    $status_pesanan = htmlentities(strip_tags(trim($_POST["status_pesanan"])));

    $allowed_status = ["Menunggu Konfirmasi", "DP", "Lunas"];

    if (empty($id_pembeli)) {
        $pesan_error .= "ID Pembeli tidak valid. <br>";
    }
    if (empty($nama_pembeli)) {
        $pesan_error .= "Nama Pembeli belum diisi. <br>";
    }
    if (empty($no_hp)) {
        $pesan_error .= "No. HP / WhatsApp belum diisi. <br>";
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
    if (!in_array($status_pesanan, $allowed_status, true)) {
        $pesan_error .= "Status pesanan tidak valid. <br>";
    }

    if ($pesan_error === "") {
        $id_esc = mysqli_real_escape_string($link, $id_pembeli);
        $nama_esc = mysqli_real_escape_string($link, $nama_pembeli);
        $hp_esc = mysqli_real_escape_string($link, $no_hp);

        $tgl_formatted = str_replace("T", " ", $tanggal_kirim);
        if (strlen($tgl_formatted) == 16) {
            $tgl_formatted .= ":00";
        }
        $tgl_esc = mysqli_real_escape_string($link, $tgl_formatted);

        $alamat_esc = mysqli_real_escape_string($link, $alamat);
        $catatan_esc = mysqli_real_escape_string($link, $catatan);
        $catatan_sql = ($catatan_esc === "") ? "NULL" : "'$catatan_esc'";
        $status_esc = mysqli_real_escape_string($link, $status_pesanan);

        $query = "UPDATE pesanan SET
            nama_pembeli = '$nama_esc',
            no_hp = '$hp_esc',
            jumlah = $jumlah,
            tanggal_kirim = '$tgl_esc',
            alamat = '$alamat_esc',
            catatan = $catatan_sql,
            status_pesanan = '$status_esc'
            WHERE id_pembeli = '$id_esc'";

        $result = mysqli_query($link, $query);

        if (!$result) {
            die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
        }

        mysqli_close($link);
        header("Location: tampil_pesanan.php?pesan=" . urlencode("Pesanan $id_pembeli berhasil diperbarui menjadi status '$status_pesanan'."));
        exit();
    }
} else {
    $id_param = htmlentities(strip_tags(trim($_GET["id"])));
    $id_esc = mysqli_real_escape_string($link, $id_param);

    $query = "SELECT id_pembeli, nama_pembeli, no_hp, jumlah, tanggal_kirim, alamat, catatan, status_pesanan
              FROM pesanan WHERE id_pembeli = '$id_esc'";
    $result = mysqli_query($link, $query);

    if (!$result) {
        die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
    }

    if (mysqli_num_rows($result) == 0) {
        mysqli_free_result($result);
        mysqli_close($link);
        header("Location: tampil_pesanan.php?pesan=" . urlencode("Data pesanan tidak ditemukan."));
        exit();
    }

    $data = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    $id_pembeli = $data["id_pembeli"];
    $nama_pembeli = $data["nama_pembeli"];
    $no_hp = $data["no_hp"];
    $jumlah = (int) $data["jumlah"];

    // Konversi YYYY-MM-DD HH:MM:SS ke YYYY-MM-DDTHH:MM untuk input datetime-local
    $tgl_raw = str_replace(" ", "T", $data["tanggal_kirim"]);
    $tanggal_kirim = substr($tgl_raw, 0, 16);

    $alamat = $data["alamat"];
    $catatan = ($data["catatan"] !== null) ? $data["catatan"] : "";
    $status_pesanan = $data["status_pesanan"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi & Edit Pesanan - Admin</title>
    <link rel="stylesheet" href="tampilan.css">
</head>
<body>
<div class="container">
    <h1>Konfirmasi & Edit Pesanan</h1>
    <p class="subtitle">Perbarui status pembayaran menjadi <strong>DP</strong> atau <strong>Lunas</strong> serta detail orderan.</p>

    <?php if ($pesan_error !== ""): ?>
        <div class="error"><?php echo $pesan_error; ?></div>
    <?php endif; ?>

    <form action="edit_pesanan.php" method="post">
        <div class="form-group">
            <label for="id_pembeli">ID Pembeli</label>
            <input type="text" name="id_pembeli" id="id_pembeli" value="<?php echo htmlentities($id_pembeli); ?>" readonly>
        </div>

        <div class="form-group">
            <label for="status_pesanan">Status Pesanan</label>
            <select name="status_pesanan" id="status_pesanan">
                <option value="Menunggu Konfirmasi" <?php echo ($status_pesanan === "Menunggu Konfirmasi") ? "selected" : ""; ?>>Menunggu Konfirmasi</option>
                <option value="DP" <?php echo ($status_pesanan === "DP") ? "selected" : ""; ?>>DP</option>
                <option value="Lunas" <?php echo ($status_pesanan === "Lunas") ? "selected" : ""; ?>>Lunas</option>
            </select>
        </div>

        <div class="form-group">
            <label for="nama_pembeli">Nama Lengkap</label>
            <input type="text" name="nama_pembeli" id="nama_pembeli" maxlength="100" value="<?php echo htmlentities($nama_pembeli); ?>">
        </div>

        <div class="form-group">
            <label for="no_hp">No. HP / WhatsApp</label>
            <input type="text" name="no_hp" id="no_hp" maxlength="20" value="<?php echo htmlentities($no_hp); ?>">
        </div>

        <div class="form-group">
            <label for="jumlah">Jumlah Paket / Porsi</label>
            <input type="number" name="jumlah" id="jumlah" min="1" value="<?php echo (int) $jumlah; ?>">
        </div>

        <div class="form-group">
            <label for="tanggal_kirim">Tanggal & Jam Kirim</label>
            <input type="datetime-local" name="tanggal_kirim" id="tanggal_kirim" value="<?php echo htmlentities($tanggal_kirim); ?>">
        </div>

        <div class="form-group">
            <label for="alamat">Alamat Pengiriman</label>
            <textarea name="alamat" id="alamat"><?php echo htmlentities($alamat); ?></textarea>
        </div>

        <div class="form-group">
            <label for="catatan">Catatan Tambahan</label>
            <textarea name="catatan" id="catatan"><?php echo htmlentities($catatan); ?></textarea>
        </div>

        <button type="submit" name="submit" class="btn-save">Simpan Perubahan</button>
    </form>

    <div class="back-link">
        <a href="tampil_pesanan.php">&laquo; Kembali ke Daftar Pesanan</a>
    </div>
</div>
</body>
</html>
<?php
mysqli_close($link);
?>