<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;


use Illuminate\Routing\Controller;

use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\HouseLocation;

class BackendController extends Controller {
	private $_houses = false;
    private $_house_locations = false;

	protected function getHouses() {
		if(is_array($this->_houses)) return $this->_houses;

		$user = $this->getUser();
		$houses = [];

		if($this->isSuperChef()) {
            $houses = House::get();
        }
        else {
            $houses = $user->houses;
        }

        $this->_houses = $houses;

		return $houses;
	}

    protected function getHouseLocations() {
        if(is_array($this->_house_locations)) return $this->_house_locations;

        $all_house_locations = HouseLocation::get()->keyBy('id');
        $user = $this->getUser();
        $houses = $this->getHouses();
        $houses = $houses->sortBy('name');
        $house_locations = [];
        foreach($houses as $house) {
            $location_id = $house->bfg_house_location_id;
            if(!array_key_exists($location_id, $house_locations)) {
                $house_locations[$location_id] = [
                    'id'=>$location_id,
                    'name'=>$all_house_locations->has($location_id) ? $all_house_locations[$location_id]->name : 'N/A',
                    'houses'=>collect([])
                ];
            }

            $house_locations[$location_id]['houses']->push($house);
        }

        ksort($house_locations);

        $this->_house_locations = collect(array_values($house_locations));

        return $this->_house_locations;
    }

	protected function userApartOfHouse(int $house_id) {
        $user = $this->getUser();
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $apart = false;
        $houses = [];
        if($menu_builder_admin) {
            $houses = House::select()->get()->toArray();
        }
        else {
            $houses = $user->houses->toArray(); // Only their houses
        }

        foreach($houses as $house) {
            $my_house_id = intval($house['id']);

            if($my_house_id === $house_id) {
                $apart = true;
                break;
            }
        }

        return $apart;
    }

    protected function getUser() {
    	$auth = new AuthBackendAdapter();
		return $auth->user();
    }

    protected function isSuperChef() {
    	$user = $this->getUser();

    	return $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
    }

    protected function getHouseUsers($house) {
    	return $house->getUsers();
    }
}