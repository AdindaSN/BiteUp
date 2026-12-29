<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiProgram extends Model
{
    protected $table = 'realisasi_program';
    protected $primaryKey = 'id_realisasi';
    public $timestamps = false;

    protected $fillable = [
        'id_program_sasaran',
        'id_user',
        'tanggal',
        'jumlah_realisasi',
        'keterangan',
    ];

    public function programSasaran()
    {
        return $this->belongsTo(ProgramSasaran::class, 'id_program_sasaran', 'id_program_sasaran');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}