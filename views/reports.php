<!-- Reports Page -->
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row gap-4 justify-between">
        <div>
            <h2 class="text-2xl font-bold">Reports & Analytics</h2>
            <p class="text-muted-foreground">View insights and export your data</p>
        </div>
        <div class="flex gap-2">
            <button onclick="ReportsPage.exportCSV()" class="btn btn-outline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Export CSV
            </button>
            <button onclick="ReportsPage.printReport()" class="btn btn-outline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print
            </button>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card card-content">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="form-group">
                <label class="label">Person</label>
                <select id="report-person" class="select">
                    <option value="">All People</option>
                </select>
            </div>
            <div class="form-group">
                <label class="label">Date From</label>
                <input type="date" id="report-date-from" class="input">
            </div>
            <div class="form-group">
                <label class="label">Date To</label>
                <input type="date" id="report-date-to" class="input">
            </div>
            <div class="form-group">
                <label class="label">&nbsp;</label>
                <button onclick="ReportsPage.generateReport()" class="btn btn-primary w-full">Generate Report</button>
            </div>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4" id="report-summary">
        <div class="card card-content text-center">
            <p class="text-sm text-muted-foreground">Total Given</p>
            <p class="text-2xl font-bold text-destructive" id="report-given">₹0</p>
        </div>
        <div class="card card-content text-center">
            <p class="text-sm text-muted-foreground">Total Received</p>
            <p class="text-2xl font-bold stat-positive" id="report-received">₹0</p>
        </div>
        <div class="card card-content text-center">
            <p class="text-sm text-muted-foreground">Net Balance</p>
            <p class="text-2xl font-bold" id="report-balance">₹0</p>
        </div>
        <div class="card card-content text-center">
            <p class="text-sm text-muted-foreground">Transactions</p>
            <p class="text-2xl font-bold" id="report-count">0</p>
        </div>
    </div>
    
    <!-- Breakdown by Type -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">By Transaction Type</h3>
            </div>
            <div class="card-content">
                <div id="type-breakdown" class="space-y-4">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500"></div>
                            <span>Lent</span>
                        </div>
                        <span class="font-semibold" id="type-lent">₹0</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-green-500"></div>
                            <span>Received</span>
                        </div>
                        <span class="font-semibold" id="type-received">₹0</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-orange-500"></div>
                            <span>Paid</span>
                        </div>
                        <span class="font-semibold" id="type-paid">₹0</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                            <span>Got Paid</span>
                        </div>
                        <span class="font-semibold" id="type-got-paid">₹0</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">By Payment Mode</h3>
            </div>
            <div class="card-content">
                <div id="mode-breakdown" class="space-y-4">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Transaction List -->
    <div class="card" id="report-printable">
        <div class="card-header">
            <h3 class="card-title">Transaction List</h3>
            <p class="card-description" id="report-period">All transactions</p>
        </div>
        <div class="table-container border-0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Person</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody id="report-transactions-body"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Initialize
$(() => ReportsPage.init());

const ReportsPage = {
    init() {
        console.log('ReportsPage initializing...');
        this.loadPeople();
        this.setDefaultDates();
        this.generateReport();
    },
    
    async loadPeople() {
        try {
            const response = await API.get('/people', { per_page: 100 });
            if (response.success) {
                const select = $('#report-person');
                response.data.people.forEach(p => {
                    select.append(`<option value="${p.id}">${Utils.escapeHtml(p.name)}</option>`);
                });
            }
        } catch (error) {}
    },
    
    setDefaultDates() {
        const now = new Date();
        const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
        const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        
        $('#report-date-from').val(firstDay.toISOString().split('T')[0]);
        $('#report-date-to').val(lastDay.toISOString().split('T')[0]);
    },
    
    async generateReport() {
        const params = {
            person_id: $('#report-person').val(),
            date_from: $('#report-date-from').val(),
            date_to: $('#report-date-to').val(),
            per_page: 200
        };
        
        try {
            const response = await API.get('/transactions', params);
            if (response.success) {
                this.renderReport(response.data);
            }
        } catch (error) {
            Toast.error('Failed to generate report');
        }
    },
    
    renderReport(data) {
        const { transactions, totals } = data;
        
        // Update summary
        $('#report-given').text(APP.currency + Utils.formatNumber(totals.lent + totals.paid));
        $('#report-received').text(APP.currency + Utils.formatNumber(totals.received + totals.got_paid));
        
        const balance = (totals.lent + totals.paid) - (totals.received + totals.got_paid);
        $('#report-balance').text((balance >= 0 ? '' : '-') + APP.currency + Utils.formatNumber(Math.abs(balance)));
        $('#report-balance').removeClass('text-destructive stat-positive').addClass(balance > 0 ? 'text-destructive' : 'stat-positive');
        
        $('#report-count').text(transactions.length);
        
        // Update type breakdown
        $('#type-lent').text(APP.currency + Utils.formatNumber(totals.lent));
        $('#type-received').text(APP.currency + Utils.formatNumber(totals.received));
        $('#type-paid').text(APP.currency + Utils.formatNumber(totals.paid));
        $('#type-got-paid').text(APP.currency + Utils.formatNumber(totals.got_paid));
        
        // Calculate mode breakdown
        const modeBreakdown = {};
        transactions.forEach(tx => {
            const mode = tx.payment_mode || 'cash';
            modeBreakdown[mode] = (modeBreakdown[mode] || 0) + parseFloat(tx.amount);
        });
        
        const modeColors = { cash: 'bg-green-500', upi: 'bg-purple-500', bank: 'bg-blue-500', card: 'bg-orange-500', other: 'bg-gray-500' };
        
        $('#mode-breakdown').html(Object.entries(modeBreakdown).map(([mode, amount]) => `
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full ${modeColors[mode] || 'bg-gray-500'}"></div>
                    <span class="capitalize">${mode}</span>
                </div>
                <span class="font-semibold">${APP.currency}${Utils.formatNumber(amount)}</span>
            </div>
        `).join('') || '<p class="text-muted-foreground">No data</p>');
        
        // Update period text
        const from = $('#report-date-from').val();
        const to = $('#report-date-to').val();
        if (from && to) {
            $('#report-period').text(`${Utils.formatDate(from)} - ${Utils.formatDate(to)}`);
        }
        
        // Render transactions
        const tbody = $('#report-transactions-body');
        if (transactions.length === 0) {
            tbody.html('<tr><td colspan="5" class="text-center text-muted-foreground py-8">No transactions found</td></tr>');
            return;
        }
        
        tbody.html(transactions.map(tx => `
            <tr>
                <td>${tx.date_formatted}</td>
                <td>${Utils.escapeHtml(tx.person_name)}</td>
                <td><span class="badge ${this.getTypeBadge(tx.type)}">${tx.type_info.label}</span></td>
                <td class="capitalize">${tx.payment_mode}</td>
                <td class="text-right font-medium ${tx.type_info.direction === 'out' ? 'text-destructive' : 'stat-positive'}">
                    ${tx.type_info.direction === 'out' ? '-' : '+'}${tx.amount_formatted}
                </td>
            </tr>
        `).join(''));
    },
    
    getTypeBadge(type) {
        return { lent: 'badge-destructive', received: 'badge-success', paid: 'badge-warning', got_paid: 'badge-info' }[type] || 'badge-secondary';
    },
    
    exportCSV() {
        const params = new URLSearchParams({
            person_id: $('#report-person').val() || '',
            date_from: $('#report-date-from').val() || '',
            date_to: $('#report-date-to').val() || ''
        });
        window.location.href = APP.url + '/api/export/csv?' + params.toString();
    },
    
    printReport() {
        window.print();
    }
};
</script>
