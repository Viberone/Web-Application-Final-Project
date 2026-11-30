<?php
// Sends one prompt to Gemini and returns the answer.
// Returns ['ok' => true, 'text' => '...'] or ['ok' => false, 'error' => 'message for the user'].
function gemini_generate($prompt, $system = null) {
    $config = require __DIR__ . '/ai-config.php';

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'The AI service is not available on this server.'];
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
         . rawurlencode($config['model']) . ':generateContent';

    $body = [
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $prompt]]],
        ],
    ];
    if ($system !== null) {
        $body['systemInstruction'] = ['parts' => [['text' => $system]]];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $config['api_key'], // the key goes in a header, never in the URL
        ],
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 45,
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log('Gemini request failed: ' . $curl_error);
        return ['ok' => false, 'error' => 'Could not reach the AI service. Please try again.'];
    }

    $data = json_decode($response, true);

    if ($status !== 200) {
        // The technical details go to the server log, the user gets a friendly message
        error_log('Gemini error ' . $status . ': ' . $response);
        if ($status === 429) {
            return ['ok' => false, 'error' => 'The AI service is busy or the usage limit was reached. Please try again in a minute.'];
        }
        $detail = $data['error']['message'] ?? '';
        return ['ok' => false, 'error' => 'The AI service returned an error (HTTP ' . $status . '). ' . $detail];
    }

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($text) || trim($text) === '') {
        return ['ok' => false, 'error' => 'The AI service did not return an answer. Please try again.'];
    }

    return ['ok' => true, 'text' => trim($text)];

    // Turns a list of texts into embedding vectors (lists of numbers), in the same order.
    // Returns ['ok' => true, 'vectors' => [[...], [...]]] or ['ok' => false, 'error' => '...'].
    function gemini_embed($texts) {
        $config = require __DIR__ . '/ai-config.php';
        $model = $config['embedding_model'] ?? 'gemini-embedding-001';

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'The AI service is not available on this server.'];
        }

        $requests = [];
        foreach ($texts as $text) {
            $requests[] = [
                'model'   => 'models/' . $model,
                'content' => ['parts' => [['text' => $text]]],
            ];
        }

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':batchEmbedContents');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $config['api_key'],
            ],
            CURLOPT_POSTFIELDS     => json_encode(['requests' => $requests]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 60,
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log('Gemini embed request failed: ' . $curl_error);
            return ['ok' => false, 'error' => 'Could not reach the AI service. Please try again.'];
        }

        if ($status !== 200) {
            error_log('Gemini embed error ' . $status . ': ' . $response);
            if ($status === 429) {
                return ['ok' => false, 'error' => 'The AI service is busy or the usage limit was reached. Please try again in a minute.'];
            }
            return ['ok' => false, 'error' => 'The AI service returned an error. Please try again later.'];
        }

        $data = json_decode($response, true);
        $vectors = [];
        foreach (($data['embeddings'] ?? []) as $embedding) {
            $vectors[] = $embedding['values'] ?? null;
        }

        if (count($vectors) !== count($texts) || in_array(null, $vectors, true)) {
            error_log('Gemini embed: unexpected response ' . substr($response, 0, 300));
            return ['ok' => false, 'error' => 'The AI service returned an unexpected answer. Please try again.'];
        }

        return ['ok' => true, 'vectors' => $vectors];
    }
}