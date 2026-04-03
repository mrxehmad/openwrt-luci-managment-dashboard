<?php
// includes/TelegramBot.php

class TelegramBot {
    private $token;
    private $chatId;

    private $apiUrl;

    public function __construct($token, $chatId, $apiUrl = '') {
        $this->token = $token;
        $this->chatId = $chatId;
        $this->apiUrl = !empty($apiUrl) ? rtrim($apiUrl, '/') : "https://api.telegram.org/bot";
    }

    public function sendMessage($message) {
        if (empty($this->token) || empty($this->chatId)) {
            return false;
        }

        $url = $this->apiUrl . $this->token . "/sendMessage";
        
        $data = [
            'chat_id' => $this->chatId,
            'text' => "🔴 <b>OpenWrt Alert</b>\n" . $message,
            'parse_mode' => 'HTML'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Execute request but don't strictly require local verification if dev
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        $response = curl_exec($ch);
        curl_close($ch);

        return $response ? json_decode($response, true) : false;
    }
}
