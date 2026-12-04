const flashData = $('.flash-data').data('flashdata');
const flashDataError = $('.flash-data2').data('flashdata2');

// Notifikasi Sukses
if (flashData) {
    Swal.fire({
        title: 'Berhasil!',
        text: flashData,
        icon: 'success',
        width: '340px',              // Ukuran kompak khusus layar mobile
        padding: '1.25em',
        confirmButtonColor: '#00703C', // Warna Persis Emerald
        confirmButtonText: '<i class="fa fa-check"></i> Mengerti',
        customClass: {
            popup: 'rounded-4 shadow-lg',
            confirmButton: 'btn btn-primary px-4 py-2 rounded-pill fw-bold'
        },
        buttonsStyling: false       // Matikan style bawaan agar class Bootstrap (btn btn-primary) jalan
    });
}

// Notifikasi Error / Peringatan
if (flashDataError) {
    Swal.fire({
        title: 'Perhatian!',        // Jauh lebih elegan daripada "Error 404"
        text: flashDataError,
        icon: 'warning',            // Pakai ikon warning (kuning) agar tidak terlalu intimidatif
        width: '340px',             // Ukuran kompak khusus layar mobile
        padding: '1.25em',
        confirmButtonColor: '#d33', 
        confirmButtonText: '<i class="fa fa-times"></i> Tutup',
        customClass: {
            popup: 'rounded-4 shadow-lg',
            confirmButton: 'btn btn-danger px-4 py-2 rounded-pill fw-bold'
        },
        buttonsStyling: false
    });
}

/**
 * Helper global SweetAlert2 pengganti confirm() pada link <a>.
 */
window.swalConfirmLink = function (event, el, message, options) {
    if (event) {
        event.preventDefault();
    }
    const opts = options || {};
    const targetUrl = el && el.getAttribute ? el.getAttribute('href') : (el ? el.href : '');

    if (typeof Swal === 'undefined') {
        if (targetUrl) {
            window.location.href = targetUrl;
        }
        return false;
    }

    Swal.fire({
        icon: opts.icon || 'warning',
        title: opts.title || 'Konfirmasi',
        text: message || 'Apakah Anda yakin?',
        width: '350px',
        showCancelButton: true,
        confirmButtonColor: opts.confirmColor || '#00703C',
        cancelButtonColor: '#64748B',
        confirmButtonText: opts.confirmText || 'Ya, Lanjutkan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed && targetUrl) {
            window.location.href = targetUrl;
        }
    });

    return false;
};

/**
 * Helper global SweetAlert2 pengganti confirm() pada <form onsubmit="...">.
 */
window.swalConfirmForm = function (event, form, message, options) {
    if (event) {
        event.preventDefault();
    }
    const opts = options || {};

    if (typeof Swal === 'undefined') {
        if (form) {
            form.submit();
        }
        return false;
    }

    Swal.fire({
        icon: opts.icon || 'warning',
        title: opts.title || 'Konfirmasi',
        text: message || 'Apakah Anda yakin?',
        width: '350px',
        showCancelButton: true,
        confirmButtonColor: opts.confirmColor || '#00703C',
        cancelButtonColor: '#64748B',
        confirmButtonText: opts.confirmText || 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed && form) {
            form.submit();
        }
    });

    return false;
};

/**
 * Helper global SweetAlert2 pengganti confirm() pada <button type="submit" name="..." value="...">.
 * Menyisipkan hidden input agar nilai tombol tetap terkirim saat form.submit().
 */
window.swalConfirmSubmitButton = function (event, btn, message, options) {
    if (event) {
        event.preventDefault();
    }
    const opts = options || {};
    const form = btn ? btn.form : null;

    if (typeof Swal === 'undefined') {
        if (form) {
            form.submit();
        }
        return false;
    }

    Swal.fire({
        icon: opts.icon || 'warning',
        title: opts.title || 'Konfirmasi',
        text: message || 'Apakah Anda yakin?',
        width: '350px',
        showCancelButton: true,
        confirmButtonColor: opts.confirmColor || '#00703C',
        cancelButtonColor: '#64748B',
        confirmButtonText: opts.confirmText || 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed && form) {
            if (btn && btn.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = btn.name;
                hidden.value = btn.value || 'Y';
                form.appendChild(hidden);
            }
            form.submit();
        }
    });

    return false;
};