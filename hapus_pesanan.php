<?php
session_start();
if (!isset($_SESSION["nama"])) {
    header("Location: login.php");
    exit();
}

include("connection.php");

if (!isset($_GET["id"]) || trim($_GET["id"]) === "") {
    mysqli_close($link);
    header("Location: tampil_pesanan.php");
    exit();
}

$id_pembeli = htmlentities(strip_tags(trim($_GET["id"])));
$id_esc = mysqli_real_escape_string($link, $id_pembeli);

$query = "DELETE FROM pesanan WHERE id_pembeli = '$id_esc'";
$result = mysqli_query($link, $query);

if (!$result) {
    die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
}

mysqli_close($link);
header("Location: tampil_pesanan.php?pesan=" . urlencode("Pesanan dengan ID $id_pembeli berhasil dihapus."));
exit();
?>