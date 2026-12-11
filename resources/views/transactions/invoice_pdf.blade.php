<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Invoice {{ $transaction->transaction_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; margin: 24px; }
        .invoice-pdf-shell { border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; }
        .invoice-pdf-header { width: 100%; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px; }
        .invoice-pdf-header td { vertical-align: top; }
        .invoice-badge { border: 1px solid #10b981; background: #ecfdf5; color: #065f46; padding: 8px 12px; border-radius: 6px; font-size: 11px; text-align: right; }
        .invoice-pdf-details { margin-bottom: 16px; }
        .invoice-detail-title { display: block; margin-top: 12px; margin-bottom: 4px; }
        .invoice-pdf-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .invoice-pdf-th, .invoice-pdf-td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; }
        .invoice-pdf-th { background: #f8fafc; font-weight: bold; }
        .invoice-pdf-right { text-align: right; }
        .invoice-qr { width: 96px; height: 96px; }
    </style>
</head>
<body>
    <div class="invoice-pdf-shell">
        <table class="invoice-pdf-header">
            <tr>
                <td>
                    <h2 style="margin: 0 0 6px 0;">SM Sport Center — Invoice / E-Ticket</h2>
                    <div>No Invoice: <strong>{{ $transaction->transaction_code }}</strong></div>
                    <div>Kode Reservasi: <strong>{{ $reservation->code ?? '-' }}</strong></div>
                    <div>Status Pembayaran: <strong>{{ strtoupper((string) $transaction->status) }}</strong></div>
                </td>
                <td style="text-align: right;">
                    @if(!empty($qrUrl))
                        <img src="{{ $qrUrl }}" alt="QR" class="invoice-qr" />
                    @else
                        <div class="invoice-badge">
                            VERIFIKASI CHECK-IN<br />
                            <strong>{{ $transaction->transaction_code }}</strong>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="invoice-pdf-details">
            <strong>Data Pelanggan</strong>
            <div>{{ $reservation?->customer_name ?: ($user->name ?? ($transaction->description ?? '-')) }}</div>
            @if(!empty($user?->email))
                <div>{{ $user->email }}</div>
            @endif
            <div>{{ $reservation?->customer_phone ?: ($user->phone ?? '-') }}</div>

            <strong class="invoice-detail-title">Detail Reservasi</strong>
            <div>Lapangan: {{ $reservation?->field?->name ?? ($reservation?->field_name ?? '-') }}</div>
            <div>Tanggal: {{ optional($reservation?->reservation_date)->format('d M Y') ?? ($reservation?->date ?? '-') }}</div>
            <div>Jam: {{ optional($reservation?->start_time)->format('H:i') ?? '-' }} - {{ optional($reservation?->end_time)->format('H:i') ?? '-' }} WIB</div>
        </div>

        <table class="invoice-pdf-table">
            <thead>
                <tr>
                    <th class="invoice-pdf-th">Deskripsi</th>
                    <th class="invoice-pdf-th invoice-pdf-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="invoice-pdf-td">{{ $transaction->description ?: 'Biaya Lapangan' }}</td>
                    <td class="invoice-pdf-td invoice-pdf-right">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td class="invoice-pdf-td invoice-pdf-right"><strong>Total Bayar</strong></td>
                    <td class="invoice-pdf-td invoice-pdf-right"><strong>Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</body>
</html>
