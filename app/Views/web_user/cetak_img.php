<?php
$cardRoleTitle = 'KARTU SISWA';
$cardIdLabel   = 'NISN';
$cardIdValue   = $nisn ?? '';
$cardNama      = $nama_siswa ?? '';
$cardKelas     = '';
$cardFolder    = 'siswa';

if (isset($guru) && $guru) {
    $cardRoleTitle = 'KARTU GURU';
    $cardIdLabel   = 'NIP';
    $cardIdValue   = $nip ?? ($guru->nip ?? '');
    $cardNama      = $nama_guru ?? ($guru->nama_guru ?? '');
    $cardFolder    = 'guru';
} elseif (isset($pegawai) && $pegawai) {
    $cardRoleTitle = 'KARTU PEGAWAI';
    $cardIdLabel   = 'NIP';
    $cardIdValue   = $nip ?? ($pegawai->nip ?? '');
    $cardNama      = $nama_pegawai ?? ($pegawai->nama_pegawai ?? '');
    $cardFolder    = 'pegawai';
} elseif (isset($siswa) && $siswa) {
    $cardIdValue = $nisn ?? ($siswa->nisn ?? '');
    $cardNama    = $nama_siswa ?? ($siswa->nama_siswa ?? '');
    $cardKelas   = $siswa->nama_kelas ?? '';
}

$downloadFilename = 'Kartu_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $cardNama) . '_' . $cardIdValue . '.png';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Kartu - <?= esc($cardNama) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #F8FAF9;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        #kartu-container {
            padding: 16px;
            background: transparent;
        }
    </style>
</head>

<body>
    <div id="kartu-container">
        <?= view('partials/kartu_siswa_card', [
            'sett_apps' => $sett_apps ?? null,
            'card'      => [
                'card_id'       => 'capture-area',
                'role_title'    => $cardRoleTitle,
                'id_label'      => $cardIdLabel,
                'id_value'      => $cardIdValue,
                'nama'          => $cardNama,
                'nama_kelas'    => $cardKelas,
                'tempat_lahir'  => $tempat_lahir ?? '',
                'tanggal_lahir' => $tanggal_lahir ?? '',
                'alamat'        => $alamat ?? '',
                'photo'         => $photo ?? '',
                'photo_folder'  => $cardFolder,
                'qr_code'       => $qr_code ?? '',
                'qr_folder'     => $cardFolder,
            ],
        ]) ?>
    </div>

    <script>
        function waitForImages(container) {
            var imgs = container.querySelectorAll('img');
            var promises = [];
            imgs.forEach(function(img) {
                if (img.complete) return;
                promises.push(new Promise(function(resolve) {
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                }));
            });
            return Promise.all(promises);
        }

        window.onload = async function() {
            Swal.fire({
                title: 'Sedang Mengunduh...',
                text: 'Mempersiapkan Kartu Resolusi Tinggi',
                allowOutsideClick: false,
                width: '350px',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                var element = document.getElementById('capture-area');
                await waitForImages(element);
                if (document.fonts && document.fonts.ready) {
                    await document.fonts.ready;
                }
                await new Promise(function(r) { setTimeout(r, 350); });

                window.scrollTo(0, 0);
                var canvas = await html2canvas(element, {
                    scale: 3,
                    width: 480,
                    height: 300,
                    scrollX: 0,
                    scrollY: 0,
                    useCORS: true,
                    backgroundColor: null
                });

                var imgData = canvas.toDataURL('image/png');
                var link = document.createElement('a');
                link.download = <?= json_encode($downloadFilename) ?>;
                link.href = imgData;

                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Kartu siap digunakan.',
                    timer: 1500,
                    showConfirmButton: false,
                    width: '300px'
                });
                window.close();
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Mengunduh',
                    text: 'Silakan muat ulang halaman untuk mencoba lagi.',
                    confirmButtonColor: '#00703C',
                    width: '350px'
                });
            }
        };
    </script>
</body>

</html>
