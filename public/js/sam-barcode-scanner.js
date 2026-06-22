/**
 * SamBarcodeScanner — telefon kamerasi orqali 1D shtrix-kodni skanerlash.
 *
 * Foydalanish:
 *   window.SamBarcodeScanner.open((code) => { ... });
 *
 * html5-qrcode kutubxonasi (public/js/html5-qrcode.min.js) faqat birinchi
 * ochilishda lazy-load qilinadi. Kamera HTTPS (yoki localhost) talab qiladi.
 */
(function () {
    'use strict';

    if (window.SamBarcodeScanner) {
        return;
    }

    var LIB_SRC = '/js/html5-qrcode.min.js';

    var ONE_D_FORMAT_NAMES = [
        'CODE_128',
        'CODE_39',
        'CODE_93',
        'EAN_13',
        'EAN_8',
        'UPC_A',
        'UPC_E',
        'ITF',
        'CODABAR',
    ];

    var libPromise = null;

    function isSecureContextOk() {
        if (window.isSecureContext) {
            return true;
        }

        var host = window.location.hostname;

        return host === 'localhost' || host === '127.0.0.1' || host === '[::1]';
    }

    function loadLibrary() {
        if (window.__Html5QrcodeLibrary__) {
            return Promise.resolve();
        }

        if (libPromise) {
            return libPromise;
        }

        libPromise = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = LIB_SRC;
            script.async = true;
            script.onload = function () {
                resolve();
            };
            script.onerror = function () {
                libPromise = null;
                reject(new Error('library-load-failed'));
            };
            document.head.appendChild(script);
        });

        return libPromise;
    }

    function resolveLib() {
        var lib = window.__Html5QrcodeLibrary__ || window;

        return {
            Html5Qrcode: lib.Html5Qrcode || window.Html5Qrcode,
            Formats: lib.Html5QrcodeSupportedFormats || window.Html5QrcodeSupportedFormats,
        };
    }

    function supportedFormats(Formats) {
        if (!Formats) {
            return undefined;
        }

        var formats = [];

        ONE_D_FORMAT_NAMES.forEach(function (name) {
            if (typeof Formats[name] !== 'undefined') {
                formats.push(Formats[name]);
            }
        });

        return formats.length ? formats : undefined;
    }

    function buildOverlay() {
        var root = document.createElement('div');
        root.className = 'sam-bc-overlay';
        root.setAttribute('role', 'dialog');
        root.setAttribute('aria-modal', 'true');
        root.innerHTML =
            '<div class="sam-bc-card">' +
            '  <div class="sam-bc-head">' +
            '    <span class="sam-bc-title">Сканирование штрих-кода</span>' +
            '    <button type="button" class="sam-bc-close" aria-label="Закрыть">&times;</button>' +
            '  </div>' +
            '  <div class="sam-bc-reader" id="sam-bc-reader"></div>' +
            '  <p class="sam-bc-hint">Наведите камеру на штрих-код счётчика</p>' +
            '  <p class="sam-bc-error" hidden></p>' +
            '  <button type="button" class="sam-bc-cancel">Закрыть</button>' +
            '</div>';

        return root;
    }

    function injectStyles() {
        if (document.getElementById('sam-bc-styles')) {
            return;
        }

        var style = document.createElement('style');
        style.id = 'sam-bc-styles';
        style.textContent = [
            '.sam-bc-overlay{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;',
            'justify-content:center;background:rgba(0,0,0,.8);padding:1rem;}',
            '.sam-bc-card{background:#fff;color:#111827;border-radius:.75rem;width:100%;max-width:28rem;',
            'overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,.4);display:flex;flex-direction:column;}',
            '.sam-bc-head{display:flex;align-items:center;justify-content:space-between;padding:.75rem 1rem;',
            'border-bottom:1px solid #e5e7eb;}',
            '.sam-bc-title{font-weight:600;font-size:.95rem;}',
            '.sam-bc-close{border:0;background:transparent;font-size:1.6rem;line-height:1;cursor:pointer;',
            'color:#6b7280;width:2rem;height:2rem;}',
            '.sam-bc-reader{width:100%;min-height:240px;background:#000;}',
            '.sam-bc-reader video{width:100%!important;display:block;}',
            '.sam-bc-hint{margin:0;padding:.75rem 1rem;font-size:.8rem;color:#6b7280;text-align:center;}',
            '.sam-bc-error{margin:0;padding:0 1rem .5rem;font-size:.85rem;color:#dc2626;text-align:center;}',
            '.sam-bc-cancel{margin:0 1rem 1rem;padding:.55rem;border:1px solid #d1d5db;border-radius:.5rem;',
            'background:#f9fafb;font-size:.9rem;font-weight:500;cursor:pointer;}',
            '@media (prefers-color-scheme: dark){',
            '.sam-bc-card{background:#1f2937;color:#f9fafb;}',
            '.sam-bc-head{border-color:#374151;}',
            '.sam-bc-cancel{background:#374151;border-color:#4b5563;color:#f9fafb;}}',
        ].join('');

        document.head.appendChild(style);
    }

    function open(onDetected, options) {
        if (typeof onDetected !== 'function') {
            return;
        }

        options = options || {};

        if (!isSecureContextOk()) {
            window.alert(
                'Камера недоступна: для сканирования нужен защищённый доступ (HTTPS). ' +
                'Откройте приложение по адресу https://'
            );

            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            window.alert('Этот браузер не поддерживает доступ к камере.');

            return;
        }

        injectStyles();

        var overlay = buildOverlay();
        document.body.appendChild(overlay);

        var errorEl = overlay.querySelector('.sam-bc-error');
        var scanner = null;
        var closed = false;

        function showError(message) {
            errorEl.textContent = message;
            errorEl.hidden = false;
        }

        function teardown() {
            if (closed) {
                return;
            }
            closed = true;

            var done = function () {
                if (overlay.parentNode) {
                    overlay.parentNode.removeChild(overlay);
                }
            };

            if (scanner) {
                // html5-qrcode `stop()` может бросить исключение синхронно (например,
                // если камера ещё не запущена), поэтому оборачиваем в Promise.resolve,
                // иначе оверлей не удалится и камера останется включённой.
                Promise.resolve()
                    .then(function () {
                        return scanner.stop();
                    })
                    .then(function () {
                        scanner.clear();
                    })
                    .catch(function () {})
                    .finally(done);
            } else {
                done();
            }
        }

        overlay.querySelector('.sam-bc-close').addEventListener('click', teardown);
        overlay.querySelector('.sam-bc-cancel').addEventListener('click', teardown);

        loadLibrary()
            .then(function () {
                var lib = resolveLib();

                if (!lib.Html5Qrcode) {
                    throw new Error('library-missing');
                }

                scanner = new lib.Html5Qrcode('sam-bc-reader', {
                    formatsToSupport: supportedFormats(lib.Formats),
                    verbose: false,
                });

                var config = {
                    fps: 10,
                    qrbox: function (viewfinderWidth) {
                        var width = Math.floor(Math.min(viewfinderWidth, 360) * 0.9);

                        return { width: width, height: Math.floor(width * 0.5) };
                    },
                    aspectRatio: 1.7,
                };

                return scanner.start(
                    { facingMode: 'environment' },
                    config,
                    function (decodedText) {
                        var value = (decodedText || '').trim();

                        if (!value) {
                            return;
                        }

                        teardown();
                        onDetected(value);
                    },
                    function () {}
                );
            })
            .catch(function (error) {
                var name = error && error.name ? error.name : '';

                if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                    showError('Доступ к камере запрещён. Разрешите доступ в настройках браузера.');
                } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                    showError('Камера не найдена на устройстве.');
                } else if (error && error.message === 'library-load-failed') {
                    showError('Не удалось загрузить модуль сканирования.');
                } else {
                    showError('Не удалось запустить камеру.');
                }
            });
    }

    window.SamBarcodeScanner = { open: open };
})();
