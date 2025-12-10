<?php

namespace App\Models;

use App\Models\Traits\DualDatabase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;
    use DualDatabase;

    protected $fillable = [
        'name',
        'sku',
        'price',
        'stock',
        'description',
        'sync_status',
        'online_id',
        'local_id',
        'last_sync_at',
        'sync_metadata',
        'version'
    ];
}
