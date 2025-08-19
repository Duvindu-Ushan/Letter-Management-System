<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterTrackModel extends Model
{
    protected $table = 'letter_location';
    protected $primaryKey = 'id';
    protected $allowedFields = ['letter_ref_num','location_id','letter_status'];

    
}
