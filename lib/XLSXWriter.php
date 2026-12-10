<?php

namespace App\sdi\lib;

class XLSXWriter extends \Gov2lib\XLSXWriter
{
    public function __construct()
    {
        parent::__construct();
        $this->setTitle();
        $this->setSubject();
        $this->setAuthor();
        $this->setCompany();
        $this->setDescription();
    }

    public function writeToStdOut()
    {
        $this->ensureSheet();
        parent::writeToStdOut();
    }

    public function writeToString()
    {
        $this->ensureSheet();
        return parent::writeToString();
    }

    public function writeToFile($filename)
    {
        $this->ensureSheet();
        parent::writeToFile($filename);
    }

    private function ensureSheet(): void
    {
        if (empty($this->sheets)) {
            $this->writeSheetRow('Sheet 1', ['']);
        }
    }
}
