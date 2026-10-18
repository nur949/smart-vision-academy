<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'is_featured' => 'boolean', 'allow_preorder' => 'boolean',
        'highlights' => 'array', 'related_ids' => 'array',
        'price' => 'decimal:2', 'discount_price' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /** Every category a book appears in; the primary category_id is kept in this pivot too. */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'book_category');
    }

    public function programme()
    {
        return $this->belongsTo(Programme::class);
    }

    public function year()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function resources()
    {
        return $this->hasMany(Resource::class)->where('is_active', true);
    }

    public function qrCodes()
    {
        return $this->hasMany(QrCode::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function corrections()
    {
        return $this->hasMany(BookCorrection::class)->where('is_active', true)->orderByDesc('published_at')->orderBy('sort_order');
    }

    /** Savings amount when discounted. */
    public function savings(): float
    {
        return $this->hasDiscount() ? (float) $this->price - $this->price() : 0.0;
    }

    /** Can be ordered: in stock, or out of stock with pre-order enabled. */
    public function orderable(): bool
    {
        return $this->stock > 0 || $this->allow_preorder;
    }

    public function isPreorder(): bool
    {
        return $this->stock <= 0 && $this->allow_preorder;
    }

    public function price(): float
    {
        return (float) ($this->discount_price !== null && $this->discount_price < $this->price ? $this->discount_price : $this->price);
    }

    public function hasDiscount(): bool
    {
        return $this->discount_price !== null && (float) $this->discount_price < (float) $this->price;
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function lowStockLevel(): int
    {
        return (int) ($this->low_stock_alert ?? setting('low_stock_threshold', 10));
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->lowStockLevel();
    }

    public function typeLabel(): ?string
    {
        return isset(Taxonomy::BOOK_TYPES[$this->book_type]) ? __(Taxonomy::BOOK_TYPES[$this->book_type]) : null;
    }

    public function url(): string
    {
        return route('books.show', $this->slug);
    }

    /** Change stock and keep an audit trail. */
    public function adjustStock(int $change, string $reason, ?int $orderId = null, ?string $note = null): void
    {
        $this->stock += $change;
        $this->save();
        StockMovement::create([
            'book_id' => $this->id, 'change' => $change, 'balance' => $this->stock, 'reason' => $reason,
            'order_id' => $orderId, 'user_id' => auth()->id(), 'note' => $note,
        ]);
    }
}
