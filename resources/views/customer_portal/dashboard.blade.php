@extends('layouts.app_back')

@section('content')
<div class="container-xl wide-xl">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="nk-block-head nk-block-head-sm">
                <div class="nk-block-between g-3">
                    <div class="nk-block-head-content">
                        <h3 class="nk-block-title page-title">Welcome, {{ $customer->m07_name }}</h3>
                        <div class="nk-block-des text-soft">
                            <p>Customer Self-Service Portal &bull; Track registered samples, charges, and wallet balance.</p>
                        </div>
                    </div>
                    <div class="nk-block-head-content">
                        <div class="toggle-wrap nk-block-tools-toggle">
                            <ul class="nk-block-tools g-2">
                                <li>
                                    <a href="{{ route('customer.profile') }}" class="btn btn-outline-primary">
                                        <em class="icon ni ni-user"></em><span>My Profile</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('customer.logout') }}" class="btn btn-outline-danger">
                                        <em class="icon ni ni-signout"></em><span>Logout</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nk-block">
                <div class="row g-gs">
                    <div class="col-sm-6 col-lg-4">
                        <div class="card card-bordered">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title text-soft">Available Wallet Balance</h6>
                                    </div>
                                    <div class="card-tools">
                                        <em class="card-hint icon ni ni-wallet-alt text-success fs-4"></em>
                                    </div>
                                </div>
                                <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                                    <div class="nk-sale-data">
                                        <span class="amount text-success fw-bold" style="font-size: 1.75rem;">
                                            ₹{{ $wallet ? number_format($wallet->tr02_balance - $wallet->tr02_hold_amount, 2) : '0.00' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-lg-4">
                        <div class="card card-bordered">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title text-soft">Total Samples Registered</h6>
                                    </div>
                                    <div class="card-tools">
                                        <em class="card-hint icon ni ni-layers text-primary fs-4"></em>
                                    </div>
                                </div>
                                <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                                    <div class="nk-sale-data">
                                        <span class="amount text-primary fw-bold" style="font-size: 1.75rem;">
                                            {{ $samples->count() }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-12 col-lg-4">
                        <div class="card card-bordered">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title text-soft">Account Contact</h6>
                                    </div>
                                    <div class="card-tools">
                                        <em class="card-hint icon ni ni-mail text-info fs-4"></em>
                                    </div>
                                </div>
                                <div class="nk-sale-data">
                                    <div class="fw-semibold text-dark">{{ $customer->m07_email ?? '-' }}</div>
                                    <div class="small text-soft">{{ $customer->m07_phone ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nk-block nk-block-lg">
                <div class="card card-bordered card-preview">
                    <div class="card-inner">
                        <div class="card-title-group pb-3">
                            <div class="card-title">
                                <h5 class="title">My Samples</h5>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Reference ID</th>
                                        <th>Registered Date</th>
                                        <th>Status</th>
                                        <th class="text-end">Total Charges (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($samples as $sample)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $sample->tr04_reference_id }}</td>
                                        <td>{{ \Carbon\Carbon::parse($sample->created_at)->format('d M, Y') }}</td>
                                        <td>
                                            @if($sample->tr04_progress == 'REGISTERED')
                                                <span class="badge bg-success">{{ $sample->tr04_progress }}</span>
                                            @elseif($sample->tr04_progress == 'PENDING_PAYMENT')
                                                <span class="badge bg-warning text-dark">{{ $sample->tr04_progress }}</span>
                                            @else
                                                <span class="badge bg-info">{{ $sample->tr04_progress }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold">
                                            ₹{{ number_format($sample->tr04_total_charges + $sample->tr04_cgst + $sample->tr04_sgst + $sample->tr04_igst, 2) }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-soft py-4">No samples found.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
