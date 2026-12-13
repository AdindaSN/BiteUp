<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Indikator extends Model
{
    protected $table = 'indikator';
    protected $primaryKey = 'id_indikator';
    public $timestamps = false;

    protected $fillable = [
        'kode',
        'nama_indikator',
        'dimensi',
        'satuan',
        'bobot',
        'status_aktif',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'status_aktif' => 'boolean',
    ];

    public function dataIndikator()
    {
        return $this->hasMany(DataIndikator::class, 'id_indikator', 'id_indikator');
    }
}