<?php if (isset($_SESSION['is_login'])): ?>
<a href="katalog.php">Data Koleksi</a>
<a href="tambah_koleksi.php">Tambah Koleksi</a>
<a href="logout.php" class="nav-aksi">Logout</a>
<?php else: ?>
<a href="login.php" class="nav-aksi">Login</a>
<?php endif; ?>