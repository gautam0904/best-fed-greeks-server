<?php namespace RAHA\BFGMM\Models;

use Model;

class Checklist extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_checklists';

    protected $primaryKey = 'id';

    protected $guarded  = ['none'];
}