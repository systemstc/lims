<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="{{ asset('frontAssets/textiles_logo_200.png') }}">
    <title>OTP Verification | Textile Testing LIMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; width: 100%; overflow: hidden; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .page-wrapper { width: 100vw; height: 100vh; display: flex; overflow: hidden; }
        .branding-section {
            flex: 1; width: 50%;
            background: linear-gradient(135deg, #0369a1 0%, #0284c7 35%, #2563eb 70%, #4338ca 100%);
            color: #ffffff; padding: 60px 70px;
            display: flex; flex-direction: column; justify-content: space-around;
            position: relative; overflow: hidden;
        }
        .bg-light-glow-1 {
            position: absolute; top: -100px; left: -100px; width: 450px; height: 450px;
            border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.35) 0%, transparent 65%);
            filter: blur(60px); pointer-events: none;
        }
        .bg-light-glow-2 {
            position: absolute; bottom: -80px; right: 10%; width: 500px; height: 500px;
            border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.28) 0%, transparent 70%);
            filter: blur(70px); pointer-events: none;
        }
        .wave-bg { position: absolute; bottom: 0; left: 0; width: 100%; height: 42%; pointer-events: none; opacity: 0.6; }
        .brand-top { position: relative; z-index: 2; }
        .logo-box {
            display: inline-flex; align-items: center; background: #ffffff;
            padding: 12px 20px; border-radius: 16px; box-shadow: 0 12px 30px rgba(0,0,0,0.15);
            margin-bottom: 24px; position: relative;
        }
        .logo-box img { height: 46px; width: auto; display: block; }
        .beta-badge {
            position: absolute; top: -8px; right: -8px; background: #f59e0b; color: #111827;
            font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 6px;
            letter-spacing: 0.5px; box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }
        .brand-title h2 { font-size: 32px; font-weight: 800; line-height: 1.15; letter-spacing: -0.5px; }
        .brand-title .sub-title { color: #bae6fd; }
        .brand-pill-divider { width: 56px; height: 4px; background: rgba(255,255,255,0.45); border-radius: 99px; margin-top: 16px; }
        .brand-mid { position: relative; z-index: 2; max-width: 460px; }
        .portal-pill {
            display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px;
            font-size: 11px; font-weight: 800; color: #ffffff; background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.28); border-radius: 9999px;
            letter-spacing: 0.8px; text-transform: uppercase; margin-bottom: 14px;
        }
        .brand-mid h3 { font-size: 24px; font-weight: 700; margin-bottom: 10px; }
        .brand-mid p { font-size: 15px; line-height: 1.65; color: rgba(255,255,255,0.88); }
        .brand-footer {
            position: relative; z-index: 2; display: flex; align-items: center; gap: 10px;
            font-size: 13px; color: rgba(255,255,255,0.8);
        }
        .brand-footer svg { width: 18px; height: 18px; flex-shrink: 0; }

        .login-section {
            flex: 1; width: 50%; background: #f8fafc;
            display: flex; align-items: center; justify-content: center;
            padding: 40px; position: relative; overflow-y: auto;
        }
        .card-container {
            position: relative; z-index: 2; width: 100%; max-width: 440px;
            background: #ffffff; border-radius: 20px; padding: 40px 38px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;
        }
        .form-header { margin-bottom: 24px; }
        .form-header h1 { font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 6px; letter-spacing: -0.4px; }
        .form-header p { font-size: 14px; color: #64748b; line-height: 1.5; }
        .alert-info-box {
            background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8;
            border-radius: 12px; padding: 12px 14px; font-size: 13px; margin-bottom: 18px;
        }
        .alert-box {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 12px; padding: 12px 14px; font-size: 13px; margin-bottom: 18px;
        }
        .alert-box ul { margin: 0; padding-left: 18px; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px; }
        .form-control {
            width: 100%; padding: 12px 14px; font-size: 18px; font-weight: 700; letter-spacing: 4px; text-align: center;
            font-family: inherit; color: #0f172a; background: #f8fafc; border: 1.5px solid #cbd5e1;
            border-radius: 12px; outline: none; transition: all 0.2s ease;
        }
        .form-control:focus {
            background: #ffffff; border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }
        .btn-submit {
            width: 100%; padding: 13px 20px; font-size: 15px; font-weight: 700;
            font-family: inherit; color: #ffffff; border: none; border-radius: 12px;
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%);
            cursor: pointer; transition: transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 12px 24px rgba(37, 99, 235, 0.32); }
        .form-footer {
            margin-top: 24px; padding-top: 18px; border-top: 1px solid #e2e8f0;
            display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #64748b;
        }
        .form-footer a { color: #2563eb; font-weight: 600; text-decoration: none; }
        .form-footer a:hover { text-decoration: underline; }

        @media (max-width: 960px) {
            html, body { overflow: auto; }
            .page-wrapper { flex-direction: column; height: auto; min-height: 100vh; }
            .branding-section, .login-section { width: 100%; flex: none; }
            .branding-section { padding: 36px 28px; }
            .login-section { padding: 32px 20px; }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="branding-section">
            <div class="bg-light-glow-1"></div>
            <div class="bg-light-glow-2"></div>
            <svg class="wave-bg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 400" preserveAspectRatio="none">
                <path fill="rgba(255, 255, 255, 0.35)" d="M0,224L60,202.7C120,181,240,139,360,149.3C480,160,600,224,720,234.7C840,245,960,203,1080,176C1200,149,1320,139,1380,133.3L1440,128L1440,400L1380,400C1320,400,1200,400,1080,400C960,400,840,400,720,400C600,400,480,400,360,400C240,400,120,400,60,400L0,400Z"></path>
            </svg>

            <div class="brand-top">
                <div class="logo-box">
                    <img src="{{ asset('frontAssets/logo_lg.png') }}" alt="Textiles Committee Logo">
                    <span class="beta-badge">BETA</span>
                </div>
                <div class="brand-title">
                    <h2>Laboratory Information</h2>
                    <h2 class="sub-title">Management System</h2>
                    <div class="brand-pill-divider"></div>
                </div>
            </div>

            <div class="brand-mid">
                <span class="portal-pill">TWO-STEP VERIFICATION</span>
                <h3>Verify Your Identity</h3>
                <p>Enter the 6-digit one-time password sent to your registered contact to access your customer dashboard.</p>
            </div>

            <div class="brand-footer">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <span>&copy; {{ date('Y') }} System Cell. Textiles Committee Laboratories.</span>
            </div>
        </div>

        <div class="login-section">
            <div class="card-container">
                <div class="form-header">
                    <h1>OTP Verification</h1>
                    <p>Please enter the 6-digit OTP to continue to your customer portal.</p>
                </div>

                @if (Session::has('info'))
                    <div class="alert-info-box">
                        {{ Session::get('info') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert-box">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('customer.otp.verify') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="otp" class="form-label">6-Digit OTP</label>
                        <input type="text" id="otp" name="otp" class="form-control" maxlength="6" required placeholder="••••••" autofocus>
                    </div>
                    <button type="submit" class="btn-submit">Verify &amp; Login</button>
                </form>

                <div class="form-footer">
                    <span>Wrong details?</span>
                    <a href="{{ route('customer.login') }}">&larr; Back to Customer Login</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
