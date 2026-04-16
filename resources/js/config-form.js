(function () {
    function setContainerState(container, active) {
        if (!container) {
            return;
        }

        container.style.display = active ? '' : 'none';

        var fields = container.querySelectorAll('input, select, textarea');
        for (var i = 0; i < fields.length; i++) {
            if (fields[i].type === 'hidden') {
                continue;
            }
            fields[i].disabled = !active;
        }
    }

    function syncTile(tileElement) {
        var select = tileElement.querySelector('[data-role="source-mode"]');
        if (!select) {
            return;
        }

        var mode = select.value;
        var isSpace = mode === 'space';
        var isLink = mode === 'curated';
        var isFunnel = mode === 'funnel';

        setContainerState(tileElement.querySelector('.js-space-fields'), isSpace);

        var curated = tileElement.querySelector('.js-curated-fields');
        if (curated) {
            setContainerState(curated, !isSpace);
        }

        var linkFields = tileElement.querySelectorAll('.js-link-fields');
        for (var i = 0; i < linkFields.length; i++) {
            setContainerState(linkFields[i], isLink);
        }

        var notes = tileElement.querySelectorAll('.js-funnel-mode-note');
        for (var j = 0; j < notes.length; j++) {
            notes[j].style.display = isFunnel ? '' : 'none';
        }
    }

    function bindSourceMode(tileElement) {
        var select = tileElement.querySelector('[data-role="source-mode"]');
        if (!select) {
            return;
        }

        select.addEventListener('change', function () {
            syncTile(tileElement);
        });

        syncTile(tileElement);
    }

    function updatePreview(row, kind) {
        var preview = row.querySelector('[data-role="' + kind + '-preview"]');
        if (!preview) {
            return;
        }

        var fallback = preview.getAttribute('data-fallback-src') || '';
        var urlInput = row.querySelector('[data-role="' + kind + '-url"]');
        var uploadInput = row.querySelector('[data-role="' + kind + '-upload"]');

        var oldObj = preview.getAttribute('data-object-url');
        if (oldObj && window.URL && typeof window.URL.revokeObjectURL === 'function') {
            window.URL.revokeObjectURL(oldObj);
            preview.removeAttribute('data-object-url');
        }

        if (uploadInput && uploadInput.files && uploadInput.files.length > 0 && window.URL && typeof window.URL.createObjectURL === 'function') {
            var obj = window.URL.createObjectURL(uploadInput.files[0]);
            preview.setAttribute('src', obj);
            preview.setAttribute('data-object-url', obj);
            return;
        }

        var url = urlInput ? urlInput.value.trim() : '';
        preview.setAttribute('src', url !== '' ? url : fallback);
    }

    function bindPreviewHandlers(row) {
        ['header', 'icon'].forEach(function (kind) {
            var urlInput = row.querySelector('[data-role="' + kind + '-url"]');
            var uploadInput = row.querySelector('[data-role="' + kind + '-upload"]');
            if (urlInput) {
                urlInput.addEventListener('input', function () {
                    updatePreview(row, kind);
                });
                urlInput.addEventListener('change', function () {
                    updatePreview(row, kind);
                });
            }
            if (uploadInput) {
                uploadInput.addEventListener('change', function () {
                    updatePreview(row, kind);
                });
            }
            updatePreview(row, kind);
        });
    }

    function renumberFunnelRows() {
        var container = document.getElementById('alexhub-funnel-tiles');
        if (!container) {
            return;
        }

        var rows = container.querySelectorAll('.alexhub-funnel-tile-config');
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            row.setAttribute('data-row-index', String(i));

            var label = row.querySelector('[data-role="funnel-row-label"]');
            if (label) {
                label.textContent = 'Funnel card ' + String(i + 1);
            }

            var nameFields = row.querySelectorAll('[data-name-template]');
            for (var n = 0; n < nameFields.length; n++) {
                var nameTpl = nameFields[n].getAttribute('data-name-template');
                if (nameTpl) {
                    nameFields[n].name = nameTpl.replace(/__index__/g, String(i));
                }
            }

            var idFields = row.querySelectorAll('[data-id-template]');
            for (var d = 0; d < idFields.length; d++) {
                var idTpl = idFields[d].getAttribute('data-id-template');
                if (idTpl) {
                    idFields[d].id = idTpl.replace(/__index__/g, String(i));
                }
            }
        }
    }

    function bindFunnelRow(row) {
        bindSourceMode(row);
        bindPreviewHandlers(row);

        var removeBtn = row.querySelector('.js-funnel-remove-row');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (row.parentNode) {
                    row.parentNode.removeChild(row);
                    renumberFunnelRows();
                }
            });
        }
    }

    function addFunnelRow() {
        var container = document.getElementById('alexhub-funnel-tiles');
        var template = document.getElementById('alexhub-funnel-row-template');
        if (!container) {
            return;
        }

        var rows = container.querySelectorAll('.alexhub-funnel-tile-config');
        var nextIndex = rows.length;
        var row = null;

        if (template) {
            var html = template.innerHTML.replace(/__human_index__/g, String(nextIndex + 1));
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            row = wrapper.querySelector('.alexhub-funnel-tile-config');
        }

        if (!row && rows.length > 0) {
            row = rows[rows.length - 1].cloneNode(true);
            row.setAttribute('data-row-index', String(nextIndex));

            var textInputs = row.querySelectorAll('input[type="text"], input[type="url"], input[type="number"], textarea');
            for (var i = 0; i < textInputs.length; i++) {
                textInputs[i].value = '';
            }

            var hiddenInputs = row.querySelectorAll('input[type="hidden"]');
            for (var h = 0; h < hiddenInputs.length; h++) {
                hiddenInputs[h].value = '';
            }

            var fileInputs = row.querySelectorAll('input[type="file"]');
            for (var f = 0; f < fileInputs.length; f++) {
                fileInputs[f].value = '';
            }

            var selects = row.querySelectorAll('select');
            for (var s = 0; s < selects.length; s++) {
                if (selects[s].getAttribute('data-role') === 'source-mode') {
                    selects[s].value = 'curated';
                } else {
                    selects[s].selectedIndex = 0;
                }
            }

            var storedFileNotes = row.querySelectorAll('p.text-muted');
            for (var n = 0; n < storedFileNotes.length; n++) {
                if (storedFileNotes[n].textContent.indexOf('Stored files:') !== -1) {
                    storedFileNotes[n].parentNode.removeChild(storedFileNotes[n]);
                    break;
                }
            }

            var previews = row.querySelectorAll('[data-role="header-preview"], [data-role="icon-preview"]');
            for (var p = 0; p < previews.length; p++) {
                var fallback = previews[p].getAttribute('data-fallback-src') || '';
                previews[p].setAttribute('src', fallback);
                previews[p].removeAttribute('data-object-url');
            }
        }

        if (!row) {
            return;
        }

        container.appendChild(row);
        bindFunnelRow(row);
        renumberFunnelRows();
    }

    function init() {
        var homeTiles = document.querySelectorAll('.alexhub-tile-config');
        for (var i = 0; i < homeTiles.length; i++) {
            bindSourceMode(homeTiles[i]);
        }

        var funnelRows = document.querySelectorAll('.alexhub-funnel-tile-config');
        for (var j = 0; j < funnelRows.length; j++) {
            bindFunnelRow(funnelRows[j]);
        }
        renumberFunnelRows();

        var addBtn = document.getElementById('alexhub-add-funnel-row');
        if (addBtn) {
            addBtn.addEventListener('click', addFunnelRow);
        }

        var form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function () {
                renumberFunnelRows();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

