<?php

class CaptchaUtils
{
    public static function verifyCaptcha($captchaResponse)
    {
        $secret = HCAPTCHA_SERVER_SECRET;

        $data = [
            'secret' => $secret,
            'response' => $captchaResponse
        ];

        $verify = curl_init();
        curl_setopt($verify, CURLOPT_URL, "https://hcaptcha.com/siteverify");
        curl_setopt($verify, CURLOPT_POST, true);
        curl_setopt($verify, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($verify, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($verify);

        if ($response === false) {
            $error = curl_error($verify);
            curl_close($verify);
            return [
                'success' => false,
                'message' => 'hCaptcha verification failed: ' . $error
            ];
        }

        curl_close($verify);

        $responseData = json_decode($response);

        if ($responseData->success) {
            return [
                'success' => true,
                'message' => 'hCaptcha verification successful'
            ];
        } else {
            $errorCodes = isset($responseData->{'error-codes'}) ? implode(', ', $responseData->{'error-codes'}) : 'unknown error';
            return [
                'success' => false,
                'message' => 'hCaptcha verification failed: ' . $errorCodes
            ];
        }
    }
}
