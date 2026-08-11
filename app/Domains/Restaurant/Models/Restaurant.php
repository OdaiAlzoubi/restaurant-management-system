<?php

namespace App\Domains\Restaurant\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Restaurant extends Model
{
    use HasFactory, HasTranslations;

    protected $translatable = ['name'];

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'default_locale',
        'supported_locales',
        'currency_code',
        'tax_rate',
        'service_charge_rate',
        'timezone',
        'is_active',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    protected function casts(): array
    {
        return [
            'supported_locales' => 'array',
            'tax_rate' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
