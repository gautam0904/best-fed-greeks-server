<?php

Route::group(
    [
        'prefix' => 'api/bfg',
        'namespace' => 'RAHA\BestFedGreeksUsers\Http\Controllers',
        'middleware' => ['api'],
    ],
    function() {
        Route::post(
            'auth/register',
            'UserController@register'
        )->name('api.bfg.auth.register');

        Route::post(
            'user/save-technical-support-info',
            'UserController@saveTechnicalSupportInfo'
        )->name('api.bfg.user.save-technical-support-info');

        // General routes that handle both types of users.
        Route::middleware(['RAHA\JWTAuth\Http\Middleware\Authenticate'])->group(
            function () {
                Route::post(
                    'user/load-technical-support-info',
                    'UserController@loadTechnicalSupportInfo'
                )->name('api.bfg.user.load-technical-support-info');

                Route::post(
                    'user/load-config',
                    'UserController@loadConfig'
                )->name('api.bfg.user.load-config');
            }
        );

        
        // User routes (Students)
        Route::middleware(['RAHA\JWTAuth\Http\Middleware\Authenticate:user'])->group(
            function () {

                //--- DASHBOARD ---//
                Route::post(
                    'dashboard/load',
                    'DashboardController@load'
                )->name('api.bfg.dashboard.load');

                //--- PROFILE ---//
                Route::post(
                    'user/load-profile',
                    'UserController@loadProfile'
                )->name('api.bfg.user.load-profile');

                Route::post(
                    'user/save-profile',
                    'UserController@saveProfile'
                )->name('api.bfg.user.save-profile');

                //--- RATINGS ---//

                Route::post(
                    'ratings/save-comment',
                    'RatingsController@saveComment'
                )->name('api.bfg.ratings.save-comment');

                Route::post(
                    'ratings/save-meal-rating',
                    'RatingsController@saveMealRating'
                )->name('api.bfg.ratings.save-meal-rating');

                Route::post(
                    'ratings/save-chef-rating',
                    'RatingsController@saveChefRating'
                )->name('api.bfg.ratings.save-chef-rating');

                //--- MENU AND MEAL PLANS ---//
                Route::post(
                    'meals/load-meal-plan-availability',
                    'MealController@loadMealPlanAvailability'
                )->name('api.bfg.menu.load-meal-plan-availability');

                    Route::post(
                    'meals/load-meal-plan-time-slots',
                    'MealController@loadMealPlanTimeSlots'
                )->name('api.bfg.menu.load-meal-plan-time-slots');

                Route::post(
                    'meals/load-day-meal',
                    'MealController@loadDayMeal'
                )->name('api.bfg.menu.load-day-meal');

                Route::post(
                    'meals/load-weekly-menu',
                    'MealController@loadWeeklyMenu'
                )->name('api.bfg.menu.load-weekly-menu');

                Route::post(
                    'meals/load-meal-plans',
                    'MealController@loadMealPlans'
                )->name('api.bfg.menu.load-meal-plans');

                Route::post(
                    'meals/like-meal',
                    'MealController@likeMeal'
                )->name('api.bfg.menu.like-meal');


                Route::post(
                    'meals/remove-repeat-meal-plan',
                    'MealController@removeRepeatMealPlan'
                )->name('api.bfg.menu.remove-repeat-meal-plan');

                Route::post(
                    'meals/quick-menu-day-action',
                    'MealController@quickMenuDayAction'
                )->name('api.bfg.menu.quick-menu-day-action');

                Route::post(
                    'meals/save-meal-plan',
                    'MealController@saveMealPlan'
                )->name('api.bfg.menu.save-meal-plan');

                Route::post(
                    'chat/load-messages-as-student',
                    'ChatController@loadMessagesAsStudent'
                )->name('api.bfg.chat.load-messages-as-student');
                Route::post(
                    'chat/send-message-as-student',
                    'ChatController@sendMessageAsStudent'
                )->name('api.bfg.chat.send-message-as-student');
                Route::post(
                    'chat/add-interaction-as-student',
                    'ChatController@addInteractionToMessageAsStudent'
                )->name('api.bfg.chat.add-interaction-as-student');
            }
        );

        Route::middleware(['RAHA\JWTAuth\Http\Middleware\Authenticate:backend'])->group(
            function () {

                //--- House Dashboard ---//

                Route::post(
                    'house-dashboard/send-time-slot-signup-pickup-notification',
                    'HouseDashboardController@sendTimeSlotSignupPickupNotification'
                )->name('api.bfg.house-dashboard.send-time-slot-signup-pickup-notification');

                Route::post(
                    'house-dashboard/load-announcements',
                    'HouseDashboardController@loadAnnouncements'
                )->name('api.bfg.house-dashboard.load-announcements');

                Route::post(
                    'house-dashboard/load-houses',
                    'HouseDashboardController@loadHouses'
                )->name('api.bfg.dashboard.load-houses');

                Route::post(
                    'house-dashboard/load',
                    'HouseDashboardController@load'
                )->name('api.bfg.house-dashboard.load');

                Route::post(
                    'house-dashboard/load-roster',
                    'HouseDashboardController@loadRoster'
                )->name('api.bfg.house-dashboard.load-roster');

                Route::post(
                    'house-dashboard/load-day-meal',
                    'HouseDashboardController@loadDayMeal'
                )->name('api.bfg.house-dashboard.load-day-meal');
                Route::post(
                    'house-dashboard/load-weekly-menu',
                    'HouseDashboardController@loadWeeklyMenu'
                )->name('api.bfg.house-dashboard.load-weekly-menu');

                Route::post(
                    'house-menus/load-summary',
                    'MenuController@loadSummary'
                )->name('api.bfg.menus.load-summary');

                //--- Chat ---//
                Route::post(
                    'chat/load-list',
                    'ChatController@loadList'
                )->name('api.bfg.chat.load-list');
                Route::post(
                    'chat/load-messages-as-chef',
                    'ChatController@loadMessagesAsChef'
                )->name('api.bfg.chat.load-messages-as-chef');
                Route::post(
                    'chat/send-message-as-chef',
                    'ChatController@sendMessageAsChef'
                )->name('api.bfg.chat.send-message-as-chef');
                Route::post(
                    'chat/add-interaction-as-chef',
                    'ChatController@addInteractionToMessageAsChef'
                )->name('api.bfg.chat.add-interaction-as-chef');

                //--- Menu Builder ---//
                Route::post(
                    'menu-builder/load-list',
                    'MenuBuilderController@loadMenuList'
                )->name('api.bfg.menu-builder.list');
                Route::post(
                    'menu-builder/load-menu-summary',
                    'MenuBuilderController@loadMenuSummary'
                )->name('api.bfg.menu-builder.loadMenuSummary');
                Route::post(
                    'menu-builder/load-menu',
                    'MenuBuilderController@loadMenu'
                )->name('api.bfg.menu-builder.loadMenu');
                Route::post(
                    'menu-builder/save-menu-dish',
                    'MenuBuilderController@saveMenuDish'
                )->name('api.bfg.menu-builder.saveMenuDish');
                Route::post(
                    'menu-builder/remove-menu-dish',
                    'MenuBuilderController@removeMenuDish'
                )->name('api.bfg.menu-builder.removeMenuDish');
                Route::post(
                    'menu-builder/save-recipe',
                    'MenuBuilderController@saveQuickRecipe'
                )->name('api.bfg.menu-builder.saveQuickRecipe');
                Route::post(
                    'menu-builder/submit-menu',
                    'MenuBuilderController@submitMenu'
                )->name('api.bfg.menu-builder.submitMenu');
                Route::post(
                    'menu-builder/print-menu',
                    'MenuBuilderController@printMenu'
                )->name('api.bfg.menu-builder.printMenu');
            }
        );
    }
);