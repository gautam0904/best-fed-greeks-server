<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Mail;
use Event;
use Illuminate\Http\Response;
use RAHA\JWTAuth\Models\User;
use Illuminate\Routing\Controller;
use RAHA\JWTAuth\Classes\JWTAuth;
use RAHA\JWTAuth\Classes\AuthAdapter;
use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\JWTAuth\Models\Settings;
use RAHA\JWTAuth\Http\Requests\RegisterRequest;
use RAHA\JWTAuth\Http\Controllers\Traits\CanMakeUrl;
use RainLab\User\Models\Settings as RainLabUserSettings;
use RAHA\JWTAuth\Http\Controllers\Traits\CanSendMail;

use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\TechnicalSupport;
use RAHA\BestFedGreeksUsers\Models\OptionValues;
use RAHA\BestFedGreeksUsers\Models\PushNotification;

class UserController extends Controller {
	use CanMakeUrl;
	use CanSendMail;

	public function register(
		JWTAuth $auth,
		RegisterRequest $request
	) {
		if (!$this->canRegister()) {
            return response()->json(
                ['error' => 'registration_disabled'],
                Response::HTTP_UNAUTHORIZED
            );
        }


		if(!$request->has('access_code')) {
			return response()->json([
				'success'=>false,
				'message'=>'No access code provided'
			]);
		}

		$is_live_out_code = false;
		$house = House::where('live_out_access_code', $request->get('access_code'))->first();

		if($house) {
			$is_live_out_code = true;
		}
		else {
			$house = House::where('access_code', $request->get('access_code'))->first();
		}

		if(!$house) {
			return response()->json([
				'success'=>false,
				'message'=>'Invalid access code'
			]);
		}

		// if($request->has('email') && is_string($request->get('email'))) {
		// 	$email = $request->get('email');
		// 	$email_parts = explode('@', $email);
		// 	$suffix = $email_parts[count($email_parts) - 1];
		// 	$mail_domains = explode(',', $house['mail_domain']);

		// 	if(!in_array($suffix, $mail_domains) && !in_array($email, $mail_domains)) {
		// 		$valid_domains = [];
		// 		foreach($mail_domains as $mail_domain) {
		// 			if(strpos($mail_domain, '@') === false) {
		// 				$valid_domains[] = trim($mail_domain,"@"); 
		// 			}
		// 		}
		// 		return [
		// 			'success'=>false,
		// 			'message'=>'Must enter an mail account ending with <b>' . implode(',', $valid_domains) . '</b> or be setup with access.'
		// 		];
		// 	}
		// }

		$max_users = $house['max_users'];
		$current_users = User::where('bfg_house_id', $house['id'])
		->where('id', '!=', $house['test_user_id'])->count();

		if($current_users + 1 > $max_users) {
			return [
				'success'=>false,
				'message'=>'Max users for this access code has been reached. Please contact your system administrator'
			];
		} 

        $data = $request->all();
		$activationMode = $this->getActivationMode();

		try {
			$user = $auth->register($data, ($activationMode == 'auto'));
		}
		catch(\Exception $e) {
			return [
				'success'=>false,
				'message'=>$e->getMessage()
			];
		}

		if($is_live_out_code) {
			$user['live_out_designation'] = 1;
		}

		$user['bfg_house_id'] = $house['id'];
		$user->save();

		if ($activationMode == 'email') {
            $this->sendActivationEmail($user);
        }

        return response()->json([
        	'success'=>true,
        	'message'=>'Please check your email to activate your account'
        ], Response::HTTP_CREATED);
	}

	public function loadConfig() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$backend_auth = new AuthBackendAdapter();
		$backend_user = $backend_auth->user();

		$topics = [];

		$house = NULL;
		if($user) {
			$topics = PushNotification::getTopicsForStudent($user);
			$house = $user->house;
		}
		elseif($backend_user) {
			$topics = PushNotification::getTopicsForChef($backend_user);
		}

		return [
			'push_notifications'=>[
				'topics'=>$topics
			],
			'enabled_app_functions'=> [
				'meal_ratings'=>$house ? !boolval($house->disableMealRatings()) : false,
                'chef_ratings'=>$house ? !boolval($house->disableChefRatings()) : false,
                'requests_comments'=>$house ? !boolval($house->disableRequestsComments()) : false,
                'meal_likes'=>$house ? !boolval($house->disableMealLikes()) : false,
                'chat'=>$house ? !boolval($house->disableChat()) : false,
                'chat_interactions'=>$house ? !boolval($house->disableChatInteractions()) : false,
			]
		];
	}

	public function saveTechnicalSupportInfo() {
		$request = request();
		$data = $request->all();

		if(!array_key_exists('email', $data) || strpos($data['email'], '@') === false) {
            return response()->json(
                ['error' => 'email_invalid', 'message'=>'Please provide a valid email'],
                500
            );
		}

		$user_id = 0;
		$technical_support_data = [
			'user_id'=>$user_id,
			'email'=>$data['email'],
			'bfg_house_id'=>0,
			'house_name'=>$data['houseName'],
			'college'=>$data['collegeName'],
			'issue'=>$data['comment']
		];

		TechnicalSupport::create($technical_support_data);

		Mail::send(
            'raha.bestfedgreeksusers::mail.technical_support',
            $technical_support_data,
            function ($message) use ($technical_support_data) {
                $message->to('support@rahadigital.com', 'RAHA Digital');
                $message->replyTo($technical_support_data['email']);
            }
        );

		return response()->json([
			'success'=>true
		]);
	}

	public function loadTechnicalSupportInfo() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$data = [
			'success'=>true
		];

		if($user) {
			$data['name'] = $user->name;
			$data['email'] = $user->email;
			$data['house'] = $user->house->name;
			$data['college'] = 'KU';
		}
		else {
			$auth = new AuthBackendAdapter();
			$backend_user = $auth->user();

			if($backend_user) {
				$houses = $backend_user->houses->toArray();
				$data['name'] = $backend_user->first_name . ' ' . $backend_user->last_name;
				$data['email'] = $backend_user->email;
				$data['house'] = count($houses) > 0 ? $houses[0]['name'] : '';
				$data['college'] = 'KU';
			}
		}

		return response()->json($data);
	}

	public function loadProfile() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$house = $user->house;
		$user_option_value_recs = $user->option_values;

		$user_option_values = $user_option_value_recs->pluck('id')->toArray();

		$dietary_preferences = $allergies = [];

		$allergies = OptionValues::select(['name', 'id'])->where('type', 'allergies')
		->orderBy('name')->get()->toArray();

		$dietary_preferences = OptionValues::select(['name', 'id'])->where('type', 'dietary_preferences')
		->orderBy('name')->get()->toArray();

		foreach($allergies as &$allergy) {
			$allergy['checked'] = in_array($allergy['id'], $user_option_values);
		}

		unset($allergy);

		foreach($dietary_preferences as &$diet_pref) {
			$diet_pref['checked'] = in_array($diet_pref['id'], $user_option_values);
		}

		unset($diet_pref);

		return response()->json([
        	'success'=>true,
        	'user'=>$user,
        	'house'=>$house->name,
        	'allergies'=>$allergies,
        	'dietary_preferences'=>$dietary_preferences,
        	'live_out_designation'=>$user->live_out_designation
        ], Response::HTTP_CREATED);
	}

	public function saveProfile() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();
		$option_value_ids = array_merge($data['allergy_ids'], $data['diet_ids']);
		$account = $data['account'];

		if(array_key_exists('name', $data) && is_string($data['name'])) {
			$user->name = substr($data['name'], 0, 200);
		}

		$user->option_values = $option_value_ids ? $option_value_ids : null;
		$user->live_out_designation = array_get($data, 'live_out_designation', 0) ? 1 : 0;
		$user->save();

		$dietary_preferences = [];
		$allergies = [];
		foreach($user->option_values as $option_value) {
			if($option_value->type == 'allergies') {
				$allergies[] = $option_value->name;
			}

			if($option_value->type == 'dietary_preferences') {
				$dietary_preferences[] = $option_value->name;
			}
		}

		$user->allergies = implode(',', $allergies);
		$user->dietary_preferences = implode(',', $dietary_preferences);

		$user->save();

		if($account['password']) {
			try {
				$user->fill($account);
				$user->save();
			}
			catch(\Exception $e) {
				return response()->json([
		        	'success'=>false,
		        	'message'=>$e->getMessage()
		        ], Response::HTTP_CREATED);
			}
		}

		return response()->json([
        	'success'=>true,
        	'message'=>'Successfully save account settings'
        ], Response::HTTP_CREATED);
	}

	/**
     * Check if the settings allow user registration
     *
     * @return boolean
     */
    protected function canRegister() {
        return RainLabUserSettings::get('allow_registration', true);
    }

    /**
     * Get the activation mode from configuration as string
     *
     * @return string
     */
    protected function getActivationMode() {
        switch (RainLabUserSettings::get('activate_mode')) {
            case RainLabUserSettings::ACTIVATE_USER:
                return 'email';
            case RainLabUserSettings::ACTIVATE_AUTO:
                return 'auto';
        }

        return 'manual';
    }

    /**
     * Sends the activation email to a user
     *
     * @param User $user
     *
     * @return void
     */
    protected function sendActivationEmail(User $user) {
        $code = implode('!', [$user->id, $user->getActivationCode()]);
        $link = $this->makeActivationUrl($code);

        $data = [
            'name' => $user->name,
            'link' => $link,
            'code' => $code
        ];

        $this->sendMail(
            $user->email,
            $user->name,
            'rainlab.user::mail.activate', $data
        );
    }

    /**
     * Returns a link used to activate the user account.
     *
     * @param string $code
     *
     * @return string
     */
    protected function makeActivationUrl($code) {
        $url = Settings::get('activation_url');
        return $this->makeUrl($url, $code);
    }
}