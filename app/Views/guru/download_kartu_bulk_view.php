<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Massal Kartu Guru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #F8FAF9;
            margin: 0;
            padding: 20px;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        #kartu-container {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            justify-content: center;
        }
    </style>
</head>

<body>
    <div id="kartu-container">
        <?php foreach (($guru_data ?? []) as $guru) : ?>
            <?php
            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($guru->nama_guru ?? ''));
            $fileName = 'Kartu_Guru_' . $safeName . '_' . ($guru->nip ?? '') . '.png';
            ?>
            <?= view('partials/kartu_siswa_card', [
                'sett_apps' => $sett_apps ?? null,
                'card'      => [
                    'extra_class'   => 'capture-area',
                    'data_filename' => $fileName,
                    'role_title'    => 'KARTU GURU',
                    'id_label'      => 'NIP',
                    'id_value'      => $guru->nip ?? '',
                    'nama'          => $guru->nama_guru ?? '',
                    'tempat_lahir'  => $guru->tempat_lahir ?? '',
                    'tanggal_lahir' => $guru->tanggal_lahir ?? '',
                    'alamat'        => $guru->alamat ?? '',
                    'photo'         => $guru->photo ?? '',
                    'photo_folder'  => 'guru',
                    'qr_code'       => $guru->qr_code ?? '',
                    'qr_folder'     => 'guru',
                ],
            ]) ?>
        <?php endforeach; ?>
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
                title: 'Mempersiapkan Kartu...',
                text: 'Sedang merender gambar, mohon jangan tutup halaman ini.',
                allowOutsideClick: false,
                width: '350px',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            var zip = new JSZip();
            var cards = document.querySelectorAll('.capture-area');
            var container = document.getElementById('kartu-container');

            await waitForImages(container);
            if (document.fonts && document.fonts.ready) {
                await document.fonts.ready;
            }
            await new Promise(r => setTimeout(r, 400));

            for (let i = 0; i < cards.length; i++) {
                let card = cards[i];
                let filename = card.getAttribute('data-filename');

                Swal.update({
                    text: `Memfoto kartu ke-${i + 1} dari ${cards.length}...`
                });

                window.scrollTo(0, 0);
                let canvas = await html2canvas(card, {
                    scale: 3,
                    width: 480,
                    height: 300,
                    scrollX: 0,
                    scrollY: 0,
                    useCORS: true,
                    backgroundColor: null
                });

                let imgData = canvas.toDataURL('image/png');
                let base64Data = imgData.replace(/^data:image\/(png|jpg);base64,/, '');

                zip.file(filename, base64Data, {
                    base64: true
                });
            }

            Swal.update({
                title: 'Mengemas ZIP...',
                text: 'Sedikit lagi selesai!'
            });

            zip.generateAsync({
                type: 'blob'
            }).then(function(content) {
                var link = document.createElement('a');
                link.href = URL.createObjectURL(content);
                link.download = 'Kumpulan_Kartu_Guru.zip';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'File ZIP terunduh otomatis.',
                    timer: 2000,
                    showConfirmButton: false,
                    width: '300px'
                }).then(() => {
                    window.close();
                });
            });
        };
    </script>
</body>

</html>
