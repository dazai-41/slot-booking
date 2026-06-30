<?php
namespace App\Services;

use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SlotService
{
private const CACHE_KEY = 'slots:availability';

public function availability()
{
return Cache::lock('slots:availability:lock', 5)->block(3, function () {
return Cache::remember(self::CACHE_KEY, now()->addSeconds(10), function () {
return Slot::query()
->select('id as slot_id', 'capacity', 'remaining')
->orderBy('id')
->get();
});
});
}

public function createHold(Slot $slot, string $key): Hold
{
    return DB::transaction(function () use ($slot, $key) {
        $existing = Hold::where('idempotency_key', $key)->first();

        if ($existing) {
            return $existing;
        }

        $slot = Slot::whereKey($slot->id)->lockForUpdate()->first();

        if ($slot->remaining <= 0) {
            abort(409, 'Slot capacity exhausted');
        }

        return Hold::create([
            'slot_id' => $slot->id,
            'idempotency_key' => $key,
            'status' => 'held',
            'expires_at' => now()->addMinutes(5),
        ]);
    });
}

public function confirm(Hold $hold): Hold
{
    return DB::transaction(function () use ($hold) {
        $hold = Hold::whereKey($hold->id)->lockForUpdate()->first();

        if ($hold->status === 'confirmed') {
            return $hold;
        }

        if ($hold->status !== 'held') {
            abort(409, 'Hold is not active');
        }

        if ($hold->expires_at->isPast()) {
            abort(409, 'Hold expired');
        }

        $updated = Slot::whereKey($hold->slot_id)
            ->where('remaining', '>', 0)
            ->decrement('remaining');

        if ($updated === 0) {
            abort(409, 'Slot capacity exhausted');
        }

        $hold->update([
            'status' => 'confirmed'
        ]);

        Cache::forget(self::CACHE_KEY);

        return $hold;
    });
}

public function cancel(Hold $hold): Hold
{
    return DB::transaction(function () use ($hold) {
        $hold = Hold::whereKey($hold->id)->lockForUpdate()->first();

        if ($hold->status === 'cancelled') {
            return $hold;
        }

        if ($hold->status === 'confirmed') {
            Slot::whereKey($hold->slot_id)->increment('remaining');
        }

        $hold->update([
            'status' => 'cancelled'
        ]);

        Cache::forget(self::CACHE_KEY);

        return $hold;
    });
}

}