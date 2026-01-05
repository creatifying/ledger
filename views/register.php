<!-- Register Page -->
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body class="min-h-full flex items-center justify-center bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white/10 backdrop-blur mb-4">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-white"><?= APP_NAME ?></h1>
            <p class="text-slate-400 mt-2">Create your account</p>
        </div>
        
        <!-- Register Card -->
        <div class="card backdrop-blur bg-white/95 dark:bg-slate-800/95">
            <div class="card-header text-center">
                <h2 class="card-title text-2xl">Get Started</h2>
                <p class="card-description">Create a new account</p>
            </div>
            <div class="card-content">
                <form id="register-form" class="space-y-4">
                    <input type="hidden" name="_token" value="<?= $pageData['csrf_token'] ?>">
                    
                    <div class="form-group">
                        <label class="label" for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="input" placeholder="Your full name">
                    </div>
                    
                    <div class="form-group">
                        <label class="label" for="username">Username *</label>
                        <input type="text" id="username" name="username" class="input" placeholder="Choose a username" required>
                        <p class="form-error hidden" id="username-error"></p>
                    </div>
                    
                    <div class="form-group">
                        <label class="label" for="email">Email *</label>
                        <input type="email" id="email" name="email" class="input" placeholder="your@email.com" required>
                        <p class="form-error hidden" id="email-error"></p>
                    </div>
                    
                    <div class="form-group">
                        <label class="label" for="password">Password *</label>
                        <input type="password" id="password" name="password" class="input" placeholder="Min 6 characters" required minlength="6">
                        <p class="form-error hidden" id="password-error"></p>
                    </div>
                    
                    <div class="form-group">
                        <label class="label" for="password_confirm">Confirm Password *</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="input" placeholder="Repeat password" required>
                        <p class="form-error hidden" id="password_confirm-error"></p>
                    </div>
                    
                    <button type="submit" id="register-btn" class="btn btn-primary w-full h-11 text-base">
                        Create Account
                    </button>
                </form>
                
                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-border"></div>
                    </div>
                    <div class="relative flex justify-center text-xs uppercase">
                        <span class="bg-card px-2 text-muted-foreground">Or</span>
                    </div>
                </div>
                
                <p class="text-center text-sm text-muted-foreground">
                    Already have an account?
                    <a href="<?= APP_URL ?>/login" class="font-medium text-primary hover:underline">Sign in</a>
                </p>
            </div>
        </div>
        
        <p class="text-center text-xs text-muted-foreground pt-4">
            Created with ❤️ by <a href="https://creatifying.com" target="_blank" class="text-white hover:underline font-medium">Creatifying</a>
        </p>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        const APP_URL = '<?= APP_URL ?>';
        
        $('#register-form').on('submit', async function(e) {
            e.preventDefault();
            
            const btn = $('#register-btn');
            btn.prop('disabled', true).html('<span class="spinner"></span> Creating account...');
            
            $('.form-error').addClass('hidden');
            $('.input').removeClass('input-error');
            
            try {
                const response = await fetch(APP_URL + '/api/auth/register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': $('input[name="_token"]').val()
                    },
                    body: JSON.stringify({
                        full_name: $('#full_name').val(),
                        username: $('#username').val(),
                        email: $('#email').val(),
                        password: $('#password').val(),
                        password_confirm: $('#password_confirm').val()
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    window.location.href = APP_URL + '/dashboard';
                } else {
                    if (data.errors) {
                        Object.keys(data.errors).forEach(field => {
                            $(`#${field}`).addClass('input-error');
                            $(`#${field}-error`).text(data.errors[field]).removeClass('hidden');
                        });
                    } else {
                        $('#email-error').text(data.message || 'Registration failed').removeClass('hidden');
                    }
                }
            } catch (error) {
                $('#email-error').text('An error occurred. Please try again.').removeClass('hidden');
            } finally {
                btn.prop('disabled', false).text('Create Account');
            }
        });
    </script>
</body>
</html>
