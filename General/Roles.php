<?php
namespace GwiTagihan\General;

class Roles {
  	public function __construct()
	{
		add_filter('plubo/roles', array($this, 'update_roles'));
	}

	public function update_roles($roles)
	{
		return $roles;
	}
}
