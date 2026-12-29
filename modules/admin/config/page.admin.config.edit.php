<?php
/**
 * Admin    :: Edit config and save config to db
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2023-11-24
 * Modified :: 2026-12-01
 * Version  :: 4
 *
 * @uses admin/config/edit?name={configName}
 */

class AdminConfigEdit extends Page {
	public $configName;
	public $configValue;

	function __construct() {
		parent::__construct([
			'configName' => ($configName = post('name')),
			'configValue' => cfg($configName)
		]);
	}

	function rightToBuild() {
		return true;
	}

	function build() {
		if (!isset($this->configName)) {
			location('admin/config/view');
		}

		// $ui = new Ui();
		// $ui->add('<a class="sg-action" href="'.url('admin/config/edit',array('name'=>$this->configName)).'" data-rel="box" data-width="480"><i class="icon -material">refresh</i></a>');

		// $ret .= '<header class="header -box">'
		// 	. '<h3'
		// 	. ($configError ? ' style="color:red;"' : '').'>Modify'.($saved ? ' <span style="color: green;">Saved</span>' : '')
		// 	. ($configError ? ' : ERROR!!!!</span>' : '').'</h3>'
		// 	. '<nav class="nav">'.$ui->build().'</nav>'
		// 	. '</header>';

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Modify configuration',
				'boxHeader' => true,
				'leading' => _HEADER_BACK
			]), // AppBar
			'body' => new Form([
				'action' => url('admin/config/edit..update'),
				'id' => 'admin-config-form',
				'class' => 'sg-form admin-config-form',
				'rel' => 'notify',
				'done' => 'load',
				'children' => [
					'name' => [
						'type' => 'hidden',
						'value' => $this->configName
					],
					$this->formElementValue(),
					'submit' => [
						'type' => 'button',
						'value' =>
							'<i class="icon -material -white">done_all</i><span>Save configuration</span>',
						'pretext' =>
							'<a class="sg-action btn -link -cancel" href="'
							. url('admin/config/edit..restore', [
								'name' => $this->configName,
								'restore' => 'yes'
							])
							. '" data-rel="notify" data-done="load" data-title="Reset to default" data-confirm="Reset to default. Plese confirm?"><i class="icon -material -gray">settings_backup_restore</i><span>Reset to default</span></a>',
						'container' => ['class' => '-sg-text-right']
					],
					'<style type="text/css">
					.admin-config-form {height: 100%;}
					.form-item.-edit-admin-value {height: calc(100% - 70px);}
					.form-item.-edit-admin-value .resizable-textarea {height: calc(100% - 48px);}
					.form-item.-edit-admin-value .form-textarea {height: 100%;}
					</style>'
				] // children
			]) // Form
		]);
	}

	function formElementValue() {
		if (is_array($this->configValue)) {
			return (object) [
				'tagName' => 'div',
				'children' => [
					'value' => [
						'label' =>
							'Variable value of  : '
							. $this->configName
							. ' ( Type is "'
							. gettype($this->configValue)
							. '" ): ',
						'type' => 'checkbox',
						'choices' => $this->configValue,
						'multiple' => true,
						'value' => array_keys($this->configValue)
					],
					'addkey' => [
						'type' => 'text',
						'label' => 'Additional Variable Key:',
						'class' => '-fill'
					],
					'addvalue' => [
						'type' => 'textarea',
						'label' => 'Additional Variable Value: ',
						'class' => '-fill',
						'rows' => 3
					]
				] // children
			];
		}

		if (is_object($this->configValue)) {
			return (object) [
				'children' => [
					'value' => [
						'type' => 'textarea',
						'label' =>
							'Variable value : '
							. $this->configName
							. ' ( Type is "'
							. gettype($this->configValue)
							. '" ): ',
						'class' => '-fill',
						'rows' => 10,
						'value' => SG\json_encode($this->configValue)
					]
				] // children
			];
		}

		if (is_bool($this->configValue)) {
			return [
				'type' => 'radio',
				'name' => 'value',
				'label' =>
					'Variable value : '
					. $this->configName
					. ' ( Type is "'
					. gettype($this->configValue)
					. '" )',
				'choices' => [
					'true' => 'True',
					'false' => 'False'
				],
				'value' => $this->configValue ? 'true' : 'false'
			];
		}
		return [
			'type' => 'textarea',
			'name' => 'value',
			'label' =>
				'Variable value : '
				. $this->configName
				. ' ( Type is "'
				. gettype($this->configValue)
				. '" ): ',
			'class' => '-fill',
			'rows' => 10,
			'value' => $this->configValue
		];
	}

	function restore() {
		cfg_db_delete($this->configName);
		return success('Reset to default complete.');
	}

	function update() {
		$post = (object) post();
		$cfgName = post('name');
		$cfgValue = post('value');

		if (empty($cfgName)) {
			return apiError(_HTTP_ERROR_NOT_ACCEPTABLE, 'ข้อมูลไม่ครบถ้วน');
		}

		$saved = true;
		debugMsg($post, '$post');
		if (is_array($this->configValue)) {
			foreach ($this->configValue as $key => $currentValue) {
				if (!in_array($key, $post->value)) {
					unset($this->configValue[$key]);
				}
			}
			if ($post->addvalue != '') {
				if ($post->addkey == '') {
					$this->configValue[] = $post->addvalue;
				} else {
					$this->configValue[$post->addkey] = $post->addvalue;
				}
			}
			// debugMsg($this->configValue,'$this->configValue');
			cfg_db($this->configName, $this->configValue);
		} elseif (is_object($this->configValue)) {
			if ($post->value != '{}') {
				$testResult = (array) SG\json_decode($post->value);
				if (empty($testResult)) {
					$configError = true;
					$newValue = $post->value;
					$saved = false;
				} else {
					cfg_db($this->configName, $post->value);
				}
			} else {
				cfg_db($this->configName, $post->value);
			}
			//debugMsg($post->value);
		} elseif (is_bool($this->configValue)) {
			$post->value =
				strtoupper($post->value) === 'TRUE' ||
				(is_numeric($post->value) && $post->value > 0)
					? true
					: false;
			debugMsg('Save boolean ' . ($post->value ? true : false));
			cfg_db($this->configName, $post->value);
			debugMsg(R('query'));
			$newValue = $post->value ? 'True' : 'False';
		} elseif (is_int($this->configValue)) {
			cfg_db($this->configName, intval($post->value));
		} elseif (is_numeric($this->configValue)) {
			cfg_db($this->configName, floatval($post->value));
		} elseif (is_string($this->configValue) || is_null($this->configValue)) {
			cfg_db($this->configName, $cfgValue);
			debugMsg('Save string ' . $cfgValue);
			debugMsg($post, '$post');
		}

		return $saved
			? success('บันทึกเรียบร้อย')
			: error(_HTTP_ERROR_NOT_ACCEPTABLE, 'รูปแบบไม่ถูกต้อง');
	}
}
?>
