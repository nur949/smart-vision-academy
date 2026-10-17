<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const REASONS = [
        'purchase' => 'New stock received', 'adjustment' => 'Manual adjustment', 'order' => 'Order',
        'cancel' => 'Order cancelled', 'return' => 'Order returned', 'damage' => 'Damaged / lost',
    ];

    protected $guarded = ['id'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
