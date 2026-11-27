<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistanceRequest extends Model
{
    public const TYPES = [
        'waiter' => ['title' => 'Request a Waiter', 'description' => 'Ask a waiter to come to your table.'],
        'order_help' => ['title' => 'Assistance with My Order', 'description' => 'Questions or changes about what you ordered.'],
        'delayed_order' => ['title' => 'Delayed Order', 'description' => 'Your food or drinks are taking longer than expected.'],
        'information' => ['title' => 'Request Restaurant Information', 'description' => 'Menu, opening hours, facilities or other information.'],
        'manager' => ['title' => 'Request Manager Assistance', 'description' => 'Ask for the manager to attend to your table.'],
        'other' => ['title' => 'Other Assistance', 'description' => 'Anything else you need help with.'],
    ];

    public const STATUSES = ['received' => 'Received', 'in_progress' => 'In progress', 'done' => 'Done'];

    protected $fillable = ['reference', 'restaurant_table_id', 'type', 'message', 'status'];

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }
}
