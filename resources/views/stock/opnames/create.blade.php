@extends('layouts.app')

@section('title', 'Input Stock Opname')
@section('header_title', 'Input Hasil Stock Opname')
@section('header_subtitle', 'Masukkan stok fisik hasil perhitungan gudang; selisih dengan stok sistem dihitung otomatis')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Daftar Stock Opname
        </a>

        <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('stock-opnames.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="opname_date" class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Opname <span class="text-rose-500">*</span></label>
                        <input id="opname_date" name="opname_date" type="date" value="{{ old('opname_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="item_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Barang <span class="text-rose-500">*</span></label>
                        <select id="item_id" name="item_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Barang --</option>
                            @foreach ($items as $item)
                                <option
                                    value="{{ $item->id }}"
                                    data-system-stock="{{ $item->stock }}"
                                    data-unit="{{ $item->unit?->abbreviation ?? 'pcs' }}"
                                    @selected((string) old('item_id') === (string) $item->id)
                                >
                                    [{{ $item->sku }}] {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Auto-calculated comparison card -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-2xl bg-[#FFFBF7] border border-pink-100 p-4">
                    <div>
                        <span class="block text-[11px] font-bold uppercase text-slate-400">Stok Sistem</span>
                        <p id="preview-system-stock" class="mt-1 text-xl font-extrabold text-slate-800 tabular-nums">-</p>
                    </div>
                    <div>
                        <label for="physical_stock" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Stok Fisik <span class="text-rose-500">*</span></label>
                        <input id="physical_stock" name="physical_stock" type="number" min="0" value="{{ old('physical_stock', 0) }}" required class="w-full rounded-xl border border-pink-200 bg-white px-3 py-2 text-sm font-bold text-slate-900 focus:border-[#F472B6] focus:outline-none">
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold uppercase text-slate-400">Selisih Otomatis</span>
                        <p id="preview-difference" class="mt-1 text-xl font-extrabold text-pink-600 tabular-nums">-</p>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-slate-700 mb-1.5">Catatan Hasil Opname</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Misal: Selisih karena barang rusak / salah hitung sebelumnya" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">{{ old('notes') }}</textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('stock-opnames.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        Simpan &amp; Ajukan Persetujuan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const itemSelect = document.getElementById('item_id');
        const physicalInput = document.getElementById('physical_stock');
        const systemPreview = document.getElementById('preview-system-stock');
        const diffPreview = document.getElementById('preview-difference');

        const updatePreview = (syncPhysical = false) => {
            const selected = itemSelect?.options[itemSelect.selectedIndex];
            const sysRaw = selected?.dataset?.systemStock;
            const unit = selected?.dataset?.unit || 'pcs';

            if (sysRaw === undefined || sysRaw === '') {
                systemPreview.textContent = '-';
                diffPreview.textContent = '-';
                return;
            }

            const sys = parseInt(sysRaw, 10);
            if (syncPhysical && physicalInput) {
                physicalInput.value = String(sys);
            }

            const phys = parseInt(physicalInput?.value || '0', 10);
            const diff = (Number.isNaN(phys) ? 0 : phys) - sys;

            systemPreview.textContent = `${sys} ${unit}`;
            diffPreview.textContent = `${diff > 0 ? '+' : ''}${diff} ${unit}`;
            diffPreview.classList.remove('text-emerald-600', 'text-rose-600', 'text-slate-600', 'text-pink-600');
            if (diff > 0) diffPreview.classList.add('text-emerald-600');
            else if (diff < 0) diffPreview.classList.add('text-rose-600');
            else diffPreview.classList.add('text-slate-600');
        };

        itemSelect?.addEventListener('change', () => updatePreview(true));
        physicalInput?.addEventListener('input', () => updatePreview(false));
        updatePreview(false);
    });
</script>
@endpush
