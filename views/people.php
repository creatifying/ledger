<!-- People Page -->
<div class="space-y-6">
    <!-- Header Actions -->
    <div class="flex flex-col sm:flex-row gap-4 justify-between">
        <div class="flex-1 max-w-md">
            <div class="relative">
                <input type="text" id="people-search" placeholder="Search people..." class="input pl-10 w-full">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>
        <div class="flex gap-2">
            <select id="people-sort" class="select w-40">
                <option value="name">Sort by Name</option>
                <option value="balance">Sort by Balance</option>
                <option value="created_at">Sort by Date Added</option>
            </select>
            <button onclick="App.openPersonModal()" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Person
            </button>
        </div>
    </div>
    
    <!-- People Grid -->
    <div id="people-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <!-- Populated by JS -->
    </div>
    
    <!-- Empty State -->
    <div id="people-empty" class="hidden">
        <div class="empty-state card">
            <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <h3 class="empty-state-title">No people added yet</h3>
            <p class="empty-state-description">Start by adding the people you transact with</p>
            <button onclick="App.openPersonModal()" class="btn btn-primary">Add your first person</button>
        </div>
    </div>
    
    <!-- Pagination -->
    <div id="people-pagination" class="flex justify-center"></div>
    
    <!-- Loading -->
    <div id="people-loading" class="flex justify-center py-12">
        <span class="spinner"></span>
    </div>
</div>

<!-- Person Detail Modal -->
<div id="person-detail-modal"></div>

<script>
// Initialize
$(() => PeoplePage.init());

const PeoplePage = {
    currentPage: 1,
    perPage: 15,
    searchTimeout: null,
    
    init() {
        console.log('PeoplePage initializing...');
        this.loadPeople();
        this.setupEventListeners();
        this.checkUrlParams();
    },
    
    setupEventListeners() {
        $('#people-search').off('input').on('input', (e) => {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.currentPage = 1;
                this.loadPeople();
            }, 300);
        });
        
        $('#people-sort').off('change').on('change', () => {
            this.loadPeople();
        });
    },
    
    checkUrlParams() {
        const params = new URLSearchParams(window.location.search);
        const personId = params.get('id');
        if (personId) {
            this.showPersonDetail(parseInt(personId));
        }
    },
    
    async loadPeople() {
        $('#people-loading').removeClass('hidden');
        $('#people-grid').addClass('opacity-50');
        
        try {
            const response = await API.get('/people', {
                search: $('#people-search').val(),
                sort: $('#people-sort').val(),
                page: this.currentPage,
                per_page: this.perPage
            });
            
            if (response.success) {
                this.renderPeople(response.data.people);
                this.renderPagination(response.data.pagination);
            }
        } catch (error) {
            Toast.error('Failed to load people');
        } finally {
            $('#people-loading').addClass('hidden');
            $('#people-grid').removeClass('opacity-50');
        }
    },
    
    renderPeople(people) {
        const grid = $('#people-grid');
        const emptyState = $('#people-empty');
        
        if (!people || people.length === 0) {
            grid.addClass('hidden');
            emptyState.removeClass('hidden');
            return;
        }
        
        grid.removeClass('hidden');
        emptyState.addClass('hidden');
        
        grid.html(people.map(person => `
            <div class="card hover:shadow-lg transition-shadow cursor-pointer" onclick="PeoplePage.showPersonDetail(${person.id})">
                <div class="card-content">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="avatar avatar-lg bg-gradient-to-br from-primary to-primary/70">
                                ${person.name.charAt(0).toUpperCase()}
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg">${Utils.escapeHtml(person.name)}</h3>
                                <p class="text-sm text-muted-foreground">${person.phone || 'No phone'}</p>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button onclick="event.stopPropagation(); App.toggleDropdown(this)" class="btn btn-ghost btn-icon btn-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
                                </svg>
                            </button>
                            <div class="dropdown-menu hidden">
                                <button class="dropdown-item" onclick="event.stopPropagation(); App.openPersonModal(${person.id})">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </button>
                                <button class="dropdown-item" onclick="event.stopPropagation(); App.openTransactionModal(${person.id})">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Add Transaction
                                </button>
                                <div class="dropdown-separator"></div>
                                <button class="dropdown-item text-destructive" onclick="event.stopPropagation(); PeoplePage.deletePerson(${person.id}, '${Utils.escapeHtml(person.name)}')">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 text-sm mb-4">
                        <div>
                            <p class="text-muted-foreground">Given</p>
                            <p class="font-medium">${APP.currency}${Utils.formatNumber(person.total_lent + person.total_paid)}</p>
                        </div>
                        <div>
                            <p class="text-muted-foreground">Received</p>
                            <p class="font-medium">${APP.currency}${Utils.formatNumber(person.total_received + person.total_got_paid)}</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between pt-4 border-t border-border">
                        <div>
                            <span class="badge ${this.getBalanceBadgeClass(person.balance_status.status)}">
                                ${person.balance_status.label}
                            </span>
                        </div>
                        <p class="font-bold text-lg ${this.getBalanceColorClass(person.balance)}">
                            ${person.balance >= 0 ? '' : '-'}${person.balance_formatted.replace('-', '')}
                        </p>
                    </div>
                </div>
            </div>
        `).join(''));
    },
    
    getBalanceBadgeClass(status) {
        const classes = { due: 'badge-destructive', advance: 'badge-success', settled: 'badge-secondary' };
        return classes[status] || 'badge-secondary';
    },
    
    getBalanceColorClass(balance) {
        if (balance > 0) return 'text-destructive';
        if (balance < 0) return 'stat-positive';
        return 'text-muted-foreground';
    },
    
    renderPagination(pagination) {
        const container = $('#people-pagination');
        
        if (pagination.total_pages <= 1) {
            container.empty();
            return;
        }
        
        let html = '<div class="pagination">';
        
        html += `<button class="pagination-btn" ${!pagination.has_prev ? 'disabled' : ''} onclick="PeoplePage.goToPage(${pagination.prev_page})">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </button>`;
        
        for (let i = 1; i <= pagination.total_pages; i++) {
            if (i === 1 || i === pagination.total_pages || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                html += `<button class="pagination-btn ${i === pagination.current_page ? 'active' : ''}" onclick="PeoplePage.goToPage(${i})">${i}</button>`;
            } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                html += '<span class="px-2">...</span>';
            }
        }
        
        html += `<button class="pagination-btn" ${!pagination.has_next ? 'disabled' : ''} onclick="PeoplePage.goToPage(${pagination.next_page})">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>`;
        
        html += '</div>';
        container.html(html);
    },
    
    goToPage(page) {
        this.currentPage = page;
        this.loadPeople();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    
    async showPersonDetail(personId) {
        try {
            const [personRes, txRes] = await Promise.all([
                API.get(`/people/${personId}`),
                API.get(`/people/${personId}/transactions`, { per_page: 20 })
            ]);
            
            if (personRes.success) {
                this.openDetailModal(personRes.data.person, txRes.data?.transactions || []);
            }
        } catch (error) {
            Toast.error('Failed to load person details');
        }
    },
    
    openDetailModal(person, transactions) {
        const modal = Components.createModal({
            id: 'person-detail',
            title: person.name,
            size: 'lg',
            content: this.getDetailContent(person, transactions)
        });
        
        $('#person-detail-modal').html(modal);
    },
    
    getDetailContent(person, transactions) {
        return `
            <div class="space-y-6">
                <!-- Stats -->
                <div class="grid grid-cols-3 gap-4">
                    <div class="text-center p-4 rounded-lg bg-muted/50">
                        <p class="text-2xl font-bold">${APP.currency}${Utils.formatNumber(person.total_lent + person.total_paid)}</p>
                        <p class="text-sm text-muted-foreground">Total Given</p>
                    </div>
                    <div class="text-center p-4 rounded-lg bg-muted/50">
                        <p class="text-2xl font-bold">${APP.currency}${Utils.formatNumber(person.total_received + person.total_got_paid)}</p>
                        <p class="text-sm text-muted-foreground">Total Received</p>
                    </div>
                    <div class="text-center p-4 rounded-lg ${person.balance > 0 ? 'bg-red-50 dark:bg-red-950' : person.balance < 0 ? 'bg-green-50 dark:bg-green-950' : 'bg-muted/50'}">
                        <p class="text-2xl font-bold ${person.balance > 0 ? 'text-destructive' : person.balance < 0 ? 'stat-positive' : ''}">${person.balance_formatted}</p>
                        <p class="text-sm text-muted-foreground">${person.balance_status.label}</p>
                    </div>
                </div>
                
                <!-- Info -->
                ${person.phone || person.email || person.notes ? `
                <div class="space-y-2 text-sm">
                    ${person.phone ? `<p><span class="text-muted-foreground">Phone:</span> ${person.phone}</p>` : ''}
                    ${person.email ? `<p><span class="text-muted-foreground">Email:</span> ${person.email}</p>` : ''}
                    ${person.notes ? `<p><span class="text-muted-foreground">Notes:</span> ${Utils.escapeHtml(person.notes)}</p>` : ''}
                </div>
                ` : ''}
                
                <!-- Actions -->
                <div class="flex gap-2">
                    <button onclick="App.openTransactionModal(${person.id})" class="btn btn-primary flex-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Add Transaction
                    </button>
                    <button onclick="App.openPersonModal(${person.id})" class="btn btn-outline">Edit</button>
                </div>
                
                <!-- Transactions -->
                <div>
                    <h4 class="font-semibold mb-3">Transaction History</h4>
                    ${transactions.length > 0 ? `
                    <div class="space-y-2 max-h-64 overflow-y-auto">
                        ${transactions.map(tx => `
                            <div class="flex items-center justify-between p-3 rounded-lg bg-muted/30 hover:bg-muted/50">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center ${tx.type_info.direction === 'out' ? 'bg-red-100 text-red-600 dark:bg-red-900' : 'bg-green-100 text-green-600 dark:bg-green-900'}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${tx.type_info.direction === 'out' ? 'M5 10l7-7m0 0l7 7m-7-7v18' : 'M19 14l-7 7m0 0l-7-7m7 7V3'}"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium">${tx.type_info.label}</p>
                                        <p class="text-xs text-muted-foreground">${tx.date_formatted} · ${tx.payment_mode}</p>
                                    </div>
                                </div>
                                <p class="font-semibold ${tx.type_info.direction === 'out' ? 'text-destructive' : 'stat-positive'}">
                                    ${tx.type_info.direction === 'out' ? '-' : '+'}${tx.amount_formatted}
                                </p>
                            </div>
                        `).join('')}
                    </div>
                    ` : '<p class="text-center text-muted-foreground py-4">No transactions yet</p>'}
                </div>
            </div>
        `;
    },
    
    async deletePerson(id, name) {
        if (!confirm(`Are you sure you want to delete "${name}"?`)) return;
        
        try {
            const response = await API.delete(`/people/${id}`);
            if (response.success) {
                Toast.success(response.message);
                this.loadPeople();
            } else {
                Toast.error(response.message);
            }
        } catch (error) {
            Toast.error('Failed to delete person');
        }
    }
};
</script>
