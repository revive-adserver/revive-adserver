/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The statistics columns of the user interface preferences (lib/templates/
twig/form/option-statscolumns.html.twig):

  [data-rv-statscolumns-list]  the columns, the shown ones visible, in order:
      drag a row by its handle, or press the up and down arrow keys on the
      handle, to move it; its hide button hides it
  [data-rv-column-show]        the buttons of the hidden columns: show one at
      the end of the list
  [data-rv-statscolumns-preview]  the header of a table with the shown
      columns, by their custom names

The fields of a hidden column are disabled, so they are not posted; the
rank of a shown one is its position in the list.

Classes written here end up in the generated stylesheet: write them out in full.
*/
(function () {
    'use strict';

    var root = document.querySelector('[data-rv-statscolumns]');
    if (!root) { return; }

    var list = root.querySelector('[data-rv-statscolumns-list]');
    var empty = root.querySelector('[data-rv-statscolumns-empty]');
    var preview = root.querySelector('[data-rv-statscolumns-preview]');
    var dragged = null;

    function rows() {
        return Array.prototype.slice.call(list.querySelectorAll('[data-rv-column]'));
    }

    function shownRows() {
        return rows().filter(function (row) { return !row.hidden; });
    }

    function showButton(row) {
        return root.querySelector('[data-rv-column-show="' + row.dataset.rvColumn + '"]');
    }

    function update() {
        var shown = shownRows();
        shown.forEach(function (row, i) {
            row.querySelector('[data-rv-column-position]').textContent = i + 1;
            var rank = row.querySelector('[data-rv-column-rank]');
            if (rank) { rank.value = i + 1; }
            var handle = row.querySelector('[data-rv-column-handle]');
            if (handle) {
                handle.setAttribute('aria-label', row.dataset.rvColumnText + ': ' + (i + 1) + ' / ' + shown.length);
            }
        });
        list.hidden = shown.length === 0;
        empty.hidden = shown.length > 0;

        while (preview.children.length > 1) { preview.removeChild(preview.lastChild); }
        shown.forEach(function (row) {
            var label = row.querySelector('input[type="text"]');
            var th = document.createElement('th');
            th.className = 'text-end';
            th.textContent = (label && label.value.trim()) || row.dataset.rvColumnText;
            preview.appendChild(th);
        });
    }

    function setShown(row, shown) {
        row.hidden = !shown;
        row.querySelectorAll('input').forEach(function (input) { input.disabled = !shown; });
        showButton(row).hidden = shown;
        if (shown) {
            // At the end of the shown columns
            var last = shownRows().filter(function (r) { return r !== row; }).pop();
            list.insertBefore(row, last ? last.nextSibling : list.firstChild);
        }
        update();
    }

    function focusHandle(row) {
        var handle = row.querySelector('[data-rv-column-handle]');
        if (handle) { handle.focus(); }
    }

    function clearMarks() {
        rows().forEach(function (row) {
            row.classList.remove('shadow-[inset_0_2px_0_var(--color-primary)]', 'shadow-[inset_0_-2px_0_var(--color-primary)]');
        });
    }

    rows().forEach(function (row) {
        var handle = row.querySelector('[data-rv-column-handle]');
        var hide = row.querySelector('[data-rv-column-hide]');

        if (hide) {
            hide.addEventListener('click', function () {
                var next = shownRows()[shownRows().indexOf(row) + 1];
                setShown(row, false);
                (next ? next.querySelector('[data-rv-column-hide]') : showButton(row)).focus();
            });
        }
        if (!handle) { return; }

        handle.addEventListener('keydown', function (e) {
            var shown = shownRows(), at = shown.indexOf(row);
            if (e.key === 'ArrowUp' && at > 0) {
                e.preventDefault();
                list.insertBefore(row, shown[at - 1]);
            } else if (e.key === 'ArrowDown' && at < shown.length - 1) {
                e.preventDefault();
                list.insertBefore(row, shown[at + 1].nextSibling);
            } else {
                return;
            }
            update();
            focusHandle(row);
        });

        // Dragged by the handle only, so the text field can select text
        handle.addEventListener('mousedown', function () { row.draggable = true; });
        row.draggable = false;
        row.addEventListener('dragstart', function (e) {
            if (!row.draggable) { e.preventDefault(); return; }
            dragged = row;
            row.classList.add('opacity-40');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', row.dataset.rvColumn);
        });
        row.addEventListener('dragend', function () {
            row.classList.remove('opacity-40');
            row.draggable = false;
            dragged = null;
            clearMarks();
        });
    });

    function dropTarget(e) {
        var row = e.target.closest && e.target.closest('[data-rv-column]');
        if (!dragged || !row || row === dragged || row.hidden) { return null; }
        var box = row.getBoundingClientRect();
        return { row: row, after: e.clientY > box.top + box.height / 2 };
    }

    list.addEventListener('dragover', function (e) {
        var target = dropTarget(e);
        if (!target) { return; }
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        clearMarks();
        target.row.classList.add(target.after ? 'shadow-[inset_0_-2px_0_var(--color-primary)]' : 'shadow-[inset_0_2px_0_var(--color-primary)]');
    });
    list.addEventListener('dragleave', function (e) {
        if (!list.contains(e.relatedTarget)) { clearMarks(); }
    });
    list.addEventListener('drop', function (e) {
        var target = dropTarget(e);
        clearMarks();
        if (!target) { return; }
        e.preventDefault();
        list.insertBefore(dragged, target.after ? target.row.nextSibling : target.row);
        update();
    });

    root.querySelectorAll('[data-rv-column-show]').forEach(function (button) {
        button.addEventListener('click', function () {
            var row = list.querySelector('[data-rv-column="' + button.dataset.rvColumnShow + '"]');
            setShown(row, true);
            var input = row.querySelector('input[type="text"]');
            if (input) { input.focus(); }
        });
    });

    list.addEventListener('input', update);
    update();
}());
