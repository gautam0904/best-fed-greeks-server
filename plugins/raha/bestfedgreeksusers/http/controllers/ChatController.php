<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Routing\Controller;
use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\JWTAuth\Classes\AuthAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\HouseChatMessages;
use RAHA\BestFedGreeksUsers\Models\HouseChatMessageInteraction;
use RAHA\BestFedGreeksUsers\Models\PushNotification;

class ChatController extends Controller {
	// Only for chefs with multiple houses
	public function loadList() {
		$houses = collect([]);
		$user = $this->getBackendUser();

		if($this->isSuperChef()) {
			$houses = House::get();
		}
		else {
			$houses = $user->houses;
		}

		$houses = $houses->filter(function($house) {
			return !$house->disableChat();
		});

		$house_ids_to_load_for = $houses->pluck('id');

		$latest_chat_messages = HouseChatMessages::selectRaw(
			implode(',', [
				'MAX(id) as last_message_id',
				'bfg_house_id',
				'substring_index(
					GROUP_CONCAT(message ORDER BY id DESC SEPARATOR \'[[SEP]]\'),
					\'[[SEP]]\',
					1
				) 
				as last_message',
				'MAX(created_at) as latest_created'
			])
		)
		->whereIn('bfg_house_id', $house_ids_to_load_for)
		->orderBy('latest_created', 'DESC')
		->groupBy('bfg_house_id')
		->get()
		->groupBy('bfg_house_id');

		$chat_list = [];
		foreach($houses as $house) {
			$latest_message = $latest_chat_messages->has($house->id) ? $latest_chat_messages->get($house->id)->first() : null;

			$chat = [
				'bfg_house_id'=>$house->id,
				'house_name'=>$house->name
			];

			if($latest_message) {
				$house_chat_message = HouseChatMessages::with('messageable')
				->whereId($latest_message->last_message_id)
				->first();

				if($house_chat_message->messageable) {
					$chat['user'] = !empty($house_chat_message->messageable->role_id) ?  $house_chat_message->messageable->first_name :  $house_chat_message->messageable->name;
				}
				else {
					$chat['user'] = 'N/A';
				}

				$name_parts = explode(' ', $chat['user']);
				$initial_parts = [];
				foreach($name_parts as $name_part) {
					$initial_parts[] = $name_part[0];
				}

				if(!empty($house_chat_message->messageable->role_id)) {
					$chat['user'] = 'Chef ' . $chat['user'];
					array_unshift($initial_parts, 'CHEF-');
				}

				$chat['user_initials'] = implode('', $initial_parts);
				$chat['message'] = $latest_message->last_message;
				$chat['created_at'] = date('m/d/Y h:i A', strtotime($latest_message->latest_created));
			}
			else {
				$chat['user_initials'] = 'N/A'; 
				$chat['message'] = 'No messages sent';
				$chat['created_at'] = null; 
			}

			$chat_list[] = $chat;
		}

		return response()->json([
			'success'=>true,
			'chat_list'=>$chat_list
		]);
	}

	// Primarily so we can house in same controller but control security separately.
	public function loadMessagesAsChef() {
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->backendUserApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$user = $this->getBackendUser();
		$messages = $this->loadMessages($bfg_house_id, $request->has('latest_message_id') ? $request->get('latest_message_id') : false, $request->has('earliest_message_id') ? $request->get('earliest_message_id') : false);

		return response()->json([
			'success'=>true,
			'user_id'=>'backend_' . $user->id,
			'messages'=>$messages,
			'interactions'=>$this->loadInteractions($bfg_house_id)
		]);
	}

	public function loadMessagesAsStudent() {
		$request = request();
		$user = $this->getUser();
		$bfg_house_id = $user->bfg_house_id;
		$messages = $this->loadMessages($bfg_house_id, $request->has('latest_message_id') ? $request->get('latest_message_id') : false, $request->has('earliest_message_id') ? $request->get('earliest_message_id') : false);

		return response()->json([
			'success'=>true,
			'user_id'=>'user_' . $user->id,
			'messages'=>$messages,
			'interactions'=>$this->loadInteractions($bfg_house_id)
		]);
	}

	public function sendMessageAsChef() {
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->backendUserApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$house = House::find($bfg_house_id);

		if($house->disableChat()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Chat is disabled for your house. Please try updating your app or contact technical support.',
				'messages'=>[]
			];
		}

		$new_messages = [];

		$user = $this->getBackendUser();
		$message = $user->messageable()->create([
			'bfg_house_id'=>$bfg_house_id,
			'message'=>$request->get('message')
		]);

		$new_messages = $this->loadMessages($bfg_house_id, $request->has('latest_message_id') ? $request->get('latest_message_id') : false);

		PushNotification::sendChatNotificationToStudent($house, $user, $message);

		return response()->json([
			'success'=>true,
			'messages'=>$new_messages
		]);
	}

	public function sendMessageAsStudent() {
		$request = request();
		$user = $this->getUser();
		$bfg_house_id = $user->bfg_house_id;
		$house = $user->house;

		if($house->disableChat()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Chat is disabled for your house. Please try updating your app or contact technical support.',
				'messages'=>[]
			];
		}

		$new_messages = [];

		$message = $user->messageable()->create([
			'bfg_house_id'=>$bfg_house_id,
			'message'=>$request->get('message')
		]);

		$new_messages = $this->loadMessages($bfg_house_id, $request->has('latest_message_id') ? $request->get('latest_message_id') : false);

		PushNotification::sendChatNotificationToChef($house, $user, $message);

		return response()->json([
			'success'=>true,
			'messages'=>$new_messages
		]);
	}

	public function addInteractionToMessageAsStudent() {
		$request = request();
		$message_id = $request->get('message_id');
		$interaction_type = $request->get('interaction_type');
		$user = $this->getUser();
		$bfg_house_id = $user->bfg_house_id;
		$house = $user->house;

		if($house->disableChatInteractions()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Chat interactions is disabled for your house. Please try updating your app or contact technical support.'
			];
		}

		$message_model = HouseChatMessages::where('id', $message_id)
		->where('bfg_house_id', $bfg_house_id)
		->first();

		if(!$message_model) {
			return response()->json([
				'success'=>false,
				'message'=>'Unable to find message'
			]);			
		}

		$current_interaction = $user->interactions()->where('message_id', $message_model->getKey())
		->first();

		$message = '';
		if($current_interaction) {
			// Remove if the same
			if($current_interaction->interaction_type == $interaction_type) {
				$current_interaction->delete();

				$message = 'Your reaction has been removed.';
			}
			else { // Update if different
				$current_interaction->interaction_type = $interaction_type;
				$current_interaction->save();

				$message = 'Your reaction has been updated.';
			}
		}
		else {
			$user->interactions()->create([
				'interaction_type'=>$interaction_type,
				'bfg_house_id'=>$bfg_house_id,
				'message_id'=>$message_model->getKey()
			]);

			$message = 'Your reaction has been created';
		}

		return response()->json([
			'success'=>true,
			'message'=> $message
		]);
	}

	public function addInteractionToMessageAsChef() {
		$request = request();
		$message_id = $request->get('message_id');
		$interaction_type = $request->get('interaction_type');
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->backendUserApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$house = House::find($bfg_house_id);

		if($house->disableChatInteractions()) {
			return [
				'success'=>true,
				'error'=>true,
				'message'=>'Chat interactions is disabled for your house. Please try updating your app or contact technical support.'
			];
		}

		$user = $this->getBackendUser();

		$message_model = HouseChatMessages::where('id', $message_id)
		->where('bfg_house_id', $bfg_house_id)
		->first();

		if(!$message_model) {
			return response()->json([
				'success'=>false,
				'message'=>'Unable to find message'
			]);			
		}

		$current_interaction = $user->interactions()->where('message_id', $message_model->getKey())
		->first();

		$message = '';
		if($current_interaction) {
			// Remove if the same
			if($current_interaction->interaction_type == $interaction_type) {
				$current_interaction->delete();

				$message = 'Your reaction has been removed.';
			}
			else { // Update if different
				$current_interaction->interaction_type = $interaction_type;
				$current_interaction->save();

				$message = 'Your reaction has been updated.';
			}
		}
		else {
			$user->interactions()->create([
				'interaction_type'=>$interaction_type,
				'bfg_house_id'=>$bfg_house_id,
				'message_id'=>$message_model->getKey()
			]);

			$message = 'Your reaction has been created';
		}

		return response()->json([
			'success'=>true,
			'message'=> $message
		]);
	}

	protected function loadMessages($bfg_house_id, $greater_than_id=false, $less_than_id=false) {
		$messages = [];

		$query = HouseChatMessages::where('bfg_house_id', $bfg_house_id)
		->with(['messageable' => function($q) {
			$q->withoutGlobalScopes();
		}]);

		$flip_order = false;
		// Mainly because of how infinite scroll operates
		if($less_than_id) {
			$query->where('id', '<', $less_than_id);
			$query->orderBy('created_at', 'DESC');
			$flip_order = true;
		}
		elseif($greater_than_id) {
			$query->where('id', '>', $greater_than_id);
			$query->orderBy('created_at', 'ASC');
		}
		else { // Find first 10 from max so we start in order then can refresh down or scroll up to refresh page
			$max = $query->max($query->qualifyColumn('id'));
			$query->where($query->qualifyColumn('id'), '<=', $max);
			$query->orderBy('created_at', 'DESC');
			$flip_order = true;
		}

		$message_records = $query->limit(10)->get();

		$message_ids = $message_records->pluck('id')->toArray();
		$all_interactions = HouseChatMessageInteraction::whereIn('message_id', $message_ids)
		->where('bfg_house_id', $bfg_house_id)
		->with(['interactor'])
		->get()
		->groupBy('message_id');

		foreach($message_records as $message_record) {
			$messageable = $message_record->messageable;

			if(!$messageable) continue;

			$message_interactions = $all_interactions->get($message_record->getKey());

			$interactions = [];
			if($message_interactions && $message_interactions->count() > 0) {
				foreach($message_interactions as $interaction) {
					if(empty($interactions[$interaction->interaction_type])) {
						$interactions[$interaction->interaction_type] = [];
					}

					$interactor = $interaction->interactor;
					$user_id = $interactor->role_id ? 'backend_' . $interactor->id : 'user_' . $interactor->id;
					$name = empty($interactor->role_id) ? $interactor->name : 'Chef ' . $interactor->first_name;

					$interactions[$interaction->interaction_type][] = [
						'user_id'=>$user_id,
						'name'=>$name,
						'updated_at'=>$interaction->updated_at->format('Y-m-d H:i:s')
					];
				}
			}

			$messages[] = [
				'id'=>$message_record->id,
				'user_id'=>$messageable->role_id ? 'backend_' . $messageable->id : 'user_' . $messageable->id,
				'user'=> empty($messageable->role_id) ? $messageable->name : 'Chef ' . $messageable->first_name,
				'message'=>$message_record->message,
				'interactions'=>$interactions,
				'created_at'=>date('m/d/Y h:i A', strtotime($message_record['created_at']))
			];
		}

		return $flip_order ? array_reverse($messages) : $messages;
	}

	protected function loadInteractions($bfg_house_id) {
		$request = request();
		$all_message_ids = $request->get('all_message_ids');
		$all_message_ids = $all_message_ids ? explode(',', $all_message_ids) : [];

		if(!count($all_message_ids)) return [];

		$message_records = HouseChatMessages::where('bfg_house_id', $bfg_house_id)
		->whereIn('id', $all_message_ids);

		$message_ids = $message_records->pluck('id')->toArray();
		$all_interactions = HouseChatMessageInteraction::whereIn('message_id', $message_ids)
		->where('bfg_house_id', $bfg_house_id)
		->with(['interactor'])
		->get()
		->groupBy('message_id');

		$interactions_by_message_id = [];
		foreach($message_ids as $message_id) {
			$message_id = intval($message_id);
			$interactions = [];
			$message_interactions = $all_interactions->has($message_id) ? $all_interactions->get($message_id) : null;
			if($message_interactions && $message_interactions->count() > 0) {
				foreach($message_interactions as $interaction) {
					if(empty($interactions[$interaction->interaction_type])) {
						$interactions[$interaction->interaction_type] = [];
					}

					$interactor = $interaction->interactor;
					$user_id = $interactor->role_id ? 'backend_' . $interactor->id : 'user_' . $interactor->id;
					$name = empty($interactor->role_id) ? $interactor->name : 'Chef ' . $interactor->first_name;

					$interactions[$interaction->interaction_type][] = [
						'user_id'=>$user_id,
						'name'=>$name,
						'updated_at'=>$interaction->updated_at->format('Y-m-d H:i:s')
					];
				}
			}

			$interactions_by_message_id[$message_id] = $interactions;
		}

		return $interactions_by_message_id;
	}

	protected function getUser() {
    	$auth = new AuthAdapter();
		return $auth->user();
    }

	protected function backendUserApartOfHouse(int $house_id) {
        $user = $this->getBackendUser();
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $apart = false;
        $houses = [];
        if($menu_builder_admin) {
            $houses = \RAHA\BestFedGreeksUsers\Models\House::select()->get()->toArray();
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

    protected function getBackendUser() {
    	$auth = new AuthBackendAdapter();
		return $auth->user();
    }

    protected function isSuperChef() {
    	$user = $this->getBackendUser();

    	return $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
    }

    protected function getHouseUsers($house) {
    	return $house->user()->where('is_activated', 1)->orderBy('name')->get();
    }
}