<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TicketList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'delivery_date', except: '')]
    public string $deliveryDate = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    // Tiket yang sedang dibuka di modal detail
    public ?int $detailId = null;

    // Modal set tanggal terima manual (tiket yang dulu dicatat manual, tidak lewat scan reception)
    public ?int $receiveId = null;
    public string $receivedAt = '';
    public string $receivedBy = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'deliveryDate', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'deliveryDate');
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $this->detailId = $id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    /* ---------- Input tanggal terima manual ---------- */

    public function openReceive(int $id): void
    {
        $ticket = Ticket::findOrFail($id);

        if (! in_array($ticket->status, ['submitted', 'received'], true)) {
            $this->dispatch('toast', type: 'error', message: 'Hanya tiket submitted / received yang bisa di-set tanggal terimanya');
            return;
        }

        // Default: data lama kalau sudah received, kalau belum pakai rencana kirim (maks. sekarang)
        $default = $ticket->planned_delivery_date
            ? $ticket->planned_delivery_date->copy()->setTimeFromTimeString($ticket->planned_arrival_time ?? '08:00')
            : now();

        $this->resetValidation();
        $this->receiveId = $ticket->id;
        $this->receivedAt = ($ticket->received_at ?? $default->min(now()))->format('d/m/Y H:i');
        $this->receivedBy = $ticket->received_by ?? (auth()->user()->name ?? '');
    }

    public function closeReceive(): void
    {
        $this->reset('receiveId', 'receivedAt', 'receivedBy');
        $this->resetValidation();
    }

    public function saveReceive(): void
    {
        $this->validate([
            'receivedAt' => 'required|date_format:d/m/Y H:i|before_or_equal:now',
            'receivedBy' => 'required|string|max:255',
        ], [
            'receivedAt.date_format' => 'Format tanggal terima harus dd/mm/yyyy hh:mm, mis. 25/10/2026 09:30.',
            'receivedAt.before_or_equal' => 'Tanggal terima tidak boleh melebihi waktu sekarang.',
        ], [
            'receivedAt' => 'tanggal terima',
            'receivedBy' => 'diterima oleh',
        ]);

        $ticket = Ticket::findOrFail($this->receiveId);

        if (! in_array($ticket->status, ['submitted', 'received'], true)) {
            $this->closeReceive();
            $this->dispatch('toast', type: 'error', message: 'Status tiket sudah berubah, tanggal terima tidak disimpan');
            return;
        }

        $ticket->update([
            'status' => 'received',
            'received_at' => Carbon::createFromFormat('d/m/Y H:i', $this->receivedAt),
            'received_by' => trim($this->receivedBy),
        ]);

        $this->closeReceive();
        $this->dispatch('toast', type: 'success', message: "Tanggal terima tiket {$ticket->ticket_number} berhasil disimpan");
    }

    private function perPageValue(): int
    {
        if ($this->perPage === 'all') {
            return PHP_INT_MAX;
        }

        $perPage = (int) $this->perPage;

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;
    }

    public function render()
    {
        $search = trim($this->search);

        $tickets = Ticket::with(['company', 'invoices'])
            ->sudahDisubmit()
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->deliveryDate !== '', fn ($query) => $query->whereDate('planned_delivery_date', $this->deliveryDate))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('ticket_number', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.ticket-list', [
            'tickets' => $tickets,
            'detailTicket' => $this->detailId
                ? Ticket::with(['company', 'user', 'invoices.purchaseOrders'])->find($this->detailId)
                : null,
        ]);
    }
}
