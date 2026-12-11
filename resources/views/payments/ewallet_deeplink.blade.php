@extends('layouts.app')

@section('content')
<div class="container invoice-page py-3">
    <div class="back-btn-wrap mb-4">
        <x-back-button :href="route('transactions.show', $transaction->id)" label="Kembali ke Detail" />
    </div>
    <div class="card p-4 text-center">
        <h4>Instruksi Pembayaran - {{ strtoupper($provider) }}</h4>
        <p>{{ $instruction }}</p>
        <p>Jika ingin mensimulasikan callback, tekan tombol di bawah.</p>
        <div class="d-flex justify-content-center gap-2 mt-3">
            @if(app()->environment(['local', 'testing']))
                <form method="POST" action="/payments/ewallet/webhook" class="d-inline">
                    @csrf
                    <input type="hidden" name="transaction_code" value="{{ $transaction->transaction_code }}" />
                    <input type="hidden" name="status" value="PAID" />
                    <button type="submit" class="btn btn-success">Simulasikan Pembayaran (PAID)</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
