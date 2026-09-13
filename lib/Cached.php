<?php

namespace App\sdi\lib;

/**
 * Cached is a simple implementation of cache-in-memory.
 * @author Rijal Tanjung <https://github.com/devrijal>
 */
class Cached {
    /**
     * Cache store (in-memory)
     * @var array
     */
    private $cache = [];

    /**
     * Hold single instance of the class. We implement singleton pattern.
     * @var object
     */
    private static $instance = null;

    /**
     * Private constructor prevents direct instantiation.
     */
    private function __construct($store = null) {
        if ($store && is_array($store)) {
            $this->cache = $store;
        }
    }

    /**
     * Private clone method prevents duplication of the instance.
     * @return void
     */
    private function __clone() {}

    /**
     * Private unserialize method prevents unserializing of the instance.
     * @return void
     */
    private function __wakeup() {}

    /**
     * Public static method to access the single instance of the class
     * @return object
     */
    public static function GetInstance($store = null) {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     *  Set cache with custom expiry
     * @param string $key
     * @param mixed $value
     * @param mixed $ttl time to live
     * @return void
     */
    public function Set(string $key, $value, int $ttl) {
        $expiry = time() + $ttl;
        $this->cache[$key] = [
            'data' => $value,
            'expiry' => $expiry
        ];
    }

    /**
     * Get cache data if not expired.
     * @param string $key
     * @return mixed
     */
    public function Get(string $key) {
        if (isset($this->cache[$key])) {
            if ($this->cache[$key]['expiry'] > time()) {
                return $this->cache[$key]['data'];
            }
            // Remove expired item
            unset($this->cache[$key]);
        }
        return null;
    }

    /**
     * Check if key exists and is not expired.
     * @param string $key
     * @return bool
     */
    public function Has(string $key) {
        return isset($this->cache[$key]) && $this->cache[$key]['expiry'] > time();
    }

    /**
     * Remove an item from cache.
     * @param string $key
     * @return void
     */
    public function Delete(string $key) {
        unset($this->cache[$key]);
    }

    /**
     * Clear the entire cache.
     * @return void
     */
    public function Clear() {
        $this->cache = [];
    }
}
