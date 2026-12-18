<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CustomersExport implements FromCollection, WithHeadings
{
    public function __construct(protected ?int $branchId = null) {}

    public function collection()
    {
        return Customer::query()
            ->when($this->branchId, fn ($q) => $q->where('branch_id', $this->branchId))
            ->select('code', 'name', 'mobile', 'email', 'gender', 'loyalty_points', 'wallet_balance', 'created_at')
            ->get();
    }

    public function headings(): array
    {
        return ['Code', 'Name', 'Mobile', 'Email', 'Gender', 'Loyalty Points', 'Wallet Balance', 'Joined At'];
    }
}
