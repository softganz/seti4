<?php
function view_admin_taxonomy_form($tag = null, $vocab = [], $message = null) {
	$ret .= $message;

	$form = new Form([
		'variable' => 'tag',
		'action' => url(q()),
		'class' => 'sg-form',
		'checkValid' => true
	]);

	if ($vocab->hierarchy) {
		$options[0] = '&lt;root&gt;';
		$tree = BasicModel::get_taxonomy_tree($vocab->vid);
		//$ret.=print_o($tree,'$tree');
		foreach ($tree as $term) {
			if ($term->tid == $tag->tid) {
				continue;
			}
			$options[$term->tid] = str_repeat('--', $term->depth) . $term->name;
		}

		$form->addField('parent', [
			'type' => 'select',
			'label' => 'Parents:',
			'name' => 'tag[parent][]',
			'choices' => $options,
			'multiple' => $vocab->hierarchy == 2,
			'size' => $vocab->hierarchy == 2 ? 6 : 1,
			'value' => $tag->parent,
			'description' => 'Parent terms</a>.'
		]);
	}

	$form->addField('name', [
		'type' => 'text',
		'label' => 'Tag name',
		'class' => '-fill',
		'require' => true,
		'maxlength' => 255,
		'value' => $tag->name,
		'description' => 'The name of this tag.'
	]);

	$form->addField('description', [
		'type' => 'textarea',
		'label' => 'Description',
		'class' => '-fill',
		'rows' => 3,
		'value' => $tag->description,
		'description' =>
			'A description of the tag. To be displayed on taxonomy/term pages and RSS feeds.'
	]);

	$form->addField('synonym', [
		'type' => 'textarea',
		'label' => 'Synonyms',
		'class' => '-fill',
		'rows' => 3,
		'value' => $tag->synonym,
		'description' => 'Synonyms of this tag, one synonym per line.'
	]);

	$optionsWeight = [];
	for ($i = -10; $i <= 10; $i++) {
		$optionsWeight[$i] = $i;
	}
	$form->addField('weight', [
		'type' => 'select',
		'label' => 'Weight:',
		'choices' => $optionsWeight,
		'value' => \SG\getFirst($tag->weight, 0),
		'description' => 'Tags are displayed in ascending order by weight.</a>.'
	]);

	$form->addField('liststyle', [
		'type' => 'select',
		'label' => 'List style type:',
		'choices' => [
			'' => 'Default',
			'dl' => 'Directory',
			'div' => 'Division',
			'table' => 'Table',
			'ul' => 'List'
		],
		'value' => $tag->liststyle,
		'description' => 'Tags are displayed in ascending order by weight.</a>.'
	]);

	$form->addField('listclass', [
		'type' => 'text',
		'label' => 'List class',
		'class' => '-fill',
		'maxlength' => 50,
		'value' => $tag->listclass,
		'description' => 'Class on topic listing.'
	]);

	$form->addField('save', [
		'type' => 'button',
		'value' => '<i class="icon -material">done_all</i><span>Save Tag</span>'
	]);

	$ret .= $form->build();
	//$ret.=print_o($tag,'$tag');
	return $ret;
}
?>
