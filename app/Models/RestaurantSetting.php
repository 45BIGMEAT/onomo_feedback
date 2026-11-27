<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    protected $fillable = ['manager_phone', 'privacy_notice'];

    /** The single settings row (created on first use). */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([]);
    }

    /** A safe tel: link, or null when the stored number does not look like a phone number. */
    public function telUri(): ?string
    {
        $phone = trim((string) $this->manager_phone);

        if (! preg_match('/^\+?[0-9][0-9\s().-]{5,19}$/', $phone)) {
            return null;
        }

        return 'tel:'.(str_starts_with($phone, '+') ? '+' : '').preg_replace('/\D/', '', $phone);
    }
}
