
<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'simpan') {
            $id = (int)$_POST['id_kendaraan'];
            $plat = strtoupper(trim($_POST['plat_nomor']));
            $jenis = $_POST['jenis_kendaraan'];
            $warna = trim($_POST['warna']);
            $pemilik = trim($_POST['pemilik']);

            if ($plat === '' || !in_array($jenis, ['motor', 'mobil', 'lainnya'])) {
                setPesan('gagal', 'Plat nomor dan jenis kendaraan wajib diisi.');
            } elseif ($id === 0) {
                jalankan(
                    "INSERT INTO tb_kendaraan (plat_nomor, jenis_kendaraan, warna, pemilik) VALUES (?,?,?,?)",
                    'ssss',
                    [$plat, $jenis, $warna, $pemilik]
                );

                catatLog("Tambah kendaraan: $plat");
                setPesan('sukses', 'Kendaraan berhasil ditambahkan.');
            } else {
                jalankan(
                    "UPDATE tb_kendaraan SET plat_nomor=?, jenis_kendaraan=?, warna=?, pemilik=? WHERE id_kendaraan=?",
                    'ssssi',
                    [$plat, $jenis, $warna, $pemilik, $id]
                );

                catatLog("Ubah kendaraan: $plat");
                setPesan('sukses', 'Kendaraan berhasil diubah.');
            }

        } elseif ($_POST['aksi'] === 'hapus') {
            $id = (int)$_POST['id'];

            jalankan("DELETE FROM tb_kendaraan WHERE id_kendaraan = ?", 'i', [$id]);

            catatLog("Hapus kendaraan id: $id");
            setPesan('sukses', 'Kendaraan berhasil dihapus.');
        }

    } catch (Exception $ex) {
        setPesan('gagal', 'Gagal. Plat nomor sudah terdaftar, atau kendaraan ini sudah punya data transaksi.');
    }

    header('Location: kendaraan.php');
    exit;
}

$edit = isset($_GET['edit'])
    ? ambilSatu("SELECT * FROM tb_kendaraan WHERE id_kendaraan = ?", 'i', [(int)$_GET['edit']])
    : null;

$daftar = ambilSemua("SELECT * FROM tb_kendaraan ORDER BY id_kendaraan DESC LIMIT 200");

$judul = 'Data Kendaraan';
require 'inc/header.php';
?>

<div class="kotak">
    <h2><?= $edit ? 'Ubah Kendaraan' : 'Tambah Kendaraan' ?></h2>

    <form method="post">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_kendaraan" value="<?= $edit['id_kendaraan'] ?? 0 ?>">

        <div class="baris">
            <div>
                <label>Plat Nomor</label>
                <input type="text" name="plat_nomor" value="<?= e($edit['plat_nomor'] ?? '') ?>" required>
            </div>

            <div>
                <label>Jenis Kendaraan</label>
                <select name="jenis_kendaraan">
                    <?php foreach (['motor', 'mobil', 'lainnya'] as $j): ?>
                        <option value="<?= $j ?>" <?= ($edit['jenis_kendaraan'] ?? '') === $j ? 'selected' : '' ?>>
                            <?= ucfirst($j) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Warna</label>
                <input type="text" name="warna" value="<?= e($edit['warna'] ?? '') ?>">
            </div>

            <div>
                <label>Pemilik</label>
                <input type="text" name="pemilik" value="<?= e($edit['pemilik'] ?? '') ?>">
            </div>
        </div>

        <p>
            <button class="btn" type="submit">Simpan</button>

            <?php if ($edit): ?>
                <a class="btn abu" href="kendaraan.php">Batal</a>
            <?php endif; ?>
        </p>
    </form>
</div>

<div class="tabel-bungkus">
    <table>
        <tr>
            <th>No</th>
            <th>Plat Nomor</th>
            <th>Jenis</th>
            <th>Warna</th>
            <th>Pemilik</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($daftar as $i => $k): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($k['plat_nomor']) ?></td>
            <td><?= e(ucfirst($k['jenis_kendaraan'])) ?></td>
            <td><?= e($k['warna']) ?></td>
            <td><?= e($k['pemilik']) ?></td>
            <td>
                <a class="btn kecil" href="kendaraan.php?edit=<?= $k['id_kendaraan'] ?>">Ubah</a>

                <form method="post" class="aksi-form" onsubmit="return confirm('Yakin hapus kendaraan ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= $k['id_kendaraan'] ?>">
                    <button class="btn kecil merah" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require 'inc/footer.php'; ?>
