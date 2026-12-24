<?php
require __DIR__.'/../Libraries/Store.php';
use ProjectPipeline\Libraries\Store;
$seed=Store::seedItems();
assert(count($seed['idea'])===11);
assert(count($seed['feature'])===13);
foreach(array('ui','database','frontend','backend') as $s)assert(count($seed[$s])>0);
echo "seed ok\n";
