@extends('pharmacy.layouts.app')

@section('title', 'Buat Voucher')

@section('content')
    <nav class="fg-crumb" aria-label="Breadcrumb">
        <a href="{{ route('pharmacy.vouchers.index') }}"><i class="bi bi-arrow-left"></i> Voucher</a>
        <span>/</span>
        <span>Buat Voucher</span>
    </nav>

    <div class="fg-page-head">
        <h1>Buat Voucher</h1>
        <p>Buat kode promo untuk customer {{ $pharmacy->pharmacy_name }}.</p>
    </div>

    @include('pharmacy.vouchers.form', ['action' => route('pharmacy.vouchers.store'), 'method' => 'POST'])
@endsection
