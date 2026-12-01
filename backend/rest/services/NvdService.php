<?php
require_once __DIR__ . '/../../utils/exceptions.php';
require_once __DIR__ . '/../../utils/Validator.php';

class NvdService
{
    private const NVD_BASE_URL = 'https://services.nvd.nist.gov/rest/json/cves/2.0';
    private const ALLOWED_SEVERITIES = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];

    public function search($query, $severity = '', $apiKey = null)
    {
        $query = trim((string) $query);
        $severity = strtoupper(trim((string) $severity));

        Validator::required(['q' => $query], ['q']);
        Validator::length($query, 'q', 2, 100);

        if ($severity !== '') {
            Validator::one_of($severity, 'severity', self::ALLOWED_SEVERITIES);
        }

        $params = [
            'resultsPerPage' => 15,
        ];

        if (preg_match('/^CVE-\d{4}-\d{4,}$/i', $query)) {
            $params['cveId'] = strtoupper($query);
        } else {
            $params['keywordSearch'] = $query;
        }

        if ($severity !== '') {
            $params['cvssV3Severity'] = $severity;
        }

        $url = self::NVD_BASE_URL . '?' . http_build_query($params);

        $headers = [
            'Accept: application/json',
            'User-Agent: Cybersecurity-Services-Website/1.0',
        ];
        if (!empty($apiKey)) {
            $headers[] = 'apiKey: ' . $apiKey;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
        ]);

        $rawBody = curl_exec($ch);
        $curlErr = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false || $curlErr !== '') {
            throw new ExternalServiceException('Unable to reach NIST NVD service.');
        }

        if ($statusCode === 429) {
            throw new ExternalServiceException('NVD rate limit reached. Wait a moment and retry.');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new ExternalServiceException("NVD request failed (HTTP {$statusCode}).");
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            throw new ExternalServiceException('Invalid JSON received from NVD.');
        }

        $results = [];
        foreach (($decoded['vulnerabilities'] ?? []) as $entry) {
            $cve = $entry['cve'] ?? [];
            $id = $cve['id'] ?? 'UNKNOWN';
            $published = isset($cve['published']) ? substr((string) $cve['published'], 0, 10) : 'N/A';
            $description = $this->extractEnglishDescription($cve['descriptions'] ?? []);
            $sev = $this->extractSeverity($cve['metrics'] ?? []);

            $results[] = [
                'id' => $id,
                'published' => $published,
                'severity' => $sev,
                'description' => $description,
                'nvdUrl' => 'https://nvd.nist.gov/vuln/detail/' . rawurlencode($id),
            ];
        }

        return $results;
    }

    private function extractEnglishDescription(array $descriptions)
    {
        foreach ($descriptions as $desc) {
            if (($desc['lang'] ?? '') === 'en' && !empty($desc['value'])) {
                return (string) $desc['value'];
            }
        }
        return 'No English description available.';
    }

    private function extractSeverity(array $metrics)
    {
        $lists = [
            $metrics['cvssMetricV31'] ?? [],
            $metrics['cvssMetricV30'] ?? [],
            $metrics['cvssMetricV40'] ?? [],
        ];

        foreach ($lists as $list) {
            if (!is_array($list) || empty($list)) {
                continue;
            }
            foreach ($list as $item) {
                if (($item['type'] ?? '') === 'Primary' && !empty($item['cvssData']['baseSeverity'])) {
                    return strtoupper((string) $item['cvssData']['baseSeverity']);
                }
            }
            if (!empty($list[0]['cvssData']['baseSeverity'])) {
                return strtoupper((string) $list[0]['cvssData']['baseSeverity']);
            }
        }

        return 'UNKNOWN';
    }
}