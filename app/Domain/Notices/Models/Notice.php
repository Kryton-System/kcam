<?php

declare(strict_types=1);

namespace App\Domain\Notices\Models;

use App\Domain\School\Models\SchoolClass;
use App\Models\User;
use App\Support\Traits\BelongsToSchool;
use Database\Factories\NoticeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'title_bn',
        'body',
        'body_bn',
        'audience',
        'target_class_id',
        'channel',
        'sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    protected static function newFactory(): NoticeFactory
    {
        return NoticeFactory::new();
    }

    public function targetClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'target_class_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Sent notices a parent may read: for everyone, for parents, or for one of their children's classes.
     *
     * @param  Builder<Notice>  $query
     * @param  list<int>  $classIds
     * @return Builder<Notice>
     */
    public function scopeVisibleToParent(Builder $query, array $classIds): Builder
    {
        return $query->whereNotNull('sent_at')->where(function (Builder $q) use ($classIds): void {
            $q->whereIn('audience', ['all', 'parents']);
            if ($classIds !== []) {
                $q->orWhere(fn (Builder $c) => $c->where('audience', 'class')->whereIn('target_class_id', $classIds));
            }
        });
    }
}
