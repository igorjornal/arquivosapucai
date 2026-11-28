<?php
declare(strict_types=1);

// Envio dos avisos por SMTP: o site entra numa caixa de e-mail de verdade (usuário e senha no config.php),
// como um programa de e-mail faria. Assim o Gmail confia no remetente e o aviso não cai no spam.
// Sem 'smtp' no config.php, o site continua usando o envio simples do PHP.

function smtp_config(): ?array
{
    $c = config('smtp');
    if (!is_array($c) || empty($c['host']) || empty($c['user']) || !isset($c['password'])) {
        return null;
    }
    return [
        'host'     => (string) $c['host'],
        'port'     => (int) ($c['port'] ?? 465),
        'user'     => (string) $c['user'],
        'password' => (string) $c['password'],
    ];
}

// Última falha do SMTP, para o botão "Enviar e-mail de teste" mostrar o motivo
function smtp_last_error(?string $set = null): string
{
    static $error = '';
    if ($set !== null) {
        $error = $set;
    }
    return $error;
}

function smtp_send(array $c, string $fromName, string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    smtp_last_error('');
    $secure = $c['port'] === 465;
    $errno = 0;
    $errstr = '';
    $sock = @stream_socket_client(($secure ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'], $errno, $errstr, 15);
    if (!$sock) {
        smtp_last_error('não conectou em ' . $c['host'] . ':' . $c['port'] . ' (' . $errstr . ')');
        return false;
    }
    stream_set_timeout($sock, 15);
    // Lê uma resposta inteira do servidor (pode ter várias linhas) e confere o código esperado
    $expect = function (array $codes, string $step) use ($sock): bool {
        $reply = '';
        while (($line = fgets($sock, 1024)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if (!in_array((int) substr($reply, 0, 3), $codes, true)) {
            smtp_last_error($step . ': ' . trim($reply ?: 'sem resposta'));
            return false;
        }
        return true;
    };
    $send = function (string $line) use ($sock): void {
        fwrite($sock, $line . "\r\n");
    };
    $host = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
    $ok = $expect([220], 'conexão');
    if ($ok) { $send('EHLO ' . $host); $ok = $expect([250], 'EHLO'); }
    if ($ok && !$secure) {
        $send('STARTTLS');
        $ok = $expect([220], 'STARTTLS') && stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($ok) { $send('EHLO ' . $host); $ok = $expect([250], 'EHLO'); }
    }
    if ($ok) { $send('AUTH LOGIN'); $ok = $expect([334], 'login'); }
    if ($ok) { $send(base64_encode($c['user'])); $ok = $expect([334], 'usuário'); }
    if ($ok) { $send(base64_encode($c['password'])); $ok = $expect([235], 'senha (usuário ou senha do e-mail errados?)'); }
    if ($ok) { $send('MAIL FROM:<' . $c['user'] . '>'); $ok = $expect([250], 'remetente'); }
    if ($ok) { $send('RCPT TO:<' . $to . '>'); $ok = $expect([250, 251], 'destinatário'); }
    if ($ok) { $send('DATA'); $ok = $expect([354], 'DATA'); }
    if ($ok) {
        $enc = fn (string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $enc($fromName) . ' <' . $c['user'] . '>',
            'To: <' . $to . '>',
            'Subject: ' . $enc($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . preg_replace('/^.*@/', '', $c['user']) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }
        // Texto em base64: nenhuma linha começa com ponto, então não precisa de outros cuidados
        fwrite($sock, implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n") . ".\r\n");
        $ok = $expect([250], 'envio');
    }
    $send('QUIT');
    fclose($sock);
    return $ok;
}
