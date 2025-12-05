<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'conversation_id',
        'file_name',
        'file_path',
        'file_type',
        'mime_type',
        'file_size',
    ];
}
