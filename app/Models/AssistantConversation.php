<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * One anonymous visitor's conversation with the public assistant.
 *
 * The visitor is identified by an encrypted HttpOnly cookie token; only its
 * SHA-256 hash is stored here, so a database leak cannot be replayed as a
 * session and no raw identifier is exposed in URLs.
 */
class AssistantConversation extends Model
{
    protected $fillable = ['visitor_hash', 'user_id', 'message_count', 'last_message_at'];

    protected function casts(): array
    {
        return [
            'message_count' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AssistantMessage::class, 'conversation_id')->orderBy('id');
    }

    /** Conversations untouched for longer than the retention window. */
    public function scopeStale(Builder $query, int $days): Builder
    {
        return $query->where(function (Builder $inner) use ($days) {
            $inner->where('last_message_at', '<', now()->subDays($days))
                ->orWhere(fn (Builder $empty) => $empty
                    ->whereNull('last_message_at')
                    ->where('created_at', '<', now()->subDays($days)));
        });
    }

    /** @return Collection<int, AssistantMessage> */
    public function recentMessages(int $limit): Collection
    {
        return $this->messages()->latest('id')->limit($limit)->get()->reverse()->values();
    }
}
