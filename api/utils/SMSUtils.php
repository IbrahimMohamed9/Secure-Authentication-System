<?php

class SMSUtils
{
    public static function sendSMS($phone, $message)
    {
        try {
            $phone = static::formatPhoneNumber($phone);

            $ch = curl_init();

            $headers = [
                'Authorization: App ' . TEXT_MESSAGE_API_KEY,
                'Content-Type: application/json',
                'Accept: application/json'
            ];

            $data = [
                "messages" => [
                    [
                        "destinations" => [
                            ["to" => $phone]
                        ],
                        "from" => "ServiceSMS",
                        "text" => $message
                    ]
                ]
            ];

            curl_setopt($ch, CURLOPT_URL, "https://api.infobip.com/sms/2/text/advanced");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($response) {
                $responseData = json_decode($response, true);
                return [
                    'success' => ($httpCode >= 200 && $httpCode < 300),
                    'data' => $responseData,
                    'http_code' => $httpCode
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $error,
                    'http_code' => $httpCode
                ];
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error creating email verification: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            return [
                'success' => false,
                'error' => 'Internal Server Error'
            ];
        }
    }

    public static function formatPhoneNumber($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (substr($phone, 0, 3) !== '387') {
            if (substr($phone, 0, 1) === '0') {
                $phone = '387' . substr($phone, 1);
            } else {
                $phone = '387' . $phone;
            }
        }

        return $phone;
    }

    public static function sendVerificationCode($phone, $code)
    {
        $message = "Your verification code is: $code";
        return self::sendSMS($phone, $message);
    }
}
