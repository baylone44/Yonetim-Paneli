<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Destek Talepleri: oyuncu sitesindeki (zip market sitesi) ticket sistemini panelden yonetir.
 * Tablolar site veritabaninda (webshop grubu): ticket_status (baslik/durum), tickets (mesajlar).
 * Durum: 1 = cevap bekliyor, 0 = cevaplandi, 2 = kapali. Ticket yasagi: account.ticket_ban.
 * Yetki: webMarketGorebilsin (goruntule) / webMarketDuzenleyebilsin (cevapla, kapat, yasakla).
 */
class DestekTalepleri extends BaseController
{
  public $viewFolder = 'DestekTalepleri';

  public function __construct()
  {
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function Can(string $permission): bool
  {
    return (bool) IsAllowedViewModule($permission);
  }

  private function Site()
  {
    $db = \Config\Database::connect('webshop');
    $db->initialize();
    if (!$db->tableExists('ticket_status') || !$db->tableExists('tickets')) {
      throw new \RuntimeException('Destek tabloları bulunamadı.');
    }
    return $db;
  }

  private function Oyun()
  {
    $db = \Config\Database::connect('metin2');
    $db->initialize();
    return $db;
  }

  private function Page(string $view, array $data)
  {
    $data['viewFolder'] = $this->viewFolder;
    $data['can'] = ['edit' => $this->Can('webMarketDuzenleyebilsin')];
    return view($this->viewFolder . '/' . $view, array_merge(ConstantHeader(), $data));
  }

  private function Utf8($s): string
  {
    $s = (string) $s;
    return ($s === '' || mb_check_encoding($s, 'UTF-8')) ? $s : (string) mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
  }

  public function Index()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $durum = (string) $this->request->getGet('durum');
    $durum = in_array($durum, ['0', '1', '2'], true) ? $durum : '1';
    try {
      $db = $this->Site();
      $rows = $db->query('SELECT * FROM ticket_status WHERE status = ? ORDER BY tarih DESC LIMIT 300', [$durum])->getResultArray();
      $sayi = [];
      foreach ($db->query('SELECT status, COUNT(*) n FROM ticket_status GROUP BY status')->getResultArray() as $r) {
        $sayi[(string) $r['status']] = (int) $r['n'];
      }
    } catch (\Throwable $e) {
      log_message('error', 'DestekTalepleri: ' . $e->getMessage());
      $rows = [];
      $sayi = [];
    }
    return $this->Page('Index', ['rows' => $rows, 'durum' => $durum, 'sayi' => $sayi]);
  }

  public function Goster($id = '')
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $id);
    try {
      $db = $this->Site();
      $ticket = $db->query('SELECT * FROM ticket_status WHERE ticketid = ? LIMIT 1', [$id])->getRowArray();
      if (!$ticket) {
        return redirect()->to(base_url('DestekTalepleri'));
      }
      $mesajlar = $db->query('SELECT * FROM tickets WHERE ticketid = ? ORDER BY id ASC', [$id])->getResultArray();
      $diger = $db->query('SELECT ticketid, title, tarih FROM ticket_status WHERE accountid = ? AND ticketid <> ? ORDER BY tarih DESC LIMIT 10', [(int) $ticket['accountid'], $id])->getResultArray();
      $hesap = $this->Oyun()->query('SELECT id, login, email, ticket_ban, cash, mileage FROM account.account WHERE id = ?', [(int) $ticket['accountid']])->getRowArray();
    } catch (\Throwable $e) {
      log_message('error', 'DestekTalepleri: ' . $e->getMessage());
      return redirect()->to(base_url('DestekTalepleri'));
    }
    return $this->Page('Goster', ['ticket' => $ticket, 'mesajlar' => $mesajlar, 'diger' => $diger, 'hesap' => $hesap]);
  }

  private function Guard()
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
    if (!$this->Can('webMarketDuzenleyebilsin')) {
      ResponseResult('error', 'Yetkisiz');
    }
  }

  public function Cevapla()
  {
    $this->Guard();
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->request->getPost('id'));
    $mesaj = trim(strip_tags((string) $this->request->getPost('message')));
    if ($mesaj === '' || mb_strlen($mesaj) > 4000) {
      ResponseResult('error', 'Mesaj 1 ile 4000 karakter arasında olmalıdır.');
    }
    try {
      $db = $this->Site();
      $t = $db->query('SELECT * FROM ticket_status WHERE ticketid = ? LIMIT 1', [$id])->getRowArray();
      if (!$t) {
        ResponseResult('error', 'Destek talebi bulunamadı.');
      }
      $admin = (string) (session('user_name') ?: session('username') ?: 'Yönetim');
      $now = date('Y-m-d H:i:s');
      $db->table('tickets')->insert([
        'ticketid' => $t['ticketid'], 'accountid' => $t['accountid'], 'username' => $admin, 'title' => $t['title'],
        'message' => $mesaj, 'divs' => 'admin', 'tarih' => $now, 'first' => '0',
      ]);
      $db->table('ticket_status')->where('ticketid', $id)->update([
        'message' => $mesaj, 'status' => '0', 'first' => '0', 'whoid' => (int) session('user_id'), 'whoname' => $admin, 'tarih' => $now,
      ]);
      LogAdd('Destek talebi cevaplandı: #' . $id, 'DestekTalepleri', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'DestekTalepleri cevap: ' . $e->getMessage());
      ResponseResult('error', 'Cevap kaydedilemedi.');
    }
    ResponseResult('success', 'Cevap gönderildi');
  }

  public function Kapat()
  {
    $this->Guard();
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->request->getPost('id'));
    try {
      $db = $this->Site();
      $db->table('ticket_status')->where('ticketid', $id)->update(['status' => '2']);
      LogAdd('Destek talebi kapatıldı: #' . $id, 'DestekTalepleri', session('user_id'));
    } catch (\Throwable $e) {
      ResponseResult('error', 'Kapatılamadı.');
    }
    ResponseResult('success', 'Destek talebi kapatıldı');
  }

  public function Yasakla()
  {
    $this->Guard();
    $aid = (int) $this->request->getPost('id');
    $ban = $this->request->getPost('type') === 'ban' ? 1 : 0;
    try {
      $this->Oyun()->query('UPDATE account.account SET ticket_ban = ? WHERE id = ?', [(string) $ban, $aid]);
      LogAdd(($ban ? 'Ticket yasağı verildi' : 'Ticket yasağı kaldırıldı') . ': hesap #' . $aid, 'DestekTalepleri', session('user_id'));
    } catch (\Throwable $e) {
      ResponseResult('error', 'İşlem yapılamadı.');
    }
    ResponseResult('success', $ban ? 'Hesaba ticket yasağı verildi' : 'Ticket yasağı kaldırıldı');
  }
}
