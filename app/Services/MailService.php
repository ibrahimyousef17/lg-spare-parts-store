
<?php

final class MailService
{
    private static function readResponse($socket): array
    {
        $response = '';
        $code = 0;

        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;

            if (preg_match('/^(\d{3})([ -])/', $line, $matches)) {
                $code = (int) $matches[1];

                if ($matches[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }

        return [
            'code' => $code,
            'message' => $response,
        ];
    }

    private static function expect($socket, array $expectedCodes): bool
    {
        $response = self::readResponse($socket);

        return in_array($response['code'], $expectedCodes, true);
    }

    private static function command($socket, string $command, array $expectedCodes): bool
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            return false;
        }

        return self::expect($socket, $expectedCodes);
    }

    public static function send(
        array $config,
        string $to,
        string $subject,
        string $html
    ): bool {
        $socket = null;

        try {
            $host = trim((string) ($config['host'] ?? ''));
            $port = (int) ($config['port'] ?? 587);
            $encryption = strtolower((string) ($config['encryption'] ?? 'tls'));
            $username = (string) ($config['username'] ?? '');
            $password = (string) ($config['password'] ?? '');
            $fromEmail = trim((string) ($config['from_email'] ?? ''));
            $fromName = (string) ($config['from_name'] ?? 'Senior LG');
            $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));

            if (
                $host === '' ||
                $port < 1 ||
                $port > 65535 ||
                !filter_var($to, FILTER_VALIDATE_EMAIL) ||
                !filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ||
                $username === '' ||
                $password === '' ||
                !in_array($encryption, ['tls', 'ssl'], true) ||
                preg_match('/[\r\n]/', $username . $password . $host)
            ) {
                return false;
            }

            $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ]);

            $socket = @stream_socket_client(
                $transport . $host . ':' . $port,
                $errorCode,
                $errorMessage,
                $timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (!$socket) {
                return false;
            }

            stream_set_timeout($socket, $timeout);

            if (!self::expect($socket, [220])) {
                return false;
            }

            if (!self::command($socket, 'EHLO localhost', [250])) {
                return false;
            }

            if ($encryption === 'tls') {
                if (!self::command($socket, 'STARTTLS', [220])) {
                    return false;
                }

                $cryptoEnabled = stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLS_CLIENT
                );

                if ($cryptoEnabled !== true) {
                    return false;
                }

                if (!self::command($socket, 'EHLO localhost', [250])) {
                    return false;
                }
            }

            if (!self::command($socket, 'AUTH LOGIN', [334])) {
                return false;
            }

            if (!self::command($socket, base64_encode($username), [334])) {
                return false;
            }

            if (!self::command($socket, base64_encode($password), [235])) {
                return false;
            }

            if (!self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250])) {
                return false;
            }

            if (!self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251])) {
                return false;
            }

            if (!self::command($socket, 'DATA', [354])) {
                return false;
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $encodedFromName . ' <' . $fromEmail . '>',
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'X-Mailer: Senior LG Native SMTP',
            ];

            $body = chunk_split(base64_encode($html), 76, "\r\n");
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;

            // SMTP requires lines beginning with a dot to be escaped.
            $message = preg_replace('/^\./m', '..', $message);

            if (substr($message, -2) !== "\r\n") {
                $message .= "\r\n";
            }

            if (fwrite($socket, $message . ".\r\n") === false) {
                return false;
            }

            if (!self::expect($socket, [250])) {
                return false;
            }

            self::command($socket, 'QUIT', [221, 250]);

            return true;
        } catch (Throwable $exception) {
            error_log('Senior LG SMTP: message delivery failed.');
            return false;
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }
    }
}
