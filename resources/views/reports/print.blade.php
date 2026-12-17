<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak {{ $types[$type] ?? 'Laporan' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-[#FFFBF7] text-slate-800 p-6 sm:p-10 antialiased">
    <div class="max-w-5xl mx-auto bg-white rounded-3xl border border-pink-100 p-8 shadow-sm">
        <div class="no-print mb-6 flex items-center justify-between border-b border-pink-100 pb-4">
            <a href="{{ route('reports.index', ['type' => $type, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="text-xs font-bold text-pink-600 hover:underline">
                &larr; Kembali ke Laporan
            </a>
            <button type="button" onclick="window.print()" class="rounded-xl bg-brand-gradient px-4 py-2 text-xs font-bold text-white cursor-pointer">
                Cetak / Simpan sebagai PDF
            </button>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-5 mb-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-pink-600">{{ config('app.name', 'BloomStock Inventory') }}</p>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-1">{{ $types[$type] ?? 'Laporan Inventory' }}</h1>
                <p class="text-xs text-slate-500 mt-1">Periode: {{ $dateFrom }} s/d {{ $dateTo }}</p>
            </div>
            <div class="text-left sm:text-right text-xs text-slate-500">
                <p>Dicetak oleh: <span class="font-bold text-slate-700">{{ auth()->user()->name }}</span></p>
                <p>Tanggal cetak: {{ now()->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6">
            @foreach ($summaryCards as $card)
                <div class="rounded-2xl border border-pink-100 bg-[#FFFBF7] p-4">
                    <p class="text-[11px] font-bold uppercase text-slate-400">{{ $card['label'] }}</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-900">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        <table class="min-w-full divide-y divide-slate-200 text-xs border border-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    @foreach ($columns as $col)
                        <th class="px-3 py-2.5 text-left font-bold uppercase text-slate-500 border-b border-slate-200">{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td class="px-3 py-2 text-slate-700">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="px-4 py-6 text-center text-slate-400">Tidak ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
