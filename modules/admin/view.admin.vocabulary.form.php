<?php
function view_admin_vocabulary_form($vocab = [], $message = null) {
	$ret .= $message;

	$form = new Form([
		'variable' => 'vocab',
		'action' => url(q()),
		'class' => 'sg-form',
		'checkValid' => true
	]);

	$form->addField('name', [
		'type' => 'text',
		'label' => 'Vocabulary name',
		'class' => '-fill',
		'require' => true,
		'maxlength' => 255,
		'value' => $vocab->name,
		'description' => 'The name for this vocabulary, e.g., <em>"Tags"</em>'
	]);

	$form->addField('description', [
		'type' => 'textarea',
		'label' => 'Description',
		'class' => '-fill',
		'rows' => 5,
		'value' => $vocab->description,
		'description' => 'Description of the vocabulary; can be used by modules.'
	]);

	$form->addField('help', [
		'type' => 'text',
		'label' => 'Help text',
		'class' => '-fill',
		'maxlength' => 128,
		'value' => $vocab->help,
		'description' =>
			'Instructions to present to the user when selecting terms, e.g., "Enter a comma separated list of words".</em>'
	]);

	$typeList = BasicModel::get_topic_type()->items;
	$optionsType = [];
	foreach (BasicModel::get_topic_type()->items as $item) {
		$optionsType[$item->type] = $item->name;
	}
	$form->addField('topics', [
		'type' => 'checkbox',
		'label' => 'Content types:',
		'choices' => $optionsType,
		'value' => $vocab->topics,
		'multiple' => true,
		'description' => 'Select content types to categorize using this vocabulary.'
	]);

	$form->addField('hierarchy', [
		'type' => 'radio',
		'label' => 'Hierarchy:',
		'choices' => [0 => 'Disabled', 'Single', 'Multiple'],
		'value' => $vocab->hierarchy,
		'description' =>
			'Allows <a href="'
			. url('admin/help/taxonomy')
			. '">a tree-like hierarchy</a> between terms of this vocabulary.'
	]);

	$form->addField('relations', [
		'type' => 'checkbox',
		'choices' => [1 => 'Related terms'],
		'value' => $vocab->relations,
		'description' =>
			'Allows <a href="'
			. url('admin/help/taxonomy')
			. '">related terms</a> in this vocabulary.'
	]);

	$form->addField('tags', [
		'type' => 'checkbox',
		'choices' => [1 => 'Free Tags'],
		'value' => $vocab->tags,
		'description' =>
			'Terms are created by users when submitting posts by typing a comma separated list.'
	]);

	$form->addField('multiple', [
		'type' => 'checkbox',
		'choices' => [1 => 'Multiple select'],
		'value' => $vocab->multiple,
		'description' =>
			'Allows posts to have more than one term from this vocabulary (always true for tags).'
	]);

	$form->addField('required', [
		'type' => 'checkbox',
		'choices' => [1 => 'Required'],
		'value' => $vocab->required,
		'description' =>
			'At least one term in this vocabulary must be selected when submitting a post.'
	]);

	$optionsWeight = [];
	for ($i = -10; $i <= 10; $i++) {
		$optionsWeight[$i] = $i;
	}
	$form->addField('weight', [
		'type' => 'select',
		'label' => 'Weight:',
		'choices' => $optionsWeight,
		'value' => \SG\getFirst($vocab->weight, 0),
		'description' => 'Vocabularies are displayed in ascending order by weight.'
	]);

	$form->addField('save', [
		'type' => 'button',
		'value' =>
			'<i class="icon -material">done_all</i><span>Save Vocabulary</span>'
	]);

	$ret .= $form->build();

	//$ret.=print_o($vocab,'$vocab');
	return $ret;
}
?>
