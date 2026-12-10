<?php

namespace Elegant\Cache;

if (defined('BASEPATH') && ! class_exists('CI_Cache_file', false)) {
    require_once BASEPATH.'libraries/Cache/drivers/Cache_file.php';
}

class FileStore extends \CI_Cache_file
{
    /**
     * @param string $id
     * @return mixed
     */
    protected function _get($id)
    {
        $path = $this->_cache_path.$id;
        $raw = $this->readCacheFile($path);

        if ($raw === false) {
            return false;
        }

        $data = @unserialize($raw);

        if (! is_array($data) || ! isset($data['ttl'], $data['time'])) {
            return false;
        }

        if ($data['ttl'] > 0 && time() > $data['time'] + $data['ttl']) {
            if (is_file($path)) {
                @unlink($path);
            }

            return false;
        }

        return $data;
    }

    /**
     * @param mixed $id
     * @return bool
     */
    public function delete($id)
    {
        $path = $this->_cache_path.$id;

        if (! is_file($path)) {
            return false;
        }

        return @unlink($path);
    }

    /**
     * @param mixed $id
     * @return mixed
     */
    public function get_metadata($id)
    {
        $path = $this->_cache_path.$id;
        $raw = $this->readCacheFile($path);

        if ($raw === false) {
            return false;
        }

        $data = @unserialize($raw);

        if (! is_array($data) || ! isset($data['ttl'], $data['time'])) {
            return false;
        }

        $mtime = @filemtime($path);

        if ($mtime === false) {
            return false;
        }

        return [
            'expire' => $data['time'] + $data['ttl'],
            'mtime' => $mtime,
        ];
    }

    /**
     * A missing file is a cache miss. is_file() can still be true when the
     * file disappears before it is opened, and that warning becomes an ErrorException.
     *
     * @param string $path
     * @return string|false
     */
    protected function readCacheFile($path)
    {
        if (! is_file($path)) {
            return false;
        }

        return @file_get_contents($path);
    }
}
