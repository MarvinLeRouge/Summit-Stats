<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'type', 'environment', 'date', 'comment', 'gpx_path',
        // Stats globales
        'distance_km', 'elevation_gain', 'elevation_loss',
        'duration_seconds', 'moving_duration_seconds',
        'avg_speed_kmh', 'avg_speed_moving_kmh',
        'avg_ascent_speed_mh', 'summit_ascent_speed_mh', 'longest_ascent_speed_mh', 'longest_ascent_distance_km',
        'avg_flat_speed_kmh', 'avg_descent_speed_kmh', 'avg_descent_rate_mh',
        // Répartition globale
        'pct_ascent', 'pct_flat', 'pct_descent',
        // Répartition montée par classe de pente
        'pct_ascent_lt5', 'pct_ascent_5_15', 'pct_ascent_15_25', 'pct_ascent_25_35', 'pct_ascent_gt35',
        // Répartition descente par classe de pente
        'pct_descent_lt5', 'pct_descent_5_15', 'pct_descent_15_25', 'pct_descent_25_35', 'pct_descent_gt35',
    ];

    /** Server-side file path and owner id: never sent to clients, viewers included. */
    protected $hidden = ['gpx_path', 'user_id'];

    protected $casts = [
        'date' => 'date',
        'distance_km' => 'float',
        'elevation_gain' => 'integer',
        'elevation_loss' => 'integer',
        'duration_seconds' => 'integer',
        'moving_duration_seconds' => 'integer',
        'avg_speed_kmh' => 'float',
        'avg_speed_moving_kmh' => 'float',
        'avg_ascent_speed_mh' => 'float',
        'summit_ascent_speed_mh' => 'float',
        'longest_ascent_speed_mh' => 'float',
        'longest_ascent_distance_km' => 'float',
        'avg_flat_speed_kmh' => 'float',
        'avg_descent_speed_kmh' => 'float',
        'avg_descent_rate_mh' => 'float',
        'pct_ascent' => 'float',
        'pct_flat' => 'float',
        'pct_descent' => 'float',
        'pct_ascent_lt5' => 'float',
        'pct_ascent_5_15' => 'float',
        'pct_ascent_15_25' => 'float',
        'pct_ascent_25_35' => 'float',
        'pct_ascent_gt35' => 'float',
        'pct_descent_lt5' => 'float',
        'pct_descent_5_15' => 'float',
        'pct_descent_15_25' => 'float',
        'pct_descent_25_35' => 'float',
        'pct_descent_gt35' => 'float',
    ];

    /**
     * Retourne les segments associés à cette activité.
     *
     * @return HasMany<Segment>
     */
    public function segments(): HasMany
    {
        return $this->hasMany(Segment::class);
    }

    /**
     * Retourne la durée formatée en heures et minutes.
     */
    public function getFormattedDurationAttribute(): string
    {
        $h = intdiv($this->duration_seconds, 3600);
        $m = intdiv($this->duration_seconds % 3600, 60);

        return sprintf('%dh%02d', $h, $m);
    }

    /**
     * Retourne les points de trace associés à cette activité, triés par ordre.
     *
     * @return HasMany<TrackPoint>
     */
    public function trackPoints(): HasMany
    {
        return $this->hasMany(TrackPoint::class)->orderBy('order');
    }

    /**
     * The user who uploaded the activity.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Viewers the owner shared the activity with.
     *
     * @return BelongsToMany<User, $this>
     */
    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_viewer')->withTimestamps();
    }

    /**
     * Restricts the query to the activities the user may read: their own and those shared with them.
     *
     * @param  Builder<Activity>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('user_id', $user->id)
            ->orWhereHas('viewers', fn (Builder $v) => $v->whereKey($user->id)));
    }
}
