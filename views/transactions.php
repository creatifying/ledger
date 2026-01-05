<!-- Transactions Page -->
<div class="space-y-6">
    <!-- Filters -->
    <div class="card">
        <div class="card-content">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="lg:col-span-2">
                    <input type="text" id="tx-search" placeholder="Search transactions..." class="input w-full">
                </div>
                <select id="tx-type" class="select">
                    <option value="">All Types</option>
                    <option value="lent">Lent</option>
                    <option value="received">Received</option>
                    <option value="paid">Paid</option>
                    <option value="got_paid">Got Paid</option>
                </select>
                <input type="date" id="tx-date-from" class="input" placeholder="From date">
                <input type="date" id="tx-date-to" class="input" placeholder="To date">
            </div>
            <div class="flex flex-wrap gap-2 mt-4">
                <select id="tx-person" class="select w-40">
                    <option value="">All People</option>
                </select>
                <select id="tx-payment-mode" class="select w-36">
                    <option value="">All Modes</option>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank">Bank</option>
                    <option value="card">Card</option>
                </select>
                <button onclick="TransactionsPage.clearFilters()" class="btn btn-ghost btn-sm">Clear Filters</button>
                <div class="flex-1"></div>
                <button onclick="App.openTransactionModal()" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Transaction
                </button>
            </div>
        </div>
    </div>
    
    <!-- Summary -->
    <div id="tx-summary" class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card card-content py-3">
            <p class="text-sm text-muted-foreground">Lent</p>
            <p class="text-xl font-bold text-destructive" id="sum-lent">₹0</p>
        </div>
        <div class="card card-content py-3">
            <p class="text-sm text-muted-foreground">Received</p>
            <p class="text-xl font-bold stat-positive" id="sum-received">₹0</p>
        </div>
        <div class="card card-content py-3">
            <p class="text-sm text-muted-foreground">Paid</p>
            <p class="text-xl font-bold text-orange-500" id="sum-paid">₹0</p>
        </div>
        <div class="card card-content py-3">
            <p class="text-sm text-muted-foreground">Got Paid</p>
            <p class="text-xl font-bold text-blue-500" id="sum-got-paid">₹0</p>
        </div>
    </div>
    
    <!-- Table -->
    <div class="card">
        <div class="table-container border-0">
            <table class="table" id="transactions-table">
                <thead>
                    <tr>
                        <th class="w-10"><input type="checkbox" id="select-all" class="rounded"></th>
                        <th>Date</th>
                        <th>Person</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Category</th>
                        <th>Mode</th>
                        <th>Notes</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="transactions-body"></tbody>
            </table>
        </div>
        
        <div id="tx-empty" class="table-empty hidden">
            <svg class="empty-state-icon mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <p class="text-muted-foreground mb-3">No transactions found</p>
            <button onclick="App.openTransactionModal()" class="btn btn-primary btn-sm">Add Transaction</button>
        </div>
        
        <div id="tx-loading" class="py-8 text-center hidden">
            <span class="spinner"></span>
        </div>
    </div>
    
    <!-- Pagination -->
    <div id="tx-pagination" class="flex justify-center"></div>
</div>

<script>
// Initialize
$(() => TransactionsPage.init());

const TransactionsPage = {
    currentPage: 1,
    perPage: 15,
    searchTimeout: null,
    
    init() {
        console.log('TransactionsPage initializing...');
        this.loadPeople();
        this.loadTransactions();
        this.setupEventListeners();
    },
    
    setupEventListeners() {
        $('#tx-search').off('input').on('input', () => this.debounceLoad());
        $('#tx-type, #tx-person, #tx-payment-mode').off('change').on('change', () => this.loadTransactions());
        $('#tx-date-from, #tx-date-to').off('change').on('change', () => this.loadTransactions());
        
        $('#select-all').off('change').on('change', function() {
            $('input[name="tx-select"]').prop('checked', $(this).is(':checked'));
        });
    },
    
    debounceLoad() {
        clearTimeout(this.searchTimeout);
        this.searchTimeout = setTimeout(() => {
            this.currentPage = 1;
            this.loadTransactions();
        }, 300);
    },
    
    async loadPeople() {
        try {
            const response = await API.get('/people', { per_page: 100 });
            if (response.success) {
                const select = $('#tx-person');
                response.data.people.forEach(p => {
                    select.append(`<option value="${p.id}">${Utils.escapeHtml(p.name)}</option>`);
                });
            }
        } catch (error) {}
    },
    
    async loadTransactions() {
        $('#tx-loading').removeClass('hidden');
        $('#transactions-table, #tx-empty').addClass('hidden');
        
        try {
            const params = {
                search: $('#tx-search').val(),
                type: $('#tx-type').val(),
                person_id: $('#tx-person').val(),
                payment_mode: $('#tx-payment-mode').val(),
                date_from: $('#tx-date-from').val(),
                date_to: $('#tx-date-to').val(),
                page: this.currentPage,
                per_page: this.perPage
            };
            
            const response = await API.get('/transactions', params);
            
            if (response.success) {
                this.renderTransactions(response.data.transactions);
                this.renderPagination(response.data.pagination);
                this.updateSummary(response.data.totals);
            }
        } catch (error) {
            Toast.error('Failed to load transactions');
        } finally {
            $('#tx-loading').addClass('hidden');
        }
    },
    
    renderTransactions(transactions) {
        const tbody = $('#transactions-body');
        const table = $('#transactions-table');
        const empty = $('#tx-empty');
        
        if (!transactions || transactions.length === 0) {
            table.addClass('hidden');
            empty.removeClass('hidden');
            return;
        }
        
        table.removeClass('hidden');
        empty.addClass('hidden');
        
        tbody.html(transactions.map(tx => `
            <tr>
                <td><input type="checkbox" name="tx-select" value="${tx.id}" class="rounded"></td>
                <td class="whitespace-nowrap">${tx.date_formatted}</td>
                <td>
                    <a href="${APP.url}/people?id=${tx.person_id}" class="font-medium hover:underline">
                        ${Utils.escapeHtml(tx.person_name)}
                    </a>
                </td>
                <td><span class="badge ${this.getTypeBadge(tx.type)}">${tx.type_info.label}</span></td>
                <td class="font-semibold ${tx.type_info.direction === 'out' ? 'text-destructive' : 'stat-positive'}">
                    ${tx.type_info.direction === 'out' ? '-' : '+'}${tx.amount_formatted}
                </td>
                <td>
                    ${tx.category_name ? `<span class="text-sm" style="color: ${tx.category_color}">${tx.category_name}</span>` : '-'}
                </td>
                <td class="capitalize text-muted-foreground">${tx.payment_mode}</td>
                <td class="max-w-32 truncate text-muted-foreground" title="${Utils.escapeHtml(tx.notes || '')}">${tx.notes || '-'}</td>
                <td class="text-right whitespace-nowrap">
                    <button onclick="App.editTransaction(${tx.id})" class="btn btn-ghost btn-icon btn-sm" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                    <button onclick="TransactionsPage.deleteTransaction(${tx.id})" class="btn btn-ghost btn-icon btn-sm text-destructive" title="Delete">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </td>
            </tr>
        `).join(''));
    },
    
    getTypeBadge(type) {
        const badges = { lent: 'badge-destructive', received: 'badge-success', paid: 'badge-warning', got_paid: 'badge-info' };
        return badges[type] || 'badge-secondary';
    },
    
    updateSummary(totals) {
        $('#sum-lent').text(APP.currency + Utils.formatNumber(totals.lent));
        $('#sum-received').text(APP.currency + Utils.formatNumber(totals.received));
        $('#sum-paid').text(APP.currency + Utils.formatNumber(totals.paid));
        $('#sum-got-paid').text(APP.currency + Utils.formatNumber(totals.got_paid));
    },
    
    renderPagination(pagination) {
        const container = $('#tx-pagination');
        if (pagination.total_pages <= 1) { container.empty(); return; }
        
        let html = '<div class="pagination">';
        html += `<button class="pagination-btn" ${!pagination.has_prev ? 'disabled' : ''} onclick="TransactionsPage.goToPage(${pagination.prev_page})">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </button>`;
        
        for (let i = 1; i <= pagination.total_pages; i++) {
            if (i === 1 || i === pagination.total_pages || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                html += `<button class="pagination-btn ${i === pagination.current_page ? 'active' : ''}" onclick="TransactionsPage.goToPage(${i})">${i}</button>`;
            } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                html += '<span class="px-2">...</span>';
            }
        }
        
        html += `<button class="pagination-btn" ${!pagination.has_next ? 'disabled' : ''} onclick="TransactionsPage.goToPage(${pagination.next_page})">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>`;
        html += '</div>';
        container.html(html);
    },
    
    goToPage(page) {
        this.currentPage = page;
        this.loadTransactions();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    
    clearFilters() {
        $('#tx-search, #tx-date-from, #tx-date-to').val('');
        $('#tx-type, #tx-person, #tx-payment-mode').val('');
        this.currentPage = 1;
        this.loadTransactions();
    },
    
    async deleteTransaction(id) {
        if (!confirm('Are you sure you want to delete this transaction?')) return;
        
        try {
            const response = await API.delete(`/transactions/${id}`);
            if (response.success) {
                Toast.success('Transaction deleted');
                this.loadTransactions();
            } else {
                Toast.error(response.message);
            }
        } catch (error) {
            Toast.error('Failed to delete transaction');
        }
    }
};
</script>
