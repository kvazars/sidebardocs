<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'timeLimit',
        'settings',
        'tree_id',
        'grading',
    ];


    protected $casts = [
        'settings' => 'array',
        'grading' => 'array'
    ];
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(TestResult::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function isAvailableNow(?Carbon $moment = null): bool
    {
        return $this->availabilityState($moment)['available'];
    }

    public function availabilityState(?Carbon $moment = null): array
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        $timezone = (string) config('app.timezone', 'UTC');
        $now = $moment ? $moment->copy()->setTimezone($timezone) : now($timezone);

        $isAvailable = $settings['isAvailable'] ?? true;
        if (!is_bool($isAvailable)) {
            $filtered = filter_var($isAvailable, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $isAvailable = $filtered === null ? true : $filtered;
        }
        $enabled = $isAvailable;
        $availableFrom = $this->parseAvailabilityMoment($settings['availableFrom'] ?? null, $timezone);
        $availableTo = $this->parseAvailabilityMoment($settings['availableTo'] ?? null, $timezone);

        $available = true;
        $status = 'available';
        $message = '';

        if (!$enabled) {
            $available = false;
            $status = 'disabled';
            $message = 'Прохождение теста отключено.';
        } elseif ($availableFrom && $now->lt($availableFrom)) {
            $available = false;
            $status = 'not_started';
            $message = 'Тест будет доступен с ' . $availableFrom->format('d.m.Y H:i') . '.';
        } elseif ($availableTo && $now->gt($availableTo)) {
            $available = false;
            $status = 'ended';
            $message = 'Срок прохождения теста истёк ' . $availableTo->format('d.m.Y H:i') . '.';
        }

        return [
            'available' => $available,
            'status' => $status,
            'message' => $message,
            'available_from' => $availableFrom?->format('Y-m-d\TH:i'),
            'available_to' => $availableTo?->format('Y-m-d\TH:i'),
            'timezone' => $timezone,
        ];
    }

    private function parseAvailabilityMoment(mixed $value, string $timezone): ?Carbon
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value), $timezone)->setTimezone($timezone);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
