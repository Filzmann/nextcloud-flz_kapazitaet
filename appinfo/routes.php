<?php
return ['routes'=>[
 ['name'=>'page#index','url'=>'/','verb'=>'GET'],
 ['name'=>'capacity#state','url'=>'/api/state','verb'=>'GET'],
 ['name'=>'capacity#create','url'=>'/api/capacities','verb'=>'POST'],
 ['name'=>'capacity#create_bulk','url'=>'/api/capacities/bulk','verb'=>'POST'],
 ['name'=>'capacity#delete','url'=>'/api/capacities/{id}','verb'=>'DELETE','requirements'=>['id'=>'\\d+']],
]];
