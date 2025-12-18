<?php

use Google\Client;

class GoogleUtils
{
    public static function getGoogleClient()
    {
        $client = new Client();
        $client->setClientId(GOOGLE_CLIENT_ID);
        $client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $client->setRedirectUri(GOOGLE_REDIRECT_URI);
        $client->addScope('email');
        $client->addScope('profile');
        $client->setHttpClient(new \GuzzleHttp\Client([
            'verify' => false
        ]));

        return $client;
    }
}
