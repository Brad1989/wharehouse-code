<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'active',
        'terms_agreed',
        'signer_name',
        'agreed_at',
        'signature_data',
    ];

    protected $casts = [
        'active' => 'boolean',
        'terms_agreed' => 'boolean',
        'agreed_at' => 'datetime',
    ];

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }
}