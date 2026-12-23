(function ($) {
    'use strict';

    // Only repeat known list reads. Several APIs also accept writes.
    const reads = new Set([
        'get_jobcard_list', 'get_sq_list', 'get_si_list', 'get_jc_summary',
        'get_current_stock', 'load_jobcard_details', 'get_advance_payments',
        'get_general_customers', 'get_mobile_no_history', 'get_eod_rpt',
        'get_itemwise_sales_report', 'get_jobcard_report', 'get_journal_report',
        'get_ledger_report', 'get_machine_usage_report', 'get_material_usage_report',
        'get_productwise_sales_report', 'get_purchase_report', 'get_qr_payment_report',
        'get_sale_invoice_report', 'get_sale_quotation_report', 'get_summary_report',
        'get_trial_balance_report', 'load_wastage_report', 'get_item_discount_report',
        'sa_card1_summary', 'sa_card2_summary', 'sa_card3_summary',
        'sa_card4_summary', 'sa_card5_summary', 'sa_card6_summary'
    ]);

    function readKey(url, data) {
        const match = /^api\/(\w+)\.php(?:\?(.*))?$/.exec(url);
        if (!match) return;
        const name = match[1];
        if (reads.has(name)) return name;
        const query = new URLSearchParams(match[2] || '');
        const body = new URLSearchParams(data || '');
        if (query.has('action')) {
            if (data || query.getAll('action').length !== 1) return;
            const action = query.get('action');
            if (/^crud_(user|machine|product|customer)_api$/.test(name) &&
                (action === 'read' || (name === 'crud_customer_api' && action === 'search'))) return name;
        } else if (!match[2]) {
            if (/^get_(receipt_voucher|payment_voucher|wastage)_report$/.test(name) &&
                body.getAll('type').join() === 'get') return name;
            if (name === 'crud_purchase_api' && body.getAll('action').join() === 'read') return name;
            if (name === 'data_entry_details' && body.getAll('action').join() === 'get')
                return name + ':' + body.get('type');
        }
    }

    const lists = new Map();
    $(document).on('cp:clearReport', function () { lists.clear(); });
    let marker;
    function active(entry) {
        return marker.isConnected && lists.get(entry.key) === entry;
    }

    // Capture the submitted filters and renderer, including functions local to a screen.
    $.ajaxPrefilter(function (options) {
        if (options.backgroundRefresh || typeof options.success !== 'function') return;
        const key = readKey(options.url, options.data);
        const root = document.getElementById('rightContentDiv');
        if (!key || !root) return;
        if (!marker || marker.parentNode !== root) {
            lists.clear();
            marker = root.appendChild(document.createComment('screen-refresh'));
        }
        const render = options.success;
        const entry = {
            key, render, due: Date.now() + 30000,
            request: {url: options.url, type: options.type, data: options.data,
                dataType: options.dataType, cache: false, timeout: 20000, backgroundRefresh: true}
        };
        // A manual QR search reconciles with the bank. Poll only the local report.
        if (key === 'get_qr_payment_report') entry.request.data += '&local_only=1';
        lists.set(key, entry);
        options.success = function (data, status, xhr) {
            if (!active(entry)) return;
            entry.previous = JSON.stringify(data);
            render.call(this, data, status, xhr);
        };
    });

    function paused() {
        return document.hidden || $('.modal.show, .offcanvas.show, .dt-button-collection, ' +
            '#rightContentDiv :focus:is(input,textarea,select,[contenteditable]), ' +
            '#rightContentDiv tbody input:checked').length > 0;
    }

    function update(entry, data, status, xhr) {
        if (!active(entry) || paused()) return;
        const next = JSON.stringify(data);
        if (next === entry.previous || data === 'Failed') return;

        const tables = [];
        if ($.fn.dataTable) {
            $('#rightContentDiv table[id]').each(function () {
                if (!$.fn.dataTable.isDataTable(this)) return;
                const api = $(this).DataTable();
                tables.push({node: this, search: api.search(), order: api.order(),
                    length: api.page.len(), page: api.page()});
            });
        }
        const quick = $('#sqQuickSearch').val();
        const root = document.getElementById('rightContentDiv');
        const top = root.scrollTop;
        const y = window.scrollY;
        entry.render.call(this, data, status, xhr);
        entry.previous = next;
        if (quick) $('#sqQuickSearch').val(quick);
        for (const saved of tables) {
            const node = document.getElementById(saved.node.id);
            if (!node || node === saved.node || !$.fn.dataTable.isDataTable(node)) continue;
            const api = $(node).DataTable();
            api.search(saved.search).order(saved.order).page.len(saved.length).draw(false);
            if (saved.page) api.page(Math.min(saved.page, Math.max(0, api.page.info().pages - 1))).draw('page');
        }
        root.scrollTop = top;
        window.scrollTo(window.scrollX, y);
    }

    function tick() {
        if (!marker || !marker.isConnected) {
            lists.clear();
            return;
        }
        if ($.active || paused()) return;
        for (const entry of lists.values()) {
            if (Date.now() < entry.due) continue;
            entry.due = Date.now() + 30000;
            $.ajax(entry.request).done(function (data, status, xhr) {
                update.call(this, entry, data, status, xhr);
            });
            // Stagger dashboard lists so foreground navigation has a free connection.
            break;
        }
    }
    setInterval(tick, 2000);
    document.addEventListener('visibilitychange', tick);
})(jQuery);
