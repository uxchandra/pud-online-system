@props(['maxHeight' => 'max-h-[calc(100vh-17rem)]'])

{{--
    Tabel gaya spreadsheet: garis horizontal antar baris, header abu bold, teks kecil seragam.
    Scroll vertikal & horizontal di dalam kotak; header dan kolom pertama tetap terlihat (sticky).
    Pakai border-separate karena border-collapse membuat garis sel sticky ikut hilang saat di-scroll.
--}}
<div {{ $attributes->merge(['class' => "$maxHeight max-w-full overflow-auto border border-slate-300 bg-white"]) }}>
    <table class="w-full border-separate border-spacing-0 text-xs
                  [&_td]:border-b [&_th]:border-b [&_td]:border-slate-300 [&_th]:border-slate-300
                  [&_tbody_tr:last-child>td]:border-b-0
                  [&_tr>*:first-child]:sticky [&_tr>*:first-child]:left-0 [&_td:first-child]:z-[1] [&_th:first-child]:z-[3]">
        @isset($head)
            <thead class="sticky top-0 z-[2] [&_th]:bg-slate-100">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="[&_td:first-child]:bg-slate-50">
            {{ $slot }}
        </tbody>
    </table>
</div>
