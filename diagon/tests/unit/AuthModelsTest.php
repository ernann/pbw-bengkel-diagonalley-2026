<?php

use App\Models\NotificationModel;
use App\Models\UserModel;
use App\Libraries\Bengkel;
use App\Libraries\Gagal;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class AuthModelsTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('sqlite3')) {
            $this->markTestSkipped('The SQLite3 extension is required for the in-memory model tests.');
        }
        $this->db = Database::connect([
            'DSN' => '',
            'hostname' => '',
            'username' => '',
            'password' => '',
            'database' => ':memory:',
            'DBDriver' => 'SQLite3',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => true,
            'charset' => 'utf8',
            'DBCollat' => '',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => [],
            'port' => 3306,
            'foreignKeys' => false,
        ], false);
        $this->db->initialize();
        $this->db->query("CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama VARCHAR(100) NOT NULL,
            username VARCHAR(50) NOT NULL,
            email VARCHAR(100),
            no_hp VARCHAR(20),
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'pelanggan',
            is_active INTEGER NOT NULL DEFAULT 1
        )");
        $this->db->query("CREATE TABLE notifikasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            user_nama_snapshot VARCHAR(100),
            servis_id INTEGER,
            judul VARCHAR(150) NOT NULL,
            pesan TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0
        )");
    }

    protected function tearDown(): void
    {
        $this->db->close();
        parent::tearDown();
    }

    public function testUserModelReadsOnlyActiveLoginAndSessionRecordsAndCreatesAccount(): void
    {
        $users = new UserModel($this->db);
        $this->assertTrue($users->createAccount([
            'nama' => 'Pelanggan Uji',
            'username' => 'uji',
            'email' => 'uji@example.test',
            'no_hp' => '08123456789',
            'password' => 'hash',
            'role' => 'pelanggan',
        ]));
        $this->assertTrue($users->createAccount([
            'nama' => 'Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.test',
            'no_hp' => '08123456780',
            'password' => 'hash',
            'role' => 'pelanggan',
            'is_active' => 0,
        ]));

        $this->assertSame(['id' => 1, 'password' => 'hash'], $users->activeCredentialsForUsername('uji'));
        $this->assertNull($users->activeCredentialsForUsername('nonaktif'));
        $this->assertSame(['id' => 1, 'nama' => 'Pelanggan Uji', 'username' => 'uji', 'role' => 'pelanggan'], $users->activeProfile(1));
        $this->assertNull($users->activeProfile(2));
        $this->assertTrue($users->usernameOrEmailExists('uji', 'lain@example.test'));
        $this->assertTrue($users->usernameOrEmailExists('lain', 'uji@example.test'));
        $this->assertFalse($users->usernameOrEmailExists('lain', 'lain@example.test'));
    }

    public function testNotificationModelScopesReadsAndUpdatesToTheOwner(): void
    {
        $notifications = new NotificationModel($this->db);
        $notifications->insert([
            'user_id' => 7,
            'servis_id' => 11,
            'judul' => 'Status servis',
            'pesan' => 'Servis diperbarui.',
        ]);
        $notifications->insert([
            'user_id' => 8,
            'servis_id' => 12,
            'judul' => 'Notifikasi lain',
            'pesan' => 'Pesan.',
        ]);

        $this->assertSame(1, $notifications->unreadCountForUser(7));
        $this->assertNull($notifications->findForUser(1, 8));
        $this->assertTrue($notifications->markAsReadForUser(1, 7));
        $this->assertSame(0, $notifications->unreadCountForUser(7));
        $this->assertSame(1, $notifications->unreadCountForUser(8));
    }

    public function testRegistrationKeepsValidationAndPasswordHashingWhenUsingUserModel(): void
    {
        $bengkel = new Bengkel($this->db);
        $data = [
            'nama' => 'Pelanggan Daftar',
            'username' => 'daftar',
            'email' => 'daftar@example.test',
            'no_hp' => '08123456789',
            'password' => 'password-aman',
        ];

        $bengkel->daftar($data);
        $row = $this->db->query('SELECT nama, role, password FROM users WHERE username=?', ['daftar'])->getRowArray();

        $this->assertSame('Pelanggan Daftar', $row['nama']);
        $this->assertSame('pelanggan', $row['role']);
        $this->assertTrue(password_verify('password-aman', $row['password']));

        $this->expectException(Gagal::class);
        $bengkel->daftar($data);
    }
}
