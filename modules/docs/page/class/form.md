<h3>Class Form</h3>

<ul class="docs-page-nav-list">
<li>Contents</li>
<li>Before you begin</li>
<li>Create new form</li>
<li>Add form attribute</li>
<li>Add form field</li>
<li>Form property and method</li>
</ul>

<h4>Create new form</h4>
<code>
$form=new Form('variable',url('docs/post'),'form-id','form-class');
</code>

<h4>Add form class</h4>
<code>
$form->addClass('-addclass');
</code>

<h4>Add form config</h4>
<code>
$form->addConfig($key,$value);
</code>

<h4>Add form attribute</h4>
<code>
$form->addAttr('onsubmit','javascript');
</code>

<h4>Add form data</h4>
<code>
$form->addData('checkvalid',true);
</code>
<p>Result &lt;form data-checkvalid="true" &gt;

<h4>Add form field</h4>
<p><strong>Add text field</strong></p>
<code>
	$form->addField(
	'fieldname',
	array(
		'type'=>'text',
		'label'=>'Label',
		'value'=>'Value',
	),
);
</code>

<p><strong>Add textarea field</strong></p>
<code>
$form->addField(
	'fieldname',
	array(
		'type'=>'textarea',
		'label'=>'Label',
		'value'=>'Value',
	),
);
</code>

<p><strong>Add select field</strong></p>
<code>
$form->addField(
	'fieldname',
	array(
		'type'=>'select',
		'label'=>'Label',
		'options'=>array('key1'=>'value1','key2'=>'value2'),
		'value'=>'Value',
	),
);
</code>

<p><strong>Add radio field</strong></p>
<code>
$form->addField(
	'fieldname',
	array(
		'type'=>'radio',
		'label'=>'Label',
		'options'=>array('key1'=>'value1','key2'=>'value2'),
		'value'=>'Value',
	),
);
</code>

<p><strong>Add checkbox field</strong></p>
<code>
$form->addField(
	'fieldname',
	array(
		'type'=>'checkbox',
		'label'=>'Label',
		'options'=>array('key1'=>'value1','key2'=>'value2'),
		'value'=>'Value',
	),
);
</code>

<p><strong>Group Button</strong></p>
<code>
$form->addField(
	'location',
	array(
		'type' => 'text',
		'label' => 'ละติจูด-ลองจิจูด',
		'value' => $landInfo->latlng,
		'posttext' => '<div class="input-append"><span><a id="clear-gis" class="btn -link -sg-16" href="javascript:void(0)"><i class="icon -material -gray -sg-16">cancel</i></a></span><span><a id="save-gis" class="btn -link -sg-16" href="javascript:void(0)" ><i class="icon -material -gray -sg-16">done</i></a></span></div>',
		'container' => ['class' => '-sg-text-right']
	)
);
</code>

<p><strong>Add primary button field</strong></p>
<code>
$form->addField(
	'fieldname',
	array(
		'type'=>'button',
		'value'=>'<i class="icon -material">done_all</i><span>Save</span>',
	)
);
</code>

<p><strong>Add single button field with config</strong></p>
<code>
$form->addField(
	'save',
	array(
		'type'=>'button',
		'name'=>'save',
		'items'=>array(
			'type'=>'submit',
			'class'=>'-primary',
			'value'=>'<i class="icon -material">done_all</i><span>Save</span>',
		),
	)
);
</code>

<p><strong>Add multiple button field with config</strong></p>
<code>
$form->addField(
	'submit',
	array(
		'type'=>'button',
		'items'=>array(
			'save'=>array(
				'type'=>'submit',
				'class'=>'-primary',
				'value'=>'<i class="icon -material">done_all</i><span>Save</span>'
			),
			'cancel'=>array(
				'type'=>'cancel',
				'value'=>'<i class="icon -material">cancel</i><span>Cancel</span>'
			),
			'reset'=>array(
				'type'=>'reset',
				'value'=>'<i class="icon -material">reset</i><span>Reset</span>'
			),
		),
	)
);
</code>

<h4>Show form</h4>
<code>
$ret=$form->build();
</code>

<h4>Class constructor</h4>
<code>
Form($variable,$action,$id,$class='form');
</code>

<h4>Property :</h4>
<code>
Object $config
$config->class='form';
</code>

<h4>Method :</h4>
<code>
Form::addClass($class)
Form::addConfig($key,$value)
Form::addData($key,$value)
Form::addField($key,$value)
Form::show($formId)
</code>
