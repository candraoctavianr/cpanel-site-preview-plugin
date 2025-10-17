<?php
class SitePreview
{
    public static function v(): string
    {
        return '1.0.0';
    }

    public static function link(string $ip_address, string $url): string|false
    {
        if (!filter_var($ip_address, FILTER_VALIDATE_IP) || !preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/i', $url)) {
            return false;
        }

        $ips = self::getServerIPs();

        $postfields = [
            'domain' => $url,
            'ip'     => $ip_address,
        ];

        if (!empty($ips)) {
            $postfields['type'] = 'hosting';
            foreach ($ips as $ip) {
                $postfields['ips'][] = $ip;
            }
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://developers.candraoctavianr.com/api/v1/sitepreview/",
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postfields),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/x-www-form-urlencoded",
                "Auth-Id: REMOVED",
                "Auth-Key: REMOVED"
            ]
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $json = json_decode($response, true);
        return $json['data']['url'] ?? false;
    }

    private static function getServerIPs(): array
    {
        $output = shell_exec("hostname -I 2>/dev/null");
        if (!$output) return [];
        $ips = array_filter(array_map('trim', explode(' ', $output)));
        return array_values(array_filter($ips, fn($ip) => filter_var($ip, FILTER_VALIDATE_IP)));
    }
}