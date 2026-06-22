/**
 * SamHardwareScanner — аппаратный сканер штрих-кода (USB/Bluetooth «keyboard wedge»).
 *
 * Такие сканеры эмулируют клавиатуру: очень быстро «печатают» символы кода и
 * завершают вводом Enter. Этот глобальный слушатель ловит такой быстрый «всплеск»
 * нажатий, ДАЖЕ ЕСЛИ ни одно поле не в фокусе, и направляет значение:
 *   - если на странице есть поле штрих-кодов возврата (TagsInput, помеченный
 *     [data-barcode-scan-target] или .fi-fo-tags-input-wrp) — добавляет туда тег;
 *   - иначе — в верхний глобальный поиск.
 *
 * Также экспортирует window.SamScan.deliver(value), которым пользуется кнопка
 * сканирования камерой (см. sam-barcode-scanner.js).
 *
 * Сканер должен быть настроен на суффикс Enter (CR) — это значение по умолчанию.
 */
(function () {
    'use strict';

    if (window.SamScan) {
        return;
    }

    var BURST_RESET_MS = 250;
    var AVG_CHAR_MS = 90;
    var MIN_LENGTH = 4;

    var buffer = '';
    var startTime = 0;
    var lastTime = 0;

    function isEditable(el) {
        if (!el) {
            return false;
        }

        var tag = el.tagName;

        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable === true;
    }

    function tagsTarget() {
        var marked = document.querySelector('[data-barcode-scan-target]');

        if (marked) {
            var el = marked.tagName === 'INPUT' ? marked : marked.querySelector('input');

            if (el && !el.disabled) {
                return el;
            }
        }

        return document.querySelector('.fi-fo-tags-input-wrp input:not([disabled])');
    }

    function globalSearchInput() {
        return document.querySelector('.fi-global-search-field input');
    }

    function target() {
        return tagsTarget() || globalSearchInput();
    }

    function isScan() {
        if (buffer.length < MIN_LENGTH) {
            return false;
        }

        return (lastTime - startTime) / (buffer.length - 1) <= AVG_CHAR_MS;
    }

    function deliver(value) {
        value = (value || '').trim();

        if (!value) {
            return;
        }

        var input = target();

        if (!input) {
            return;
        }

        input.focus();
        input.value = value;

        // `input` обновляет привязанное значение (wire:model / Alpine x-model TagsInput).
        input.dispatchEvent(new Event('input', { bubbles: true }));

        // Enter добавляет тег в TagsInput (и очищает поле для следующего скана);
        // в глобальном поиске он безвреден.
        input.dispatchEvent(new KeyboardEvent('keydown', {
            key: 'Enter',
            code: 'Enter',
            keyCode: 13,
            which: 13,
            bubbles: true,
        }));
    }

    document.addEventListener(
        'keydown',
        function (event) {
            if (!event.isTrusted) {
                return;
            }

            if (event.ctrlKey || event.metaKey || event.altKey) {
                buffer = '';

                return;
            }

            // Если фокус уже в поле ввода — пусть символы и Enter обрабатываются штатно.
            if (isEditable(document.activeElement)) {
                buffer = '';

                return;
            }

            if (event.repeat) {
                return;
            }

            if (event.key === 'Enter' || event.key === 'Tab') {
                if (isScan()) {
                    event.preventDefault();
                    deliver(buffer);
                }

                buffer = '';

                return;
            }

            if (event.key && event.key.length === 1) {
                var now = Date.now();

                if (buffer === '' || now - lastTime > BURST_RESET_MS) {
                    buffer = '';
                    startTime = now;
                }

                buffer += event.key;
                lastTime = now;
            }
        },
        true,
    );

    window.SamScan = { deliver: deliver };
})();
