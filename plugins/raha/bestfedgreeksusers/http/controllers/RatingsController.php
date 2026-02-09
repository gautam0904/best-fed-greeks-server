<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use RAHA\JWTAuth\Classes\AuthAdapter;
use Illuminate\Routing\Controller;

use Mail;

use RAHA\BestFedGreeksUsers\Models\Comment;
use RAHA\BestFedGreeksUsers\Models\ChefRatings;
use RAHA\BestFedGreeksUsers\Models\ChefRatingsHistory;
use RAHA\BestFedGreeksUsers\Models\MealRatings;
use RAHA\BestFedGreeksUsers\Models\MealRatingsHistory;
use RAHA\BFGMM\Models\Configurations;

class RatingsController extends Controller {
	public function saveComment() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();
		$house = $user->house;

		if($house->disableRequestsComments()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Requests and Comments is disabled for your house. Please try updating your app or contact technical support.'
			];
		}

		Comment::create([
			'user_id'=>$user->id,
			'bfg_house_id'=>$user->house->id,
			'message'=>$data['comment']
		]);

		$system_contact = Configurations::allHouseRequestsEmail();
		Mail::send(
            'raha.bestfedgreeksusers::mail.comment',
            [
            	'house_name'=>$house->name,
            	'comment'=>$data['comment']
            ],
            function ($message) use ($house, $system_contact) {
                $message->to($house->chef_email, $house->chef_name);
                $message->cc($system_contact);
            }
        );

		return [
			'success'=>true
		];
	}

	public function saveMealRating() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();
		$house = $user->house;

		if($house->disableMealRatings()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Meal ratings is disabled for your house. Please try updating your app or contact technical support.'
			];
		}

		$data['bfg_house_id'] = $house->id;
		$data['user_id'] = $user->id;
		$data['chef_user_id'] = $house->chef_user_id;
		$data['meal_date'] = date('Y-m-d', strtotime($data['meal_date']));
		$data['score'] = $data['rating'];
		$data['total_score'] = 5;

		$existing_meal_rating = MealRatings::where('user_id', $user->id)
		->where('meal_date', $data['meal_date'])
		->where('meal_type', $data['meal_type'])
		->first();

		if($existing_meal_rating) {
			MealRatingsHistory::create($existing_meal_rating->toArray());
			$existing_meal_rating->delete();
		}

		$meal_rating = MealRatings::create($data);

		return [
			'success'=>true
		];
	}

	public function saveChefRating() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();

		if($house->disableChefRatings()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Chef ratings is disabled for your house. Please try updating your app or contact technical support.'
			];
		}

		$data['bfg_house_id'] = $user->house->id;
		$data['chef_user_id'] = $user->house->chef_user_id;
		$data['user_id'] = $user->id;
		$data['score'] = $data['rating'];
		$data['total_score'] = 5;

		$existing_rating = ChefRatings::where('user_id', $user->id)
		->where('chef_user_id', $data['chef_user_id'])
		->first();

		if($existing_rating) {
			ChefRatingsHistory::create($existing_rating->toArray());
			$existing_rating->delete();
		}

		$chef_rating = ChefRatings::create($data);

		return [
			'success'=>true
		];
	}
}