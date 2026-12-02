<?php

namespace App\Api;

use Nette\Database\Explorer;
use Nette\Schema\Expect;
use Nette\Schema\Processor;
use Nette\Schema\ValidationException;

class ClientsPresenter extends BasePresenter
{
    public function __construct(private Explorer $db)
    {
        parent::__construct();
    }

    public function actionList()
    {
        $q = trim((string) $this->getParameter('q'));
        $sort = $this->getParameter('sort') ?: 'name';
        $dir = strtoupper((string) $this->getParameter('dir')) === 'DESC' ? 'DESC' : 'ASC';
        $page = max(1, (int) $this->getParameter('page'));
        $limit = (int) ($this->getParameter('limit') ?: 20);

        $where = '';
        $args = [];
        if ($q !== '') {
            $where = ' WHERE name LIKE ? OR ico LIKE ?';
            $args = ['%' . $q . '%', '%' . $q . '%'];
        }

        $total = $this->db->fetchField('SELECT COUNT(*) FROM clients' . $where, ...$args);
        $res = $this->db->query(
            'SELECT * FROM clients' . $where . ' ORDER BY ' . $sort . ' ' . $dir . ' LIMIT ? OFFSET ?',
            ...[...$args, $limit, ($page - 1) * $limit],
        );

        $data = [];
        foreach ($res as $r) {
            $data[] = $this->prep($r, true);
        }

        $this->sendJson(['data' => $data, 'total' => $total, 'page' => $page]);
    }

    public function actionDetail($id)
    {
        $r = $this->db->table('clients')->get($id);
        if (!$r) {
            $this->getHttpResponse()->setCode(404);
            $this->sendJson(['error' => 'Klient nenalezen']);
        }

        $this->sendJson($this->prep($r, true));
    }

    public function actionCreate()
    {
        $d = $this->check($this->getJsonBody());

        $row = $this->db->table('clients')->insert([
            'name' => $d->name,
            'ico' => $d->ico ?: null,
            'email' => $d->email ?: null,
            'phone' => $d->phone ?: null,
            'address' => $d->address ?: null,
            'note' => $d->note ?: null,
        ]);

        $this->sendJson(['id' => $row->id]);
    }

    public function actionUpdate($id)
    {
        $r = $this->db->table('clients')->get($id);
        if (!$r) {
            $this->getHttpResponse()->setCode(404);
            $this->sendJson(['error' => 'Klient nenalezen']);
        }

        $d = $this->check($this->getJsonBody());

        $r->update([
            'name' => $d->name,
            'ico' => $d->ico ?: null,
            'email' => $d->email ?: null,
            'phone' => $d->phone ?: null,
            'address' => $d->address ?: null,
            'note' => $d->note ?: null,
        ]);

        $this->sendJson($this->prep($r));
    }

    private function check(array $input)
    {
        $schema = Expect::structure([
            'name' => Expect::string()->required()->min(2)->max(190),
            'ico' => Expect::string()->nullable(),
            'email' => Expect::email()->nullable(),
            'phone' => Expect::string()->nullable()->max(40),
            'address' => Expect::string()->nullable()->max(255),
            'note' => Expect::string()->nullable(),
        ]);

        try {
            $d = (new Processor)->process($schema, $input);
        } catch (ValidationException $e) {
            $this->getHttpResponse()->setCode(400);
            $this->sendJson(['error' => $e->getMessage()]);
        }

        if ($d->ico && !$this->icoOk($d->ico)) {
            $this->getHttpResponse()->setCode(400);
            $this->sendJson(['error' => 'Neplatné IČO']);
        }

        return $d;
    }

    private function icoOk($ico)
    {
        if (!preg_match('/^\d{8}$/', $ico)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 7; $i++) {
            $sum += $ico[$i] * (8 - $i);
        }

        $c = 11 - $sum % 11;
        if ($c == 10) {
            $c = 0;
        }

        return $c == $ico[7];
    }

    private function prep($r, $f = false)
    {
        $tmp = [
            'id' => $r->id,
            'name' => $r->name,
            'ico' => $r->ico,
            'email' => $r->email,
            'phone' => $r->phone,
            'address' => $r->address,
            'note' => $r->note,
            'created_at' => $r->created_at->format('Y-m-d H:i:s'),
        ];

        if ($f) {
            $tmp['orders_count'] = $this->db->fetchField('SELECT COUNT(*) FROM orders WHERE client_id = ?', $r->id);
            $tmp['open_orders'] = $this->db->fetchField('SELECT COUNT(*) FROM orders WHERE client_id = ? AND status IN (?)', $r->id, ['new', 'in_progress']);
            $tmp['orders_total'] = (float) $this->db->fetchField('SELECT SUM(price) FROM orders WHERE client_id = ? AND status <> ?', $r->id, 'cancelled');
        }

        return $tmp;
    }
}
