<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class FestivalTheme extends Model
{
    public const PRESETS = [
        'none' => [
            'label' => 'None (Default Theme)',
            'description' => 'Standard RestoMenu warm orange theme with no seasonal overlay.',
            'badge' => 'Default',
        ],
        'christmas' => [
            'label' => 'Christmas',
            'description' => 'Warm evergreen & red accents with gentle falling snowflakes.',
            'badge' => 'Season\'s Greetings',
        ],
        'thadingyut' => [
            'label' => 'Thadingyut (Festival of Lights)',
            'description' => 'Golden lantern accents and gentle warm floating light motes.',
            'badge' => 'Happy Thadingyut',
        ],
        'thingyan' => [
            'label' => 'Thingyan (Water Festival)',
            'description' => 'Padauk gold & cool aqua accents with gentle water-droplet sparkles.',
            'badge' => 'Happy Thingyan',
        ],
    ];

    protected $fillable = [
        'preset',
        'is_enabled',
        'effects_enabled',
        'starts_at',
        'ends_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'effects_enabled' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('festival_themes')) {
            return new self([
                'preset' => 'none',
                'is_enabled' => false,
                'effects_enabled' => true,
            ]);
        }

        return static::query()->latest('id')->first() ?? new self([
            'preset' => 'none',
            'is_enabled' => false,
            'effects_enabled' => true,
        ]);
    }

    public function isActiveOn(?Carbon $date = null): bool
    {
        if (! $this->is_enabled || ! $this->preset || $this->preset === 'none') {
            return false;
        }

        if (! array_key_exists($this->preset, self::PRESETS)) {
            return false;
        }

        $today = ($date ?? now())->copy()->startOfDay();

        if ($this->starts_at && $today->lt($this->starts_at->copy()->startOfDay())) {
            return false;
        }

        if ($this->ends_at && $today->gt($this->ends_at->copy()->startOfDay())) {
            return false;
        }

        return true;
    }

    public static function activeForVisitor(?Carbon $date = null): ?self
    {
        $theme = static::current();

        return $theme->isActiveOn($date) ? $theme : null;
    }
}
