<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan - {{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}</title>
    <style>
        @page {
            margin: 15mm 13mm 16mm 13mm;
        }

        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #1E293B;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1E3A2F;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .header-table td {
            vertical-align: top;
            padding-bottom: 10px;
        }

        .brand-box {
            display: inline-block;
            background-color: #059669;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 11pt;
            padding: 6px 8px;
            border-radius: 5px;
            margin-right: 8px;
            vertical-align: middle;
        }

        .venue-name {
            font-size: 14pt;
            font-weight: bold;
            color: #1E3A2F;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .venue-meta {
            font-size: 8pt;
            color: #475569;
            margin: 0;
        }

        .report-title-box {
            text-align: right;
        }

        .report-badge {
            display: inline-block;
            background-color: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
            font-size: 8pt;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 5px;
        }

        .report-heading {
            font-size: 12pt;
            font-weight: bold;
            color: #0F172A;
            margin: 0 0 2px 0;
        }

        .report-period {
            font-size: 8.5pt;
            color: #334155;
            margin: 0;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }

        .kpi-cell {
            width: 33.33%;
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 9px 11px;
            vertical-align: top;
        }

        .kpi-cell-highlight {
            background-color: #ECFDF5;
            border: 1px solid #6EE7B7;
        }

        .kpi-label {
            font-size: 7.2pt;
            font-weight: bold;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0 0 3px 0;
        }

        .kpi-value {
            font-size: 12pt;
            font-weight: bold;
            color: #0F172A;
            margin: 0;
        }

        .kpi-cell-highlight .kpi-label {
            color: #047857;
        }

        .kpi-cell-highlight .kpi-value {
            color: #1E3A2F;
        }

        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1E3A2F;
            margin: 0 0 7px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 14px;
        }

        .data-table th {
            background-color: #1E3A2F;
            color: #FFFFFF;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 6px 5px;
            border: 1px solid #1E3A2F;
            text-align: center;
        }

        .data-table td {
            font-size: 7.8pt;
            padding: 5.5px 5px;
            border: 1px solid #CBD5E1;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #F8FAFC;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .font-mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.3pt; }
        .fw-bold { font-weight: bold; }

        .method-pill {
            display: inline-block;
            background-color: #F1F5F9;
            border: 1px solid #CBD5E1;
            color: #334155;
            font-size: 6.8pt;
            font-weight: bold;
            padding: 1.5px 5px;
            border-radius: 3px;
        }

        .total-row td {
            background-color: #DCECE4 !important;
            color: #1E3A2F;
            font-weight: bold;
            font-size: 8.3pt;
            border-top: 1.5px solid #1E3A2F;
            border-bottom: 2px solid #1E3A2F;
            padding: 7px 5px;
        }

        .empty-state {
            text-align: center;
            color: #64748B;
            padding: 18px 10px !important;
            font-style: italic;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .footer-table td {
            vertical-align: top;
            font-size: 7.8pt;
            color: #475569;
        }

        .note-box {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 3px solid #059669;
            padding: 7px 10px;
            border-radius: 4px;
            font-size: 7.6pt;
            color: #475569;
        }

        .signature-box {
            text-align: center;
            width: 190px;
            margin-left: auto;
        }

        .signature-space {
            height: 46px;
        }

        .signature-name {
            font-weight: bold;
            color: #0F172A;
            border-top: 1px solid #94A3B8;
            padding-top: 4px;
            display: inline-block;
            min-width: 145px;
        }
    </style>
</head>
<body>
    @php
        $formatDuration = function ($hours): string {
            $val = (float) $hours;
            $formatted = number_format($val, 2, ',', '.');
            return rtrim(rtrim($formatted, '0'), ',');
        };
    @endphp

    <!-- Kop Laporan Venue -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="padding: 0 9px 0 0; vertical-align: middle;">
                            <span class="brand-box">SM</span>
                        </td>
                        <td style="padding: 0; vertical-align: middle;">
                            <div class="venue-name">{{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}</div>
                            <p class="venue-meta">{{ $venueSettings['venue_address'] ?? 'Jati Padang, RT/RW 006/003, Pasar Minggu, Jakarta Selatan' }}</p>
                            <p class="venue-meta">
                                WA Admin: {{ $venueSettings['admin_whatsapp_display'] ?? '0813-8466-5386' }}
                                • Jam Operasional: {{ $venueSettings['venue_hours'] ?? '08:00 - 23:00 WIB' }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="report-title-box" style="width: 40%;">
                <div class="report-badge">Laporan Resmi Keuangan</div>
                <div class="report-heading">Rekap Pendapatan Booking</div>
                <p class="report-period">Periode: <strong>{{ $periodLabel }}</strong></p>
            </td>
        </tr>
    </table>

    <!-- Ringkasan KPI -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Total Transaksi Lunas</div>
                <div class="kpi-value">{{ number_format($totalBookings, 0, ',', '.') }} Booking</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Jam Terpakai</div>
                <div class="kpi-value">{{ $formatDuration($totalHours) }} Jam</div>
            </td>
            <td class="kpi-cell kpi-cell-highlight">
                <div class="kpi-label">Total Pendapatan Lunas</div>
                <div class="kpi-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Rincian Transaksi Lunas -->
    <div class="section-title">Rincian Transaksi Pemesanan Lunas</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 13%;">Kode</th>
                <th style="width: 16%;">Pelanggan</th>
                <th style="width: 13%;">Lapangan</th>
                <th style="width: 13%;">Tgl Main</th>
                <th style="width: 14%;">Jam Main</th>
                <th style="width: 7%;">Durasi</th>
                <th style="width: 8%;">Metode</th>
                <th style="width: 12%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center font-mono fw-bold">{{ $row['booking_code'] }}</td>
                    <td class="text-left fw-bold">{{ $row['customer_name'] }}</td>
                    <td class="text-left">{{ $row['field_name'] }}</td>
                    <td class="text-center">{{ $row['play_date'] }}</td>
                    <td class="text-center">{{ $row['play_time'] }}</td>
                    <td class="text-center">{{ $formatDuration($row['duration_hours']) }} Jam</td>
                    <td class="text-center">
                        <span class="method-pill">{{ $row['payment_method'] }}</span>
                    </td>
                    <td class="text-right fw-bold">Rp {{ number_format($row['nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">
                        Belum ada transaksi pemesanan berstatus lunas pada periode {{ $periodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($rows->isNotEmpty())
            <tfoot>
                <tr class="total-row">
                    <td colspan="6" class="text-left">TOTAL KESELURUHAN ({{ number_format($totalBookings, 0, ',', '.') }} TRANSAKSI LUNAS)</td>
                    <td class="text-center">{{ $formatDuration($totalHours) }} Jam</td>
                    <td class="text-center">-</td>
                    <td class="text-right">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <!-- Catatan & Tanda Tangan -->
    <table class="footer-table">
        <tr>
            <td style="width: 62%; padding-right: 16px;">
                <div class="note-box">
                    <strong>Keterangan Laporan:</strong><br>
                    • Hanya menghitung reservasi dengan status lunas/terkonfirmasi pada rentang tanggal main terpilih.<br>
                    • Dicetak pada: <strong>{{ $printedAt }}</strong> oleh <strong>{{ $printedBy }}</strong>.
                </div>
            </td>
            <td style="width: 38%;">
                <div class="signature-box">
                    <div>Jakarta Selatan, {{ $printedAt }}</div>
                    <div style="margin-top: 2px;">Pengelola / Admin Venue,</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $printedBy }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
