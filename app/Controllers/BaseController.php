<?php

namespace App\Controllers;

use App\Libraries\Rekap;
use App\Libraries\SibasService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Helpers yang dimuat untuk setiap controller.
     *
     * @var list<string>
     */
    protected $helpers = ['sibas', 'form', 'url'];

    protected ?SibasService $sibas = null;

    protected ?Rekap $rekap = null;

    protected function userId(): int
    {
        $user = session('user');

        return (int) ($user['id'] ?? 0);
    }

    protected function json(int $status, array $body): ResponseInterface
    {
        return service('response')->setStatusCode($status)->setJSON($body);
    }

    /**
     * Input JSON (API) atau form (web), selalu array.
     *
     * @return array<string, mixed>
     */
    protected function inputArray(): array
    {
        $json = $this->request->getJSON();

        if ($json !== null) {
            // Cast rekursif ke array: JSON object di dalam list (baris setoran)
            // harus berupa array, bukan stdClass, untuk diproses seragam.
            return json_decode(json_encode($json), true) ?: [];
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }

    /**
     * Normalisasi baris setoran dari JSON (list object) atau form (array indexed).
     *
     * @return list<array{jenis_sampah_id: int, berat_kg: float}>
     */
    protected function normalizeBaris(mixed $baris): array
    {
        if (! is_array($baris)) {
            return [];
        }

        $hasil = [];
        foreach ($baris as $barisSatuan) {
            if (! is_array($barisSatuan)) {
                continue;
            }
            $hasil[] = [
                'jenis_sampah_id' => (int) ($barisSatuan['jenis_sampah_id'] ?? 0),
                'berat_kg'        => (float) ($barisSatuan['berat_kg'] ?? 0),
            ];
        }

        return $hasil;
    }
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        $this->sibas = new SibasService(db_connect());
        $this->rekap = new Rekap(db_connect());

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
}
