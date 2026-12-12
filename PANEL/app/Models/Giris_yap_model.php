<?php
namespace App\Models;
class Giris_yap_model
{
  protected $userTable = 'users';

  public function Kontrol($user_name,$db)
  {
    return $db->table($this->userTable)
    ->where('user_name',$user_name)
    ->get()
    ->getRow();
  }

  public function BeniHatirlaTokenKontrol($user_token,$db)
  {
    return $db->table($this->userTable)
    ->where('user_token',$user_token)
    ->get()
    ->getRow();
  }

  protected $attemptTable = 'login_attempts';
  const MAX_DENEME = 5;
  const KILIT_SANIYE = 600;

  protected function TabloHazirla($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS `{$this->attemptTable}` (
      `ip` varchar(64) NOT NULL,
      `attempts` int NOT NULL DEFAULT 0,
      `locked_until` datetime DEFAULT NULL,
      `last_attempt` datetime DEFAULT NULL,
      PRIMARY KEY (`ip`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }

  // Kilitliyse kalan saniyeyi, degilse 0 dondurur
  public function KilitKalanSaniye($ip,$db)
  {
    $this->TabloHazirla($db);
    $row = $db->table($this->attemptTable)->where('ip',$ip)->get()->getRow();
    if ($row && $row->locked_until) {
      $kalan = strtotime($row->locked_until) - time();
      if ($kalan > 0) {
        return $kalan;
      }
    }
    return 0;
  }

  // Basarisiz denemeyi sayar; kilit devreye girdiyse true dondurur. $kalanHak referansla doner
  public function BasarisizDenemeEkle($ip,$db,&$kalanHak = 0)
  {
    $this->TabloHazirla($db);
    $row = $db->table($this->attemptTable)->where('ip',$ip)->get()->getRow();
    $simdi = date('Y-m-d H:i:s');
    $sayi = 1;
    // Onceki kilit bitmis veya 10 dk'dir deneme yoksa sayaci sifirla
    if ($row && $row->last_attempt && (time() - strtotime($row->last_attempt)) < self::KILIT_SANIYE) {
      $sayi = (int)$row->attempts + 1;
    }
    $kilitlendi = $sayi >= self::MAX_DENEME;
    $data = [
      'attempts'     => $kilitlendi ? 0 : $sayi,
      'locked_until' => $kilitlendi ? date('Y-m-d H:i:s',time() + self::KILIT_SANIYE) : null,
      'last_attempt' => $simdi,
    ];
    if ($row) {
      $db->table($this->attemptTable)->where('ip',$ip)->update($data);
    }else {
      $data['ip'] = $ip;
      $db->table($this->attemptTable)->insert($data);
    }
    $kalanHak = max(0,self::MAX_DENEME - $sayi);
    return $kilitlendi;
  }

  public function DenemeleriTemizle($ip,$db)
  {
    $this->TabloHazirla($db);
    $db->table($this->attemptTable)->where('ip',$ip)->delete();
  }

  public function Guncelle($data,$where,$db)
  {
    return $db->table($this->userTable)
    ->where('user_id',$where)
    ->update($data);
  }
}
