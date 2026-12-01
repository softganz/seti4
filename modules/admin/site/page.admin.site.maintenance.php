<?php
function admin_site_maintenance($self) {
	$self->theme->title = 'Site maintenance';

	if (post('save')) {
		$data = post('config');
		cfg_db('web.status', $data['status']);
		cfg_db('web.offline_message', $data['message']);

		cfg('web.status', $data['status']);
		cfg('web.offline_message', $data['message']);

		$ret .= notify(
			'Website has been ' . ($data['status'] ? 'Online' : 'Off-line') . ' now'
		);
	} elseif (post('cancel')) {
		location('admin/site');
	}

	$form = new Form('config', url(q()));

	$form->addField('status', [
		'type' => 'radio',
		'label' => 'Site status: ',
		'choices' => [1 => 'Online', 0 => 'Off-line'],
		'value' => cfg('web.status'),
		'description' =>
			'When set to "Online", all visitors will be able to browse your site normally. When set to "Off-line", only users with the "administer site configuration" permission will be able to access your site to perform maintenance; all other visitors will see the site off-line message configured below. Authorized users can log in during "Off-line" mode directly via the user login page.'
	]);

	$form->addField('message', [
		'type' => 'textarea',
		'label' => 'Site off-line message',
		'class' => '-fill',
		'rows' => 10,
		'value' => cfg('web.offline_message')
	]);

	$form->addField('submit', [
		'type' => 'button',
		'items' => [
			'save' => [
				'type' => 'submit',
				'class' => '-primary',
				'value' =>
					'<i class="icon -material">done_all</i><span>Save configuration</span>'
			],
			'cancel' => [
				'type' => 'cancel',
				'value' => '<i class="icon -material">cancel</i><span>Cancel</span>'
			],
			'reset' => [
				'type' => 'reset',
				'value' => '<i class="icon -material">restart_alt</i><span>Reset</span>'
			]
		]
	]);

	$ret .= $form->build();

	return $ret;
}
?>
