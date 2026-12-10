<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Pgvector\Laravel\HasNeighbors;
use Pgvector\Laravel\Vector;

class DocumentChunk extends Model
{
    //
    use HasNeighbors;

    protected $fillable = [
        'title',
        'content',
        'embedding',
    ];

    protected $casts = [
        'embedding' => Vector::class,
    ];
}
