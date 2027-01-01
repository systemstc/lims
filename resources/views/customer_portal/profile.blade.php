@extends('layouts.app_back')

@section('content')
<div class="container-xl wide-xl">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="nk-block-head nk-block-head-sm">
                <div class="nk-block-between g-3">
                    <div class="nk-block-head-content">
                        <h3 class="nk-block-title page-title">My Profile</h3>
                        <div class="nk-block-des text-soft">
                            <p>Manage your registered contact details and billing address.</p>
                        </div>
                    </div>
                    <div class="nk-block-head-content">
                        <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-light bg-white d-none d-sm-inline-flex">
                            <em class="icon ni ni-arrow-left"></em><span>Back to Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>

            @if (Session::has('success'))
                <div class="alert alert-success alert-icon">
                    <em class="icon ni ni-check-circle"></em> {{ Session::get('success') }}
                </div>
            @endif

            <div class="nk-block">
                <div class="card card-bordered">
                    <div class="card-inner">
                        <form action="{{ route('customer.profile.update') }}" method="POST">
                            @csrf
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Name <span class="text-danger">*</span></label>
                                        <input type="text" name="m07_name" class="form-control" value="{{ old('m07_name', $customer->m07_name) }}" required>
                                        @error('m07_name')<span class="text-danger small">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="text" class="form-control" value="{{ $customer->m07_email }}" readonly disabled>
                                        <div class="form-note">Email cannot be changed here. Contact support.</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Phone</label>
                                        <input type="text" class="form-control" value="{{ $customer->m07_phone }}" readonly disabled>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label">Address <span class="text-danger">*</span></label>
                                        <textarea name="m07_address" class="form-control" rows="3" required>{{ old('m07_address', $customer->m07_address) }}</textarea>
                                        @error('m07_address')<span class="text-danger small">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <em class="icon ni ni-save"></em><span>Save Changes</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
