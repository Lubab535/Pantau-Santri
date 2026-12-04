<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Izin Keluar</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1, h2 { text-align: center; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 13px; font-weight: normal; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #6b7280; padding: 8px; text-align: left; vertical-align: top; }
        .signatures { margin-top: 36px; }
        .signatures td { height: 72px; vertical-align: bottom; text-align: center; }
    </style>
</head>
<body>
    <h1>SURAT IZIN KELUAR SANTRI</h1>
    <h2>Pondok Pesantren</h2>

    <table>
        <tbody>
            <tr>
                <th>Nomor Izin</th>
                <td>{{ $transaction->permission_number }}</td>
            </tr>
            <tr>
                <th>Nama Santri</th>
                <td>{{ $transaction->item->name }}</td>
            </tr>
            <tr>
                <th>NIS</th>
                <td>{{ $transaction->item->nis }}</td>
            </tr>
            <tr>
                <th>Alasan</th>
                <td>{{ $transaction->reason }}</td>
            </tr>
            <tr>
                <th>Waktu Keluar</th>
                <td>{{ $transaction->leave_date->format('d-m-Y H:i') }}</td>
            </tr>
            <tr>
                <th>Waktu Kembali</th>
                <td>{{ $transaction->return_date->format('d-m-Y H:i') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signatures">
        <thead>
            <tr>
                <th>Saksi Pengurus</th>
                <th>Saksi Satpam</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach (['pengurus', 'satpam'] as $role)
                    @php($witness = $transaction->details->firstWhere('witness_role', $role))
                    <td>
                        {{ $witness?->witness?->name ?? 'Belum tercatat' }}<br>
                        Keputusan: {{ $witness?->decision ?? 'menunggu' }}
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</body>
</html>
