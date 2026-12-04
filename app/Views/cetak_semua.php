<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Siswa Massal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 20px 14px;
            background: #F1F5F9;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        .print-toolbar {
            max-width: 980px;
            margin: 0 auto 18px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 10px 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }

        .toolbar-info {
            font-size: 13px;
            font-weight: 600;
            color: #1E293B;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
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

        .cards-grid {
            max-width: 1000px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            justify-content: center;
        }

        @page {
            size: A4 landscape;
            margin: 8mm;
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
            .cards-grid {
                max-width: none;
                gap: 10px;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="print-toolbar no-print">
        <div class="toolbar-info">Total Kartu Dicetak: <?= count($siswa ?? []) ?> Siswa</div>
        <div class="toolbar-actions">
            <button type="button" class="btn-tool btn-print" onclick="window.print()">Cetak Semua</button>
            <button type="button" class="btn-tool btn-close-win" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <div class="cards-grid">
        <?php foreach (($siswa ?? []) as $s) : ?>
            <?= view('partials/kartu_siswa_card', [
                'sett_apps' => $sett_apps ?? null,
                'card'      => [
                    'role_title'    => 'KARTU SISWA',
                    'id_label'      => 'NISN',
                    'id_value'      => $s->nisn ?? '',
                    'nama'          => $s->nama_siswa ?? '',
                    'nama_kelas'    => $s->nama_kelas ?? '',
                    'tempat_lahir'  => $s->tempat_lahir ?? '',
                    'tanggal_lahir' => $s->tanggal_lahir ?? '',
                    'alamat'        => $s->alamat ?? '',
                    'photo'         => $s->photo ?? '',
                    'photo_folder'  => 'siswa',
                    'qr_code'       => $s->qr_code ?? '',
                    'qr_folder'     => 'siswa',
                ],
            ]) ?>
        <?php endforeach; ?>
    </div>
</body>

</html>
