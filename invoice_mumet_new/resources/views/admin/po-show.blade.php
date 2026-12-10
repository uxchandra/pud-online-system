<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                PO Detail: {{ $purchaseOrder->po_number }}
            </h2>
            <a href="{{ route('admin.purchase-orders.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Back
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- PO Header Info -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">PO Number</p>
                            <p class="font-semibold">{{ $purchaseOrder->po_number }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">PO Date</p>
                            <p class="font-semibold">{{ $purchaseOrder->po_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Supplier</p>
                            <p class="font-semibold">{{ $purchaseOrder->supplier->company->name ?? $purchaseOrder->supplier->name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Status</p>
                            <p class="font-semibold">
                                @if($purchaseOrder->status === 'closed')
                                    <span class="text-green-600">Closed</span>
                                @elseif($purchaseOrder->status === 'invoiced')
                                    <span class="text-amber-600">Invoiced</span>
                                @else
                                    <span class="text-slate-500">Open</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    @if($purchaseOrder->notes)
                        <div class="mt-4 pt-4 border-t">
                            <p class="text-sm text-gray-600">Notes</p>
                            <p class="font-medium">{{ $purchaseOrder->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Invoice History -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="font-semibold text-lg mb-4">Invoice History</h3>

                    @forelse($purchaseOrder->invoices as $invoice)
                        <div class="border rounded-lg p-4 mb-4">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <p class="font-semibold">{{ $invoice->invoice_number }}</p>
                                    <p class="text-sm text-gray-600">Ticket: {{ $invoice->ticket->ticket_number }}</p>
                                    <p class="text-sm text-gray-600">Date: {{ $invoice->invoice_date->format('d/m/Y') }}</p>
                                    <p class="text-sm text-gray-600">No. Faktur Pajak: {{ $invoice->tax_invoice_number ?? '-' }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-semibold">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</p>
                                    <span class="text-xs px-2 py-1 rounded {{ $invoice->ticket->status == 'received' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ ucfirst($invoice->ticket->status) }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 border-t pt-3 flex gap-4">
                                @if($invoice->invoice_file_path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->invoice_file_path) }}" target="_blank" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Lihat Invoice</a>
                                @endif
                                @if($invoice->faktur_pajak_file_path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->faktur_pajak_file_path) }}" target="_blank" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Lihat Faktur Pajak</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-center py-8 text-gray-500">Belum ada invoice untuk PO ini.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
