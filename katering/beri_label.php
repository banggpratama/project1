<?php
session_start();
if (!isset($_SESSION["nama"])) {
    header("Location: login.php");
    exit();
}

include("connection.php");

if (!isset($_GET["id"]) && !isset($_POST["id_lama"])) {
    header("Location: tampil_pesanan.php");
    exit();
}

$pesan_error = "";

if (isset($_POST["submit"])) {
    $id_lama = htmlentities(strip_tags(trim($_POST["id_lama"])));
    $id_pembeli_baru = htmlentities(strip_tags(trim($_POST["id_pembeli_baru"])));
    $status_pesanan = htmlentities(strip_tags(trim($_POST["status_pesanan"])));

    $allowed_status = ["Menunggu Konfirmasi", "DP", "Lunas"];

    if (empty($id_lama)) {
        $pesan_error .= "Data pesanan awal tidak valid. <br>";
    }
    if (empty($id_pembeli_baru)) {
        $pesan_error .= "ID Pembeli wajib diisi oleh admin (contoh: BYR001). <br>";
    } elseif (strlen($id_pembeli_baru) > 10) {
        $pesan_error .= "ID Pembeli maksimal 10 karakter. <br>";
    }
    if (!in_array($status_pesanan, $allowed_status, true)) {
        $pesan_error .= "Label status pesanan tidak valid. <br>";
    }

    if ($pesan_error === "") {
        $id_lama_esc = mysqli_real_escape_string($link, $id_lama);
        $id_baru_esc = mysqli_real_escape_string($link, $id_pembeli_baru);
        $status_esc = mysqli_real_escape_string($link, $status_pesanan);

        // Cek jika ID baru dipakai oleh pesanan lain
        if ($id_baru_esc !== $id_lama_esc) {
            $cek_q = mysqli_query($link, "SELECT id_pembeli FROM pesanan WHERE id_pembeli = '$id_baru_esc'");
            if (!$cek_q) {
                die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
            }
            if (mysqli_num_rows($cek_q) > 0) {
                $pesan_error .= "ID Pembeli <strong>$id_pembeli_baru</strong> sudah dipakai pesanan lain. <br>";
            }
            mysqli_free_result($cek_q);
        }
    }

    if ($pesan_error === "") {
        $query = "UPDATE pesanan SET
            id_pembeli = '$id_baru_esc',
            status_pesanan = '$status_esc'
            WHERE id_pembeli = '$id_lama_esc'";

        $result = mysqli_query($link, $query);
        if (!$result) {
            die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
        }

        mysqli_close($link);
        header("Location: tampil_pesanan.php?pesan=" . urlencode("Label & ID Pembeli ($id_pembeli_baru) dengan status '$status_pesanan' berhasil disimpan."));
        exit();
    }

    $id_param = $id_lama;
    $id_pembeli_tampil = $id_pembeli_baru;
} else {
    $id_param = htmlentities(strip_tags(trim($_GET["id"])));
    $id_esc = mysqli_real_escape_string($link, $id_param);

    $query = "SELECT id_pembeli, nama_pembeli, menu, jumlah, tanggal_kirim, status_pesanan
              FROM pesanan WHERE id_pembeli = '$id_esc'";
    $result = mysqli_query($link, $query);

    if (!$result) {
        die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
    }

    if (mysqli_num_rows($result) == 0) {
        mysqli_free_result($result);
        mysqli_close($link);
        header("Location: tampil_pesanan.php?pesan=" . urlencode("Pesanan tidak ditemukan."));
        exit();
    }

    $data = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    $id_pembeli_tampil = $data["id_pembeli"];
    $status_pesanan = $data["status_pesanan"];
}

// Ambil info ringkas pesanan untuk ditampilkan ke admin
$info_esc = mysqli_real_escape_string($link, $id_param);
$info_q = mysqli_query($link, "SELECT nama_pembeli, menu, jumlah, tanggal_kirim FROM pesanan WHERE id_pembeli = '$info_esc'");
$info = ($info_q && mysqli_num_rows($info_q) > 0) ? mysqli_fetch_assoc($info_q) : null;
if ($info_q) {
    mysqli_free_result($info_q);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beri Label & ID Pembeli - Admin</title>
    <link rel="stylesheet" href="tampilan.css">
</head>
<body>
<div class="container container-sm">
    <h1>Beri Label Pesanan</h1>
    <p class="subtitle">Khusus Admin: tetapkan <strong>ID Pembeli</strong> dan label status pesanan.</p>

    <?php if ($info): ?>
        <div class="ringkasan">
            <strong>Pembeli:</strong> <?php echo htmlentities($info["nama_pembeli"]); ?><br>
            <strong>Menu:</strong> <?php echo htmlentities($info["menu"]); ?> (<?php echo (int) $info["jumlah"]; ?> porsi)<br>
            <strong>Jadwal Kirim:</strong> <?php echo htmlentities($info["tanggal_kirim"]); ?>
        </div>
    <?php endif; ?>

    <?php if ($pesan_error !== ""): ?>
        <div class="error"><?php echo $pesan_error; ?></div>
    <?php endif; ?>

    <form action="beri_label.php" method="post">
        <input type="hidden" name="id_lama" value="<?php echo htmlentities($id_param); ?>">

        <div class="form-group">
            <label for="id_pembeli_baru">ID Pembeli (Diisi Admin)</label>
            <input type="text" name="id_pembeli_baru" id="id_pembeli_baru" maxlength="10" placeholder="Contoh: BYR001" value="<?php echo htmlentities($id_pembeli_tampil); ?>">
        </div>

        <div class="form-group">
            <label for="status_pesanan">Label Status Pesanan</label>
            <select name="status_pesanan" id="status_pesanan">
                <option value="Menunggu Konfirmasi" <?php echo ($status_pesanan === "Menunggu Konfirmasi") ? "selected" : ""; ?>>Menunggu Konfirmasi</option>
                <option value="DP" <?php echo ($status_pesanan === "DP") ? "selected" : ""; ?>>DP</option>
                <option value="Lunas" <?php echo ($status_pesanan === "Lunas") ? "selected" : ""; ?>>Lunas</option>
            </select>
        </div>

        <button type="submit" name="submit" class="btn-save">Simpan Label</button>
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