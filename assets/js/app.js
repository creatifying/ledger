/**
 * Main Application
 * Daybook Application
 */

const App = {
    /**
     * Initialize application
     */
    init() {
        this.initDarkMode();
        this.initDropdowns();
        this.initKeyboardShortcuts();
        this.initSPA();
        Toast.init();
    },

    /**
     * SPA Navigation properties
     */
    isNavigating: false,
    navAbortController: null,

    /**
     * Initialize dark mode
     */
    initDarkMode() {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    },

    /**
     * Toggle dark mode
     */
    toggleDarkMode() {
        Utils.haptic('light');
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    },

    /**
     * Toggle sidebar (mobile)
     */
    toggleSidebar() {
        Utils.haptic('light');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('hidden');
    },

    /**
     * Initialize dropdowns
     */
    initDropdowns() {
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown-menu').forEach(menu => {
                    menu.classList.add('hidden');
                });
            }
        });
    },

    /**
     * Toggle dropdown
     */
    toggleDropdown(button) {
        Utils.haptic('light');
        const dropdown = button.closest('.dropdown');
        const menu = dropdown.querySelector('.dropdown-menu');

        // Close all other dropdowns
        document.querySelectorAll('.dropdown-menu').forEach(m => {
            if (m !== menu) m.classList.add('hidden');
        });

        menu.classList.toggle('hidden');
    },

    /**
     * Initialize keyboard shortcuts
     */
    initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Cmd/Ctrl + K for search
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('global-search')?.focus();
            }

            // Escape to close modals
            if (e.key === 'Escape') {
                document.querySelector('.dialog-overlay')?.remove();
                $('#modals-container').empty();
            }
        });
    },

    /**
     * Handle global search
     */
    handleGlobalSearch(event) {
        if (event.key === 'Enter') {
            const query = event.target.value.trim();
            if (query) {
                this.navigate(APP.url + '/people?search=' + encodeURIComponent(query));
            }
        }
    },

    /**
     * Initialize SPA Navigation
     */
    initSPA() {
        // Intercept link clicks
        $(document).on('click', 'a[href]', (e) => {
            const url = $(e.currentTarget).attr('href');

            // Only handle internal links that aren't API calls or exports
            if (url && url.startsWith(APP.url) && !url.includes('/api/') && !url.startsWith('#') && !$(e.currentTarget).attr('target')) {
                e.preventDefault();
                this.navigate(url);
            }
        });

        // Handle browser back/forward
        window.addEventListener('popstate', (e) => {
            this.navigate(window.location.href, false);
        });

        // Initial setup for the landing page
        this.reinitPageScripts(window.location.pathname);
    },

    /**
     * SPA Navigation
     */
    async navigate(url, pushState = true) {
        Utils.haptic('light');
        if (this.isNavigating) {
            this.navAbortController?.abort();
        }

        this.isNavigating = true;
        this.navAbortController = new AbortController();

        const loadingBar = $('#loading-bar');
        const mainContent = $('main');

        // Start loading bar
        loadingBar.removeClass('finish').addClass('loading');
        mainContent.addClass('page-loading');

        try {
            const response = await fetch(url + (url.includes('?') ? '&' : '?') + 'partial=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: this.navAbortController.signal
            });

            if (!response.ok) throw new Error('Navigation failed');

            const html = await response.text();
            const title = response.headers.get('X-Page-Title');

            // Update DOM
            mainContent.html(html).removeClass('page-loading').addClass('fade-in');
            if (title) document.title = title;

            // Update URL
            if (pushState) {
                history.pushState(null, '', url);
            }

            // Update Sidebar Active State
            this.updateSidebarActive(url);

            // Re-init scripts for the new page
            this.reinitPageScripts(url);

            // Scroll to top
            window.scrollTo(0, 0);

            // Finish loading bar
            loadingBar.addClass('finish').removeClass('loading');
            setTimeout(() => loadingBar.removeClass('finish'), 300);

            // Close sidebar on mobile after navigation
            if (window.innerWidth < 1024) {
                document.getElementById('sidebar').classList.remove('open');
                document.getElementById('sidebar-overlay').classList.add('hidden');
            }

        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Navigation error:', error);
                window.location.href = url; // Fallback to full reload
            }
        } finally {
            this.isNavigating = false;
            setTimeout(() => mainContent.removeClass('fade-in'), 300);
        }
    },

    /**
     * Update sidebar active state
     */
    updateSidebarActive(url) {
        $('.nav-item').removeClass('active');
        $('.nav-item').each(function () {
            if ($(this).attr('href') === url) {
                $(this).addClass('active');
            }
        });
    },

    /**
     * Re-initialize scripts for specific pages
     */
    reinitPageScripts(url) {
        const path = url.replace(APP.url, '').split('?')[0];

        if (path === '/dashboard' || path === '/') {
            if (typeof Dashboard !== 'undefined') Dashboard.init();
        } else if (path === '/people') {
            if (typeof PeoplePage !== 'undefined') PeoplePage.init();
        } else if (path === '/transactions') {
            if (typeof TransactionsPage !== 'undefined') TransactionsPage.init();
        } else if (path === '/reports') {
            if (typeof ReportsPage !== 'undefined') ReportsPage.init();
        } else if (path === '/settings') {
            if (typeof SettingsPage !== 'undefined') SettingsPage.init();
        }
    },

    /**
     * Logout
     */
    async logout() {
        try {
            await API.post('/auth/logout');
            window.location.href = APP.url + '/login';
        } catch (error) {
            window.location.href = APP.url + '/login';
        }
    },

    /**
     * Open add/edit person modal
     */
    async openPersonModal(personId = null) {
        Utils.haptic('medium');
        let person = null;

        if (personId) {
            try {
                const response = await API.get(`/people/${personId}`);
                if (response.success) {
                    person = response.data.person;
                }
            } catch (error) {
                Toast.error('Failed to load person');
                return;
            }
        }

        const modal = Components.createModal({
            id: 'person-form',
            title: person ? 'Edit Person' : 'Add Person',
            description: person ? 'Update person details' : 'Add a new person to your Daybook',
            content: `
                <form id="person-form-submit" class="space-y-4">
                    <div class="form-group">
                        <label class="label">Name *</label>
                        <input type="text" id="person-name" class="input" value="${person?.name || ''}" required placeholder="Enter name">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="label">Phone</label>
                            <input type="tel" id="person-phone" class="input" value="${person?.phone || ''}" placeholder="Phone number">
                        </div>
                        <div class="form-group">
                            <label class="label">Email</label>
                            <input type="email" id="person-email" class="input" value="${person?.email || ''}" placeholder="Email address">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="label">Address</label>
                        <input type="text" id="person-address" class="input" value="${person?.address || ''}" placeholder="Address">
                    </div>
                    <div class="form-group">
                        <label class="label">Notes</label>
                        <textarea id="person-notes" class="input" rows="2" placeholder="Any notes...">${person?.notes || ''}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn btn-outline" onclick="Components.closeModal('person-form')">Cancel</button>
                        <button type="submit" class="btn btn-primary">${person ? 'Update' : 'Add'} Person</button>
                    </div>
                </form>
            `
        });

        $('#modals-container').html(modal);
        $('#person-name').focus();

        $('#person-form-submit').on('submit', async (e) => {
            e.preventDefault();
            const btn = $(e.target).find('button[type="submit"]');
            btn.prop('disabled', true).html('<span class="spinner"></span> Saving...');

            const data = {
                name: $('#person-name').val(),
                phone: $('#person-phone').val(),
                email: $('#person-email').val(),
                address: $('#person-address').val(),
                notes: $('#person-notes').val()
            };

            try {
                const response = person
                    ? await API.put(`/people/${personId}`, data)
                    : await API.post('/people', data);

                if (response.success) {
                    Toast.success(person ? 'Person updated' : 'Person added');
                    Components.closeModal('person-form');

                    // Refresh page data
                    if (typeof PeoplePage !== 'undefined') PeoplePage.loadPeople();
                    if (typeof Dashboard !== 'undefined') Dashboard.loadStats();
                } else {
                    Toast.error(response.message);
                }
            } catch (error) {
                Toast.error('Failed to save person');
            } finally {
                btn.prop('disabled', false).text(person ? 'Update Person' : 'Add Person');
            }
        });
    },

    /**
     * Open add/edit transaction modal
     */
    async openTransactionModal(personId = null, transactionId = null) {
        Utils.haptic('medium');
        let transaction = null;
        let people = [];
        let categories = [];

        // Load people
        try {
            const response = await API.get('/people', { per_page: 100 });
            if (response.success) people = response.data.people;
        } catch (error) { }

        // Load categories
        try {
            const response = await API.get('/categories');
            if (response.success) categories = response.data.categories;
        } catch (error) { }

        // Load transaction if editing
        if (transactionId) {
            try {
                const response = await API.get(`/transactions/${transactionId}`);
                if (response.success) {
                    transaction = response.data.transaction;
                    personId = transaction.person_id;
                }
            } catch (error) {
                Toast.error('Failed to load transaction');
                return;
            }
        }

        const typeOptions = Object.entries(APP.transactionTypes).map(([key, val]) =>
            `<option value="${key}" ${transaction?.type === key ? 'selected' : ''}>${val.label} - ${val.description}</option>`
        ).join('');

        const modeOptions = Object.entries(APP.paymentModes).map(([key, val]) =>
            `<option value="${key}" ${(transaction?.payment_mode || 'cash') === key ? 'selected' : ''}>${val.label}</option>`
        ).join('');

        const personOptions = people.map(p =>
            `<option value="${p.id}" ${personId == p.id ? 'selected' : ''}>${Utils.escapeHtml(p.name)}</option>`
        ).join('');

        const categoryOptions = categories.map(c =>
            `<option value="${c.id}" ${transaction?.category_id == c.id ? 'selected' : ''}>${Utils.escapeHtml(c.name)}</option>`
        ).join('');

        const modal = Components.createModal({
            id: 'transaction-form',
            title: transaction ? 'Edit Transaction' : 'Add Transaction',
            content: `
                <form id="transaction-form-submit" class="space-y-4">
                    <div class="form-group">
                        <label class="label">Person *</label>
                        <select id="tx-person" class="select" required>
                            <option value="">Select person...</option>
                            ${personOptions}
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="label">Type *</label>
                            <select id="tx-type" class="select" required>${typeOptions}</select>
                        </div>
                        <div class="form-group">
                            <label class="label">Amount *</label>
                            <input type="number" id="tx-amount" class="input" step="0.01" min="0.01" 
                                value="${transaction?.amount || ''}" required placeholder="0.00">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="label">Date *</label>
                            <input type="date" id="tx-date" class="input" 
                                value="${transaction?.date || new Date().toISOString().split('T')[0]}" required>
                        </div>
                        <div class="form-group">
                            <label class="label">Payment Mode</label>
                            <select id="tx-mode" class="select">${modeOptions}</select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="label">Category</label>
                        <select id="tx-category" class="select">
                            <option value="">No category</option>
                            ${categoryOptions}
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="label">Notes</label>
                        <textarea id="tx-notes" class="input" rows="2" placeholder="Any notes...">${transaction?.notes || ''}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn btn-outline" onclick="Components.closeModal('transaction-form')">Cancel</button>
                        <button type="submit" class="btn btn-primary">${transaction ? 'Update' : 'Add'}</button>
                    </div>
                </form>
            `
        });

        $('#modals-container').html(modal);
        if (!personId) $('#tx-person').focus();
        else $('#tx-amount').focus();

        $('#transaction-form-submit').on('submit', async (e) => {
            e.preventDefault();
            const btn = $(e.target).find('button[type="submit"]');
            btn.prop('disabled', true).html('<span class="spinner"></span> Saving...');

            const data = {
                person_id: $('#tx-person').val(),
                type: $('#tx-type').val(),
                amount: parseFloat($('#tx-amount').val()),
                date: $('#tx-date').val(),
                payment_mode: $('#tx-mode').val(),
                category_id: $('#tx-category').val() || null,
                notes: $('#tx-notes').val()
            };

            try {
                const response = transaction
                    ? await API.put(`/transactions/${transactionId}`, data)
                    : await API.post('/transactions', data);

                if (response.success) {
                    Toast.success(transaction ? 'Transaction updated' : 'Transaction added');
                    Components.closeModal('transaction-form');

                    // Refresh page data
                    if (typeof TransactionsPage !== 'undefined') TransactionsPage.loadTransactions();
                    if (typeof PeoplePage !== 'undefined') PeoplePage.loadPeople();
                    if (typeof Dashboard !== 'undefined') {
                        Dashboard.loadStats();
                        Dashboard.loadRecentTransactions();
                    }
                } else {
                    Toast.error(response.message);
                }
            } catch (error) {
                Toast.error('Failed to save transaction');
            } finally {
                btn.prop('disabled', false).text(transaction ? 'Update' : 'Add');
            }
        });
    },

    /**
     * Edit transaction
     */
    editTransaction(id) {
        this.openTransactionModal(null, id);
    },

    /**
     * Export data
     */
    exportData(format) {
        window.location.href = APP.url + '/api/export/' + format;
    },

    /**
     * Open settings modal
     */
    openSettingsModal() {
        this.navigate(APP.url + '/settings');
    }
};

// Initialize on DOM ready
$(document).ready(() => App.init());

// Make available globally
window.App = App;
