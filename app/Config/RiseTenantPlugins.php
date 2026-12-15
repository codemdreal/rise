<?php

//multi tenancy only: register the namespaces of the plugins which are active in the tenant's database
//it's loaded by Config\Autoload, before the plugin config files (events, routes, filters, services) are discovered

helper('plugin');

foreach (get_activated_plugins() as $plugin) {
    service('autoloader')->addNamespace($plugin, ROOTPATH . 'plugins/' . $plugin);
}
