<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    public const ACTIONS = [
        'created' => 'تسجيل عائدية', 'updated' => 'تعديل عائدية',
        'archived' => 'أرشفة عائدية', 'restored' => 'استعادة عائدية',
        'employee_created' => 'إضافة موظف', 'employee_updated' => 'تعديل موظف',
        'backup_created' => 'نسخة احتياطية',
    ];

    public const FIELDS = [
        'sender' => 'الجهة المرسلة', 'reference_number' => 'الرقم المرجعي',
        'plate_number' => 'رقم اللوحة', 'request_type' => 'نوع العائدية',
        'status' => 'الحالة', 'category' => 'التصنيف', 'date' => 'التاريخ', 'notes' => 'الملاحظات',
    ];

    public $timestamps = false;

    protected $fillable = ['user_id', 'detail_id', 'action', 'description', 'changes', 'created_at'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (self $activity) {
            $activity->created_at ??= now();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detail()
    {
        return $this->belongsTo(Details::class)->withTrashed();
    }
}
