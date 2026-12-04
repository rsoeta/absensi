<?= $this->extend('layout/template') ?>
<?= $this->section('content') ?>

<div id="content" class="app-content">
    <div class="col-xl-12">
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">KELOLA DATA IZIN / SAKIT</h4>
            </div>
            <div class="panel-body">
                <?php if ($button == 'Create') : ?>
                    <?php $isAdmin = (session()->get('level_id') == 1); ?>
                    <div class="alert alert-success py-2 px-3 mb-3" style="background: var(--mia-primary-soft, #E6F4ED); border-color: #B7E4CC; color: #064E3B;">
                        <strong><i class="fas fa-info-circle me-1"></i> Input Sekaligus (Multi-Input):</strong>
                        Anda dapat memilih <strong>lebih dari satu User</strong> dalam 1 baris, mengisi <strong>Tanggal Selesai</strong> jika izin beberapa hari berturut-turut, dan menekan <strong>+ Tambah Baris Pengajuan</strong> untuk memasukkan pengajuan berbeda sekaligus dalam sekali simpan.
                    </div>

                    <form action="<?= $action; ?>" method="post" enctype="multipart/form-data" id="form-izin-multi">
                        <?= csrf_field() ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <span class="badge bg-success fs-12px px-3 py-2" id="total-rows-badge">
                                Jumlah Baris: 1
                            </span>
                            <button type="button" class="btn btn-warning btn-sm fw-bold" id="btn-add-izin-row">
                                <i class="fas fa-plus-circle me-1"></i> Tambah Baris Pengajuan
                            </button>
                        </div>

                        <div id="izin-rows-container">
                            <div class="card mb-3 border izin-row-card" data-row-index="0" style="border-radius: 10px;">
                                <div class="card-header d-flex justify-content-between align-items-center py-2" style="background: var(--mia-bg-light, #F8FAF9); border-bottom: 1px solid var(--mia-border, #E2E8F0);">
                                    <strong class="row-title-label" style="color: var(--mia-primary, #00703C);">
                                        <i class="fas fa-file-medical me-1"></i> Pengajuan #1
                                    </strong>
                                    <button type="button" class="btn btn-outline-danger btn-xs btn-remove-row d-none" title="Hapus baris ini">
                                        <i class="fas fa-trash-alt me-1"></i> Hapus
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">User (Bisa Pilih Lebih dari Satu) <span class="text-danger">*</span></label>
                                            <select name="items[0][user_id][]" class="form-control theSelect-multi" multiple="multiple" required>
                                                <?php foreach ($user_data as $u) : ?>
                                                    <option value="<?= $u->user_id ?>" <?= ($user_id == $u->user_id) ? 'selected' : '' ?>>
                                                        <?= esc($u->username . ' - ' . $u->nama_lengkap) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Ketik nama, NISN, NIP, atau kelas untuk memilih satu atau beberapa user.</small>
                                        </div>

                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control input-tgl-mulai" name="items[0][tanggal]" required value="<?= esc($tanggal) ?>" />
                                        </div>

                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold">Tanggal Selesai <small class="text-muted">(Opsional)</small></label>
                                            <input type="date" class="form-control input-tgl-selesai" name="items[0][tanggal_selesai]" min="<?= esc($tanggal) ?>" />
                                            <small class="text-muted">Isi jika lebih dari 1 hari.</small>
                                        </div>

                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                                            <select name="items[0][keterangan]" class="form-control" required>
                                                <option value="">- Pilih -</option>
                                                <option value="Izin" <?= ($keterangan == 'Izin') ? 'selected' : '' ?>>Izin</option>
                                                <option value="Sakit" <?= ($keterangan == 'Sakit') ? 'selected' : '' ?>>Sakit</option>
                                            </select>
                                        </div>

                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold">Surat Keterangan <?= !$isAdmin ? '<span class="text-danger">*</span>' : '' ?></label>
                                            <input type="file" class="form-control input-photo-izin" name="photo_files[0]" <?= !$isAdmin ? 'required' : '' ?> accept=".jpg,.jpeg,.png,.pdf" />
                                            <?php if ($isAdmin) : ?>
                                                <small class="text-muted">Opsional untuk Admin (JPG/PNG/PDF).</small>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">Deskripsi Singkat <span class="text-danger">*</span></label>
                                            <textarea class="form-control" rows="2" name="items[0][deskripsi]" placeholder="Contoh: Sakit demam / Dispensasi lomba..." required><?= esc($deskripsi) ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="submit" class="btn btn-primary fw-bold">
                                <i class="fas fa-save me-1"></i> Simpan Semua Pengajuan
                            </button>
                            <a href="<?= base_url('izin_sakit') ?>" class="btn btn-info">
                                <i class="fas fa-undo me-1"></i> Kembali
                            </a>
                        </div>
                    </form>

                    <template id="izin-row-template">
                        <div class="card mb-3 border izin-row-card" data-row-index="__INDEX__" style="border-radius: 10px;">
                            <div class="card-header d-flex justify-content-between align-items-center py-2" style="background: var(--mia-bg-light, #F8FAF9); border-bottom: 1px solid var(--mia-border, #E2E8F0);">
                                <strong class="row-title-label" style="color: var(--mia-primary, #00703C);">
                                    <i class="fas fa-file-medical me-1"></i> Pengajuan #
                                </strong>
                                <button type="button" class="btn btn-outline-danger btn-xs btn-remove-row" title="Hapus baris ini">
                                    <i class="fas fa-trash-alt me-1"></i> Hapus
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold">User (Bisa Pilih Lebih dari Satu) <span class="text-danger">*</span></label>
                                        <select name="items[__INDEX__][user_id][]" class="form-control theSelect-multi" multiple="multiple" required>
                                            <?php foreach ($user_data as $u) : ?>
                                                <option value="<?= $u->user_id ?>">
                                                    <?= esc($u->username . ' - ' . $u->nama_lengkap) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">Ketik nama, NISN, NIP, atau kelas untuk memilih satu atau beberapa user.</small>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control input-tgl-mulai" name="items[__INDEX__][tanggal]" required value="<?= esc($tanggal) ?>" />
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Tanggal Selesai <small class="text-muted">(Opsional)</small></label>
                                        <input type="date" class="form-control input-tgl-selesai" name="items[__INDEX__][tanggal_selesai]" min="<?= esc($tanggal) ?>" />
                                        <small class="text-muted">Isi jika lebih dari 1 hari.</small>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                                        <select name="items[__INDEX__][keterangan]" class="form-control" required>
                                            <option value="">- Pilih -</option>
                                            <option value="Izin">Izin</option>
                                            <option value="Sakit">Sakit</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Surat Keterangan <?= !$isAdmin ? '<span class="text-danger">*</span>' : '' ?></label>
                                        <input type="file" class="form-control input-photo-izin" name="photo_files[__INDEX__]" <?= !$isAdmin ? 'required' : '' ?> accept=".jpg,.jpeg,.png,.pdf" />
                                        <?php if ($isAdmin) : ?>
                                            <small class="text-muted">Opsional untuk Admin (JPG/PNG/PDF).</small>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold">Deskripsi Singkat <span class="text-danger">*</span></label>
                                        <textarea class="form-control" rows="2" name="items[__INDEX__][deskripsi]" placeholder="Contoh: Sakit demam / Dispensasi lomba..." required></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                <?php else : ?>
                    <form action="<?= $action; ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover text-white align-middle">
                                <tr>
                                    <td width='200'>User</td>
                                    <td>
                                        <select name="user_id" class="form-control theSelect" required>
                                            <option value="">-- Pilih User --</option>
                                            <?php foreach ($user_data as $u) : ?>
                                                <option value="<?= $u->user_id ?>" <?= ($user_id == $u->user_id) ? 'selected' : '' ?>>
                                                    <?= esc($u->username . ' - ' . $u->nama_lengkap) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Tanggal</td>
                                    <td>
                                        <input type="date" class="form-control" name="tanggal" required value="<?= esc($tanggal); ?>" />
                                        <input type="hidden" name="tanggal_lama" value="<?= esc($tanggal_lama); ?>" />
                                    </td>
                                </tr>
                                <tr>
                                    <td>Surat Keterangan</td>
                                    <td>
                                        <?php if (!empty($photo)): ?>
                                            <div class="mb-2">
                                                <img src="<?= base_url('assets/img/izin/' . $photo) ?>" style="max-height: 150px; border-radius: 5px; border: 2px solid #555;" alt="Bukti Surat">
                                            </div>
                                        <?php endif; ?>
                                        <input type="hidden" name="photo_lama" value="<?= esc($photo) ?>">
                                        <p class="text-warning mb-1"><small>Note: Pilih File Baru Jika Ingin Merubah Foto / Surat</small></p>
                                        <input type="file" class="form-control input-photo-izin" name="photo" id="photo" accept=".jpg,.jpeg,.png,.pdf" />
                                    </td>
                                </tr>
                                <tr>
                                    <td>Keterangan</td>
                                    <td>
                                        <select name="keterangan" class="form-control theSelect" required>
                                            <option value="">- Pilih -</option>
                                            <option value="Izin" <?= ($keterangan == 'Izin') ? 'selected' : '' ?>>Izin</option>
                                            <option value="Sakit" <?= ($keterangan == 'Sakit') ? 'selected' : '' ?>>Sakit</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Deskripsi Singkat</td>
                                    <td>
                                        <textarea class="form-control" rows="3" name="deskripsi" required><?= esc($deskripsi); ?></textarea>
                                    </td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>
                                        <input type="hidden" name="izin_sakit_id" value="<?= esc($izin_sakit_id); ?>" />
                                        <button type="submit" class="btn btn-danger"><i class="fas fa-save"></i> <?= esc($button) ?></button>
                                        <a href="<?= base_url('izin_sakit') ?>" class="btn btn-info"><i class="fas fa-undo"></i> Kembali</a>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function initSelect2InScope($scope) {
        if (typeof $.fn.select2 !== 'function') {
            return;
        }
        $scope.find('.theSelect').select2({
            placeholder: '-- Ketik Nama / NISN / NIP --',
            allowClear: true,
            width: '100%'
        });
        $scope.find('.theSelect-multi').select2({
            placeholder: '-- Ketik Nama / NISN / NIP / Kelas (bisa lebih dari satu) --',
            allowClear: true,
            closeOnSelect: false,
            width: '100%'
        });
    }

    function refreshIzinRowNumbers() {
        var $cards = $('#izin-rows-container .izin-row-card');
        var total = $cards.length;
        $cards.each(function(idx) {
            $(this).find('.row-title-label').html('<i class="fas fa-file-medical me-1"></i> Pengajuan #' + (idx + 1));
            var $removeBtn = $(this).find('.btn-remove-row');
            if (total <= 1) {
                $removeBtn.addClass('d-none');
            } else {
                $removeBtn.removeClass('d-none');
            }
        });
        $('#total-rows-badge').text('Jumlah Baris: ' + total);
    }

    $(document).ready(function() {
        initSelect2InScope($(document));
        refreshIzinRowNumbers();

        var nextRowIndex = 1;
        $('#btn-add-izin-row').on('click', function() {
            var tpl = document.getElementById('izin-row-template');
            if (!tpl) return;

            var html = tpl.innerHTML.replace(/__INDEX__/g, String(nextRowIndex));
            nextRowIndex++;

            var $newCard = $(html);
            $('#izin-rows-container').append($newCard);
            initSelect2InScope($newCard);
            refreshIzinRowNumbers();
        });

        $(document).on('click', '.btn-remove-row', function() {
            var $cards = $('#izin-rows-container .izin-row-card');
            if ($cards.length <= 1) return;
            $(this).closest('.izin-row-card').remove();
            refreshIzinRowNumbers();
        });

        $(document).on('change', '.input-tgl-mulai', function() {
            var startVal = $(this).val();
            var $card = $(this).closest('.izin-row-card');
            var $endInput = $card.find('.input-tgl-selesai');
            if (startVal) {
                $endInput.attr('min', startVal);
                if ($endInput.val() && $endInput.val() < startVal) {
                    $endInput.val(startVal);
                }
            }
        });

        $(document).on('change', '.input-photo-izin', function() {
            var pathFile = $(this).val();
            if (!pathFile) return;
            var ekstensiOk = /(\.jpg|\.jpeg|\.png|\.pdf)$/i;
            if (!ekstensiOk.exec(pathFile)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Format File Tidak Sesuai',
                    text: 'Silakan upload file yang memiliki ekstensi .jpeg / .jpg / .png / .pdf'
                });
                $(this).val('');
            }
        });
    });
</script>

<?= $this->endSection() ?>
