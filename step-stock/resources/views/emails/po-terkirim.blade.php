<x-mail::message>
Dear {{ $po->supplier?->nama_lengkap ?? 'Supplier' }},

We have issued a new PO for your company:

<x-mail::table>
| | |
|:--|:--|
| **PO No.** | {{ $po->nomor_po }} |
| **PO Date** | {{ \Carbon\Carbon::parse($po->tanggal_po)->format('d M Y') }} |
| **Items** | {{ $po->details()->count() }} |
</x-mail::table>

Please log in to our system to view the PO details.

<x-mail::button :url="$link">
View PO
</x-mail::button>

Thank you,<br>
Purchasing Department<br>
PT. Sari Takagi Elok Produk
</x-mail::message>
