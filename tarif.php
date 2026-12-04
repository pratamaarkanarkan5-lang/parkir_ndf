
<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'simpan') {
            $id = (int)$_POST['id_tarif'];
            $jenis = $_POST['jenis_kendaraan'];
            $tarif = (int)$_POST['tarif_per_jam'];

            if (!in_array($jenis, ['motor', 'mobil', 'lainnya']) || $tarif < 0) {
                setPesan('gagal', 'Jenis kendaraan atau tarif tidak valid.');
            } elseif ($id === 0) {
                jalankan(
                    "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES (?, ?)",
                    'si',
                    [$jenis, $tarif]
                );

                catatLog("Tambah tarif: $jenis");
                setPesan('sukses', 'Tarif berhasil ditambahkan.');
            } else {
                jalankan(
                    "UPDATE tb_tarif SET jenis_kendaraan=?, tarif_per_jam=? WHERE id_tarif=?",
                    'sii',
                    [$jenis, $tarif, $id]
                );

                catatLog("Ubah tarif: $jenis");
                setPesan('sukses', 'Tarif berhasil diubah.');
            }

        } elseif ($_POST['aksi'] === 'hapus') {
            $id = (int)$_POST['id'];

            jalankan("DELETE FROM tb_tarif WHERE id_tarif = ?", 'i', [$id]);

            catatLog("Hapus tarif id: $id");
            setPesan('sukses', 'Tarif berhasil dihapus.');
        }

    } catch (Exception $ex) {
        setPesan('gagal', 'Gagal. Jenis kendaraan sudah punya tarif, atau tarif ini sudah dipakai transaksi.');
    }

    header('Location: tarif.php');
    exit;
}

$edit = isset($_GET['edit'])
    ? ambilSatu("SELECT * FROM tb_tarif WHERE id_tarif = ?", 'i', [(int)$_GET['edit']])
    : null;

$daftar = ambilSemua("SELECT * FROM tb_tarif ORDER BY id_tarif LIMIT 200");

$judul = 'Tarif Parkir';
require 'inc/header.php';
?>

<div class="kotak">
    <h2><?= $edit ? 'Ubah Tarif' : 'Tambah Tarif' ?></h2>

    <form method="post">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_tarif" value="<?= $edit['id_tarif'] ?? 0 ?>">

        <div class="baris">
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
                <label>Tarif per Jam (Rp)</label>
                <input
                    type="number"
                    name="tarif_per_jam"
                    min="0"
                    value="<?= e($edit['tarif_per_jam'] ?? '') ?>"
                    required
                >
            </div>
        </div>

        <p>
            <button class="btn" type="submit">Simpan</button>

            <?php if ($edit): ?>
                <a class="btn abu" href="tarif.php">Batal</a>
            <?php endif; ?>
        </p>
    </form>
</div>

<div class="tabel-bungkus">
    <table>
        <tr>
            <th>No</th>
            <th>Jenis Kendaraan</th>
            <th>Tarif per Jam</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($daftar as $i => $t): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e(ucfirst($t['jenis_kendaraan'])) ?></td>
            <td><?= rupiah($t['tarif_per_jam']) ?></td>
            <td>
                <a class="btn kecil" href="tarif.php?edit=<?= $t['id_tarif'] ?>">Ubah</a>

                <form method="post" class="aksi-form" onsubmit="return confirm('Yakin hapus tarif ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= $t['id_tarif'] ?>">
                    <button class="btn kecil merah" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require 'inc/footer.php'; ?>
