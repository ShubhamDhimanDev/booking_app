{{-- Section builder behaviour, shared by CMS pages and blog posts. --}}
<style>
    /* The admin theme collapses textareas to ~2 lines, too small for "one item per line" fields. */
    .section-card textarea.form-control, form[data-guard] textarea.form-control { height: auto; min-height: 7.5rem; line-height: 1.5; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var list = document.getElementById('section-list');

    // ---- Visual editor (CKEditor is loaded by the admin layout) ----
    function startEditors(root) {
        if (!window.CKEDITOR) return;
        root.querySelectorAll('textarea.richtext').forEach(function (el) {
            if (CKEDITOR.instances[el.id]) return;
            var editor = CKEDITOR.replace(el.id, {
                height: 380,
                allowedContent: true,
                versionCheck: false,
                format_tags: 'p;h2;h3;h4;pre'
            });
            editor.on('change', function () {
                editor.updateElement();
                markDirty(el.form);
            });
        });
    }

    function stopEditors(root) {
        if (!window.CKEDITOR) return;
        root.querySelectorAll('textarea.richtext').forEach(function (el) {
            var editor = CKEDITOR.instances[el.id];
            if (editor) {
                editor.updateElement();
                editor.destroy();
            }
        });
    }

    // ---- Unsaved-changes guard ----
    var dirty = new Set();
    function markDirty(form) {
        if (!form || !(form.hasAttribute('data-ajax') || form.hasAttribute('data-guard'))) return;
        dirty.add(form);
        var status = form.querySelector('.save-status');
        if (status) { status.textContent = 'Unsaved changes'; status.className = 'save-status small ms-2 text-warning'; }
    }
    document.addEventListener('input', function (e) { markDirty(e.target.form); });
    document.addEventListener('change', function (e) { markDirty(e.target.form); });
    window.addEventListener('beforeunload', function (e) {
        if (dirty.size) { e.preventDefault(); e.returnValue = ''; }
    });

    // Forms marked data-ajax save in the background; others submit normally.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.hasAttribute('data-ajax')) {
            dirty.delete(form);
            return;
        }
        e.preventDefault();
        stopOrSync(form);
        var status = form.querySelector('.save-status');
        status.textContent = 'Saving…';
        status.className = 'save-status small ms-2 text-muted';
        fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(form)
        }).then(function (response) {
            if (!response.ok) throw new Error(response.status);
            return response.json();
        }).then(function (json) {
            dirty.delete(form);
            status.textContent = 'Saved';
            status.className = 'save-status small ms-2 text-success';
            var badge = form.closest('.section-card').querySelector('.hidden-badge');
            if (badge) badge.classList.toggle('d-none', json.visible);
        }).catch(function () {
            status.textContent = 'Could not save. Reload the page (you may have been signed out) and try again.';
            status.className = 'save-status small ms-2 text-danger';
        });
    });

    function stopOrSync(form) {
        if (!window.CKEDITOR) return;
        form.querySelectorAll('textarea.richtext').forEach(function (el) {
            if (CKEDITOR.instances[el.id]) CKEDITOR.instances[el.id].updateElement();
        });
    }

    // ---- Drag-and-drop section order ----
    if (list) {
        Sortable.create(list, {
            handle: '.drag-handle',
            animation: 150,
            // An editor's iframe goes blank if its element moves, so rebuild it around the drag.
            onStart: function (e) { stopEditors(e.item); },
            onEnd: function (e) {
                if (e.item.querySelector('.collapse.show')) startEditors(e.item);
                var order = Array.prototype.map.call(list.querySelectorAll('.section-card'), function (el) { return el.dataset.id; });
                fetch(list.dataset.reorderUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ order: order })
                }).then(function (r) { if (!r.ok) throw new Error(); })
                  .catch(function () { alert('The new order was not saved. Reload the page and try again.'); });
            }
        });
        list.addEventListener('shown.bs.collapse', function (e) { startEditors(e.target); });
        list.querySelectorAll('.collapse.show').forEach(startEditors);
    }

    document.querySelectorAll('.repeater-rows').forEach(function (rows) {
        Sortable.create(rows, { handle: '.row-handle', animation: 150, onEnd: function () { markDirty(rows.closest('form')); } });
    });

    // ---- Image fields: upload a file, drop the returned URL into the text input ----
    document.addEventListener('change', function (e) {
        if (!e.target.classList.contains('image-upload')) return;
        var input = e.target.closest('.image-field').querySelector('.image-url');
        var fd = new FormData(); fd.append('file', e.target.files[0]);
        fetch(e.target.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.url) { input.value = j.url; markDirty(input.form); }
                else alert('Upload failed');
            })
            .catch(function () { alert('Upload failed'); });
    });

    // ---- Repeater fields: add / remove rows ----
    var added = 0;
    document.addEventListener('click', function (e) {
        var add = e.target.closest('.repeater-add');
        if (add) {
            var wrap = add.closest('.repeater');
            // Unique index even after rows were removed, so no row overwrites another.
            var index = 'n' + (++added);
            var holder = document.createElement('div');
            holder.innerHTML = wrap.querySelector('template').innerHTML.replace(/__INDEX__/g, index).trim();
            wrap.querySelector('.repeater-rows').appendChild(holder.firstElementChild);
            markDirty(add.closest('form'));
        }
        var remove = e.target.closest('.repeater-remove');
        if (remove) {
            markDirty(remove.closest('form'));
            remove.closest('.repeater-row').remove();
        }
    });
})();
</script>
