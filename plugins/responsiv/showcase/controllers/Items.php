<?php namespace Responsiv\Showcase\Controllers;

use Flash;
use Lang;
use BackendMenu;
use Backend\Classes\Controller;
use Responsiv\Showcase\Models\Item;

class Items extends Controller
{
    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController',
        'Backend.Behaviors.ReorderController'
    ];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $bodyClass = 'compact-container';

    public $requiredPermissions = ['responsiv.showcase.access_items'];

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Responsiv.Showcase', 'showcase', 'items');

        $this->addJs('/plugins/responsiv/showcase/assets/js/item-form.js');
    }

    /**
     * Deleted checked items.
     */
    public function index_onDelete()
    {
        if (($checkedIds = post('checked')) && is_array($checkedIds) && count($checkedIds)) {

            foreach ($checkedIds as $userId) {
                if (!$item = Item::find($userId)) continue;
                $item->delete();
            }

            Flash::success(Lang::get('responsiv.showcase::lang.items.delete_selected_success'));
        }
        else {
            Flash::error(Lang::get('responsiv.showcase::lang.items.delete_selected_empty'));
        }

        return $this->listRefresh();
    }

    /**
     * {@inheritDoc}
     */
    public function listInjectRowClass($record, $definition = null)
    {
        if (!$record->is_visible)
            return 'safe disabled';
    }

    //
    // Sorting
    //

    public function reorder()
    {
        $this->bodyClass = '';
        return $this->asExtension('ReorderController')->reorder();
    }
}