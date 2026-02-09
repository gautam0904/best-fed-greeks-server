<?php
use \RAHA\Blog\Classes\CheckUrlManager;
use \RAHA\Blog\Classes\AuthenticateTwitter;

Route::group(['prefix' => 'raha_api/blog/check_url/'], function() {
    Route::get('valid', function(){ return View::make('raha.blog::check_url.valid', ['valid' => CheckUrlManager::checkUrl()]); });
    Route::get('valid_link', function(){ return View::make('raha.blog::check_url.valid', ['valid' => CheckUrlManager::checkUrlXmlrpc()]); });
});

Route::get('/raha_api/blog/authenticate/twitter', function(){ return AuthenticateTwitter::athenticateTwitter(); });
?>