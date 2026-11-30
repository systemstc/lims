<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PayU Payment Gateway Test</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white text-center py-3">
                        <h4 class="mb-0">PayU Payment Gateway Test</h4>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('wallet.payu.initiate') }}">
                            @csrf
                            <input type="hidden" name="customerId" value="{{ Session::get('customer_id') ?? 1 }}">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Amount (₹)</label>
                                <input type="number" name="amount" class="form-control" value="100" min="1" step="0.01" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100 py-2 fw-bold">Proceed to PayU</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
