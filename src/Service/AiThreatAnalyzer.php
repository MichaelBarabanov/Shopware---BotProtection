<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

use Doctrine\DBAL\Connection;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Optional AI feature: summarizes the blocked attempts of the last seven
 * days into a short human readable threat assessment via the Anthropic
 * API. Only aggregated counts are sent, never IP addresses, session
 * hashes or user agents.
 */
class AiThreatAnalyzer
{
    private const ANTHROPIC_API_URL = 'https://api.anthropic.com/v1/messages';
    private const MODEL = 'claude-haiku-4-5';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly BotProtectionConfig $config,
        private readonly Connection $connection,
    ) {
    }

    /**
     * @return array{success: bool, analysis?: string, error?: string}
     */
    public function analyze(): array
    {
        $apiKey = $this->config->getClaudeApiKey();
        if ($apiKey === '') {
            return [
                'success' => false,
                'error' => 'Kein Anthropic API Key konfiguriert. Bitte in der Plugin-Konfiguration hinterlegen.',
            ];
        }

        $stats = $this->collectStats();
        if ($stats === []) {
            return [
                'success' => true,
                'analysis' => 'Keine geblockten Anfragen in den letzten 7 Tagen. Es gibt nichts zu analysieren.',
            ];
        }

        try {
            $response = $this->httpClient->request('POST', self::ANTHROPIC_API_URL, [
                'headers' => [
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ],
                'json' => [
                    'model' => self::MODEL,
                    'max_tokens' => 700,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => $this->buildPrompt($stats),
                        ],
                    ],
                ],
                'timeout' => 30,
            ]);

            $data = $response->toArray(false);

            if ($response->getStatusCode() !== 200) {
                $apiError = $data['error']['message'] ?? 'Unbekannter API-Fehler';

                return ['success' => false, 'error' => 'Anthropic API: ' . $apiError];
            }

            $text = $data['content'][0]['text'] ?? null;
            if (!\is_string($text) || $text === '') {
                return ['success' => false, 'error' => 'Leere Antwort von der Anthropic API.'];
            }

            return ['success' => true, 'analysis' => $text];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Netzwerkfehler: ' . $e->getMessage()];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collectStats(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT DATE(created_at) AS day, endpoint, reason, COUNT(*) AS blocked
             FROM micha_bot_protection_attempt
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY DATE(created_at), endpoint, reason
             ORDER BY day ASC'
        );

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $stats
     */
    private function buildPrompt(array $stats): string
    {
        $json = json_encode($stats, \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR);

        return "Du bist ein Security-Analyst fuer einen Shopware 6 Onlineshop. "
            . "Das Bot-Protection-Plugin hat in den letzten 7 Tagen folgende Anfragen geblockt "
            . "(aggregiert pro Tag, Endpunkt und Blockierungsgrund):\n\n"
            . $json . "\n\n"
            . "Endpunkte: contact_form (Kontaktformular), newsletter (Newsletter-Anmeldung), "
            . "login (Login-Versuche), register (Registrierung).\n"
            . "Gruende: honeypot (unsichtbares Feld ausgefuellt), time_validation (Formular zu schnell "
            . "oder ohne gueltigen Token abgeschickt), rate_limit (zu viele Anfragen).\n\n"
            . "Schreibe eine kurze Einschaetzung auf Deutsch (maximal 150 Woerter): "
            . "Welche Endpunkte werden am staerksten angegriffen, gibt es auffaellige Muster oder "
            . "Spitzen, und gibt es eine konkrete Handlungsempfehlung? "
            . "Antworte als Fliesstext ohne Markdown-Formatierung.";
    }
}
