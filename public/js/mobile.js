/*
 * Phone helpers, loaded by layouts/crm-sidebar.
 * On phones a table with the class "mobile-cards" is shown as cards (public/css/mobile.css);
 * this copies each column heading into its cells so the cards can show it.
 */
(function () {
    function labelTable(table) {
        const headings = Array.from(table.querySelectorAll(':scope > thead th')).map(th => th.textContent.trim().replace(/\s+/g, ' '));
        table.querySelectorAll(':scope > tbody > tr').forEach(function (row) {
            Array.from(row.cells).forEach(function (cell, index) {
                if (cell.colSpan > 1 || cell.hasAttribute('data-label')) return;
                const heading = headings[index] || '';
                const text = cell.textContent.trim();
                const unusedExcelColumn = /^[A-Z]$/.test(heading) && text === '-'; // VSAT sheet columns without a name
                cell.setAttribute('data-label', heading);
                cell.classList.toggle('is-blank', unusedExcelColumn || (text === '' && !cell.firstElementChild));
            });
        });
    }

    function labelAll() {
        document.querySelectorAll('table.mobile-cards').forEach(labelTable);
    }

    function start() {
        labelAll();

        // search, paging and pop-ups replace table rows without reloading the page
        let scheduled = false;
        new MutationObserver(function () {
            if (scheduled) return;
            scheduled = true;
            requestAnimationFrame(function () {
                scheduled = false;
                labelAll();
            });
        }).observe(document.body, { childList: true, subtree: true });

        // the phone calendar is a long list, so open it at today
        if (window.matchMedia('(max-width: 768px)').matches) {
            document.querySelector('.calendar-cell.is-today:not(.outside-month), .ned-cell.is-today:not(.is-muted)')?.scrollIntoView({ block: 'center' });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
