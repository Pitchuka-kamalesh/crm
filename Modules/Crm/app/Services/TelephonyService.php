<?php

namespace Modules\Crm\Services;

use Illuminate\Support\Facades\Http;
use Modules\Crm\Models\CallLog;

class TelephonyService
{
    /**
     * Place an outbound click-to-call via Asterisk (ARI or AMI).
     *
     * @return array{call_id: string}
     */
    public function clickToCall(CallLog $log): array
    {
        $cfg = config('services.asterisk', []);
        $driver = strtolower((string) ($cfg['driver'] ?? 'ari'));
        $ari = $cfg['ari'] ?? [];
        $ami = $cfg['ami'] ?? [];

        if ($driver === 'ami' || empty($ari['url'])) {
            return $this->originateViaAmi($log, $cfg, $ami);
        }

        return $this->originateViaAri($log, $cfg, $ari);
    }

    /**
     * Originate a call using Asterisk REST Interface (ARI POST /channels).
     *
     * @return array{call_id: string}
     */
    protected function originateViaAri(CallLog $log, array $cfg, array $ari): array
    {
        $baseUrl = rtrim((string) ($ari['url'] ?? ''), '/');
        $username = (string) ($ari['username'] ?? '');
        $password = (string) ($ari['password'] ?? '');

        abort_if($baseUrl === '' || $username === '' || $password === '', 500, 'Asterisk ARI is not configured');

        $context = (string) ($cfg['context'] ?? 'crm-outbound');
        $endpoint = $this->agentEndpoint($log, $cfg);

        $res = Http::withBasicAuth($username, $password)
            ->acceptJson()
            ->timeout(10)
            ->post("{$baseUrl}/channels", [
                'endpoint'  => $endpoint,
                'extension' => (string) $log->destination,   // plain 10 digits; dialplan adds the outside-line prefix
                'context'   => $context,
                'priority'  => 1,
                'timeout'   => 30,                             // seconds to wait for the agent to answer
                'callerId'  => "Lead <{$log->destination}>",   // agent sees the student's number
                'channelId' => (string) $log->client_ref,
                'variables' => [
                    'CDR(accountcode)' => (string) $log->client_ref,
                    '_CRM_REF'         => (string) $log->client_ref,   // "_" = inherited by the student's leg
                ],
            ]);

        if ($res->failed()) {
            throw new \RuntimeException('Asterisk ARI ' . $res->status() . ': ' . $res->body());
        }

        $json = $res->json() ?? [];

        return [
            'call_id' => (string) ($json['id'] ?? $log->client_ref),
        ];
    }

    /**
     * Originate a call using Asterisk Manager Interface (AMI Action: Originate).
     *
     * @return array{call_id: string}
     */
    protected function originateViaAmi(CallLog $log, array $cfg, array $ami): array
    {
        $host = (string) ($ami['host'] ?? ($cfg['host'] ?? ''));
        $port = (int) ($ami['port'] ?? 5038);
        $username = (string) ($ami['username'] ?? '');
        $secret = (string) ($ami['secret'] ?? '');

        abort_if($host === '' || $username === '' || $secret === '', 500, 'Asterisk AMI is not configured');

        $context = (string) ($cfg['context'] ?? 'crm-outbound');
        $channel = $this->agentEndpoint($log, $cfg);

        $socket = @fsockopen($host, $port, $errno, $errstr, 8);
        if (!$socket) {
            throw new \RuntimeException("Asterisk AMI connection failed ({$errno}): {$errstr}");
        }

        try {
            stream_set_timeout($socket, 8);
            fgets($socket); // Read AMI banner

            $loginCmd = "Action: Login\r\nUsername: {$username}\r\nSecret: {$secret}\r\nEvents: off\r\n\r\n";
            fwrite($socket, $loginCmd);
            $loginResp = $this->readAmiBlock($socket);
            if (!str_contains($loginResp, 'Response: Success')) {
                throw new \RuntimeException('Asterisk AMI login failed: ' . trim($loginResp));
            }

            $originateCmd = "Action: Originate\r\n"
                . "Channel: {$channel}\r\n"
                . "Exten: {$log->destination}\r\n"
                . "Context: {$context}\r\n"
                . "Priority: 1\r\n"
                . "Timeout: 30000\r\n"
                . "CallerID: Lead <{$log->destination}>\r\n"
                . "Account: {$log->client_ref}\r\n"
                . "Variable: _CRM_REF={$log->client_ref}\r\n"
                . "ActionID: {$log->client_ref}\r\n"
                . "Async: true\r\n\r\n";

            fwrite($socket, $originateCmd);
            $origResp = $this->readAmiBlock($socket);
            if (!str_contains($origResp, 'Response: Success')) {
                throw new \RuntimeException('Asterisk AMI Originate failed: ' . trim($origResp));
            }

            fwrite($socket, "Action: Logoff\r\n\r\n");
        } finally {
            fclose($socket);
        }

        return [
            'call_id' => (string) $log->client_ref,
        ];
    }

    /**
     * Build the dial string for the agent leg.
     *  - 10-digit mobile  -> callback through the Matrix trunk: PJSIP/0XXXXXXXXXX@matrix
     *  - short extension  -> softphone registered on Asterisk:  PJSIP/101
     */
    protected function agentEndpoint(CallLog $log, array $cfg): string
    {
        $prefix = trim((string) ($cfg['endpoint_prefix'] ?? 'PJSIP'), '/');
        $trunk = trim((string) ($cfg['trunk'] ?? ''));
        $agent = preg_replace('/\D/', '', (string) $log->agent_number);

        abort_if($agent === '', 422, 'Agent extension/number is missing');

        if (strlen($agent) > 10) {
            $agent = substr($agent, -10);                       // strip +91 / 0
        }
        $isMobile = (bool) preg_match('/^[6-9]\d{9}$/', $agent);

        if (strtoupper($prefix) === 'LOCAL') {
            return 'Local/' . $agent . '@' . ($cfg['context'] ?? 'crm-outbound');
        }
        if ($isMobile) {
            abort_if($trunk === '', 500, 'ASTERISK_TRUNK is required to call an agent mobile');
            $agentDial = trim((string) ($cfg['agent_dial_prefix'] ?? '0')) . $agent;
            return "{$prefix}/{$agentDial}@{$trunk}";
        }

        return "{$prefix}/{$agent}";
    }

    /**
     * Read the next AMI response block, skipping any Event: blocks.
     */
    protected function readAmiBlock($socket): string
    {
        for ($i = 0; $i < 10; $i++) {
            $buffer = '';
            while (!feof($socket)) {
                $line = fgets($socket);
                if ($line === false || $line === "\r\n" || $line === "\n") {
                    break;
                }
                $buffer .= $line;
            }
            if ($buffer === '' || str_contains($buffer, 'Response:')) {
                return $buffer;
            }
        }

        return '';
    }
}