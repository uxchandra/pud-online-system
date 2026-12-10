<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'purchase_orders';
    protected $fillable = [
        'nomor_po',
        'supplier_id', 
        'tanggal_po',
        'catatan',
        'status',
        'file_po_signed',
        'created_by',
        // Financial fields
        'discount_percent',
        'vat_percent',
        'total_amount',
        'discount_amount',
        'subtotal_amount',
        'vat_amount',
        'grand_total',
        // Approval field (JSON per supplier)
        'approval_data',
    ];

    protected $dates = [
        'tanggal_po',
    ];

    protected $casts = [
        'discount_percent' => 'decimal:2',
        'vat_percent' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'approval_data' => 'array', // Cast JSON to array
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function details()
    {
        return $this->hasMany(PoDetail::class, 'purchase_order_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Get all deliveries for this PO
    public function deliveries()
    {  
        return $this->hasManyThrough(PoDelivery::class, PoDetail::class, 'purchase_order_id', 'po_detail_id');
    }

    /**
     * Get approval persons with their details from departments table
     * Format: [
     *   {
     *     "department_id": 1,
     *     "role": "director", 
     *     "order": 1
     *   },
     *   ...
     * ]
     */
    public function getApprovalPersons()
    {
        if (!$this->approval_data || empty($this->approval_data)) {
            return $this->getDefaultApprovals();
        }

        $approvals = [];
        foreach ($this->approval_data as $approval) {
            if (isset($approval['department_id']) && $approval['department_id']) {
                $department = Department::find($approval['department_id']);
                if ($department) {
                    // Jabatan diambil dari department, bukan dari approval_data
                    $roleFromDept = $department->jabatan ?? 'approver';

                    $approvals[] = [
                        'department_id' => $approval['department_id'],
                        'role' => $roleFromDept, // Jabatan pejabat department
                        'name' => $department->name,
                        'department' => $department->nama_departemen,
                        'title' => $this->getRoleTitle($roleFromDept), // Gunakan role dari department untuk getRoleTitle
                        'order' => $approval['order'] ?? 1,
                    ];
                }
            }
        }
        
        // Sort by order
        usort($approvals, function($a, $b) {
            return $a['order'] <=> $b['order'];
        });

        // Jika tidak ada approval data yang valid, return default
        return empty($approvals) ? $this->getDefaultApprovals() : $approvals;
    }

    /**
     * Set approval data
     */
    public function setApprovalData(array $approvals)
    {
        $this->approval_data = $approvals;
        $this->save();
    }

    /**
     * Get role title in Indonesian
     */
    private function getRoleTitle($role)
    {
        // Normalize role string (handle spaces, underscores, case variations)
        $normalizedRole = strtolower(str_replace([' ', '-'], '_', trim($role)));
        
        return match($normalizedRole) {
            'president_director', 'presdir', 'president' => 'President Director',
            'director', 'dir' => 'Director',
            'general_manager', 'gm', 'genman' => 'General Manager',
            'assistant_manager', 'ast_manager', 'astman', 'asst_manager' => 'Ast.Manager',
            'manager', 'mgr' => 'Manager',
            default => ucwords(str_replace('_', ' ', $normalizedRole)) ?: 'Approver'
        };
    }

    /**
     * Get default approvals (fallback)
     */
    private function getDefaultApprovals()
    {
        return [
            [
                'role' => 'president_director',
                'name' => 'Yoshida. S',
                'title' => 'President Director',
                'department' => '',
                'order' => 1,
            ],
            // [
            //     'role' => 'director',
            //     'name' => 'Masami. Y',
            //     'title' => 'Director',
            //     'department' => '',
            //     'order' => 2,
            // ],
            // [
            //     'role' => 'general_manager',
            //     'name' => 'Kimata K',
            //     'title' => 'General Manager',
            //     'department' => '',
            //     'order' => 3,
            // ],
            // [
            //     'role' => 'general_manager',
            //     'name' => 'Yamada Y',
            //     'title' => 'General Manager',
            //     'department' => '',
            //     'order' => 4,
            // ],
            // [
            //     'role' => 'assistant_manager',
            //     'name' => 'Sugito',
            //     'title' => 'Ast.Manager',
            //     'department' => '',
            //     'order' => 5,
            // ],
        ];
    }

    /**
     * Get approval signatures for print view with proper grouping
     */
    public function getApprovalSignatures()
    {
        $approvals = $this->getApprovalPersons();
        
        $signatures = [
            'president_director' => null,
            'directors' => [],
            'prepared_by' => [
                'name' => $this->createdBy->name ?? 'Kepala Gudang',
                'title' => 'Staff'
            ],
            'supplier' => [
                'name' => '',
                'title' => $this->supplier->nama ?? '-'
            ]
        ];

        foreach ($approvals as $approval) {
            if ($approval['role'] === 'president_director') {
                $signatures['president_director'] = [
                    'name' => $approval['name'],
                    'title' => $approval['title'], // Gunakan title dinamis dari getRoleTitle()
                    'department' => $approval['department'],
                    'role' => $approval['role']
                ];
            } else {
                $signatures['directors'][] = [
                    'name' => $approval['name'],
                    'title' => $approval['title'], // Gunakan title dinamis dari getRoleTitle()
                    'department' => $approval['department'],
                    'role' => $approval['role']
                ];
            }
        }

        return $signatures;
    }

    protected static function getKeteranganByStatus($status)
    {
        return match($status) {
            'draft' => 'Menunggu PO diupload',
            'sent' => 'PO sudah dikirim ke supplier',
            'open' => 'Menunggu konfirmasi pengiriman dari supplier',
            'partial' => 'Pengiriman sebagian',
            'completed' => 'PO selesai',
        };
    }

    // Helper methods for calculations
    public function calculateTotalAmount()
    {
        return $this->details->sum('amount');
    }

    public function calculateDiscountAmount()
    {
        return $this->total_amount * ($this->discount_percent / 100);
    }

    public function calculateSubtotalAmount()
    {
        return $this->total_amount - $this->discount_amount;
    }

    public function calculateVatAmount()
    {
        return $this->subtotal_amount * ($this->vat_percent / 100);
    }

    public function calculateGrandTotal()
    {
        return $this->subtotal_amount + $this->vat_amount;
    }
}