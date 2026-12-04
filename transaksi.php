<?php
require 'inc/fungsi.php';
wajibLogin(['petugas']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'masuk') {
            $plat = strtoupper(trim($_POST['plat_nomor']));
            $jenis = $_POST['jenis_kendaraan'];
            $warna = trim($_POST['warna'] ?? '');
            // Nama kosong berarti pelanggan umum
            $pemilik = trim($_POST['pemilik'] ?? '') ?: 'Umum';
            $idArea = (int) $_POST['id_area'];

            if ($plat === '') {
                setPesan('gagal', 'Nomor plat kendaraan harus diisi.');
            } elseif (!in_array($jenis, ['motor', 'mobil', 'lainnya'])) {
                setPesan('gagal', 'Jenis kendaraan tidak valid.');
            } else {
                $koneksi->begin_transaction();

                try {
               
                    $kendaraan = ambilSatu(
                        "SELECT * FROM tb_kendaraan WHERE plat_nomor = ?",
                        's',
                        [$plat]
                    );

                    if (!$kendaraan) {
                        jalankan(
                            "INSERT INTO tb_kendaraan
                            (plat_nomor, jenis_kendaraan, warna, pemilik)
                            VALUES (?, ?, ?, ?)",
                            'ssss',
                            [$plat, $jenis, $warna, $pemilik]
                        );

                        $kendaraan = ambilSatu(
                            "SELECT * FROM tb_kendaraan WHERE plat_nomor = ?",
                            's',
                            [$plat]
                        );
                    }

                    $idKendaraan = (int) $kendaraan['id_kendaraan'];

                    // Periksa apakah kendaraan masih parkir
                    $masihParkir = ambilSatu(
                        "SELECT id_parkir FROM tb_transaksi
                         WHERE id_kendaraan = ? AND status = 'masuk'",
                        'i',
                        [$idKendaraan]
                    );

                    // Periksa area parkir
                    $area = ambilSatu(
                        "SELECT * FROM tb_area_parkir WHERE id_area = ?",
                        'i',
                        [$idArea]
                    );

                    if ($masihParkir) {
                        throw new Exception('Kendaraan ini masih tercatat parkir.');
                    }

                    if (!$area) {
                        throw new Exception('Area parkir tidak ditemukan.');
                    }

                    if ($area['terisi'] >= $area['kapasitas']) {
                        throw new Exception('Area parkir sudah penuh.');
                    }

                    // Ambil tarif berdasarkan jenis kendaraan
                    $tarif = ambilSatu(
                        "SELECT id_tarif FROM tb_tarif
                         WHERE jenis_kendaraan = ?",
                        's',
                        [$kendaraan['jenis_kendaraan']]
                    );

                    if (!$tarif) {
                        throw new Exception('Tarif kendaraan belum tersedia.');
                    }

                    // Simpan transaksi parkir
                    $stmt = jalankan(
                        "INSERT INTO tb_transaksi
                        (id_kendaraan, id_tarif, id_area, id_user)
                        VALUES (?, ?, ?, ?)",
                        'iiii',
                        [
                            $idKendaraan,
                            $tarif['id_tarif'],
                            $idArea,
                            $_SESSION['id_user']
                        ]
                    );

                    // Nomor transaksi untuk struk masuk
                    $idParkirBaru = $stmt->insert_id;

                    catatLog('Kendaraan masuk: ' . $plat);

                    $koneksi->commit();

                    setPesan(
                        'sukses',
                        'Kendaraan ' . $plat . ' berhasil dicatat masuk.'
                    );

                    // Langsung buka struk masuk
                    header('Location: struk.php?id=' . $idParkirBaru);
                    exit;

                } catch (Exception $ex) {
                    $koneksi->rollback();
                    setPesan('gagal', $ex->getMessage());
                }
            }
        }

        // ===== KENDARAAN KELUAR =====
        elseif ($_POST['aksi'] === 'keluar') {
            $idParkir = (int) $_POST['id_parkir'];

            $trx = ambilSatu(
                "SELECT
                    t.id_parkir,
                    k.plat_nomor,
                    tf.tarif_per_jam,
                    TIMESTAMPDIFF(
                        MINUTE,
                        t.waktu_masuk,
                        NOW()
                    ) AS menit
                FROM tb_transaksi t
                JOIN tb_kendaraan k
                    ON k.id_kendaraan = t.id_kendaraan
                JOIN tb_tarif tf
                    ON tf.id_tarif = t.id_tarif
                WHERE t.id_parkir = ?
                AND t.status = 'masuk'",
                'i',
                [$idParkir]
            );

            if (!$trx) {
                setPesan('gagal', 'Transaksi tidak ditemukan atau sudah selesai.');
            } else {
                $jam = hitungJam($trx['menit']);
                $biaya = hitungBiaya($jam, $trx['tarif_per_jam']);

                $koneksi->begin_transaction();

                try {
                    jalankan(
                        "UPDATE tb_transaksi
                         SET waktu_keluar = NOW(),
                             durasi_jam = ?,
                             biaya_total = ?,
                             status = 'keluar'
                         WHERE id_parkir = ?",
                        'iii',
                        [$jam, $biaya, $idParkir]
                    );

                    catatLog(
                        'Kendaraan keluar: ' .
                        $trx['plat_nomor'] .
                        ', biaya ' . $biaya
                    );

                    $koneksi->commit();

                } catch (Exception $ex) {
                    $koneksi->rollback();
                    throw $ex;
                }

                header('Location: struk.php?id=' . $idParkir);
                exit;
            }
        }

    } catch (Exception $ex) {
        setPesan('gagal', 'Terjadi kesalahan: ' . $ex->getMessage());
    }

    header('Location: transaksi.php');
    exit;
}

// ---------- AMBIL DATA ----------

// Area yang masih tersedia
$areaTersedia = ambilSemua(
    "SELECT * FROM tb_area_parkir
     WHERE terisi < kapasitas
     ORDER BY nama_area"
);

// Kendaraan yang sedang parkir
$sedangParkir = ambilSemua(
    "SELECT
        t.id_parkir,
        k.plat_nomor,
        k.pemilik,
        k.jenis_kendaraan,
        a.nama_area,
        t.waktu_masuk,
        tf.tarif_per_jam,
        TIMESTAMPDIFF(
            MINUTE,
            t.waktu_masuk,
            NOW()
        ) AS menit
    FROM tb_transaksi t
    JOIN tb_kendaraan k
        ON k.id_kendaraan = t.id_kendaraan
    JOIN tb_area_parkir a
        ON a.id_area = t.id_area
    JOIN tb_tarif tf
        ON tf.id_tarif = t.id_tarif
    WHERE t.status = 'masuk'
    ORDER BY t.waktu_masuk
    LIMIT 200"
);

// 10 transaksi selesai terakhir
$riwayat = ambilSemua(
    "SELECT
        t.id_parkir,
        k.plat_nomor,
        t.waktu_keluar,
        t.durasi_jam,
        t.biaya_total
    FROM tb_transaksi t
    JOIN tb_kendaraan k
        ON k.id_kendaraan = t.id_kendaraan
    WHERE t.status = 'keluar'
    ORDER BY t.waktu_keluar DESC
    LIMIT 10"
);

$judul = 'Transaksi Parkir';
require 'inc/header.php';
?>

<div class="kotak">
    <h2>Kendaraan Masuk</h2>

    <?php if (!$areaTersedia): ?>

        <p class="kosong">
            Semua area parkir sedang penuh.
            Silakan tunggu sampai tersedia tempat parkir.
        </p>

    <?php else: ?>

    <form method="post">
        <input type="hidden" name="aksi" value="masuk">

        <div class="baris">

            <div>
                <label>Nomor Plat Kendaraan</label>
                <input
                    type="text"
                    name="plat_nomor"
                    placeholder="Contoh: AB 1234 CD"
                    required
                    style="text-transform: uppercase;"
                >
            </div>

            <div>
                <label>Jenis Kendaraan</label>
                <select name="jenis_kendaraan" required>
                    <option value="">-- Pilih Kendaraan --</option>
                    <option value="motor">Motor</option>
                    <option value="mobil">Mobil</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>

            <div>
                <label>Warna Kendaraan</label>
                <input
                    type="text"
                    name="warna"
                    placeholder="Contoh: Hitam"
                >
            </div>

            <div>
                <label>Nama Pemilik (boleh kosong)</label>
                <input
                    type="text"
                    name="pemilik"
                    placeholder="Kosongkan jika pelanggan umum"
                >
            </div>

            <div>
                <label>Area Parkir</label>
                <select name="id_area" required>
                    <option value="">-- Pilih Area --</option>

                    <?php foreach ($areaTersedia as $a): ?>
                        <option value="<?= $a['id_area'] ?>">
                            <?= e($a['nama_area']) ?>
                            (Sisa <?= $a['kapasitas'] - $a['terisi'] ?>)
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

        </div>

        <p>
            <button class="btn hijau" type="submit">
                Catat Kendaraan Masuk
            </button>
        </p>
    </form>

    <?php endif; ?>
</div>

<h2>Sedang Parkir (<?= count($sedangParkir) ?>)</h2>

<div class="tabel-bungkus">
<table>
    <tr>
        <th>Plat</th>
        <th>Pelanggan</th>
        <th>Jenis</th>
        <th>Area</th>
        <th>Masuk</th>
        <th>Lama</th>
        <th>Perkiraan Biaya</th>
        <th>Aksi</th>
    </tr>

    <?php foreach ($sedangParkir as $p):
        $jam = hitungJam($p['menit']);
    ?>
    <tr>
        <td><?= e($p['plat_nomor']) ?></td>
        <td><?= e($p['pemilik'] ?: 'Umum') ?></td>
        <td><?= e($p['jenis_kendaraan']) ?></td>
        <td><?= e($p['nama_area']) ?></td>
        <td><?= e($p['waktu_masuk']) ?></td>
        <td><?= $jam ?> jam</td>
        <td><?= rupiah(hitungBiaya($jam, $p['tarif_per_jam'])) ?></td>
        <td>
            <a class="btn kecil" href="struk.php?id=<?= $p['id_parkir'] ?>">Struk</a>

            <form method="post" class="aksi-form"
                  onsubmit="return confirm('Catat kendaraan ini keluar?')">

                <input type="hidden" name="aksi" value="keluar">

                <input
                    type="hidden"
                    name="id_parkir"
                    value="<?= $p['id_parkir'] ?>"
                >

                <button class="btn kecil merah" type="submit">
                    Keluar
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>

    <?php if (!$sedangParkir): ?>
    <tr>
        <td colspan="8" class="kosong">
            Belum ada kendaraan yang parkir.
        </td>
    </tr>
    <?php endif; ?>
</table>
</div>

<h2>10 Transaksi Selesai Terakhir</h2>

<div class="tabel-bungkus">
<table>
    <tr>
        <th>Plat</th>
        <th>Keluar</th>
        <th>Durasi</th>
        <th>Biaya</th>
    </tr>

    <?php foreach ($riwayat as $r): ?>
    <tr>
        <td><?= e($r['plat_nomor']) ?></td>
        <td><?= e($r['waktu_keluar']) ?></td>
        <td><?= $r['durasi_jam'] ?> jam</td>
        <td><?= rupiah($r['biaya_total']) ?></td>
        <td>
            </a>
        </td>
    </tr>
    <?php endforeach; ?>

    <?php if (!$riwayat): ?>
    <tr>
        <td colspan="5" class="kosong">
            Belum ada transaksi selesai.
        </td>
    </tr>
    <?php endif; ?>

</table>
</div>

<?php require 'inc/footer.php'; ?>
