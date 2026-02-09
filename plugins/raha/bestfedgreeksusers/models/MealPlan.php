<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

use RAHA\BFGMM\Models\Configurations;
use RAHA\BestFedGreeksUsers\Models\House;

use Renatio\DynamicPDF\Classes\PDF;
use Cms\Classes\Controller as CMSController;

class LayoutHelper {
    use \System\Traits\ViewMaker;

    public function __construct() {
        $this->layoutPath = [dirname(dirname(dirname(__FILE__))) . '/bfgmm/layouts'];
    }
}

/**
 * Meal Plan Model
 */
class MealPlan extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_meal_plans';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'user_id',
        'date',
        'cutoff_time',
        'type',
        'time_slot',
        'repeat',
        'bring_guest',
        'sent',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [
        'user'=>'RAHA\BestFedGreeksUsers\Models\User'
    ];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];

    public static function viewSignups($bfg_house_id, $date) {
        $house = House::find($bfg_house_id);
        $date = date('Y-m-d', strtotime($date));

        $layout_helper = new LayoutHelper();
        $headers = [];

        $layout = $layout_helper->makeLayout('meal_signups');
        $layout_obj = new \Renatio\DynamicPDF\Models\Layout([
            'content_html'=>$layout
        ]);

        $directory = dirname(dirname(dirname(__FILE__))) . '/bfgmm';
        $css_path = $directory . '/assets/meal_signups_print.css';

        $my_contents = file_get_contents($css_path);

        $available_meals = $house->getMealTypesOfferedOnDayOfWeek(strtolower(date('l', strtotime($date))));

        foreach($available_meals as $available_meal) {

        }

        $display_rows = [];
        $rows = MealPlan::query()
        ->join('users', 'users.id', '=', 'bfg_meal_plans.user_id')
        ->where('bfg_meal_plans.date', date('Y-m-d 00:00:00', strtotime($date)))
        ->where('users.bfg_house_id', $bfg_house_id)
        ->orderBy('users.name', 'bfg_meal_plans.time_slot')
        ->get();

        $grouped_rows = $rows->groupBy('type')->toArray();

        foreach($grouped_rows as $type=>$rows) {
            uasort($rows, function($a, $b) {
                $time_diff = strtotime($a['time_slot']) - strtotime($b['time_slot']);
                return $a['time_slot'] == '00:00:00' && $b['time_slot'] == '00:00:00' ? strcmp($a['name'], $b['name']) : ($time_diff == 0 ? strcmp($a['name'], $b['name']) : $time_diff);
            });

            $rows = array_values($rows);

            $group_counts = [];
            $seen_group = "";
            $cur_group_count = 0;
            $cur_idx = 0;
            foreach($rows as $idx=>$row) {
                $count = 0;
                $my_group = ($row['time_slot'] != '00:00:00' ? date('g:i A', strtotime($row['time_slot'])) : '') . ' ' . $type . ' Signups';
                if(!$seen_group || $seen_group != $my_group) {
                    if($seen_group && count($display_rows[$cur_idx]['users']) != 4) {
                        while(count($display_rows[$cur_idx]['users']) < 4) {
                            $display_rows[$cur_idx]['users'][] = '-';
                        }
                    }

                    $display_rows[] = [
                        'type'=>'group',
                        'display'=>$my_group,
                        'colspan'=>4
                    ];
                    $seen_group = $my_group;
                    $group_counts[$seen_group] = 0;
                    $cur_idx = count($display_rows);
                    $display_rows[$cur_idx] = [
                        'type'=>'user',
                        'users'=>[]
                    ];
                    $cur_group_count = 0;
                }

                if($cur_group_count >= 4) {
                    $cur_idx = count($display_rows);
                    $cur_group_count = 0;
                    $display_rows[$cur_idx] = [
                        'type'=>'user',
                        'users'=>[]
                    ];
                }

                $display_rows[$cur_idx]['users'][] = $row['name'];
                $cur_group_count++;
                $group_counts[$seen_group]++;
            }

            foreach($display_rows as &$display_row) {
                $display = array_key_exists('display', $display_row) ? $display_row['display'] : '';
                if($display_row['type'] == 'group' && array_key_exists($display, $group_counts)) {
                    $display_row['display'] .= ' (' . $group_counts[$display] . ')';
                }
            }

            unset($display_row);
        }

        $data = [
            'css'=>$my_contents,
            'title'=>'Signups',
            'house_name'=>$house->name,
            'date'=>date('m/d/Y', strtotime($date)),
            'rows'=>$display_rows
        ];

        $twig = (new CMSController)->getTwig();

        $template = $twig->createTemplate($layout_obj->content_html);

        $html = $template->render($data);

        return PDF::loadLayout($layout_obj, $data)
        ->stream($house->name . ' Signups On' . date('m/d/Y', strtotime($date)) . '.pdf');
    }
}
