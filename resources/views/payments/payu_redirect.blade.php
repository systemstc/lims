<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Redirecting to PayU...' }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #334155;
        }
        .payu-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 40px 30px;
            text-align: center;
            max-width: 460px;
            width: 90%;
        }
        .spinner {
            width: 54px;
            height: 54px;
            border: 5px solid #e2e8f0;
            border-top: 5px solid #22c55e;
            border-radius: 50%;
            animation: spin 0.9s cubic-bezier(0.5, 0.1, 0.4, 0.9) infinite;
            margin: 0 auto 24px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }
        p {
            font-size: 0.92rem;
            color: #64748b;
            line-height: 1.5;
            margin-bottom: 20px;
        }
        .amount-badge {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px 18px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 1.1rem;
            color: #15803d;
            margin-bottom: 20px;
        }
        .notice {
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .btn-manual {
            background: #22c55e;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 15px;
        }
        .btn-manual:hover {
            background: #16a34a;
        }
    </style>
</head>
<body>
    <div class="payu-card">
        <div class="spinner"></div>
        <h2>Connecting to PayU</h2>
        <p>Please wait while we redirect you to the secure payment gateway.</p>
        @if(isset($params['amount']))
            <div class="amount-badge">₹{{ number_format((float)$params['amount'], 2) }}</div>
        @endif
        <p class="notice">Please do not refresh or close this window.</p>

        <form id="payuRedirectForm" method="POST" action="{{ $action }}">
            @foreach($params as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <noscript>
                <p style="margin-top: 15px; color: #ef4444;">JavaScript is disabled in your browser.</p>
                <button type="submit" class="btn-manual">Click here to continue to PayU</button>
            </noscript>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var txnid = @json($params['txnid'] ?? '');
            var storageKey = txnid ? ('payu_submitted_' + txnid) : null;

            if (storageKey && sessionStorage.getItem(storageKey)) {
                history.back();
                return;
            }
            if (storageKey) {
                sessionStorage.setItem(storageKey, '1');
            }
            document.getElementById('payuRedirectForm').submit();
        });
    </script>
</body>
</html>
