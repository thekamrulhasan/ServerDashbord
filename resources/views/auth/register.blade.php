<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .register-box { width: 420px; }
        .card {
            border: none; border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,.3);
            background: rgba(30, 41, 59, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        .card-header { border: none; background: transparent; text-align: center; padding: 40px 30px 10px; }
        .card-body { padding: 20px 40px 40px; }
        .logo-icon {
            width: 70px; height: 70px; border-radius: 20px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.4);
        }
        .logo-icon i { font-size: 2rem; color: #fff; }
        .brand-text { font-size: 1.5rem; font-weight: 800; background: linear-gradient(135deg, #818cf8, #06b6d4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .brand-sub { color: #94a3b8; font-size: 0.85rem; margin-top: 4px; }
        .form-group label { color: #94a3b8; font-size: 0.8rem; font-weight: 500; }
        .form-control { background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 12px; color: #e2e8f0; padding: 12px 16px; transition: all 0.3s ease; }
        .form-control:focus { background: rgba(15, 23, 42, 0.8); border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15); color: #fff; }
        .input-group-text { background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 0 12px 12px 0 !important; color: #818cf8; }
        .btn-primary { background: linear-gradient(135deg, #6366f1, #8b5cf6); border: none; border-radius: 12px; padding: 12px; font-size: 1rem; font-weight: 600; box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35); transition: all 0.3s ease; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 35px rgba(99, 102, 241, 0.5); }
        .invalid-feedback { color: #f87171; font-size: 0.75rem; }
        .login-link { text-align: center; margin-top: 16px; }
        .login-link a { color: #818cf8; font-weight: 500; text-decoration: none; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .register-box { animation: fadeInUp 0.6s ease-out; }
    </style>
</head>
<body>
<div class="register-box">
    <div class="card">
        <div class="card-header">
            <div class="logo-icon"><i class="fas fa-rocket"></i></div>
            <div class="brand-text">DevOps Hub</div>
            <div class="brand-sub">Create your account</div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-group">
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               placeholder="John Doe" value="{{ old('name') }}" required autofocus>
                        <div class="input-group-append"><div class="input-group-text"><i class="fas fa-user"></i></div></div>
                        @error('name') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-group">
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               placeholder="you@example.com" value="{{ old('email') }}" required>
                        <div class="input-group-append"><div class="input-group-text"><i class="fas fa-envelope"></i></div></div>
                        @error('email') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                               placeholder="••••••••" required>
                        <div class="input-group-append"><div class="input-group-text"><i class="fas fa-lock"></i></div></div>
                        @error('password') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
                        <div class="input-group-append"><div class="input-group-text"><i class="fas fa-lock"></i></div></div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus mr-2"></i> Create Account
                </button>
            </form>
            <div class="login-link">
                <span style="color: #64748b;">Already have an account?</span>
                <a href="{{ route('login') }}">Sign in</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
