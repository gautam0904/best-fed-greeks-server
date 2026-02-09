<?php namespace RAHA\BFGMM\Models;

use Model;
use RAHA\BestFedGreeksUsers\Models\House;
use Renatio\DynamicPDF\Classes\PDF;
use Cms\Classes\Controller as CMSController;

class LayoutHelper {
    use \System\Traits\ViewMaker;

    public function __construct() {
        $this->layoutPath = [dirname(dirname(__FILE__)) . '/layouts'];
    }
}

class MenuDish extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_menu_dishes';

    protected $primaryKey = 'id';

    protected $guarded  = ['created_at'];

    // public $exists = false;

    // public $timestamps = true;

    public static function viewMenu($bfg_house_id, $start_date, $end_date, $view_type='agendaWeek') {
        $layout_helper = new LayoutHelper();
        $headers = [];
        if($view_type == 'month') {
            $layout = $layout_helper->makeLayout('menu_print_month');
            $layout_obj = new \Renatio\DynamicPDF\Models\Layout([
                'content_html'=>$layout
            ]);

            $headers = [
                'SUN',
                'MON',
                'TUE',
                'WED',
                'THU',
                'FRI',
                'SAT'
            ];

            throw new \Exception('Not supported');
        }
        elseif($view_type == 'agendaWeek') {
            $layout = $layout_helper->makeLayout('menu_print_week');
            $layout_obj = new \Renatio\DynamicPDF\Models\Layout([
                'content_html'=>$layout
            ]);
        }
        else {
            throw new \Exception('Unable to load view');
        }

        $start_date = date('Y-m-d 00:00:00', strtotime($start_date));
        $end_date = date('Y-m-d 23:59:59', strtotime($end_date));
        $menu_dishes = MenuDish::select(['id'])
        ->selectRaw('
            name,
            date_time,
            CASE
                WHEN meal_type = "Breakfast" THEN 0
                WHEN meal_type = "Lunch" THEN 1
                WHEN meal_type = "Dinner" THEN 2
                WHEN meal_type = "Brunch" THEN 3
            END as meal_type_order,
            meal_type
        ')
        ->where('approved', 1)
        ->where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start_date, $end_date])
        ->orderBy('date_time')
        ->orderBy('meal_type_order')
        ->orderBy('order')
        ->orderBy('id')
        ->get()
        ->toArray();

        $menu_dishes_by_meal_type_day = [];
        $menu_dishes_by_meal_type = [];
        $brunch_dishes_by_day = [];
        $distinct_days = [];
        foreach($menu_dishes as $menu_dish) {
            $meal_type = $menu_dish['meal_type'];
            $date = date('l', strtotime($menu_dish['date_time']));

            if($meal_type == 'Brunch') {
                if(!array_key_exists($date, $brunch_dishes_by_day)) {
                    $brunch_dishes_by_day[$date] = [
                        'dishes'=>[]
                    ];
                }

                $brunch_dishes_by_day[$date]['dishes'][] = $menu_dish['name'];
                continue;
            }

            if(!array_key_exists($meal_type, $menu_dishes_by_meal_type_day)) {
                $menu_dishes_by_meal_type_day[$meal_type] = [
                    'display'=>$meal_type,
                    'meal_types_by_day'=>[]
                ];
            }

            if(!array_key_exists($date, $menu_dishes_by_meal_type_day[$meal_type]['meal_types_by_day'])) {
                $menu_dishes_by_meal_type_day[$meal_type]['meal_types_by_day'][$date] = [
                    'display'=>$date,
                    'dishes'=>[]
                ];
            }

            $menu_dishes_by_meal_type_day[$menu_dish['meal_type']]['meal_types_by_day'][$date]['dishes'][] = $menu_dish['name'];
            $distinct_days[$date] = true;
        }

        $menu_dish_rows = [];
        if($menu_dishes_by_meal_type_day) {
            $meal_types = array_keys($menu_dishes_by_meal_type_day);

            $distinct_days = array_keys($distinct_days);
            $count = count($distinct_days);

            for($i = 0; $i < $count; $i++) {
                $day_columns = [];
                $dish_columns = [];

                foreach($meal_types as $meal_type) {
                    $day_dishes = array_values($menu_dishes_by_meal_type_day[$meal_type]['meal_types_by_day']);

                    $day_columns[] = [
                        'cls'=>'pdf-day-display',
                        'display'=>array_key_exists($i, $day_dishes) ? $day_dishes[$i]['display'] : ''
                    ];
                    $dish_columns[] = [
                        'cls'=>'pdf-dish-name',
                        'display'=>array_key_exists($i, $day_dishes) ? implode(', ', $day_dishes[$i]['dishes']) : ''
                    ];
                }

                $meal_type_count = count($meal_types);
                foreach($meal_types as $meal_type) {
                    $menu_dishes_by_meal_type_day[$meal_type]['width'] =number_format((1 / $meal_type_count) * 100, 2);
                }

                $menu_dish_rows[] = $day_columns;
                $menu_dish_rows[] = $dish_columns;
            }
        }

        $meal_types_count = count(array_keys($menu_dishes_by_meal_type_day));
        if($brunch_dishes_by_day && false) {
            $brunch_dishes = array_values($brunch_dishes_by_day);
            $brunch_dish_days = array_keys($brunch_dishes_by_day);

            $day_columns = [];
            $dish_columns = [];
            for($i = 0; $i < $meal_types_count; $i++) {
                $day_columns[] = [
                    'cls'=>'pdf-meal-type',
                    'display'=>array_key_exists($i, $brunch_dish_days) ? $brunch_dish_days[$i] . ' Brunch' : ''
                ];

                $dish_columns[] = [
                    'cls'=>'pdf-dish-name',
                    'display'=>array_key_exists($i, $brunch_dishes) ? implode(',', $brunch_dishes[$i]['dishes']) : ''
                ];
            }

            $menu_dish_rows[] = $day_columns;
            $menu_dish_rows[] = $dish_columns;
        }

        $has_brunch = false;
        if($brunch_dishes_by_day) {
            $has_brunch = true;
        }

        $start_date_time = strtotime($start_date);
        $end_date_time = strtotime($end_date);
        $current_time = $start_date_time;

        $house = House::find($bfg_house_id);

        $directory = dirname(dirname(__FILE__));
        $css_path = $directory . '/assets/menu_builder_print.css';

        $my_contents = file_get_contents($css_path);

        $data = [
            'css'=>$my_contents,
            'title'=>'Menu',
            'house_name'=>$house->name,
            'date_range'=>date('m/d/Y', $start_date_time) . ' - ' . date('m/d/Y', $end_date_time),
            'chef_name'=>$house->chef_name,
            'menu_dish_rows'=>$menu_dish_rows,
            'dishes_by_meal_type_day'=>$menu_dishes_by_meal_type_day,
            'brunch_dishes_by_day'=>$brunch_dishes_by_day,
            'has_brunch'=>$has_brunch
        ];

        $twig = (new CMSController)->getTwig();

        $template = $twig->createTemplate($layout_obj->content_html);

        $html = $template->render($data);

        return PDF::loadLayout($layout_obj, $data)
        ->stream($house->name . ' Weekly Menu ' . date('m-d-Y', $start_date_time) . ' To ' . date('m-d-Y', $end_date_time) . '.pdf');
    }

    public static function hasAllMenuDishesApproved($bfg_house_id, $start_date, $end_date) {
        $atleast_one = false;
        $all_approved = true;

        $start_date = date('Y-m-d 00:00:00', strtotime($start_date));
        $end_date = date('Y-m-d 23:59:59', strtotime($end_date));
        $menu_dishes = MenuDish::select(['id', 'approved'])
        ->where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start_date, $end_date])
        ->orderBy('id')
        ->get()
        ->toArray();

        $atleast_one = count($menu_dishes) > 0;
        foreach($menu_dishes as $menu_dish) {
            $all_approved = $all_approved && intval($menu_dish['approved']) === 1;
        }

        return $atleast_one && $all_approved;
    }

    public static function getHouseMenuLinkForStudents($bfg_house_id, $start_date, $end_date) { 
        $has_all_menu_dishes_approved = MenuDish::hasAllMenuDishesApproved($bfg_house_id, $start_date, $end_date);

        $link = url('house-menu?' . http_build_query([
            'bfg_house_id'=>$bfg_house_id,
            'start_date'=>$start_date,
            'end_date'=>$end_date
        ]));

        return $has_all_menu_dishes_approved ? $link : '';
    }
}
