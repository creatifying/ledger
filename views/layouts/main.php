<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Daybook - Personal Finance & Daybook Management">
    <title><?= e($pageData['title']) ?> - <?= APP_NAME ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        border: 'hsl(var(--border))',
                        input: 'hsl(var(--input))',
                        ring: 'hsl(var(--ring))',
                        background: 'hsl(var(--background))',
                        foreground: 'hsl(var(--foreground))',
                        primary: { DEFAULT: 'hsl(var(--primary))', foreground: 'hsl(var(--primary-foreground))' },
                        secondary: { DEFAULT: 'hsl(var(--secondary))', foreground: 'hsl(var(--secondary-foreground))' },
                        destructive: { DEFAULT: 'hsl(var(--destructive))', foreground: 'hsl(var(--destructive-foreground))' },
                        muted: { DEFAULT: 'hsl(var(--muted))', foreground: 'hsl(var(--muted-foreground))' },
                        accent: { DEFAULT: 'hsl(var(--accent))', foreground: 'hsl(var(--accent-foreground))' },
                        card: { DEFAULT: 'hsl(var(--card))', foreground: 'hsl(var(--card-foreground))' },
                    },
                    borderRadius: { lg: 'var(--radius)', md: 'calc(var(--radius) - 2px)', sm: 'calc(var(--radius) - 4px)' }
                }
            }
        }
    </script>
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
    
    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        window.APP = {
            url: '<?= APP_URL ?>',
            csrfToken: '<?= $pageData['csrf_token'] ?>',
            user: <?= json_encode($pageData['user']) ?>,
            currency: '<?= APP_CURRENCY_SYMBOL ?>',
            transactionTypes: <?= json_encode(TRANSACTION_TYPES) ?>,
            paymentModes: <?= json_encode(PAYMENT_MODES) ?>
        };
    </script>
</head>
<body class="h-full bg-background text-foreground font-sans antialiased">
    <!-- SPA Loading Bar -->
    <div id="loading-bar" class="fixed top-0 left-0 right-0 h-1 bg-primary z-[9999] transition-all duration-300 opacity-0 transform -translate-x-full"></div>

    <?php if ($pageData['user']): ?>
        <div class="min-h-full flex">
            <!-- Sidebar -->
            <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="flex-1 flex flex-col min-h-screen lg:ml-64">
                <!-- Header -->
                <?php include VIEWS_PATH . '/partials/header.php'; ?>
                
                <!-- Page Content -->
                <main class="flex-1 p-4 lg:p-6">
                    <?php include $viewFile; ?>
                </main>
                
                <!-- Footer -->
                <footer class="p-4 text-center text-sm text-muted-foreground border-t border-border">
                    <p>Created with ❤️ by <a href="https://creatifying.com" target="_blank" class="text-primary hover:underline font-medium">Creatifying</a></p>
                </footer>
            </div>
        </div>
        
        <!-- Modals Container -->
        <div id="modals-container"></div>
        
        <!-- Mobile Floating Action Button -->
        <button onclick="App.openTransactionModal()" class="lg:hidden fixed bottom-6 right-6 w-14 h-14 rounded-full bg-primary text-primary-foreground shadow-lg flex items-center justify-center z-30 active:scale-95 transition-transform">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
        </button>

        <!-- Toast Container -->
        <div id="toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2"></div>
    <?php else: ?>
        <!-- Auth Pages (no sidebar) -->
        <?php include $viewFile; ?>
    <?php endif; ?>
    
    <!-- Additional Scripts -->
    <script src="<?= APP_URL ?>/assets/js/utils.js"></script>
    <script src="<?= APP_URL ?>/assets/js/api.js"></script>
    <script src="<?= APP_URL ?>/assets/js/components.js"></script>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
