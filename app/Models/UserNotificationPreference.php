<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotificationPreference extends Model
{
    public const SUPPORTED_EXTENSIONS = ['mp3', 'wav', 'ogg', 'm4a'];

    protected $fillable = [
        'user_id',
        'sound_enabled',
        'sound_key',
        'volume',
    ];

    protected function casts(): array
    {
        return [
            'sound_enabled' => 'boolean',
            'volume' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function availableSounds(?string $directory = null): array
    {
        $dir = $directory ?? public_path('sounds');
        if (! is_dir($dir)) {
            return [];
        }

        $entries = @scandir($dir);
        if (! is_array($entries)) {
            return [];
        }

        $sounds = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (! preg_match('/^[A-Za-z0-9._-]+$/', $entry)) {
                continue;
            }

            $fullPath = $dir.DIRECTORY_SEPARATOR.$entry;
            if (! is_file($fullPath)) {
                continue;
            }

            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (! in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
                continue;
            }

            $sounds[$entry] = [
                'key' => $entry,
                'filename' => $entry,
                'extension' => strtoupper($ext),
                'label' => self::humanizeLabel($entry),
                'url' => asset('sounds/'.rawurlencode($entry)),
            ];
        }

        uasort($sounds, fn (array $a, array $b) => strnatcasecmp($a['label'], $b['label']));

        return $sounds;
    }

    public static function resolveSoundKey(?string $key, ?array $sounds = null): ?string
    {
        if (! $key) {
            return null;
        }

        $sounds ??= self::availableSounds();
        if (isset($sounds[$key])) {
            return $key;
        }

        foreach (self::SUPPORTED_EXTENSIONS as $ext) {
            $candidate = "{$key}.{$ext}";
            if (isset($sounds[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    public static function humanizeLabel(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $clean = preg_replace('/-\d{5,}$/', '', $base) ?? $base;
        $clean = str_replace(['-', '_'], ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? $clean;

        return ucwords($clean !== '' ? $clean : $base);
    }
}
