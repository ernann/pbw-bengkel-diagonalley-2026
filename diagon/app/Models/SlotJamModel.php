<?php

namespace App\Models;

use CodeIgniter\Model;

class SlotJamModel extends Model
{
    protected $table = 'slot_jam';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['jam', 'is_active'];

    public function activeSlots(): array
    {
        return $this->select('id, jam')
            ->where('is_active', 1)
            ->orderBy('jam')
            ->findAll();
    }
}
