<?php
return ['routes'=>[
 ['name'=>'page#index','url'=>'/','verb'=>'GET'],
 ['name'=>'capacity#state','url'=>'/api/state','verb'=>'GET'],
 ['name'=>'capacity#create','url'=>'/api/capacities','verb'=>'POST'],
 ['name'=>'capacity#create_bulk','url'=>'/api/capacities/bulk','verb'=>'POST'],
 ['name'=>'capacity#delete','url'=>'/api/capacities/{id}','verb'=>'DELETE','requirements'=>['id'=>'\\d+']],
 ['name'=>'capacity#users','url'=>'/api/users','verb'=>'GET'],
 ['name'=>'capacity#export','url'=>'/api/export/{format}','verb'=>'GET','requirements'=>['format'=>'json']],
 ['name'=>'capacity#set_retention','url'=>'/api/admin/retention','verb'=>'PUT'],
 ['name'=>'admin_settings#state','url'=>'/api/admin/settings','verb'=>'GET'],
 ['name'=>'admin_settings#save_office_groups','url'=>'/api/admin/office-groups','verb'=>'PUT'],
 ['name'=>'admin_settings#save_office_delete_groups','url'=>'/api/admin/office-delete-groups','verb'=>'PUT'],
 ['name'=>'demo_admin#install','url'=>'/api/admin/demo-pack/install','verb'=>'POST'],
 ['name'=>'demo_admin#cleanup','url'=>'/api/admin/demo-pack/cleanup','verb'=>'POST'],
]];
