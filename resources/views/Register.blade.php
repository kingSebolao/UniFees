<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniFees — Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { max-width: 480px; width: 100%; background: white; border-radius: 12px; padding: 40px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        h1 { font-size: 1.9rem; font-weight: 700; color: #333; text-align: center; margin-bottom: 4px; }
        .sub { color: #777; text-align: center; margin-bottom: 28px; font-size: 0.9rem; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .fg { margin-bottom: 18px; }
        .fg label { display: block; margin-bottom: 6px; font-weight: 500; color: #444; font-size: 0.88rem; }
        .iw { position: relative; }
        .iw .ic { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #aaa; font-size: 0.9rem; }
        .iw input, .iw select { width: 100%; padding: 11px 14px 11px 40px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 0.95rem; font-family: inherit; transition: border-color 0.3s; background: white; }
        .iw input:focus, .iw select:focus { outline: none; border-color: #007bff; box-shadow: 0 0 0 3px rgba(0,123,255,0.1); }
        .eye { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #aaa; }
        .btn { width: 100%; padding: 13px; background: #007bff; border: none; border-radius: 8px; color: white; font-size: 1rem; font-weight: 600; cursor: pointer; margin-top: 4px; transition: background 0.3s, transform 0.2s; }
        .btn:hover { background: #0056b3; transform: translateY(-1px); }
        .foot { text-align: center; margin-top: 22px; padding-top: 22px; border-top: 1px solid #eee; font-size: 0.9rem; }
        .foot a { color: #007bff; text-decoration: none; font-weight: 600; }
        .alert { padding: 13px 16px; border-radius: 8px; margin-bottom: 18px; display: flex; align-items: flex-start; gap: 10px; font-size: 0.88rem; }
        .alert-error { background: #fde8e8; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        @media(max-width:480px) { .row { grid-template-columns: 1fr; } }
    </style>
    </style>
</head>
<body>
<div class="card">
    <h1>Create Account</h1>
    <p class="sub">Register as a student at the University of Botswana</p>

    @if(session('success'))
        <div class="alert alert-info"><i class="fas fa-info-circle"></i> {{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <ul style="margin:0;padding-left:16px">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.submit') }}">
        @csrf

        <div class="fg">
            <label>Full Name</label>
            <div class="iw">
                <i class="fas fa-user ic"></i>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Thabo Khumalo" required>
            </div>
        </div>

        <div class="row">
            <div class="fg">
                <label>Student ID</label>
                <div class="iw">
                    <i class="fas fa-id-card ic"></i>
                    <input type="text" name="student_id" value="{{ old('student_id') }}" placeholder="e.g. 2023001" required>
                </div>
            </div>
            <div class="fg">
                <label>Phone <span style="color:#aaa;font-weight:400">(optional)</span></label>
                <div class="iw">
                    <i class="fas fa-phone ic"></i>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+267 7X XXX XXX">
                </div>
            </div>
        </div>

        <div class="fg">
            <label>Email Address</label>
            <div class="iw">
                <i class="fas fa-envelope ic"></i>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="your@email.com" required>
            </div>
        </div>



        <div class="row">
            <div class="fg">
                <label>Password</label>
                <div class="iw">
                    <i class="fas fa-lock ic"></i>
                    <input type="password" name="password" id="pwd" placeholder="Min 8 chars" required>
                    <i class="fas fa-eye eye" id="eyePwd"></i>
                </div>
            </div>
            <div class="fg">
                <label>Confirm Password</label>
                <div class="iw">
                    <i class="fas fa-lock ic"></i>
                    <input type="password" name="password_confirmation" id="pwdC" required>
                    <i class="fas fa-eye eye" id="eyePwdC"></i>
                </div>
            </div>
        </div>

        <button type="submit" class="btn">
            <i class="fas fa-user-plus" style="margin-right:8px"></i>Register
        </button>
    </form>

    <div class="foot">Already have an account? <a href="{{ route('login') }}">Sign in here</a></div>
</div>
<script>
    function togglePwd(eyeId, inputId) {
        document.getElementById(eyeId).addEventListener('click', function() {
            const i = document.getElementById(inputId);
            i.type = i.type === 'password' ? 'text' : 'password';
            this.classList.toggle('fa-eye'); this.classList.toggle('fa-eye-slash');
        });
    }
    togglePwd('eyePwd','pwd'); togglePwd('eyePwdC','pwdC');
</script>
</body>
</html>