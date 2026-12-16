<?php

namespace App\Models;

use CodeIgniter\Model;

class StrukModel extends Model
{
    protected $table = 'struk';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['invoice_id', 'no_struk'];

    public function existsForInvoice(int $invoiceId): bool
    {
        return $this->where('invoice_id', $invoiceId)->countAllResults() > 0;
    }

    public function createForInvoice(int $invoiceId, string $number): int
    {
        return (int) $this->insert([
            'invoice_id' => $invoiceId,
            'no_struk' => $number,
        ]);
    }

    public function deleteForInvoice(int $invoiceId): bool
    {
        return $this->where('invoice_id', $invoiceId)->delete();
    }
}
