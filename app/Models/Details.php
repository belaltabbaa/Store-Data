<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Details extends Model
{
    use SoftDeletes;

    public const REQUEST_TYPES = ['كشف اطلاع', 'حادث سير', 'حالة خطف', 'حالة سرقة', 'بيان مركبات'];

    public const STATUSES = ['تم التسليم', 'غير موجودة'];

    public const CATEGORIES = ['مدنية', 'عسكرية', 'امنية', 'دبلوماسية'];

    protected $table = 'details';

    protected $fillable = [
        'sender',
        'request_type',
        'user_id',
        'plate_number',
        'date',
        'status',
        'category',
        'notes',
        'updated_by',
        'reference_number',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'detail_id')->latest('id');
    }

    protected static function booted(): void
    {
        static::created(fn (self $detail) => $detail->recordActivity('created', 'تسجيل العائدية #'.$detail->id));
        static::updated(function (self $detail) {
            $changes = [];
            foreach (array_keys(Activity::FIELDS) as $field) {
                if ($detail->wasChanged($field)) {
                    $changes[$field] = ['before' => $detail->getRawOriginal($field), 'after' => $detail->getAttributes()[$field] ?? null];
                }
            }
            if ($changes !== []) {
                $detail->recordActivity('updated', 'تعديل العائدية #'.$detail->id, $changes);
            }
        });
        static::deleted(fn (self $detail) => $detail->recordActivity('archived', 'أرشفة العائدية #'.$detail->id));
        static::restored(fn (self $detail) => $detail->recordActivity('restored', 'استعادة العائدية #'.$detail->id));
    }

    private function recordActivity(string $action, string $description, ?array $changes = null): void
    {
        $this->activities()->create([
            'user_id' => auth()->id() ?? $this->user_id,
            'action' => $action, 'description' => $description, 'changes' => $changes,
        ]);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        foreach (['from_date' => '>=', 'to_date' => '<=', 'date' => '='] as $key => $operator) {
            if (! empty($filters[$key])) {
                $query->whereDate('date', $operator, $filters[$key]);
            }
        }

        foreach (['user_id', 'status', 'category', 'request_type'] as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $query->where($key, $filters[$key]);
            }
        }

        if (isset($filters['plate_number']) && $filters['plate_number'] !== '') {
            $query->where('plate_number', 'like', '%'.$filters['plate_number'].'%');
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(function (Builder $search) use ($term) {
                $search->where('sender', 'like', $term)->orWhere('plate_number', 'like', $term)
                    ->orWhere('reference_number', 'like', $term)->orWhere('notes', 'like', $term);
            });
        }

        return $query;
    }
}
