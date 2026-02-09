<?php namespace RAHA\BFGMM\Models;

use Model;

class Configurations extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_configurations';

    protected $primaryKey = 'id';

    protected $guarded  = ['none'];

    public $timestamps = false;

    public static function publicContactEmail($val=NULL) {
    	if($val !== NULL) {
    		static::updateOrCreate([
	            'key'=>'public_contact_email'
	        ], [
	            'value'=>$val
	        ]);
    		return $val;
    	}

		$cutoff_config = static::where('key', 'public_contact_email')->first();
        return $cutoff_config ? $cutoff_config['value'] : \Config::get('app.contact_email');
    }

	public static function allHouseRequestsEmail($val=NULL) {
    	if($val !== NULL) {
    		static::updateOrCreate([
	            'key'=>'all_house_requests_email'
	        ], [
	            'value'=>$val
	        ]);
    		return $val;
    	}

		$cutoff_config = static::where('key', 'all_house_requests_email')->first();
        return $cutoff_config ? $cutoff_config['value'] : \Config::get('app.contact_email');
    }

    public static function enablePushNotifications($val=NULL) {
    	if($val !== NULL) {
    		static::updateOrCreate([
	            'key'=>'enable_push_notifications'
	        ], [
	            'value'=>$val
	        ]);
    		return $val;
    	}

		$my_config = static::where('key', 'enable_push_notifications')->first();
        return $my_config ? json_decode($my_config['value'], true) : true;
    }

    public static function chefPushNotificationStartTime() {
        $my_config = static::where('key', 'chef_push_chat_notification_start_time')->first();
        return $my_config ? $my_config['value'] : '09:00';
    }

    public static function chefPushNotificationEndTime() {
        $my_config = static::where('key', 'chef_push_chat_notification_end_time')->first();
        return $my_config ? $my_config['value'] : '17:00';
    }

    public static function cutoffEnabled() {
        $cutoff_config = static::where('key', 'enable_menu_cutoff')->first();
        return $cutoff_config ? json_decode($cutoff_config['value'], true) : true;
    }

    public static function latePlateEmailSystemEnabled() {
        $late_plate_email_system_config = static::where('key', 'enable_late_plate_email_system')->first();
        return $late_plate_email_system_config ? json_decode($late_plate_email_system_config['value'], true) : true;
    }
}