<!-- Settings Page -->
<div class="max-w-3xl mx-auto space-y-6">
    <div class="mb-8">
        <h1 class="text-2xl font-bold">Settings</h1>
        <p class="text-muted-foreground mt-1">Manage your account and notification preferences</p>
    </div>
    
    <!-- Appearance -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title flex items-center gap-2">
                <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                </svg>
                Appearance
            </h3>
        </div>
        <div class="card-content space-y-4">
            <div class="form-group">
                <label class="label">Theme</label>
                <div class="flex gap-3">
                    <button type="button" onclick="SettingsPage.setTheme('light')" id="theme-light"
                        class="flex-1 p-4 rounded-lg border-2 border-border hover:border-primary transition-colors text-center">
                        <svg class="w-8 h-8 mx-auto mb-2 text-yellow-500" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.25a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0V3a.75.75 0 01.75-.75zM7.5 12a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM18.894 6.166a.75.75 0 00-1.06-1.06l-1.591 1.59a.75.75 0 101.06 1.061l1.591-1.59zM21.75 12a.75.75 0 01-.75.75h-2.25a.75.75 0 010-1.5H21a.75.75 0 01.75.75zM17.834 18.894a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 10-1.061 1.06l1.59 1.591zM12 18a.75.75 0 01.75.75V21a.75.75 0 01-1.5 0v-2.25A.75.75 0 0112 18zM7.758 17.303a.75.75 0 00-1.061-1.06l-1.591 1.59a.75.75 0 001.06 1.061l1.591-1.59zM6 12a.75.75 0 01-.75.75H3a.75.75 0 010-1.5h2.25A.75.75 0 016 12zM6.697 7.757a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 00-1.061 1.06l1.59 1.591z"/>
                        </svg>
                        <span class="text-sm font-medium">Light</span>
                    </button>
                    <button type="button" onclick="SettingsPage.setTheme('dark')" id="theme-dark"
                        class="flex-1 p-4 rounded-lg border-2 border-border hover:border-primary transition-colors text-center">
                        <svg class="w-8 h-8 mx-auto mb-2 text-indigo-500" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9.528 1.718a.75.75 0 01.162.819A8.97 8.97 0 009 6a9 9 0 009 9 8.97 8.97 0 003.463-.69.75.75 0 01.981.98 10.503 10.503 0 01-9.694 6.46c-5.799 0-10.5-4.701-10.5-10.5 0-4.368 2.667-8.112 6.46-9.694a.75.75 0 01.818.162z"/>
                        </svg>
                        <span class="text-sm font-medium">Dark</span>
                    </button>
                    <button type="button" onclick="SettingsPage.setTheme('system')" id="theme-system"
                        class="flex-1 p-4 rounded-lg border-2 border-border hover:border-primary transition-colors text-center">
                        <svg class="w-8 h-8 mx-auto mb-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-sm font-medium">System</span>
                    </button>
                </div>
            </div>
            
            <div class="form-group">
                <label class="label">Currency Symbol</label>
                <select id="currency-symbol" class="select w-40">
                    <option value="₹">₹ (INR)</option>
                    <option value="$">$ (USD)</option>
                    <option value="€">€ (EUR)</option>
                    <option value="£">£ (GBP)</option>
                    <option value="¥">¥ (JPY/CNY)</option>
                </select>
            </div>
        </div>
    </div>
    
    <!-- Telegram Notifications -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-500" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/>
                </svg>
                Telegram Notifications
            </h3>
            <p class="card-description">Get instant notifications on your Telegram</p>
        </div>
        <div class="card-content space-y-4">
            <div id="telegram-status" class="p-3 rounded-lg bg-muted/50">
                <div class="flex items-center gap-2">
                    <span id="telegram-indicator" class="w-2 h-2 rounded-full bg-slate-400"></span>
                    <span id="telegram-status-text" class="text-sm">Not configured</span>
                </div>
            </div>
            
            <div class="form-group">
                <label class="label">Bot Token</label>
                <input type="password" id="telegram-token" class="input font-mono" placeholder="123456:ABC-DEF...">
                <p class="form-hint">Get this from @BotFather on Telegram</p>
            </div>
            
            <div class="form-group">
                <label class="label">Chat ID</label>
                <input type="text" id="telegram-chat-id" class="input font-mono" placeholder="123456789">
                <p class="form-hint">Your numeric Telegram user ID or group chat ID</p>
            </div>
            
            <button type="button" onclick="SettingsPage.testTelegram()" id="test-telegram-btn" class="btn btn-outline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Test Connection
            </button>
        </div>
    </div>
    
    <!-- Notification Preferences -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title flex items-center gap-2">
                <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                Notification Preferences
            </h3>
        </div>
        <div class="card-content space-y-4">
            <label class="flex items-center justify-between p-3 rounded-lg bg-muted/30 cursor-pointer hover:bg-muted/50 transition-colors">
                <div>
                    <p class="font-medium">Transaction Alerts</p>
                    <p class="text-sm text-muted-foreground">Notify when a new transaction is added</p>
                </div>
                <input type="checkbox" id="notify-transaction" class="rounded">
            </label>
            
            <label class="flex items-center justify-between p-3 rounded-lg bg-muted/30 cursor-pointer hover:bg-muted/50 transition-colors">
                <div>
                    <p class="font-medium">Due Reminders</p>
                    <p class="text-sm text-muted-foreground">Remind about pending dues</p>
                </div>
                <input type="checkbox" id="notify-due" class="rounded">
            </label>
            
            <label class="flex items-center justify-between p-3 rounded-lg bg-muted/30 cursor-pointer hover:bg-muted/50 transition-colors">
                <div>
                    <p class="font-medium">Daily Summary</p>
                    <p class="text-sm text-muted-foreground">Get a daily summary of your transactions</p>
                </div>
                <input type="checkbox" id="notify-daily" class="rounded">
            </label>
            
            <div class="form-group">
                <label class="label">Remind about dues older than</label>
                <select id="due-days" class="select w-40">
                    <option value="3">3 days</option>
                    <option value="7">7 days</option>
                    <option value="14">14 days</option>
                    <option value="30">30 days</option>
                </select>
            </div>
        </div>
    </div>
    
    <!-- Security -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title flex items-center gap-2">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                Security
            </h3>
            <p class="card-description">Update your password to keep your account secure</p>
        </div>
        <div class="card-content space-y-4">
            <div class="form-group">
                <label class="label">Current Password</label>
                <input type="password" id="current-password" class="input" placeholder="••••••••">
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="form-group">
                    <label class="label">New Password</label>
                    <input type="password" id="new-password" class="input" placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label class="label">Confirm New Password</label>
                    <input type="password" id="confirm-password" class="input" placeholder="••••••••">
                </div>
            </div>
            
            <button type="button" onclick="SettingsPage.changePassword()" id="change-password-btn" class="btn btn-outline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                Update Password
            </button>
        </div>
    </div>
    
    <!-- Account Info -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title flex items-center gap-2">
                <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Account Information
            </h3>
        </div>
        <div class="card-content">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-muted-foreground">Username</p>
                    <p class="font-medium"><?= e($pageData['user']['username'] ?? 'admin') ?></p>
                </div>
                <div>
                    <p class="text-muted-foreground">Email</p>
                    <p class="font-medium"><?= e($pageData['user']['email'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-muted-foreground">Role</p>
                    <p class="font-medium capitalize"><?= e($pageData['user']['role'] ?? 'admin') ?></p>
                </div>
                <div>
                    <p class="text-muted-foreground">Member Since</p>
                    <p class="font-medium"><?= isset($pageData['user']['created_at']) ? formatDate($pageData['user']['created_at']) : '-' ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Save Button -->
    <div class="flex justify-end">
        <button type="button" onclick="SettingsPage.saveSettings()" id="save-settings-btn" class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Save Settings
        </button>
    </div>
</div>

<script>
// Initialize
$(() => SettingsPage.init());

const SettingsPage = {
    settings: {},
    
    async init() {
        console.log('SettingsPage initializing...');
        await this.loadSettings();
        this.updateThemeButtons();
    },
    
    async loadSettings() {
        try {
            const response = await API.get('/settings');
            if (response.success) {
                this.settings = response.data.settings;
                this.populateForm();
            }
        } catch (error) {
            console.error('Failed to load settings:', error);
        }
    },
    
    populateForm() {
        const s = this.settings;
        
        // Theme
        this.updateThemeButtons();
        
        // Currency
        $('#currency-symbol').val(s.currency_symbol || '₹');
        
        // Telegram
        if (s.telegram_configured) {
            $('#telegram-indicator').removeClass('bg-slate-400').addClass('bg-green-500');
            $('#telegram-status-text').text('Connected');
            $('#telegram-chat-id').val(s.telegram_chat_id || '');
        } else {
            $('#telegram-indicator').removeClass('bg-green-500').addClass('bg-slate-400');
            $('#telegram-status-text').text('Not configured');
        }
        
        // Notifications
        $('#notify-transaction').prop('checked', s.notify_on_transaction == 1);
        $('#notify-due').prop('checked', s.notify_on_due_reminder == 1);
        $('#notify-daily').prop('checked', s.notify_daily_summary == 1);
        $('#due-days').val(s.due_reminder_days || 7);
    },
    
    setTheme(theme) {
        this.settings.theme = theme;
        
        // Apply immediately
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        } else if (theme === 'light') {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            // System
            localStorage.removeItem('theme');
            if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
        
        this.updateThemeButtons();
    },
    
    updateThemeButtons() {
        const current = this.settings.theme || localStorage.getItem('theme') || 'system';
        
        ['light', 'dark', 'system'].forEach(t => {
            const btn = $(`#theme-${t}`);
            if (t === current) {
                btn.addClass('border-primary bg-primary/10');
            } else {
                btn.removeClass('border-primary bg-primary/10');
            }
        });
    },
    
    async testTelegram() {
        const token = $('#telegram-token').val();
        const chatId = $('#telegram-chat-id').val();
        
        if (!token || !chatId) {
            Toast.warning('Please enter both Bot Token and Chat ID');
            return;
        }
        
        const btn = $('#test-telegram-btn');
        btn.prop('disabled', true).html('<span class="spinner"></span> Testing...');
        
        try {
            const response = await API.post('/settings', {
                telegram_bot_token: token,
                telegram_chat_id: chatId
            });
            
            if (response.success) {
                if (response.data.telegram_test === false) {
                    Toast.error(response.data.telegram_error || 'Telegram test failed');
                } else {
                    Toast.success('Telegram connected! Check your Telegram for a test message.');
                    $('#telegram-indicator').removeClass('bg-slate-400').addClass('bg-green-500');
                    $('#telegram-status-text').text('Connected');
                }
            } else {
                Toast.error(response.message);
            }
        } catch (error) {
            Toast.error('Failed to test Telegram');
        } finally {
            btn.prop('disabled', false).html(`
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Test Connection
            `);
        }
    },
    
    async saveSettings() {
        const btn = $('#save-settings-btn');
        btn.prop('disabled', true).html('<span class="spinner"></span> Saving...');
        
        const data = {
            theme: this.settings.theme || 'system',
            currency_symbol: $('#currency-symbol').val(),
            notify_on_transaction: $('#notify-transaction').is(':checked'),
            notify_on_due_reminder: $('#notify-due').is(':checked'),
            notify_daily_summary: $('#notify-daily').is(':checked'),
            due_reminder_days: parseInt($('#due-days').val())
        };
        
        // Only include telegram if token entered
        const token = $('#telegram-token').val();
        if (token) {
            data.telegram_bot_token = token;
            data.telegram_chat_id = $('#telegram-chat-id').val();
        }
        
        try {
            const response = await API.post('/settings', data);
            
            if (response.success) {
                Toast.success('Settings saved successfully');
                this.settings = response.data.settings;
                
                // Update currency globally
                if (data.currency_symbol) {
                    APP.currency = data.currency_symbol;
                }
            } else {
                Toast.error(response.message);
            }
        } catch (error) {
            Toast.error('Failed to save settings');
        } finally {
            btn.prop('disabled', false).html(`
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Save Settings
            `);
        }
    },

    async changePassword() {
        const current = $('#current-password').val();
        const newPass = $('#new-password').val();
        const confirm = $('#confirm-password').val();
        
        if (!current || !newPass || !confirm) {
            Toast.warning('Please fill in all password fields');
            return;
        }
        
        if (newPass.length < 6) {
            Toast.warning('New password must be at least 6 characters long');
            return;
        }
        
        if (newPass !== confirm) {
            Toast.warning('Passwords do not match');
            return;
        }
        
        const btn = $('#change-password-btn');
        btn.prop('disabled', true).html('<span class="spinner"></span> Updating...');
        
        try {
            const response = await API.post('/settings/change-password', {
                current_password: current,
                new_password: newPass,
                confirm_password: confirm
            });
            
            if (response.success) {
                Toast.success('Password updated successfully');
                $('#current-password, #new-password, #confirm-password').val('');
            } else {
                Toast.error(response.message);
            }
        } catch (error) {
            Toast.error('Failed to update password');
        } finally {
            btn.prop('disabled', false).html(`
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                Update Password
            `);
        }
    }
};
</script>
