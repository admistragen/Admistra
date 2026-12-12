<?php

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| HANYA TERIMA POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode([
        'success' => false,
        'message' => 'Metode request tidak valid.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| AMBIL DATA
|--------------------------------------------------------------------------
*/

$nik = trim($_POST['nik'] ?? '');
$template_id = (int)($_POST['template_id'] ?? 0);


/*
|--------------------------------------------------------------------------
| VALIDASI
|--------------------------------------------------------------------------
*/

if (
    $nik === '' ||
    !preg_match('/^[0-9]{16}$/', $nik) ||
    $template_id <= 0
) {

    echo json_encode([
        'success' => false,
        'message' => 'Data pengajuan tidak valid.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| AMBIL DATA PENDUDUK
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        ID AS id,
        NIK AS nik,
        Nama AS nama
    FROM penduduk
    WHERE NIK = ?
    LIMIT 1"
);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyiapkan data penduduk.'
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "s",
    $nik
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (
    !$result ||
    mysqli_num_rows($result) === 0
) {

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => false,
        'message' => 'Data penduduk tidak ditemukan.'
    ]);

    exit;
}

$penduduk = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| AMBIL TEMPLATE
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        nama_template,
        jenis_surat
    FROM template_surat
    WHERE id = ?
    LIMIT 1"
);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyiapkan template surat.'
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $template_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (
    !$result ||
    mysqli_num_rows($result) === 0
) {

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => false,
        'message' => 'Template surat tidak ditemukan.'
    ]);

    exit;
}

$template = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| CEK KOLOM TABEL SURAT
|--------------------------------------------------------------------------
|
| Kita cek kolom yang tersedia supaya tidak merusak struktur
| database yang sudah dibuat.
|--------------------------------------------------------------------------
*/

$columns = [];

$resultColumns = mysqli_query(
    $conn,
    "SHOW COLUMNS FROM surat"
);

if ($resultColumns) {

    while ($column = mysqli_fetch_assoc($resultColumns)) {

        $columns[] = $column['Field'];

    }

}


/*
|--------------------------------------------------------------------------
| DATA YANG AKAN DISIMPAN
|--------------------------------------------------------------------------
*/

$data = [];


/*
|--------------------------------------------------------------------------
| NIK
|--------------------------------------------------------------------------
*/

$nikColumns = [
    'nik',
    'NIK',
    'nik_pemohon'
];

foreach ($nikColumns as $column) {

    if (in_array($column, $columns, true)) {

        $data[$column] = $nik;

        break;
    }

}


/*
|--------------------------------------------------------------------------
| NAMA
|--------------------------------------------------------------------------
*/

$namaColumns = [
    'nama',
    'nama_pemohon',
    'nama_penduduk',
    'nama_lengkap',
    'pemohon'
];

foreach ($namaColumns as $column) {

    if (in_array($column, $columns, true)) {

        $data[$column] = $penduduk['nama'];

        break;
    }

}


/*
|--------------------------------------------------------------------------
| JENIS SURAT
|--------------------------------------------------------------------------
*/

$jenisColumns = [
    'jenis_surat',
    'nama_surat',
    'jenis',
    'surat',
    'nama_layanan',
    'layanan'
];

foreach ($jenisColumns as $column) {

    if (in_array($column, $columns, true)) {

        $data[$column] = $template['jenis_surat'];

        break;
    }

}


/*
|--------------------------------------------------------------------------
| TEMPLATE ID
|--------------------------------------------------------------------------
*/

$templateColumns = [
    'template_id',
    'id_template'
];

foreach ($templateColumns as $column) {

    if (in_array($column, $columns, true)) {

        $data[$column] = $template_id;

        break;
    }

}


/*
|--------------------------------------------------------------------------
| STATUS
|--------------------------------------------------------------------------
*/

if (in_array('status', $columns, true)) {

    $data['status'] = 'berhasil';

}


/*
|--------------------------------------------------------------------------
| SUMBER / ASAL
|--------------------------------------------------------------------------
*/

foreach (
    [
        'sumber',
        'asal',
        'source'
    ] as $column
) {

    if (in_array($column, $columns, true)) {

        $data[$column] = 'kios';

        break;
    }

}


/*
|--------------------------------------------------------------------------
| CREATED AT
|--------------------------------------------------------------------------
*/

if (in_array('created_at', $columns, true)) {

    $data['created_at'] = date('Y-m-d H:i:s');

}


/*
|--------------------------------------------------------------------------
| UPDATED AT
|--------------------------------------------------------------------------
*/

if (in_array('updated_at', $columns, true)) {

    $data['updated_at'] = date('Y-m-d H:i:s');

}


/*
|--------------------------------------------------------------------------
| PASTIKAN ADA DATA
|--------------------------------------------------------------------------
*/

if (empty($data)) {

    echo json_encode([
        'success' => false,
        'message' => 'Tidak ada kolom yang dapat digunakan pada tabel surat.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| INSERT DINAMIS
|--------------------------------------------------------------------------
|
| Nama kolom berasal dari SHOW COLUMNS, sedangkan nilai tetap
| menggunakan prepared statement.
|--------------------------------------------------------------------------
*/

$columnNames = array_keys($data);

$placeholders = array_fill(
    0,
    count($columnNames),
    '?'
);

$sql = "INSERT INTO surat (`"
    . implode(
        "`, `",
        $columnNames
    )
    . "`) VALUES ("
    . implode(
        ", ",
        $placeholders
    )
    . ")";


$stmt = mysqli_prepare(
    $conn,
    $sql
);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyiapkan penyimpanan surat.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| BIND PARAMETER
|--------------------------------------------------------------------------
*/

$types = '';

$values = [];

foreach ($data as $value) {

    if (is_int($value)) {

        $types .= 'i';

    } else {

        $types .= 's';

    }

    $values[] = $value;
}


/*
|--------------------------------------------------------------------------
| BIND DINAMIS
|--------------------------------------------------------------------------
*/

$bind = [$types];

foreach ($values as $key => $value) {

    $bind[] = &$values[$key];

}

call_user_func_array(
    [$stmt, 'bind_param'],
    $bind
);


/*
|--------------------------------------------------------------------------
| EKSEKUSI
|--------------------------------------------------------------------------
*/

if (!mysqli_stmt_execute($stmt)) {

    $errorDatabase = mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan pencetakan surat.',
        'debug' => $errorDatabase
    ]);

    exit;
}


mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| BERHASIL
|--------------------------------------------------------------------------
*/

echo json_encode([
    'success' => true,
    'message' => 'Pencetakan surat berhasil dicatat.'
]);

exit;