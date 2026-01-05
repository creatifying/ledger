<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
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
    <style>
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
        }
    </style>
</head>
<body class="bg-background text-foreground antialiased">
    <div class="login-card space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-lg bg-primary text-primary-foreground mb-2">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold tracking-tight text-foreground"><?= APP_NAME ?></h1>
            <p class="text-muted-foreground">Personal Finance Ledger Management</p>
        </div>

        <div class="card p-6 shadow-lg">
            <div class="space-y-2 mb-6 text-center">
                <h2 class="text-2xl font-semibold tracking-tight">Welcome Back</h2>
                <p class="text-sm text-muted-foreground">Sign in to access your ledger</p>
            </div>
            
            <form id="login-form" class="space-y-4">
                <input type="hidden" name="_token" value="<?= $pageData['csrf_token'] ?>">
                
                <div class="space-y-2">
                    <label class="label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="input" placeholder="Enter your username" required autofocus>
                    <p class="form-error hidden" id="username-error"></p>
                </div>
                
                <div class="space-y-2">
                    <label class="label" for="password">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" class="input pr-10" placeholder="Enter your password" required>
                        <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground" onclick="togglePassword()">
                            <svg id="eye-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                    <p class="form-error hidden" id="password-error"></p>
                </div>
                
                <div class="flex items-center space-x-2">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary">
                    <label for="remember" class="text-sm font-medium leading-none cursor-pointer">Remember me for 30 days</label>
                </div>
                
                <button type="submit" id="submit-btn" class="btn btn-primary w-full h-11 text-base">
                    Sign In
                </button>
            </form>
        </div>
        
        <p class="text-center text-xs text-muted-foreground">Secure single-user ledger application</p>
        
        <p class="text-center text-xs text-muted-foreground pt-4">
            Created with ❤️ by <a href="https://creatifying.com" target="_blank" class="text-primary hover:underline font-medium">Creatifying</a>
        </p>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        const APP_URL = '<?= APP_URL ?>';
        
        // Check for theme
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
            }
        }
        
        $('#login-form').on('submit', function(e) {
            e.preventDefault();
            
            const btn = $('#submit-btn');
            const btnText = btn.text();
            btn.prop('disabled', true).html('<span class="spinner inline-block mr-2"></span> Signing in...');
            
            // Clear errors
            $('.form-error').addClass('hidden');
            $('.input').removeClass('input-error');
            
            $.ajax({
                url: APP_URL + '/api/auth/login',
                method: 'POST',
                contentType: 'application/json',
                headers: {
                    'X-CSRF-Token': $('input[name="_token"]').val()
                },
                xhrFields: {
                    withCredentials: true
                },
                data: JSON.stringify({
                    username: $('#username').val(),
                    password: $('#password').val(),
                    remember: $('#remember').is(':checked')
                }),
                success: function(response) {
                    if (response.success) {
                        window.location.href = APP_URL + '/dashboard';
                    } else {
                        $('#password').addClass('input-error');
                        $('#password-error').text(response.message || 'Invalid credentials').removeClass('hidden');
                        btn.prop('disabled', false).text(btnText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Login error:', error);
                    $('#password-error').text('Connection error. Please try again.').removeClass('hidden');
                    btn.prop('disabled', false).text(btnText);
                }
            });
        });
    </script>
</body>
</html>
