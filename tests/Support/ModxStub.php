<?php
namespace ModxPro\FrontendManager\Tests\Support;

/**
 * Minimal stand-in for modX in unit tests: only what frontendManager calls.
 */
class ModxStub
{
    /** @var array */
    public $options = [];
    /** @var array */
    public $namespaces = [];
    /** @var array */
    public $version = ['full_version' => '2.8.8-pl'];
    /** @var object|null */
    public $resource = null;
    /** @var object|null */
    public $context = null;
    /** @var array */
    public $permissions = [];
    /** @var array */
    public $events = [];
    /** @var array */
    public $invokedEvents = [];

    public function getOption($key, $options = null, $default = null)
    {
        return array_key_exists($key, $this->options) ? $this->options[$key] : $default;
    }

    public function invokeEvent($name, array $params = [])
    {
        $this->invokedEvents[$name] = $params;

        return isset($this->events[$name]) ? $this->events[$name] : [];
    }

    public function getVersionData()
    {
        return $this->version;
    }

    public function getObject($class, $criteria)
    {
        if ($class === 'modNamespace' && isset($criteria['name'])) {
            return isset($this->namespaces[$criteria['name']]) ? (object)['name' => $criteria['name']] : null;
        }

        return null;
    }

    public function hasPermission($permission)
    {
        return in_array($permission, $this->permissions, true);
    }
}
