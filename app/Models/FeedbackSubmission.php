<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackSubmission extends Model
{
    // English labels are translation keys (see lang/fr.json and lang/rw.json).
    public const TYPES = [
        'compliment' => 'Compliment',
        'suggestion' => 'Suggestion',
        'complaint' => 'Complaint',
        'general' => 'General Feedback',
    ];

    public const CATEGORIES = [
        'food_beverage' => 'Food and Beverage',
        'customer_service' => 'Customer Service',
        'waiting_time' => 'Waiting Time',
        'cleanliness' => 'Cleanliness',
        'environment' => 'Restaurant Environment',
        'other' => 'Other',
    ];

    public const STATUSES = ['new' => 'New', 'reviewed' => 'Reviewed', 'resolved' => 'Resolved'];

    /** A rating at or below this value shows an optional follow-up question. */
    public const LOW_RATING = 2;

    public const RATINGS = [
        'food_quality' => [
            'title' => 'Food Quality',
            'description' => 'Taste, freshness and presentation of your meal.',
            'followup' => 'Could you tell us what went wrong with your food?',
        ],
        'staff_friendliness' => [
            'title' => 'Staff Friendliness',
            'description' => 'How welcoming and polite our team was.',
            'followup' => 'How could our team have been more welcoming?',
        ],
        'staff_responsiveness' => [
            'title' => 'Staff Responsiveness',
            'description' => 'How quickly staff noticed and met your needs.',
            'followup' => 'When did you need help, and how long did you wait?',
        ],
        'waiting_time' => [
            'title' => 'Waiting Time',
            'description' => 'How long you waited to be seated, served and to receive your bill.',
            'followup' => 'How long did you wait, and for what?',
        ],
        'cleanliness' => [
            'title' => 'Restaurant Cleanliness',
            'description' => 'Tables, floors, restrooms and the general tidiness.',
            'followup' => 'What did you find unclean or untidy?',
        ],
        'overall_satisfaction' => [
            'title' => 'Overall Satisfaction',
            'description' => 'Your overall impression of today’s visit.',
            'followup' => 'What would have made your visit better?',
        ],
    ];

    protected $fillable = [
        'reference', 'restaurant_table_id', 'type', 'category', 'comments',
        'food_quality', 'staff_friendliness', 'staff_responsiveness', 'waiting_time', 'cleanliness', 'overall_satisfaction',
        'followups', 'guest_name', 'guest_contact', 'locale', 'photo_path', 'status',
    ];

    protected function casts(): array
    {
        return ['followups' => 'array'];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }
}
