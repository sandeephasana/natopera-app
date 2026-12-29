<?php

namespace App\Models;

use CodeIgniter\Model;

class EventRatingModel extends Model
{
    protected $table            = 'event_ratings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['event_id', 'rater_id', 'participant_id', 'rating', 'created_at', 'updated_at'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules      = [
        'event_id'       => 'required|integer',
        'rater_id'       => 'required|integer',
        'participant_id' => 'required|integer',
        'rating'         => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[10]',
    ];

    public function getResults($eventId)
    {
        return $this->select('participant_id, AVG(rating) as avg_score, COUNT(id) as total_votes')
                    ->where('event_id', $eventId)
                    ->groupBy('participant_id')
                    ->orderBy('avg_score', 'DESC')
                    ->orderBy('total_votes', 'DESC')
                    ->findAll();
    }

    public function hasRated($eventId, $raterId, $participantId)
    {
        return $this->where('event_id', $eventId)
                    ->where('rater_id', $raterId)
                    ->where('participant_id', $participantId)
                    ->first();
    }
}
