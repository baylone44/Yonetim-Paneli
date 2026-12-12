<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
	/**
	 * The directory that holds the Migrations
	 * and Seeds directories.
	 *
	 * @var string
	 */
	public $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

	/**
	 * Lets you choose which connection group to
	 * use if no other is specified.
	 *
	 * @var string
	 */
	public $defaultGroup = 'default';

	/**
	 * The default database connection.
	 *
	 * @var array
	 */
	public $default = [
		'DSN'			 	=> '',
		'hostname'	=> SqlHost,
		'name' 	=> SqlUser,
		'password' 	=> SqlPassword,
		'database' 	=> SqlTable,
		'DBDriver' 	=> 'MySQLi',
		'DBPrefix' 	=> '',
		'pConnect' 	=> false,
		'DBDebug'  	=> (ENVIRONMENT !== 'production'),
		'charset'  	=> 'utf8mb4',
		'DBCollat' 	=> 'utf8mb4_general_ci',
		'swapPre'  	=> '',
		'encrypt'  	=> false,
		'compress' 	=> false,
		// 'strictOn' => false,
		'failover' 	=> [],
		'port'     	=> SqlPort,
	];

	/** Hira oyuncu sitesinin veritabani (boxes, items, wheel_items, shop_menu). Varsayilan: panel veritabani ile ayni. */
	public $webshop = [];

	public $metin2 = [
        'DSN'      => '',
        'hostname' => Metin2Host,
        'name' => Metin2User,
        'password' => Metin2Password,
        'database' => Metin2DbName,
        'DBDriver' => 'MySQLi',
        'DBPrefix' => '',
        'pConnect' => false,
        'DBDebug'  => true,
        'charset'  => 'latin5',
        'DBCollat' => 'latin5_turkish_ci',
        'swapPre'  => '',
        'encrypt'  => false,
        'compress' => false,
        'failover' => [],
        'port'     => Metin2DbPort,
];

	/**
	 * This database connection is used when
	 * running PHPUnit database tests.
	 *
	 * @var array
	 */
	public $tests = [
		'DSN'      => '',
		'hostname' => '127.0.0.1',
		'name' => '',
		'password' => '',
		'database' => ':memory:',
		'DBDriver' => 'SQLite3',
		'DBPrefix' => 'db_',  // Needed to ensure we're working correctly with prefixes live. DO NOT REMOVE FOR CI DEVS
		'pConnect' => false,
		'DBDebug'  => (ENVIRONMENT !== 'production'),
		'charset'  => 'utf8',
		'DBCollat' => 'utf8_general_ci',
		'swapPre'  => '',
		'encrypt'  => false,
		'compress' => false,
		'strictOn' => false,
		'failover' => [],
		'port'     => 3306,
	];

	//--------------------------------------------------------------------

	public function __construct()
	{
		parent::__construct();

		// Web Market: ServerConfig'te WebshopDbName/Host/User/Pass/Port varsa onlari, yoksa panel baglantisini kullanir
		$cfg = \ServerConfig::load();
		// Turkce karakter kalkani: kesif/sihirbaz oyun veritabaninin gercek kodlamasini GameCharset'e yazar (varsayilan latin5)
		$csHarita = ['latin5' => 'latin5_turkish_ci', 'utf8' => 'utf8_general_ci', 'utf8mb4' => 'utf8mb4_general_ci', 'latin1' => 'latin1_swedish_ci', 'euckr' => 'euckr_korean_ci'];
		$cs = (string) ($cfg['GameCharset'] ?? 'latin5');
		if (isset($csHarita[$cs])) {
			$this->metin2['charset']  = $cs;
			$this->metin2['DBCollat'] = $csHarita[$cs];
		}
		$this->webshop = $this->default;
		foreach (['hostname' => 'WebshopDbHost', 'database' => 'WebshopDbName', 'name' => 'WebshopDbUser', 'password' => 'WebshopDbPass', 'port' => 'WebshopDbPort'] as $k => $key) {
			if (!empty($cfg[$key])) {
				$this->webshop[$k] = $cfg[$key];
			}
		}

		// Ensure that we always set the database group to 'tests' if
		// we are currently running an automated test suite, so that
		// we don't overwrite live data on accident.
		if (ENVIRONMENT === 'testing')
		{
			$this->defaultGroup = 'tests';
		}
	}

	//--------------------------------------------------------------------

}
