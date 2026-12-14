<?php

namespace App\Modules\CRM\LocalGrid\Models;

use App\Modules\CRM\Websites\Models\Website;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LocalGridConfig extends Model
{
    protected $table = 'adspv_local_grid_configs';

    protected $fillable = [
        'website_id',
        'title',
        'short_name',
        'location',
        'region',
        'address',
        'keyword',
        'center_lat',
        'center_lng',
        'target_cid',
        'target_domain',
        'site_type',
        'view_by',
        'category',
        'rating',
        'votes',
        'rows',
        'cols',
        'spacing_mi',
        'zoom',
        'depth',
        'device',
        'os',
        'search_this_area',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'center_lat' => 'float',
        'center_lng' => 'float',
        'rating' => 'float',
        'votes' => 'integer',
        'rows' => 'integer',
        'cols' => 'integer',
        'spacing_mi' => 'float',
        'zoom' => 'integer',
        'depth' => 'integer',
        'search_this_area' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (LocalGridConfig $config): void {
            $config->runs()->get()->each(static function (LocalGridRun $run): void {
                $run->deleteReportJson();
            });
        });
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class, 'website_id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(LocalGridRun::class, 'grid_config_id')
            ->orderByDesc('scan_date')
            ->orderByDesc('id');
    }

    public function latestCompletedRun(): HasOne
    {
        return $this->hasOne(LocalGridRun::class, 'grid_config_id')
            ->where('status', 'completed')
            ->orderByDesc('scan_date')
            ->orderByDesc('id');
    }
}
