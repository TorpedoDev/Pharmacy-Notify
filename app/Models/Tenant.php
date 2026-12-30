<?php

namespace App\Models;

use App\Support\Governorates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    // logo (the pharmacy photo) && commercial_number ------> nullable
    protected $fillable = ['name' , 'logo' , 'phone' , 'commercial_number' , 'owner_name' , 'purchasing_manager_name' , 'governorate' , 'area' , 'whatsapp_waba_id' , 'whatsapp_phone_number_id' , 'whatsapp_business_id' , 'whatsapp_access_token' , 'whatsapp_connected' , 'whatsapp_token_expires_at' , 'refill_reminder_enabled' , 'refill_reminder_days_before'];

    protected $casts = ['whatsapp_token_expires_at' => 'datetime', 'refill_reminder_enabled' => 'boolean'];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    public function medications()
    {
        return $this->hasMany(Medication::class);
    }

    public function prescription()
    {
        return $this->hasMany(Prescription::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription state
    |--------------------------------------------------------------------------
    */

    /**
     * Tenants that can use the app today.
     */
    public function scopeWithActiveSubscription(Builder $query): Builder
    {
        return $query->whereHas('subscriptions', fn ($subscriptions) => $subscriptions->active());
    }

    /**
     * The subscription that gives access today (the one that ends last if more than one).
     */
    public function messageCredits()
    {
        return $this->hasMany(MessageCredit::class);
    }

    public function currentSubscription(): ?Subscription
    {
        return $this->subscriptions()->active()->orderByDesc('end_at')->first();
    }

    /**
     * A paid subscription that has not started yet.
     */
    public function upcomingSubscription(): ?Subscription
    {
        return $this->subscriptions()->upcoming()->orderBy('start_at')->first();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()->active()->exists();
    }

    /**
     * none | trial | active | expired
     */
    public function subscriptionState(): string
    {
        $current = $this->currentSubscription();

        if ($current) {
            return $current->is_trial ? 'trial' : 'active';
        }

        return $this->subscriptions()->exists() ? 'expired' : 'none';
    }

    /*
    |--------------------------------------------------------------------------
    | Contact details shown to the other pharmacy in marketplace orders
    |--------------------------------------------------------------------------
    */

    public function governorateLabel(): string
    {
        return Governorates::label($this->governorate);
    }

    public function addressLabel(): string
    {
        return collect([$this->governorateLabel(), $this->area])
            ->filter()
            ->implode(' - ');
    }

    /**
     * Phone in international format without "+" (Egypt by default), for wa.me links.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '20' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * wa.me link that opens a chat with this pharmacy, optionally with a prefilled message.
     */
    public function whatsappLink(?string $message = null): ?string
    {
        $number = $this->whatsappNumber();

        if (! $number) {
            return null;
        }

        return 'https://wa.me/' . $number . ($message ? '?text=' . rawurlencode($message) : '');
    }
}
