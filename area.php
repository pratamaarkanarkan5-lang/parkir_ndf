<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'simpan') {
            $id = (int)$_POST['id_area'];
            $nama = trim($_POST['nama_area']);
            $kapasitas = (int)$_POST['kapasitas'];

            if ($nama === '' || $kapasitas < 1) {
                setPesan('gagal', 'Nama area wajib diisi dan kapasitas minimal 1.');
            } elseif ($id === 0) {
                jalankan(
                    "INSERT INTO tb_area_parkir (nama_area, kapasitas) VALUES (?, ?)",
                    'si',
                    [$nama, $kapasitas]
                );

                catatLog("Tambah area parkir: $nama");
                setPesan('sukses', 'Area parkir berhasil ditambahkan.');
            } else {
                $area = ambilSatu(
                    "SELECT terisi FROM tb_area_parkir WHERE id_area = ?",
                    'i',
                    [$id]
                );

                if ($area && $kapasitas < $area['terisi']) {
                    setPesan('gagal', 'Kapasitas tidak boleh lebih kecil dari jumlah kendaraan yang sedang parkir (' . $area['terisi'] . ').');
                } else {
                    jalankan(
                        "UPDATE tb_area_parkir SET nama_area=?, kapasitas=? WHERE id_area=?",
                        'sii',
                        [$nama, $kapasitas, $id]
                    );

                    catatLog("Ubah area parkir: $nama");
                    setPesan('sukses', 'Area parkir berhasil diubah.');
                }
            }

        } elseif ($_POST['aksi'] === 'hapus') {
            $id = (int)$_POST['id'];

            jalankan("DELETE FROM tb_area_parkir WHERE id_area = ?", 'i', [$id]);

            catatLog("Hapus area parkir id: $id");
            setPesan('sukses', 'Area parkir berhasil dihapus.');
        }

    } catch (Exception $ex) {
        setPesan('gagal', 'Gagal. Area ini sudah dipakai di data transaksi.');
    }

    header('Location: area.php');
    exit;
}

$edit = isset($_GET['edit'])
    ? ambilSatu("SELECT * FROM tb_area_parkir WHERE id_area = ?", 'i', [(int)$_GET['edit']])
    : null;

$daftar = ambilSemua("SELECT * FROM tb_area_parkir ORDER BY id_area LIMIT 200");

$judul = 'Area Parkir';
require 'inc/header.php';
?>

<div class="kotak">
    <h2><?= $edit ? 'Ubah Area' : 'Tambah Area' ?></h2>

    <form method="post">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_area" value="<?= $edit['id_area'] ?? 0 ?>">

        <div class="baris">
            <div>
                <label>Nama Area</label>
                <input type="text" name="nama_area" value="<?= e($edit['nama_area'] ?? '') ?>" required>
            </div>

            <div>
                <label>Kapasitas</label>
                <input type="number" name="kapasitas" min="1" value="<?= e($edit['kapasitas'] ?? '') ?>" required>
            </div>
        </div>

        <p>
            <button class="btn" type="submit">Simpan</button>

            <?php if ($edit): ?>
                <a class="btn abu" href="area.php">Batal</a>
            <?php endif; ?>
        </p>
    </form>
</div>

<div class="tabel-bungkus">
    <table>
        <tr>
            <th>No</th>
            <th>Nama Area</th>
            <th>Kapasitas</th>
            <th>Terisi</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($daftar as $i => $a): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($a['nama_area']) ?></td>
            <td><?= $a['kapasitas'] ?></td>
            <td><?= $a['terisi'] ?></td>
            <td>
                <a class="btn kecil" href="area.php?edit=<?= $a['id_area'] ?>">Ubah</a>

                <form method="post" class="aksi-form" onsubmit="return confirm('Yakin hapus area ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= $a['id_area'] ?>">
                    <button class="btn kecil merah" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require 'inc/footer.php'; ?>
