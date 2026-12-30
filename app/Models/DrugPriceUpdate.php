<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugPriceUpdate extends Model
{
    protected $fillable = ['admin_id', 'file_name', 'rows_total', 'added', 'changed', 'unchanged', 'skipped'];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
