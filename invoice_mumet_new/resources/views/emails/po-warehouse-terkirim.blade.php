<x-mail::message>
Dear {{ $po->namaSupplier() }},

We have issued a new Purchase Order for your company:

<x-mail::table>
| | |
|:--|:--|
| **PO No.** | {{ $po->nomor_po }} |
| **PO Date** | {{ $po->tanggal_po->format('d M Y') }} |
| **Delivery Date** | {{ $po->tanggalKirim()->format('d M Y') }} |
| **Items** | {{ $po->items()->count() }} |
| **Grand Total** | Rp {{ number_format($po->grand_total, 0, ',', '.') }} |
</x-mail::table>

The signed PO document is attached to this email. You can also log in to our system to view the PO and submit your invoice.

<x-mail::button :url="$link">
Open PO List
</x-mail::button>

Thank you,<br>
Purchasing Department<br>
PT. Sari Takagi Elok Produk
</x-mail::message>
