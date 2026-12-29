(function ($) {
    'use strict';

    const INTERVAL = 30000;  // how often each visible list is re-read
    const TYPING = 6000;     // leave the screen alone this long after the last key or click in a field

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
    let running = false;
    let lastInput = 0;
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
            key, render, due: Date.now() + INTERVAL,
            request: {url: options.url, type: options.type, data: options.data,
                dataType: options.dataType, cache: false, timeout: 20000, global: false, backgroundRefresh: true}
        };
        // A manual QR search reconciles with the bank. Poll only the local report.
        if (key === 'get_qr_payment_report') entry.request.data += '&local_only=1';
        lists.set(key, entry);
        options.success = function (data, status, xhr) {
            if (!active(entry)) return;
            entry.previous = JSON.stringify(data);
            render.call(this, data, status, xhr);
            stamp();
        };
    });

    // A field that merely keeps the cursor (a filter just chosen, a search box) must not
    // stop refreshing, so only recent typing or clicking counts as "busy".
    ['keydown', 'input', 'change', 'pointerdown'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            if (e.target.closest && e.target.closest('#rightContentDiv') &&
                e.target.closest('input,textarea,select,[contenteditable]')) lastInput = Date.now();
        }, true);
    });

    function paused() {
        return document.hidden || Date.now() - lastInput < TYPING || $('#globalView').is(':visible') ||
            $('.modal.show, .offcanvas.show, .dropdown-menu.show, .dt-button-collection').length > 0;
    }

    function stamp() {
        const title = $('.cp-topbar-title').first();
        if (!title.length) return;
        let el = $('#cpRefreshStamp');
        if (!el.length) {
            el = $('<small id="cpRefreshStamp" style="margin-left:10px;color:#64748b;font-size:0.75rem;' +
                'font-weight:500;white-space:nowrap;" title="This list refreshes by itself every 30 seconds"></small>')
                .insertAfter(title);
        }
        el.text('Updated ' + new Date().toLocaleTimeString());
    }

    function tickedKey(input) {
        return input.className + '|' + input.name + '|' + input.value;
    }

    function update(entry, data, status, xhr) {
        if (!active(entry) || paused()) return false;
        const next = JSON.stringify(data);
        if (data === 'Failed') return true;
        if (next === entry.previous) { stamp(); return true; }

        const tables = [];
        const isTable = node => $.fn.dataTable && $.fn.dataTable.isDataTable(node);
        $('#rightContentDiv table[id]').each(function () {
            if (!isTable(this)) return;
            const api = $(this).DataTable();
            tables.push({node: this, search: api.search(), order: api.order(), length: api.page.len(), page: api.page(),
                columns: api.columns().search().toArray(),
                heads: $(this).find('thead input').map(function () { return this.value; }).get()});
        });
        const ticked = new Set($('#rightContentDiv tbody input[type=checkbox]:checked').map(function () {
            return tickedKey(this);
        }).get());
        const quick = $('#jcQuickSearch,#sqQuickSearch,#siQuickSearch').map(function () {
            return {node: this, value: this.value};
        }).get();
        const focused = document.activeElement;
        const root = document.getElementById('rightContentDiv');
        const top = root.scrollTop;
        const y = window.scrollY;

        entry.render.call(this, data, status, xhr);
        entry.previous = next;

        for (const q of quick) if (q.node.isConnected) q.node.value = q.value;
        for (const saved of tables) {
            const node = document.getElementById(saved.node.id);
            if (!node || node === saved.node || !isTable(node)) continue;
            const api = $(node).DataTable();
            api.columns().every(function (i) { if (saved.columns[i]) this.search(saved.columns[i]); });
            $(node).find('thead input').each(function (i) { if (saved.heads[i]) this.value = saved.heads[i]; });
            api.search(saved.search).order(saved.order).page.len(saved.length).draw(false);
            if (saved.page > 0) api.page(Math.min(saved.page, Math.max(0, api.page.info().pages - 1))).draw('page');
            // The table's own search box is rebuilt too: give the cursor back.
            if (focused && !focused.isConnected && focused.getAttribute('aria-controls') === node.id) {
                $(api.table().container()).find('input[type=search]').first().trigger('focus');
            }
        }
        if (ticked.size) {
            $('#rightContentDiv tbody input[type=checkbox]').each(function () {
                if (ticked.has(tickedKey(this))) this.checked = true;
            });
        }
        root.scrollTop = top;
        window.scrollTo(window.scrollX, y);
        stamp();
        return true;
    }

    function tick() {
        if (!marker || !marker.isConnected) {
            lists.clear();
            $('#cpRefreshStamp').text('');
            return;
        }
        if (running || paused()) return;
        for (const entry of lists.values()) {
            if (Date.now() < entry.due) continue;
            entry.due = Date.now() + INTERVAL;
            running = true;
            // One at a time, so the user's own clicks always have a free connection.
            $.ajax(entry.request).done(function (data, status, xhr) {
                // Read while the user was typing: throw it away and ask again shortly.
                if (!update.call(this, entry, data, status, xhr)) entry.due = Date.now() + TYPING;
            }).always(function () { running = false; });
            break;
        }
    }
    setInterval(tick, 2000);
    document.addEventListener('visibilitychange', tick);

    // A failed search used to leave "Loading..." on the screen for ever.
    $(document).ajaxError(function (e, xhr, options, error) {
        if (error === 'abort' || xhr.status === 401 || !readKey(options.url, options.data)) return;
        toastr.error('The list could not be loaded. Please search again.');
        $('#rightContentDiv').find('.spinner-border, .fa-spinner').parent()
            .text('The list could not be loaded. Please search again.');
    });

    /** Re-read every list on the screen now (used after closing the job card window). */
    window.cpRefreshNow = function () {
        lists.forEach(function (entry) { entry.due = 0; });
        lastInput = 0;
        tick();
    };

    // Keep the login alive while a tab is open, and say so plainly when it has ended:
    // work saved after the login ended used to be stored without a user name.
    function checkLogin() {
        if (!document.querySelector('.cp-layout-wrapper')) return;
        $.ajax({url: 'api/session_ping.php', dataType: 'json', cache: false, global: false, timeout: 15000})
            .done(function (res) {
                if (res && res.logged_in === false) window.cpSessionExpired();
                else if (res && loginChanged(res.login)) showLoginChanged(res.login);
                else $('#cpSessionExpired').remove();
            });
    }
    function loginBar(text, link) {
        $('#cpSessionExpired').remove();
        $('<div id="cpSessionExpired" role="alert" style="position:fixed;top:0;left:0;right:0;z-index:20000;' +
            'background:#b91c1c;color:#fff;text-align:center;padding:10px;font-weight:600;"></div>')
            .text(text + ' ').append($('<a href="index.php" style="color:#fff;text-decoration:underline;"></a>').text(link))
            .appendTo('body');
    }
    window.cpSessionExpired = function () {
        loginBar('Your login has ended. Nothing more will be saved until you sign in again.', 'Sign in');
    };

    // All tabs of a browser share one login. Signing in as someone else in another tab changes this
    // one too: its next screen has that user's options, and its saves are stored in their name.
    function loginChanged(login) {
        const mine = $('.cp-layout-wrapper').attr('data-login');
        return !!login && !!mine && login !== mine;
    }
    function showLoginChanged(login) {
        loginBar('This browser is now signed in as ' + decodeURIComponent(login).replace(/\|(.*)$/, ' ($1)') +
            '. Anything saved here is stored in that name.', 'Reload this page');
    }
    setInterval(checkLogin, 300000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) checkLogin(); });
    $(document).ajaxComplete(function (e, xhr) {
        if (!xhr || !document.querySelector('.cp-layout-wrapper')) return;
        const login = xhr.getResponseHeader('X-CP-Login');
        if (xhr.status === 401) checkLogin();
        else if (loginChanged(login)) showLoginChanged(login);
    });
})(jQuery);
