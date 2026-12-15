<?php

namespace App\Services;

use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
// use Kreait\Firebase\Messaging\Notification;

class FirebaseService
{
    /**
     * Create a new class instance.
     */
    protected $messaging;

    public function __construct()
    {
        $path = storage_path('respect-79093-d096b1df81e2.json');
        $factory = (new Factory)
            ->withServiceAccount($path);

        $this->messaging = $factory->createMessaging();
    }

    public function sendNotification($deviceToken, $title, $body, $data = [])
    {
        // $notification = Notification::create($title, $body);

        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(['title' => $title, 'body' => $body])
            ->withData($data);

        $this->messaging->send($message);
    }

    public function pushNotification($screen, $item)
    {
        $users = null;
        if($item->factory_id == '0'){
            $users = User::get();
        }else{
            $users = User::where('factory_id', $item->factory_id)->get();
            $data = [];
            $array = explode(',', $item->departments);
            foreach($users as $user){
                if (in_array($user->department, $array)) {
                    array_push($data, $user);
                }
            }
            $user = $data;
        }
        foreach($users as $user){
            try {
                if($user->remember_token == null) continue;
                $deviceToken = $user->remember_token;
                $description = $item->description;
                if($description == null) $description = "You have a new Survey";
                $this->sendNotification($deviceToken, $item->title, $description, ['screen'=>$screen, 'item'=>$item]);
            } catch (\Exception $e) {
                continue;
            }
        }
    }
    public function pushChat($screen, $item)
    {
        try {
            $user = User::where('id', $item->user_id)->first();
            if($user->remember_token != null){
                $deviceToken = $user->remember_token;
                $this->sendNotification($deviceToken, "Admin", "You got a reply from admin for your ticket", ['screen'=>$screen, 'item'=>$item]);
            }
        } catch (\Exception $e) {
            return;
        }
    }
}
