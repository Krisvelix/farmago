@extends('pharmacy.layouts.app')

@section('title', 'Edit Voucher ' . $voucher->code)

@section('content')
    <nav class="fg-crumb" aria-label="Breadcrumb">
        <a href="{{ route('pharmacy.vouchers.index') }}"><i class="bi bi-arrow-left"></i> Voucher</a>
        <span>/</span>
        <span>Edit {{ $voucher->code }}</span>
    </nav>

    <div class="fg-page-head">
        <h1>Edit Voucher</h1>
        <p>Perbarui pengaturan voucher {{ $voucher->code }}.</p>
    </div>

    @include('pharmacy.vouchers.form', ['action' => route('pharmacy.vouchers.update', $voucher), 'method' => 'PUT'])
@endsection
