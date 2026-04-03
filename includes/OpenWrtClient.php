<?php
// includes/OpenWrtClient.php

class OpenWrtClient {
    private $url;
    private $username;
    private $password;
    private $token;

    public function __construct($ip, $username, $password, $token = null) {
        // Assume uhttpd starts with HTTP, but can be configured to HTTPS
        $this->url = "http://{$ip}/ubus";
        $this->username = $username;
        $this->password = $password;
        $this->token = $token;
    }

    // Method to call ubus RPC
    public function call($path, $method, $msg = []) {
        $rpcId = 1;

        $body = [
            "jsonrpc" => "2.0",
            "id" => $rpcId,
            "method" => "call",
            "params" => [
                $this->token ? $this->token : "00000000000000000000000000000000",
                $path,
                $method,
                empty($msg) ? new stdClass() : $msg
            ]
        ];

        return $this->request($body);
    }

    // Auth Token generator
    public function login() {
        $body = [
            "jsonrpc" => "2.0",
            "id" => 1,
            "method" => "call",
            "params" => [
                "00000000000000000000000000000000",
                "session",
                "login",
                [
                    "username" => $this->username,
                    "password" => $this->password
                ]
            ]
        ];

        $response = $this->request($body);
        if (isset($response['result'][1]['ubus_rpc_session'])) {
            $this->token = $response['result'][1]['ubus_rpc_session'];
            return $this->token;
        }
        return false;
    }

    private function request($payload) {
        $ch = curl_init($this->url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        // OpenWrt router certificates are typically self signed:
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }

        return json_decode($response, true);
    }
}
