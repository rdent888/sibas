<?php

declare(strict_types=1);

namespace Tests\Libraries;

use App\Libraries\Rekap;
use App\Libraries\SibasService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;

/**
 * Tes logika inti dengan SQLite file sementara (tidak menyentuh DB demo).
 */
final class SibasServiceTest extends CIUnitTestCase
{
    private static string $dbFile = '';

    private BaseConnection $dbConn;
    private SibasService $sibas;
    private Rekap $rekap;

    private int $adminId = 0;
    private int $nasabahId = 0;
    private int $jenis1 = 0;
    private int $jenis2 = 0;

    public static function setUpBeforeClass(): void
    {
        self::$dbFile = sys_get_temp_dir() . '/sibas_test_' . bin2hex(random_bytes(6)) . '.sqlite';

        $db = self::connection();
        self::applySchema($db);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->dbConn = self::connection();
        $this->sibas = new SibasService($this->dbConn);
        $this->rekap = new Rekap($this->dbConn);

        foreach (['api_tokens', 'detail_setoran', 'penarikan', 'setoran', 'riwayat_harga', 'jenis_sampah', 'nasabah', 'users'] as $table) {
            $this->dbConn->table($table)->emptyTable();
        }

        $this->adminId = (int) $this->dbConn->table('users')->insert([
            'nama'     => 'Admin',
            'username' => 'admin',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => 'admin',
        ]);
        $this->dbConn->table('nasabah')->insert([
            'kode_nasabah' => 'NS-0001',
            'nama'         => 'Nasabah Uji',
            'alamat'       => 'RT 1 / RW 05',
            'no_hp'        => '081234567890',
        ]);
        $this->nasabahId = (int) $this->dbConn->insertID();

        $this->dbConn->table('jenis_sampah')->insert([
            'nama_jenis'   => 'Plastik PET',
            'satuan'       => 'kg',
            'harga_per_kg' => 3500,
        ]);
        $this->jenis1 = (int) $this->dbConn->insertID();
        $this->dbConn->table('riwayat_harga')->insert([
            'jenis_sampah_id' => $this->jenis1,
            'harga_per_kg'    => 3500,
            'dibuat_oleh'     => $this->adminId,
        ]);
        $this->dbConn->table('jenis_sampah')->insert([
            'nama_jenis'   => 'Kertas',
            'satuan'       => 'kg',
            'harga_per_kg' => 1200,
        ]);
        $this->jenis2 = (int) $this->dbConn->insertID();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$dbFile !== '' && file_exists(self::$dbFile)) {
            unlink(self::$dbFile);
        }
    }

    public function testSubtotalMembulatkanKeRupiah(): void
    {
        self::assertSame(5250, $this->sibas->subtotal(1.5, 3500));
        self::assertSame(3330, $this->sibas->subtotal(0.333, 10000));
        self::assertSame(2675, $this->sibas->subtotal(2.675, 1000));
    }

    public function testCreateSetoranMenyimpanSemuaBarisDanHargaSaatTransaksi(): void
    {
        $setoranId = $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-01', [
            ['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 2.0],
            ['jenis_sampah_id' => $this->jenis2, 'berat_kg' => 1.5],
        ]);

        $setoran = $this->dbConn->table('setoran')->where('id', $setoranId)->get()->getRowArray();
        self::assertNotNull($setoran);
        self::assertSame((int) (2 * 3500 + 1.5 * 1200), (int) $setoran['total_nilai']);

        $details = $this->dbConn->table('detail_setoran')->where('setoran_id', $setoranId)->orderBy('id')->get()->getResultArray();
        self::assertCount(2, $details);
        self::assertSame(7000, (int) $details[0]['subtotal']);
        self::assertSame(3500, (int) $details[0]['harga_saat_transaksi']);
        self::assertSame(1800, (int) $details[1]['subtotal']);
        self::assertSame(1200, (int) $details[1]['harga_saat_transaksi']);
    }

    public function testHargaBaruTidakMengubahSetoranLama(): void
    {
        $setoranId = $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-02', [
            ['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 1.0],
        ]);

        // Harga jenis sampah naik; detail_setoran tidak boleh berubah.
        $this->dbConn->table('jenis_sampah')->where('id', $this->jenis1)->update(['harga_per_kg' => 9999]);

        $detail = $this->dbConn->table('detail_setoran')->where('setoran_id', $setoranId)->get()->getRowArray();
        self::assertSame(1.0, (float) $detail['berat_kg']);
        self::assertSame(3500, (int) $detail['harga_saat_transaksi']);
        self::assertSame(3500, (int) $detail['subtotal']);

        $setoran = $this->dbConn->table('setoran')->where('id', $setoranId)->get()->getRowArray();
        self::assertSame(3500, (int) $setoran['total_nilai']);
    }

    public function testSetoranBarisTidakValidTidakMenyimpanApaApa(): void
    {
        foreach ([
            [['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 0], ['jenis_sampah_id' => $this->jenis2, 'berat_kg' => 1]],
            [['jenis_sampah_id' => $this->jenis1, 'berat_kg' => -2]],
            [['jenis_sampah_id' => 99999, 'berat_kg' => 1]],
        ] as $baris) {
            try {
                $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-03', $baris);
                self::fail('Tambahan data seharusnya ditolak: ' . json_encode($baris));
            } catch (InvalidArgumentException) {
                // benar
            }
        }

        self::assertSame(0, $this->dbConn->table('setoran')->countAllResults());
        self::assertSame(0, $this->dbConn->table('detail_setoran')->countAllResults());
    }

    public function testPenarikanMelebihiSaldoDitolak(): void
    {
        $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-04', [
            ['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 10], // 35.000
        ]);

        try {
            $this->sibas->createPenarikan($this->nasabahId, $this->adminId, '2026-12-05', 35001);
            self::fail('Penarikan melebihi saldo seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Saldo tidak mencukupi', $e->getMessage());
        }

        self::assertSame(0, $this->dbConn->table('penarikan')->countAllResults());
        self::assertSame(35000, $this->sibas->saldoNasabah($this->nasabahId));

        $this->sibas->createPenarikan($this->nasabahId, $this->adminId, '2026-12-05', 35000);
        self::assertSame(0, $this->sibas->saldoNasabah($this->nasabahId));

        $this->expectException(InvalidArgumentException::class);
        $this->sibas->createPenarikan($this->nasabahId, $this->adminId, '2026-12-06', 1);
    }

    public function testSaldoDiHitungDariDataBukanInputForm(): void
    {
        $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-07', [
            ['jenis_sampah_id' => $this->jenis2, 'berat_kg' => 10], // 12.000
        ]);
        $this->sibas->createPenarikan($this->nasabahId, $this->adminId, '2026-12-08', 4000);

        self::assertSame(8000, $this->sibas->saldoNasabah($this->nasabahId));

        $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-09', [
            ['jenis_sampah_id' => $this->jenis2, 'berat_kg' => 5], // 6.000
        ]);

        self::assertSame(14000, $this->sibas->saldoNasabah($this->nasabahId));
    }

    public function testRekapKonsistenDenganData(): void
    {
        $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-10', [
            ['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 2],
            ['jenis_sampah_id' => $this->jenis2, 'berat_kg' => 1.5],
        ]);
        $this->sibas->createPenarikan($this->nasabahId, $this->adminId, '2026-12-11', 8000);

        $rekap = $this->rekap->get('2026-12', $this->nasabahId, null);

        self::assertSame((int) (2 * 3500 + 1.5 * 1200), $rekap['periode']['total_setoran']);
        self::assertSame(8000, $rekap['periode']['total_penarikan']);
        self::assertSame(800, $rekap['periode']['selisih']);
        self::assertSame(1, $rekap['periode']['jumlah_setoran']);
        self::assertSame(1, $rekap['periode']['jumlah_penarikan']);

        self::assertSame((int) (2 * 3500 + 1.5 * 1200), (int) array_sum(array_column($rekap['per_jenis'], 'nilai')));
        self::assertSame(3.5, array_sum(array_column($rekap['per_jenis'], 'berat_kg')));

        self::assertSame(1, count($rekap['per_nasabah']));
        self::assertSame((int) (2 * 3500 + 1.5 * 1200), $rekap['per_nasabah'][0]['total_setoran']);
        self::assertSame(8000, $rekap['per_nasabah'][0]['total_penarikan']);
        self::assertSame(800, $rekap['per_nasabah'][0]['saldo_terkini']);
    }

    public function testRekapBulanLainKosong(): void
    {
        $this->sibas->createSetoran($this->nasabahId, $this->adminId, '2026-12-12', [
            ['jenis_sampah_id' => $this->jenis1, 'berat_kg' => 1],
        ]);

        $rekap = $this->rekap->get('2026-11', $this->nasabahId, null);

        self::assertSame(0, $rekap['periode']['total_setoran']);
        self::assertSame(0, $rekap['periode']['total_penarikan']);
        self::assertSame([], $rekap['per_jenis']);
        self::assertSame(0, $rekap['per_nasabah'][0]['total_setoran']);
    }

    private static function connection(): BaseConnection
    {
        return \Config\Database::connect([
            'DSN'          => '',
            'hostname'     => 'localhost',
            'username'     => '',
            'password'     => '',
            'database'     => self::$dbFile,
            'DBDriver'     => 'SQLite3',
            'DBPrefix'     => '',
            'pConnect'     => false,
            'DBDebug'      => true,
            'charset'      => 'utf8mb4',
            'DBCollat'     => '',
            'swapPre'      => '',
            'encrypt'      => false,
            'compress'     => false,
            'strictOn'     => false,
            'failover'     => [],
            'port'         => 3306,
            'numberNative' => false,
            'foundRows'    => false,
        ]);
    }

    private static function applySchema(BaseConnection $db): void
    {
        $sql = (string) file_get_contents(APPPATH . 'Database/sql/schema.sql');

        $lines = [];
        foreach (explode("\n", $sql) as $line) {
            if (! str_starts_with(ltrim($line), '--')) {
                $lines[] = $line;
            }
        }

        foreach (array_filter(array_map('trim', explode(';', implode("\n", $lines)))) as $statement) {
            $db->query($statement);
        }
    }
}