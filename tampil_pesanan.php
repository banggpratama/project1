<?php
session_start();
if (!isset($_SESSION["nama"])) {
    header("Location: login.php");
    exit();
}

include("connection.php");

$pesan_notif = "";
if (isset($_GET["pesan"])) {
    $pesan_notif = htmlentities(strip_tags($_GET["pesan"]));
}

$filter_status = isset($_GET["status"]) ? trim($_GET["status"]) : "";
$allowed_status = ["Menunggu Konfirmasi", "DP", "Lunas"];
if (!in_array($filter_status, $allowed_status, true)) {
    $filter_status = "";
}

$cari = isset($_GET["cari"]) ? trim($_GET["cari"]) : "";

$where_clauses = [];
if ($filter_status !== "") {
    $status_esc = mysqli_real_escape_string($link, $filter_status);
    $where_clauses[] = "status_pesanan = '$status_esc'";
}
if ($cari !== "") {
    $cari_esc = mysqli_real_escape_string($link, $cari);
    $where_clauses[] = "(id_pembeli LIKE '%$cari_esc%' OR nama_pembeli LIKE '%$cari_esc%' OR menu LIKE '%$cari_esc%')";
}

$sql = "SELECT id_pembeli, nama_pembeli, no_hp, menu, jumlah, harga, total_harga, tanggal_kirim, alamat, catatan, status_pesanan FROM pesanan";
if (count($where_clauses) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY tanggal_kirim ASC";

$result = mysqli_query($link, $sql);
if (!$result) {
    die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pesanan Katering - Admin</title>
    <link rel="stylesheet" href="tampilan.css">
</head>
<body>
<div class="container container-wide">
    <div class="header-bar">
        <div>
            <h1>Data Pesanan Katering</h1>
            <small>Login sebagai: <strong><?php echo htmlentities($_SESSION["nama"]); ?></strong></small>
        </div>
        <div class="nav-links">
            <a href="pesan.php" class="btn-form" target="_blank">+ Form Pembeli</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <?php if ($pesan_notif !== ""): ?>
        <div class="notif"><?php echo $pesan_notif; ?></div>
    <?php endif; ?>

    <div class="toolbar">
        <div class="filter-group">
            <a href="tampil_pesanan.php" class="<?php echo ($filter_status === "") ? "active" : ""; ?>">Semua</a>
            <a href="tampil_pesanan.php?status=Menunggu+Konfirmasi" class="<?php echo ($filter_status === "Menunggu Konfirmasi") ? "active" : ""; ?>">Menunggu Konfirmasi</a>
            <a href="tampil_pesanan.php?status=DP" class="<?php echo ($filter_status === "DP") ? "active" : ""; ?>">DP</a>
            <a href="tampil_pesanan.php?status=Lunas" class="<?php echo ($filter_status === "Lunas") ? "active" : ""; ?>">Lunas</a>
        </div>
        <form action="tampil_pesanan.php" method="get" class="search-box">
            <?php if ($filter_status !== ""): ?>
                <input type="hidden" name="status" value="<?php echo htmlentities($filter_status); ?>">
            <?php endif; ?>
            <input type="text" name="cari" placeholder="Cari ID / Nama / Menu..." value="<?php echo htmlentities($cari); ?>">
            <button type="submit">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID Pembeli</th>
                    <th>Nama Pembeli</th>
                    <th>No. HP</th>
                    <th>Menu</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Total Harga</th>
                    <th>Tanggal Kirim</th>
                    <th>Alamat</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr>
                        <td colspan="12" style="text-align: center;">Belum ada data pesanan.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $st = $row["status_pesanan"];
                        $badge_class = "badge-menunggu";
                        if ($st === "DP") {
                            $badge_class = "badge-dp";
                        } elseif ($st === "Lunas") {
                            $badge_class = "badge-lunas";
                        }

                        $harga_tampil = isset($row["harga"]) ? (int) $row["harga"] : 0;
                        $total_tampil = isset($row["total_harga"]) ? (int) $row["total_harga"] : ($harga_tampil * (int) $row["jumlah"]);
                        ?>
                        <tr>
                            <td><strong><?php echo htmlentities($row["id_pembeli"]); ?></strong></td>
                            <td><?php echo htmlentities($row["nama_pembeli"]); ?></td>
                            <td><?php echo htmlentities($row["no_hp"]); ?></td>
                            <td><?php echo htmlentities($row["menu"]); ?></td>
                            <td><?php echo (int) $row["jumlah"]; ?></td>
                            <td>Rp <?php echo number_format($harga_tampil, 0, ",", "."); ?></td>
                            <td><strong>Rp <?php echo number_format($total_tampil, 0, ",", "."); ?></strong></td>
                            <td><?php echo htmlentities($row["tanggal_kirim"]); ?></td>
                            <td><?php echo nl2br(htmlentities($row["alamat"])); ?></td>
                            <td><?php echo ($row["catatan"] !== null && $row["catatan"] !== "") ? nl2br(htmlentities($row["catatan"])) : "-"; ?></td>
                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlentities($st); ?></span></td>
                            <td class="aksi">
                                <a href="beri_label.php?id=<?php echo urlencode($row["id_pembeli"]); ?>" class="btn-label">Beri Label</a>
                                <a href="edit_pesanan.php?id=<?php echo urlencode($row["id_pembeli"]); ?>" class="btn-edit">Konfirmasi / Edit</a>
                                <a href="hapus_pesanan.php?id=<?php echo urlencode($row["id_pembeli"]); ?>" class="btn-hapus" onclick="return confirm('Yakin ingin menghapus pesanan <?php echo htmlentities($row['id_pembeli']); ?>?');">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
<?php
mysqli_free_result($result);
mysqli_close($link);
?>