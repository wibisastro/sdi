<?php namespace App\sdi\model;

/**
 * Model agen — pencarian member portal berdasarkan email (DSN master, tabel yang sama dengan
 * gov2session::memberRead / index::get_member_default). Hanya SELECT; tidak pernah menyisipkan member.
 */
class agen extends \Gov2lib\crudHandler {
    function __construct () {
        global $config;
        $this->templateDir = __DIR__ . "/../view";
        $path = explode("\\", __CLASS__);
        $this->className = $path[sizeof($path) - 1];
        $this->controller = __DIR__ . "/../" . $this->className . ".php";
        parent::__construct(trim($config->domain->attr['dsn']));
    }

    /** @return array<int, array> baris member (bisa 0, 1, atau >1) */
    function cariMember(string $email): array {
        $rows = [];
        try {
            $conn = new \Gov2lib\DBConnector('master');
            $q = "SELECT id, account_id, fullname, email, role, status, created_at, lastlogin_at, counter
                  FROM {$this->tbl->member} WHERE LOWER(email)=%s ORDER BY lastlogin_at DESC";
            $rows = $conn->db->query($q, strtolower($email)) ?: [];
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return is_array($rows) ? $rows : [];
    }
}
