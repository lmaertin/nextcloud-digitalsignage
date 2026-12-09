<?php

namespace OCA\DigitalSignage\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IClientService;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class LocationController extends Controller {
    private const USER_AGENT = 'Nextcloud-DigitalSignage';

    public function __construct(
        $appName,
        IRequest $request,
        private IClientService $clientService,
        private LoggerInterface $logger
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function search(string $q = ''): JSONResponse {
        $query = trim($q);
        if ($query === '' || mb_strlen($query) > 200) {
            return new JSONResponse(['error' => 'Invalid query'], 400);
        }

        return $this->fetch('https://nominatim.openstreetmap.org/search', [
            'format' => 'jsonv2',
            'limit' => 5,
            'q' => $query,
        ]);
    }

    /**
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function timezone(string $latitude = '', string $longitude = ''): JSONResponse {
        if (!is_numeric($latitude) || !is_numeric($longitude)
            || abs((float)$latitude) > 90 || abs((float)$longitude) > 180) {
            return new JSONResponse(['error' => 'Invalid coordinates'], 400);
        }

        $response = $this->fetch('https://api.open-meteo.com/v1/forecast', [
            'latitude' => (float)$latitude,
            'longitude' => (float)$longitude,
            'timezone' => 'auto',
            'current' => 'temperature_2m',
        ]);
        $data = $response->getData();

        return new JSONResponse(['timezone' => is_array($data) ? ($data['timezone'] ?? '') : '']);
    }

    private function fetch(string $url, array $params): JSONResponse {
        try {
            $result = $this->clientService->newClient()->get($url, [
                'query' => $params,
                'headers' => ['User-Agent' => self::USER_AGENT, 'Accept' => 'application/json'],
                'timeout' => 10,
            ]);
            $data = json_decode((string)$result->getBody(), true);
            if (!is_array($data)) {
                return new JSONResponse(['error' => 'Invalid response'], 502);
            }

            return new JSONResponse($data);
        } catch (\Throwable $e) {
            $this->logger->warning('Location lookup failed: ' . $e->getMessage(), ['app' => 'digitalsignage']);
            return new JSONResponse(['error' => 'Lookup failed'], 502);
        }
    }
}
