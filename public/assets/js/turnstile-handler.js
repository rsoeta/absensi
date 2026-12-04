(function () {
    'use strict';

    var instances = [];

    function resolveTheme(wrapper) {
        var attrTheme = document.documentElement.getAttribute('data-theme');
        if (attrTheme === 'dark' || attrTheme === 'light') {
            return attrTheme;
        }
        try {
            var storedTheme = localStorage.getItem('mia_theme');
            if (storedTheme === 'dark' || storedTheme === 'light') {
                return storedTheme;
            }
        } catch (e) {
            // Abaikan error akses localStorage
        }
        var fallback = (wrapper.getAttribute('data-default-theme') || 'light').toLowerCase();
        return (fallback === 'dark' || fallback === 'light') ? fallback : 'auto';
    }

    function updateCsrfField(form, newHash) {
        if (!newHash) return;
        var inputs = form.querySelectorAll('input[type="hidden"]');
        for (var i = 0; i < inputs.length; i++) {
            var name = inputs[i].name || '';
            if (name.indexOf('csrf') !== -1) {
                inputs[i].value = newHash;
            }
        }
    }

    function initWrapper(wrapper) {
        if (wrapper.__turnstileBound) {
            return;
        }
        wrapper.__turnstileBound = true;

        var form = wrapper.closest('form');
        var mountEl = wrapper.querySelector('.cf-turnstile-mount');
        var tokenInput = wrapper.querySelector('input[name="turnstileToken"]');
        var statusEl = wrapper.querySelector('.turnstile-status');
        var errorEl = wrapper.querySelector('.turnstile-inline-error');
        var submitBtn = form ? form.querySelector('button[type="submit"], input[type="submit"]') : null;
        var siteKey = wrapper.getAttribute('data-sitekey') || '';

        if (!form || !mountEl || !siteKey) {
            return;
        }

        var originalBtnHtml = submitBtn
            ? (submitBtn.tagName === 'INPUT' ? submitBtn.value : submitBtn.innerHTML)
            : '';

        var state = {
            token: '',
            widgetId: null,
            currentTheme: resolveTheme(wrapper),
            submitting: false
        };

        function setSubmitEnabled(enabled) {
            if (!submitBtn) return;
            submitBtn.disabled = !enabled;
            if (enabled) {
                submitBtn.classList.remove('opacity-75');
            } else {
                submitBtn.classList.add('opacity-75');
            }
        }

        function setLoading(isLoading) {
            state.submitting = isLoading;
            if (!submitBtn) return;
            if (isLoading) {
                submitBtn.disabled = true;
                if (submitBtn.tagName === 'INPUT') {
                    submitBtn.value = 'Memproses...';
                } else {
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses...';
                }
            } else {
                if (submitBtn.tagName === 'INPUT') {
                    submitBtn.value = originalBtnHtml;
                } else {
                    submitBtn.innerHTML = originalBtnHtml;
                }
                setSubmitEnabled(state.token !== '');
            }
        }

        function setStatus(text, colorClass) {
            if (!statusEl) return;
            statusEl.textContent = text || '';
            statusEl.className = 'turnstile-status small mt-1 ' + (colorClass || 'text-gray-400');
            statusEl.style.display = text ? 'block' : 'none';
        }

        function showInlineError(msg) {
            if (!errorEl) return;
            if (msg) {
                errorEl.innerHTML = '<i class="fa fa-exclamation-triangle me-1"></i> ' + escapeHtml(msg);
                errorEl.style.display = 'block';
            } else {
                errorEl.innerHTML = '';
                errorEl.style.display = 'none';
            }
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function clearToken() {
            state.token = '';
            if (tokenInput) {
                tokenInput.value = '';
            }
            setSubmitEnabled(false);
        }

        function resetWidget() {
            clearToken();
            if (window.turnstile && state.widgetId !== null) {
                try {
                    window.turnstile.reset(state.widgetId);
                } catch (e) {
                    renderWidget(true);
                }
            }
        }

        function renderWidget(forceReRender) {
            if (!window.turnstile) return;

            var targetTheme = resolveTheme(wrapper);
            if (!forceReRender && state.widgetId !== null && state.currentTheme === targetTheme) {
                return;
            }

            if (state.widgetId !== null) {
                try {
                    window.turnstile.remove(state.widgetId);
                } catch (e) {
                    mountEl.innerHTML = '';
                }
                state.widgetId = null;
            }

            clearToken();
            state.currentTheme = targetTheme;
            setStatus('Menunggu verifikasi keamanan...', 'text-gray-400');

            state.widgetId = window.turnstile.render(mountEl, {
                sitekey: siteKey,
                theme: targetTheme,
                size: 'flexible',
                responseField: true,
                responseFieldName: 'cf-turnstile-response',
                callback: function (token) {
                    state.token = token || '';
                    if (tokenInput) {
                        tokenInput.value = state.token;
                    }
                    showInlineError('');
                    setStatus('Verifikasi keamanan berhasil.', 'text-success');
                    setSubmitEnabled(state.token !== '');
                },
                'expired-callback': function () {
                    clearToken();
                    setStatus('Sesi verifikasi kadaluarsa. Memuat ulang...', 'text-warning');
                    resetWidget();
                },
                'timeout-callback': function () {
                    clearToken();
                    setStatus('Waktu verifikasi habis. Silakan verifikasi ulang.', 'text-warning');
                    resetWidget();
                },
                'error-callback': function () {
                    clearToken();
                    setStatus('Gagal memuat widget Cloudflare Turnstile.', 'text-danger');
                    showInlineError('Verifikasi Turnstile gagal dimuat. Pastikan koneksi internet stabil atau nonaktifkan pemblokir skrip.');
                }
            });
        }

        // Nonaktifkan tombol submit sebelum verifikasi Turnstile selesai
        clearToken();
        setStatus('Menunggu verifikasi keamanan...', 'text-gray-400');

        instances.push({
            wrapper: wrapper,
            renderWidget: renderWidget,
            resetWidget: resetWidget
        });

        if (window.turnstile) {
            renderWidget(false);
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (state.submitting) {
                return;
            }

            if (!state.token) {
                showInlineError('Harap selesaikan verifikasi keamanan Cloudflare Turnstile terlebih dahulu.');
                setSubmitEnabled(false);
                resetWidget();
                return;
            }

            showInlineError('');
            setLoading(true);

            var formData = new FormData(form);
            formData.set('cf-turnstile-response', state.token);
            formData.set('turnstileToken', state.token);

            fetch(form.getAttribute('action') || window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.text().then(function (rawText) {
                        var json = null;
                        try {
                            json = rawText ? JSON.parse(rawText) : null;
                        } catch (err) {
                            json = null;
                        }
                        return {
                            ok: response.ok,
                            status: response.status,
                            data: json
                        };
                    });
                })
                .then(function (result) {
                    var data = result.data;
                    if (data && data.csrf_hash) {
                        updateCsrfField(form, data.csrf_hash);
                    }

                    if (result.ok && data && data.success) {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                            return;
                        }
                        window.location.reload();
                        return;
                    }

                    var errMsg = (data && data.message)
                        ? data.message
                        : 'Permintaan gagal diproses (HTTP ' + result.status + '). Silakan verifikasi ulang dan coba lagi.';

                    showInlineError(errMsg);
                    setLoading(false);
                    resetWidget();
                })
                .catch(function () {
                    showInlineError('Terjadi gangguan jaringan saat menghubungi server. Silakan coba lagi.');
                    setLoading(false);
                    resetWidget();
                });
        });
    }

    function initAll() {
        var wrappers = document.querySelectorAll('[data-turnstile-wrapper]');
        for (var i = 0; i < wrappers.length; i++) {
            initWrapper(wrappers[i]);
        }
    }

    window.onTurnstileApiLoad = function () {
        initAll();
        for (var i = 0; i < instances.length; i++) {
            instances[i].renderWidget(false);
        }
    };

    // Sinkronkan tema widget saat data-theme berubah (Light <-> Dark)
    if (typeof MutationObserver !== 'undefined') {
        var themeObserver = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                if (mutations[i].attributeName === 'data-theme') {
                    for (var j = 0; j < instances.length; j++) {
                        instances[j].renderWidget(false);
                    }
                    break;
                }
            }
        });
        themeObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-theme']
        });
    }

    // Reset widget saat kembali melalui riwayat browser (bfcache)
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            for (var i = 0; i < instances.length; i++) {
                instances[i].resetWidget();
            }
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
