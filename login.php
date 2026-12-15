<?php
$pesan_error = "";
$username = "";
$password = "";

if (isset($_GET["pesan"])) {
    $pesan = htmlentities(strip_tags($_GET["pesan"]));
}

if (isset($_POST["submit"])) {
    $username = htmlentities(strip_tags(trim($_POST["username"])));
    $password = htmlentities(strip_tags(trim($_POST["password"])));

    if (empty($username)) {
        $pesan_error .= "Username belum diisi <br>";
    }
    if (empty($password)) {
        $pesan_error .= "Password belum diisi <br>";
    }

    include("connection.php");

    $username = mysqli_real_escape_string($link, $username);
    $password = mysqli_real_escape_string($link, $password);
    $password_sha1 = sha1($password);

    $query = "SELECT * FROM admin WHERE username = '$username' AND password = '$password_sha1'";
    $result = mysqli_query($link, $query);

    if (!$result) {
        die("Query gagal dijalankan: " . mysqli_errno($link) . " - " . mysqli_error($link));
    }

    if (mysqli_num_rows($result) == 0) {
        $pesan_error .= "Username dan/atau Password tidak sesuai";
    }

    mysqli_free_result($result);
    mysqli_close($link);

    if ($pesan_error === "") {
        session_start();
        $_SESSION["nama"] = $username;
        header("Location: tampil_pesanan.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Katering</title>
    <link rel="stylesheet" href="tampilan.css">
</head>
<body>
<div class="container container-sm">
    <h1>Selamat Datang</h1>
    <h3>Sistem Pesanan Katering</h3>

    <?php
    if (isset($pesan)) {
        echo "<div class=\"pesan\">$pesan</div>";
    }
    if ($pesan_error !== "") {
        echo "<div class=\"error\">$pesan_error</div>";
    }
    ?>

    <form action="login.php" method="post">
        <fieldset>
            <legend>Login Admin</legend>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" value="<?php echo $username; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password">
            </div>
            <button type="submit" name="submit" class="btn-save">Log In</button>
        </fieldset>
    </form>

    <div class="footer-link">
        <a href="pesan.php">&laquo; Kembali ke Form Pemesanan</a>
    </div>
</div>
</body>
</html>