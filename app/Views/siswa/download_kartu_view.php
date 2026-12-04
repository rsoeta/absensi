<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Kartu - <?= esc($siswa->nama_siswa ?? '') ?></title>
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
                'role_title'    => 'KARTU SISWA',
                'id_label'      => 'NISN',
                'id_value'      => $siswa->nisn ?? '',
                'nama'          => $siswa->nama_siswa ?? '',
                'nama_kelas'    => $siswa->nama_kelas ?? '',
                'tempat_lahir'  => $siswa->tempat_lahir ?? '',
                'tanggal_lahir' => $siswa->tanggal_lahir ?? '',
                'alamat'        => $siswa->alamat ?? '',
                'photo'         => $siswa->photo ?? '',
                'photo_folder'  => 'siswa',
                'qr_code'       => $siswa->qr_code ?? '',
                'qr_folder'     => 'siswa',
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
                text: 'Mempersiapkan Kartu Siswa Resolusi Tinggi',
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
                link.download = <?= json_encode('Kartu_Siswa_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($siswa->nama_siswa ?? '')) . '_' . ($siswa->nisn ?? '') . '.png') ?>;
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
                    text: 'Silakan muat ulang halaman atau gunakan fitur Cetak Kartu.',
                    confirmButtonColor: '#00703C',
                    width: '350px'
                });
            }
        };
    </script>
</body>

</html>
