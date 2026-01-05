<!-- Dashboard Page -->
<div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card stat-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="stat-label">Total Due</p>
                    <p id="stat-total-due" class="stat-value text-destructive">₹0</p>
                </div>
                <div class="w-12 h-12 rounded-full bg-destructive/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-destructive" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-muted-foreground mt-2"><span id="stat-people-due">0</span> people owe you</p>
        </div>
        
        <div class="card stat-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="stat-label">Total Given</p>
                    <p id="stat-total-given" class="stat-value">₹0</p>
                </div>
                <div class="w-12 h-12 rounded-full bg-orange-500/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-muted-foreground mt-2">Lent + Paid</p>
        </div>
        
        <div class="card stat-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="stat-label">Total Received</p>
                    <p id="stat-total-received" class="stat-value stat-positive">₹0</p>
                </div>
                <div class="w-12 h-12 rounded-full bg-green-500/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-muted-foreground mt-2">Got Back + Received</p>
        </div>
        
        <div class="card stat-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="stat-label">This Month</p>
                    <p id="stat-this-month" class="stat-value">₹0</p>
                </div>
                <div class="w-12 h-12 rounded-full bg-blue-500/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-muted-foreground mt-2"><span id="stat-month-count">0</span> transactions</p>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Quick Add + Top Debtors -->
        <div class="space-y-6">
            <!-- Quick Add Transaction -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Quick Add</h3>
                    <p class="card-description">Add a new transaction quickly</p>
                </div>
                <div class="card-content">
                    <form id="quick-add-form" class="space-y-4">
                        <div class="form-group">
                            <label class="label">Person</label>
                            <select id="quick-person" class="select" required>
                                <option value="">Select person...</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="form-group">
                                <label class="label">Type</label>
                                <select id="quick-type" class="select" required>
                                    <option value="lent">Lent</option>
                                    <option value="received">Received</option>
                                    <option value="paid">Paid</option>
                                    <option value="got_paid">Got Paid</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="label">Amount</label>
                                <input type="number" id="quick-amount" class="input" placeholder="0.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="label">Date</label>
                            <input type="date" id="quick-date" class="input" required>
                        </div>
                        <button type="submit" id="quick-add-btn" class="btn btn-primary w-full">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Add Transaction
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Top Debtors -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Top Debtors</h3>
                    <p class="card-description">People who owe you money</p>
                </div>
                <div class="card-content">
                    <div id="top-debtors" class="space-y-3"></div>
                    <div id="top-debtors-empty" class="text-center py-6 text-muted-foreground hidden">
                        <p>No pending dues!</p>
                    </div>
                    <div id="top-debtors-loading" class="text-center py-6">
                        <span class="spinner"></span>
                        <p class="text-sm text-muted-foreground mt-2">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="lg:col-span-2">
            <div class="card h-full">
                <div class="card-header flex flex-row items-center justify-between">
                    <div>
                        <h3 class="card-title">Recent Transactions</h3>
                        <p class="card-description">Your latest activity</p>
                    </div>
                    <a href="<?= APP_URL ?>/transactions" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div class="card-content">
                    <div id="recent-transactions-loading" class="text-center py-8">
                        <span class="spinner"></span>
                        <p class="text-sm text-muted-foreground mt-2">Loading transactions...</p>
                    </div>
                    <div id="recent-transactions-table" class="table-container hidden">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Person</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Mode</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="recent-transactions-body"></tbody>
                        </table>
                    </div>
                    <div id="recent-transactions-empty" class="table-empty hidden">
                        <svg class="empty-state-icon mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <p class="text-muted-foreground">No transactions yet</p>
                        <button onclick="App.openTransactionModal()" class="btn btn-primary btn-sm mt-3">Add your first transaction</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.Dashboard = {
    init() {
        console.log('Dashboard initializing...');
        
        // Set today's date as default
        $('#quick-date').val(new Date().toISOString().split('T')[0]);
        
        // Load all data
        this.loadStats();
        this.loadRecentTransactions();
        this.loadPeopleForQuickAdd();
        
        // Setup quick add form
        $('#quick-add-form').off('submit').on('submit', (e) => {
            e.preventDefault();
            this.submitQuickAdd();
        });
    },

    loadStats() {
        console.log('Loading dashboard stats...');
        $.ajax({
            url: APP.url + '/api/dashboard',
            method: 'GET',
            dataType: 'json',
            xhrFields: { withCredentials: true },
            success: (response) => {
                if (response.success && response.data) {
                    const data = response.data;
                    $('#stat-total-due').text(data.totals.net_due_formatted || '₹0');
                    $('#stat-total-given').text(this.formatMoney(data.totals.lent + data.totals.paid));
                    $('#stat-total-received').text(this.formatMoney(data.totals.received + data.totals.got_paid));
                    $('#stat-this-month').text(data.this_month.out_formatted || '₹0');
                    $('#stat-people-due').text(data.people.with_due || 0);
                    $('#stat-month-count').text(data.this_month.count || 0);
                    this.renderTopDebtors(data.top_debtors || []);
                } else {
                    $('#top-debtors-loading').html('<p class="text-destructive">Failed to load</p>');
                }
            },
            error: () => $('#top-debtors-loading').html('<p class="text-destructive">Error loading data</p>')
        });
    },

    renderTopDebtors(debtors) {
        $('#top-debtors-loading').hide();
        if (!debtors || debtors.length === 0) {
            $('#top-debtors').hide();
            $('#top-debtors-empty').removeClass('hidden');
            return;
        }
        $('#top-debtors-empty').addClass('hidden');
        $('#top-debtors').show();
        let html = '';
        debtors.forEach(person => {
            html += `
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 hover:bg-muted transition-colors cursor-pointer"
                     onclick="App.navigate('${APP.url}/people?id=${person.id}')">
                    <div class="flex items-center gap-3">
                        <div class="avatar">${person.name.charAt(0).toUpperCase()}</div>
                        <div>
                            <p class="font-medium">${Utils.escapeHtml(person.name)}</p>
                            <p class="text-sm text-muted-foreground">${person.phone || 'No phone'}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-destructive">${person.balance_formatted}</p>
                        <span class="badge badge-destructive text-xs">Due</span>
                    </div>
                </div>
            `;
        });
        $('#top-debtors').html(html);
    },

    loadRecentTransactions() {
        $.ajax({
            url: APP.url + '/api/dashboard/recent',
            method: 'GET',
            data: { limit: 10 },
            dataType: 'json',
            xhrFields: { withCredentials: true },
            success: (response) => {
                $('#recent-transactions-loading').hide();
                if (response.success && response.data && response.data.transactions) {
                    this.renderTransactions(response.data.transactions);
                } else {
                    $('#recent-transactions-empty').removeClass('hidden');
                }
            },
            error: () => $('#recent-transactions-loading').html('<p class="text-destructive">Error loading transactions</p>')
        });
    },

    renderTransactions(transactions) {
        if (!transactions || transactions.length === 0) {
            $('#recent-transactions-table').addClass('hidden');
            $('#recent-transactions-empty').removeClass('hidden');
            return;
        }
        $('#recent-transactions-table').removeClass('hidden');
        $('#recent-transactions-empty').addClass('hidden');
        let html = '';
        transactions.forEach(tx => {
            const typeClass = (tx.type === 'lent' || tx.type === 'paid') ? 'text-destructive' : 'stat-positive';
            const typeSign = (tx.type === 'lent' || tx.type === 'paid') ? '-' : '+';
            const badgeClass = this.getBadgeClass(tx.type);
            html += `
                <tr>
                    <td class="whitespace-nowrap">${tx.date_formatted}</td>
                    <td>
                        <a href="${APP.url}/people?id=${tx.person_id}" class="font-medium hover:underline">
                            ${Utils.escapeHtml(tx.person_name)}
                        </a>
                    </td>
                    <td><span class="badge badge-${badgeClass}">${tx.type_info.label}</span></td>
                    <td class="font-medium ${typeClass}">${typeSign}${tx.amount_formatted}</td>
                    <td class="text-muted-foreground capitalize">${tx.payment_mode}</td>
                    <td class="text-right">
                        <button onclick="App.editTransaction(${tx.id})" class="btn btn-ghost btn-icon btn-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </button>
                    </td>
                </tr>
            `;
        });
        $('#recent-transactions-body').html(html);
    },

    getBadgeClass(type) {
        return { lent: 'destructive', received: 'success', paid: 'warning', got_paid: 'info' }[type] || 'secondary';
    },

    loadPeopleForQuickAdd() {
        $.ajax({
            url: APP.url + '/api/people',
            method: 'GET',
            data: { per_page: 100 },
            dataType: 'json',
            xhrFields: { withCredentials: true },
            success: (response) => {
                if (response.success && response.data && response.data.people) {
                    const select = $('#quick-person');
                    select.html('<option value="">Select person...</option>');
                    response.data.people.forEach(person => {
                        select.append('<option value="' + person.id + '">' + Utils.escapeHtml(person.name) + '</option>');
                    });
                }
            }
        });
    },

    submitQuickAdd() {
        const btn = $('#quick-add-btn');
        btn.prop('disabled', true).html('<span class="spinner"></span> Adding...');
        $.ajax({
            url: APP.url + '/api/transactions',
            method: 'POST',
            contentType: 'application/json',
            headers: { 'X-CSRF-Token': APP.csrfToken },
            xhrFields: { withCredentials: true },
            data: JSON.stringify({
                person_id: parseInt($('#quick-person').val()),
                type: $('#quick-type').val(),
                amount: parseFloat($('#quick-amount').val()),
                date: $('#quick-date').val(),
                payment_mode: 'cash'
            }),
            success: (response) => {
                if (response.success) {
                    Toast.success('Transaction added successfully');
                    $('#quick-add-form')[0].reset();
                    $('#quick-date').val(new Date().toISOString().split('T')[0]);
                    this.loadStats();
                    this.loadRecentTransactions();
                } else {
                    Toast.error(response.message || 'Failed to add transaction');
                }
            },
            error: () => Toast.error('Failed to add transaction'),
            complete: () => btn.prop('disabled', false).html('<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg> Add Transaction')
        });
    },

    formatMoney(amount) {
        return APP.currency + new Intl.NumberFormat('en-IN').format(amount || 0);
    }
};

// Initialize
$(() => Dashboard.init());
</script>
