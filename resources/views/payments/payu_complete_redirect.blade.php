<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Completing Payment...</title>
    <meta http-equiv="refresh" content="0;url={{ $redirectUrl }}">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f5f6fa;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            color: #364a63;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 36px 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            max-width: 420px;
            width: 90%;
        }
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #e5e9f2;
            border-top-color: #1ee0ac;
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
            margin: 0 auto 18px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        a {
            color: #6576ff;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="spinner"></div>
        <h3 style="margin: 0 0 8px;">Finalizing Payment</h3>
        <p style="margin: 0 0 16px; color: #8094ae; font-size: 14px;">
            Redirecting back to LIMS...
        </p>
        <a href="{{ $redirectUrl }}">Click here if not redirected automatically</a>
    </div>
    <script>
        window.location.replace(@json($redirectUrl));
    </script>
</body>
</html>
