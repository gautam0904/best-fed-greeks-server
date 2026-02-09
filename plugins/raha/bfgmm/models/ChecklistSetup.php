<?php namespace RAHA\BFGMM\Models;

use Model;

class ChecklistSetup extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_checklist_setups';

    protected $primaryKey = 'id';

    protected $guarded  = ['none'];

    public static function typeToDisplay($type) {
    	return ucwords(str_replace('_', ' ', $type));
    }
}