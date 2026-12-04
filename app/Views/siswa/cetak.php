<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Siswa - <?= esc($nama_siswa ?? '') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 24px 16px;
            background: #F1F5F9;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }

        .print-toolbar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 10px 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }

        .btn-tool {
            border: none;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print {
            background: #00703C;
            color: #FFFFFF;
        }

        .btn-close-win {
            background: #E2E8F0;
            color: #1E293B;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="print-toolbar no-print">
        <button type="button" class="btn-tool btn-print" onclick="window.print()">Cetak Kartu</button>
        <button type="button" class="btn-tool btn-close-win" onclick="window.close()">Tutup</button>
    </div>

    <?= view('partials/kartu_siswa_card', [
        'sett_apps' => $sett_apps ?? null,
        'card'      => [
            'role_title'    => 'KARTU SISWA',
            'id_label'      => 'NISN',
            'id_value'      => $nisn ?? '',
            'nama'          => $nama_siswa ?? '',
            'nama_kelas'    => $nama_kelas ?? '',
            'tempat_lahir'  => $tempat_lahir ?? '',
            'tanggal_lahir' => $tanggal_lahir ?? '',
            'alamat'        => $alamat ?? '',
            'photo'         => $photo ?? '',
            'photo_folder'  => 'siswa',
            'qr_code'       => $qr_code ?? '',
            'qr_folder'     => 'siswa',
        ],
    ]) ?>
</body>

</html>
