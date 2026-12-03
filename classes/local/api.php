<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Client of the Dora service API.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_dora\local;

/**
 * Server-to-server calls to the Dora service. The API key never reaches the browser.
 */
class api {
    /** @var array Service error codes that have a message for the user. */
    private const KNOWN_ERRORS = [
        'chave_invalida' => 'error_key',
        'tenant_inativo' => 'error_inactive',
        'cota_esgotada' => 'error_quota',
        'sessoes_simultaneas' => 'error_busy',
        'treinamento_nao_encontrado' => 'error_training',
        'treinamento_nao_pronto' => 'error_notready',
    ];

    /**
     * Trainings that are ready to be used.
     *
     * @return array List of ['id' => string, 'title' => string].
     */
    public static function list_trainings(): array {
        $result = [];
        foreach (self::request('GET', '/api/v1/treinamentos')['dados'] ?? [] as $training) {
            if (($training['status'] ?? '') === 'pronto') {
                $result[] = ['id' => (string) $training['id'], 'title' => (string) $training['titulo']];
            }
        }
        return $result;
    }

    /**
     * Creates a lesson session, or renews the link of the one still open.
     *
     * @param string $trainingid Training.
     * @param string $learnerid Pseudonymous learner id.
     * @param string $firstname Name Dora uses to address the learner.
     * @return array ['id' => string, 'url' => string, 'status' => string].
     */
    public static function create_session(string $trainingid, string $learnerid, string $firstname): array {
        // Browsers only allow the microphone, and the service only allows embedding, on secure sites.
        $origin = self::site_origin();
        if (!preg_match('~^(https://|http://(localhost|127\.0\.0\.1)(:|$))~', $origin)) {
            throw new \moodle_exception('error_https', 'mod_dora');
        }
        $session = self::request('POST', '/api/v1/sessoes', [
            'treinamento_id' => $trainingid,
            'aluno' => ['id' => $learnerid, 'nome' => $firstname],
            'origem_incorporacao' => $origin,
            'reaproveitar' => true,
        ]);
        if (empty($session['id']) || empty($session['url_lancamento'])) {
            throw new \moodle_exception('error_service', 'mod_dora');
        }
        // The player must come from the configured service.
        $url = (string) $session['url_lancamento'];
        if (strpos($url, self::base_url() . '/embed/') !== 0) {
            throw new \moodle_exception('error_url', 'mod_dora');
        }
        return ['id' => (string) $session['id'], 'url' => $url, 'status' => (string) $session['status']];
    }

    /**
     * Current state of a session.
     *
     * @param string $sessionid Session.
     * @return array Service representation of the session.
     */
    public static function get_session(string $sessionid): array {
        return self::request('GET', '/api/v1/sessoes/' . rawurlencode($sessionid));
    }

    /**
     * Configured service address, without a trailing slash.
     *
     * @return string
     */
    public static function base_url(): string {
        return rtrim((string) get_config('mod_dora', 'apiurl') ?: 'https://dorai.online', '/');
    }

    /**
     * Origin of this Moodle site, allowed to embed the player.
     *
     * @return string
     */
    public static function site_origin(): string {
        global $CFG;

        $parts = parse_url($CFG->wwwroot);
        $port = empty($parts['port']) ? '' : ':' . $parts['port'];
        return \core_text::strtolower($parts['scheme'] . '://' . $parts['host']) . $port;
    }

    /**
     * Sends a request and decodes the answer.
     *
     * @param string $method GET or POST.
     * @param string $path Path starting with a slash.
     * @param array|null $body JSON body.
     * @return array
     * @throws \moodle_exception When the service cannot be used.
     */
    private static function request(string $method, string $path, ?array $body = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $key = trim((string) get_config('mod_dora', 'apikey'));
        if ($key === '') {
            throw new \moodle_exception('error_notconfigured', 'mod_dora');
        }
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        $options = ['CURLOPT_TIMEOUT' => 20, 'CURLOPT_CONNECTTIMEOUT' => 10, 'CURLOPT_FOLLOWLOCATION' => 0];
        if ($method === 'POST') {
            $response = $curl->post(self::base_url() . $path, json_encode($body), $options);
        } else {
            $response = $curl->get(self::base_url() . $path, [], $options);
        }

        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        $data = json_decode((string) $response, true);
        if ($curl->get_errno() || !is_array($data)) {
            throw new \moodle_exception('error_service', 'mod_dora', '', null, "HTTP {$status}");
        }
        if ($status < 200 || $status >= 300) {
            $code = (string) ($data['erro']['codigo'] ?? '');
            $string = self::KNOWN_ERRORS[$code] ?? 'error_service';
            throw new \moodle_exception($string, 'mod_dora', '', null, "HTTP {$status} {$code}");
        }
        return $data;
    }
}
