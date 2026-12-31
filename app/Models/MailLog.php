<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailLog extends Model
{
    public const FAILED = 'failed';
    public const SKIPPED = 'skipped';

    protected $fillable = ['type', 'recipient', 'status', 'error'];
}
