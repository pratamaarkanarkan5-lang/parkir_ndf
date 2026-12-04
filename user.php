
<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'simpan') {
            $id = (int)$_POST['id_user'];
            $nama = trim($_POST['nama_lengkap']);
            $username = trim($_POST['username']);
            $role = $_POST['role'];
            $status = isset($_POST['status_aktif']) ? 1 : 0;
            $password = $_POST['password'];

            if ($nama === '' || $username === '' || !in_array($role, ['admin', 'petugas', 'owner'])) {
                setPesan('gagal', 'Nama, username, dan role wajib diisi.');
            } elseif ($id === 0) {
                if ($password === '') {
                    setPesan('gagal', 'Password wajib diisi untuk user baru.');
                } else {
                    jalankan(
                        "INSERT INTO tb_user (nama_lengkap, username, password, role, status_aktif) VALUES (?,?,?,?,?)",
                        'ssssi',
                        [$nama, $username, $password, $role, $status]
                    );

                    catatLog("Tambah user: $username");
                    setPesan('sukses', 'User berhasil ditambahkan.');
                }
            } else {
                if ($password !== '') {
                    jalankan(
                        "UPDATE tb_user SET nama_lengkap=?, username=?, password=?, role=?, status_aktif=? WHERE id_user=?",
                        'ssssii',
                        [$nama, $username, $password, $role, $status, $id]
                    );
                } else {
                    jalankan(
                        "UPDATE tb_user SET nama_lengkap=?, username=?, role=?, status_aktif=? WHERE id_user=?",
                        'sssii',
                        [$nama, $username, $role, $status, $id]
                    );
                }

                catatLog("Ubah user: $username");
                setPesan('sukses', 'User berhasil diubah.');
            }

        } elseif ($_POST['aksi'] === 'hapus') {
            $id = (int)$_POST['id'];

            if ($id === (int)$_SESSION['id_user']) {
                setPesan('gagal', 'Akun yang sedang dipakai tidak bisa dihapus.');
            } else {
                jalankan("DELETE FROM tb_user WHERE id_user = ?", 'i', [$id]);
                catatLog("Hapus user id: $id");
                setPesan('sukses', 'User berhasil dihapus.');
            }
        }
    } catch (Exception $ex) {
        setPesan('gagal', 'Gagal menyimpan. Username sudah dipakai, atau user ini sudah punya data transaksi.');
    }

    header('Location: user.php');
    exit;
}

$edit = isset($_GET['edit'])
    ? ambilSatu("SELECT * FROM tb_user WHERE id_user = ?", 'i', [(int)$_GET['edit']])
    : null;

$daftar = ambilSemua("SELECT * FROM tb_user ORDER BY id_user LIMIT 200");

$judul = 'Data User';
require 'inc/header.php';
?>

<div class="kotak">
    <h2><?= $edit ? 'Ubah User' : 'Tambah User' ?></h2>

    <form method="post">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_user" value="<?= $edit['id_user'] ?? 0 ?>">

        <div class="baris">
            <div>
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="<?= e($edit['nama_lengkap'] ?? '') ?>" required>
            </div>

            <div>
                <label>Username</label>
                <input type="text" name="username" value="<?= e($edit['username'] ?? '') ?>" required>
            </div>

            <div>
                <label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?></label>
                <input type="password" name="password">
            </div>

            <div>
                <label>Role</label>
                <select name="role">
                    <?php foreach (['admin', 'petugas', 'owner'] as $r): ?>
                        <option value="<?= $r ?>" <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>>
                            <?= ucfirst($r) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label class="centang">
            <input type="checkbox" name="status_aktif" <?= (!$edit || $edit['status_aktif']) ? 'checked' : '' ?>>
            Akun aktif
        </label>

        <p>
            <button class="btn" type="submit">Simpan</button>
            <?php if ($edit): ?>
                <a class="btn abu" href="user.php">Batal</a>
            <?php endif; ?>
        </p>
    </form>
</div>

<div class="tabel-bungkus">
    <table>
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($daftar as $i => $u): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($u['nama_lengkap']) ?></td>
            <td><?= e($u['username']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td>
                <span class="lencana <?= $u['status_aktif'] ? 'hijau' : 'kuning' ?>">
                    <?= $u['status_aktif'] ? 'Aktif' : 'Nonaktif' ?>
                </span>
            </td>
            <td>
                <a class="btn kecil" href="user.php?edit=<?= $u['id_user'] ?>">Ubah</a>

                <form method="post" class="aksi-form" onsubmit="return confirm('Yakin hapus user ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= $u['id_user'] ?>">
                    <button class="btn kecil merah" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require 'inc/footer.php'; ?>
