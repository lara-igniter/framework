<?php

namespace Elegant\Cache;

if (defined('BASEPATH') && ! class_exists('CI_Cache', false)) {
    require_once BASEPATH.'libraries/Cache/Cache.php';
}

class CacheManager extends \CI_Cache
{
    /**
     * @param string $child
     * @return object
     */
    public function load_driver($child)
    {
        // CI derives the library folder from the class name. The namespaced
        // class would become "Elegant\Cache\CacheManager" instead of "Cache".
        $this->lib_name = 'Cache';

        if ($child !== 'file') {
            return parent::load_driver($child);
        }

        if (isset($this->file)) {
            return $this->file;
        }

        $driver = new FileStore();
        $driver->decorate($this);
        $this->file = $driver;

        return $this->file;
    }
}
