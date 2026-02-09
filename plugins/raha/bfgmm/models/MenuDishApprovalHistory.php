<?php namespace RAHA\BFGMM\Models;

use Model;

class MenuDishApprovalHistory extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_menu_dish_approval_history';

    protected $primaryKey = 'id';

    protected $guarded  = ['none'];
}