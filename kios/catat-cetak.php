<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Catat surat sebelum dicetak
|--------------------------------------------------------------------------
| POST: nik, template_id, isian (JSON)
| Menyusun surat final (nomor resmi), menyimpannya ke arsip, lalu
| mengembalikan isi HTML untuk dicetak. Nomor yang tercetak = nomor arsip.
| Balasan: {success, surat_id, nomor_surat, isi_html}
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/_skema.php';
siapkan_skema();
require_once __DIR__ . '/../includes/surat.php';

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function jawab_cetak(array $isi)
{
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

$nik = trim($_POST['nik'] ?? '');
$template_id = (int)($_POST['template_id'] ?? 0);

if (!preg_match('/^[0-9]{16}$/', $nik) || $template_id <= 0) {
    jawab_cetak(['success' => false, 'message' => 'Data pengajuan tidak valid.']);
}

try {
    $penduduk = surat_penduduk($conn, $nik);
    if (!$penduduk) {
        jawab_cetak(['success' => false, 'message' => 'Data pemohon tidak ditemukan.']);
    }
    $desaId = (int)($penduduk['desa_id'] ?? 0);
    $template = surat_template_warga($conn, $template_id, $desaId);
    if (!$template) {
        jawab_cetak(['success' => false, 'message' => 'Jenis surat ini tidak tersedia di kios.']);
    }

    $def = surat_isian_def($template['isian'] ?? '[]');
    [$isian, $kurang] = surat_isian_bersih($def, $_POST['isian'] ?? '[]');
    if ($kurang) {
        jawab_cetak(['success' => false, 'message' => 'Lengkapi isian: ' . implode(', ', $kurang) . '.']);
    }
    $isianJson = $isian ? json_encode($isian, JSON_UNESCAPED_UNICODE) : null;
    $tanggal = surat_tanggal_indo(date('Y-m-d'));
    $pid = (int)$penduduk['id'];

    /* Tekan dua kali / cetak ulang dalam 2 menit → pakai surat yang sama */
    $stmt = $conn->prepare("SELECT id, nomor_surat, isi_surat FROM surat
                            WHERE penduduk_id = ? AND template_id = ? AND sumber = 'kios'
                              AND (isian <=> ?) AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
                            ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('iis', $pid, $template_id, $isianJson);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($lama) {
        $conn->query("UPDATE surat SET jumlah_cetak = jumlah_cetak + 1 WHERE id = " . (int)$lama['id']);
        jawab_cetak([
            'success'     => true,
            'message'     => 'Surat sudah tercatat.',
            'surat_id'    => (int)$lama['id'],
            'nomor_surat' => $lama['nomor_surat'],
            'isi_html'    => str_replace(['src="uploads/', "src='uploads/"], ['src="../uploads/', "src='../uploads/"], (string)$lama['isi_surat']),
        ]);
    }

    /* Simpan; ulangi dengan nomor berikutnya bila nomor bentrok (UNIQUE desa_id + nomor_surat) */
    for ($coba = 0; $coba < 8; $coba++) {
        $nomor = surat_nomor_baru($conn, $desaId, (string)($template['kode_klasifikasi'] ?? ''), $coba);
        $isiArsip = surat_susun($conn, $template['isi_template'], $penduduk, $nomor, $tanggal, $isian, $def, '');
        try {
            $stmt = $conn->prepare("INSERT INTO surat (nomor_surat, penduduk_id, template_id, jenis_surat, isi_surat, status, sumber, desa_id, isian, created_at, updated_at)
                                    VALUES (?, ?, ?, ?, ?, 'berhasil', 'kios', ?, ?, NOW(), NOW())");
            $desaSimpan = $desaId ?: null;
            $stmt->bind_param('siissis', $nomor, $pid, $template_id, $template['jenis_surat'], $isiArsip, $desaSimpan, $isianJson);
            $stmt->execute();
            $id = (int)$conn->insert_id;
            $stmt->close();
            jawab_cetak([
                'success'     => true,
                'message'     => 'Surat berhasil dicatat.',
                'surat_id'    => $id,
                'nomor_surat' => $nomor,
                'isi_html'    => surat_susun($conn, $template['isi_template'], $penduduk, $nomor, $tanggal, $isian, $def, '../'),
            ]);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() !== 1062) {
                throw $e;
            }
        }
    }
    jawab_cetak(['success' => false, 'message' => 'Nomor surat bentrok. Coba lagi.']);
} catch (Throwable $e) {
    jawab_cetak(['success' => false, 'message' => 'Gagal mencatat surat: ' . $e->getMessage()]);
}
