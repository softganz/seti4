<?php
/**
 * Widget   :: InlineEdit
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2023-12-08
 * Modified :: 2026-12-25
 * Version  :: 53
 *
 * @param array $args
 *
 * @uses new InlineEdit([])
 */

class InlineEdit extends Widget {
	protected string $widgetName = 'InlineEdit';
	protected string $version = '0.4.01';
	protected ?string $tagName = 'div';
	protected ?string $childTagName = 'span';
	public ?string $action = null;

	// Parent propoty
	public $editMode = false;
	public $useParentEditClass = false;
	public $numbering = 0;

	public $debug = []; // For debug message

	private $editModeClassName = 'sg-inlineedit';
	private $editFieldClassName = 'inlineedit-field';
	private $viewFieldClassName = 'inlineedit-view';

	function __construct(
		$args = [],
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?bool $editMode = false,
		?bool $useParentEditClass = false,
		?string $action = null,
		mixed $child = null,
		?array $children = [],
		?array $attributes = []
	) {
		parent::__construct(
			array_replace(
				[
					'id' => $id,
					'class' => $class,
					'style' => $style,
					'editMode' => $editMode,
					'useParentEditClass' => $useParentEditClass,
					'action' => $action,
					'child' => $child,
					'children' => $children,
					'attribute' => $attributes
				],
				$args
			)
		);
		if ($this->editMode && !$this->useParentEditClass) {
			$this->class .= ' ' . $this->editModeClassName;
		}
		if ($this->editMode && $this->action) {
			$this->attribute['data-action'] = $this->action;
		}
	}

	// function __construct($args = [], ?array $children = []) {
	// 	parent::__construct($args);

	// 	// if ($this->editMode && !$this->useParentEditClass) $this->class .= ' ' . $this->editModeClassName;
	// 	// if ($this->editMode && $this->action) $this->attribute['data-action'] = $this->action;

	// 	if ($this->editMode && !$this->useParentEditClass) {
	// 		$this->class .= ' ' . $this->editModeClassName;
	// 	}
	// 	if ($this->editMode && $this->action) {
	// 		$this->attribute['data-action'] = $this->action;
	// 	}
	// }

	/**
	 * Init widget
	 *
	 * @return void
	 */
	#[\Override]
	protected function initWidget() {
		parent::initWidget();
		unset($this->child);
		unset(
			$this->mainAxisAlignment,
			$this->crossAxisAlignment,
			$this->href,
			$this->dataUrl,
			$this->webview
		);
		unset($this->rel, $this->done);
		unset($this->childContainer, $this->config);
	}

	/**
	 * Render child container start
	 *
	 * @param [type] $key
	 * @param array $attributes
	 * @param array $child
	 * @return string
	 */
	#[\Override]
	protected function renderChildContainerStart(
		$key,
		$attributes = [],
		$child = []
	): string {
		if (!is_array($child)) {
			return '';
		}

		$attributes = array_replace(
			[
				'id' => null,
				'class' => null,
				'data-action' => null,
				'data-input-name' => null,
				'data-value' => null,
				'data-options' => []
			],
			(array) $attributes
		);

		$child = array_replace(
			[
				'id' => null,
				'type' => null,
				'class' => null,
				'inputName' => null,
				'inputClass' => null,
				'action' => null,
				'value' => null,
				'text' => null,
				'data' => null,
				'choices' => null,
				'options' => null,
				'placeholder' => null,
				'onBlur' => null,
				'attribute' => null,
				'widget' => null,
				'method' => null
			],
			(array) $child
		);
		if (!isset($child['inputName']) && is_string($key)) {
			$child['inputName'] = $key;
		}

		$options = (object) array_merge(
			[
				'placeholder' => null,
				'onblur' => null,
				'button' => null
			],
			(array) $child['options']
		);

		if ($child['widget']) {
			$child['type'] = 'widget';
		} elseif ($child['method']) {
			$child['type'] = 'method';
		}

		if (
			in_array(strtolower($child['type'] ?? ''), [
				'widget',
				'method',
				'listorder'
			])
		) {
			$parts = ['<span '];
			if ($child['id']) {
				$parts[] = 'id="' . $child['id'] . '" ';
			} // or fallback to $child['class']
			$parts[] =
				'class="'
				. ($this->editMode
					? $this->editFieldClassName
					: $this->viewFieldClassName);
			$parts[] = ' -type-' . self::camelToDash($child['type']);
			if ($child['class']) {
				$parts[] = ' ' . $child['class'];
			}
			$parts[] = '">' . _NL;
			return implode('', $parts);
		}

		$attributes['id'] = $child['id'];

		$cls = $this->editMode
			? $this->editFieldClassName
			: $this->viewFieldClassName;
		$cls .= ' -type-' . self::camelToDash($child['type']);
		if ($child['inputName']) {
			$cls .= ' -name-' . self::camelToDash($child['inputName']);
		}
		if ($child['class']) {
			$cls .= ' ' . $child['class'];
		}
		if ($child['inputClass']) {
			$cls .= ' -input-' . $child['inputClass'];
		}
		$attributes['class'] = $cls;

		if ($this->editMode && $child['action']) {
			$attributes['data-action'] = $child['action'];
		}

		$attributes['onClick'] = '';

		if (is_string($key) && empty($child['inputName'])) {
			$attributes['data-input-name'] = $key;
		}

		if (!is_array($child['value'])) {
			$attributes['data-value'] = htmlspecialchars(
				isset($child['value']) ? $child['value'] : $child['text'] ?? ''
			);
		} else {
			$attributes['data-value'] = '';
		}

		if ($child['type'] === 'select') {
			$child['data'] = json_encode(
				$this->processChoice(\SG\getFirst($child['choices'], $child['data'])),
				JSON_UNESCAPED_UNICODE
			);
			unset($child['choices']);
		} elseif ($child['choices']) {
			$child['choices'] = json_encode(
				$child['choices'],
				JSON_UNESCAPED_UNICODE
			);
		}

		if ($child['placeholder']) {
			$options->placeholder = $child['placeholder'];
		}
		if ($child['onBlur']) {
			$options->onblur = $child['onBlur'];
		}
		if ($child['type'] === 'textarea' && $options->button !== false) {
			$options->button = 'yes';
		}

		// Remove null value in options
		$attributes['data-options'] = (array) array_filter(
			(array) $options,
			fn($v) => $v !== null
		);

		$childAttribute = $child['attribute'] ?? [];

		unset(
			$child['id'],
			$child['class'],
			$child['action'],
			$child['options'],
			$child['placeholder'],
			$child['inputClass'],
			$child['editMode'],
			$child['text'],
			$child['value'],
			$child['label'],
			$child['onClick'],
			$child['onBlur'],
			$child['attribute'],
			$child['description']
		);

		foreach ($child as $key => $value) {
			$attributes['data-' . self::camelToDash($key)] = $value;
		}

		foreach ($childAttribute as $key => $value) {
			$attributes[$key] = $value;
		}

		if (is_array($this->debug) && in_array('childContainer', $this->debug)) {
			debugMsg('$key = ' . $key);
			debugMsg($attributes, '$attributes');
			debugMsg($child, '$child');
		}

		return parent::renderChildContainerStart($key, $attributes, $child) . _NL;
	}

	/**
	 * Render child container end
	 *
	 * @param array $child
	 * @param [type] $key
	 * @return string
	 */
	#[\Override]
	protected function renderChildContainerEnd($child = [], $key = null): string {
		if (!is_array($child)) {
			return '';
		}

		if (
			isset($child['widget']) ||
			isset($child['method']) ||
			in_array(strtolower($child['type'] ?? ''), [
				'widget',
				'method',
				'listorder'
			])
		) {
			return '</span>';
		}

		return parent::renderChildContainerEnd($child, $key);
	}

	#[\Override]
	protected function renderEachChildWidget(
		$widget,
		$key = null,
		$callbackFunction = [],
		$options = []
	) {
		// debugMsg($widget, '$widget-renderEachChildWidget');
		return parent::renderEachChildWidget($widget, $key, [
			'array' => function ($key, $widget) {
				// debugMsg($widget, '$widgetArray');
				if (isset($widget['options'])) {
					$widget['options'] = (object) $widget['options'];
				}
				if (isset($widget['widget']) && is_object($widget['widget'])) {
					return $this->renderTypeWidget((object) $widget);
				} else {
					return $this->renderChildType($key, (object) $widget);
				}
			},
			'object' => function ($key, $widget) {
				// debugMsg($widget, '$widgetObject');
				if (method_exists($widget, 'build')) {
					while (is_object($widget)) {
						if (method_exists($widget, 'build')) {
							$widget = $widget->build();
						}
						// debugMsg($widget, 'build');
						if (!is_object($widget)) {
							return $widget;
						}
					}
				} elseif (!empty($widget->widget) && $widget->widget === 'Children') {
					$ret = '';
					if (!empty($widget->tagName)) {
						$ret .=
							'<'
							. $widget->tagName
							. (!empty($widget->id) ? ' id="' . $widget->id . '"' : '')
							. (!empty($widget->class)
								? ' class="' . $widget->class . '"'
								: '')
							. '>';
						foreach (
							(array) $widget->children
							as $childrenWidgetKey => $childrenWidgetValue
						) {
							// $ret .= $this->renderChildType($key, (object) $value);
							$ret .= $this->renderEachChildWidget(
								$childrenWidgetValue,
								$childrenWidgetKey
							);

							// $ret .= new \DebugMsg(
							// 	$childrenWidgetValue,
							// 	'$childrenWidgetValue-' . $childrenWidgetKey
							// )->build();
							// $ret .= $this->renderChildContainerStart($key);
							// $ret .= $this->renderEachChildWidget($value, $key);
							// // $ret .= $this->renderChildType($key, $value);
							// $ret .= $this->renderChildContainerEnd($key);
						}
					}
					if (!empty($widget->tagName)) {
						$ret .= '</' . $widget->tagName . '>';
					}
					return $ret;
				} elseif (!empty($widget->widget)) {
					$widgetName = $widget->widget;
					return class_exists($widgetName)
						? new $widgetName((array) $widget)->build()
						: 'No widget';
				} else {
					return $this->renderChildContainerStart(
						key: $key,
						attributes: [],
						child: (array) $widget
					)
						. $this->renderChildType($key, (object) $widget)
						. $this->renderChildContainerEnd(child: (array) $widget, key: $key);
				}
				// while (is_object($widget) && method_exists($widget, 'build')) {
				// 	debugMsg($widget, '$widgetObject');
				// 	$widget = $widget->build();
				// 	debugMsg($widget, 'build');
				// 	if (!is_object($widget)) {
				// 		return $widget;
				// 	}
				// }
			},
			'text' => function ($key, $text) {
				return $text . _NL;
			}
		]);
	}

	protected function renderChildType($key, $widget = '{}') {
		if (!is_scalar($widget)) {
			$widget = (object) array_replace(
				[
					'type' => null,
					'inputName' => null,
					'description' => null,
					'widget' => null,
					'value' => null,
					'text' => null,
					'dataType' => null,
					'retType' => null,
					'postText' => null,
					'editMode' => null
				],
				(array) $widget
			);
		}

		if (isset($widget->widget)) {
			$widget->type = 'widget';
		}
		if (empty($widget->inputName) && is_string($key)) {
			$widget->inputName = $key;
		}
		$text = \SG\getFirst($widget->value, $widget->text);
		$widget->dataType = \SG\getFirst($widget->dataType, $widget->retType);

		unset($widget->retType);

		$text = $this->formatTextByDataType($widget, $text);

		$ret = '';
		switch (strtolower($widget->type ?? '')) {
			case 'comment':
				break;
			case 'textfield':
				$ret .= $this->renderTypeTextField($widget);
				break;
			case 'radio':
			case 'checkbox':
				$ret .= $this->renderTypeRadio($widget);
				break;
			case 'select':
				$ret .= $this->renderTypeSelect($widget);
				break;
			case 'label':
				$ret .= $this->renderTypeLabel($widget);
				break;
			case 'listorder':
				$ret .= $this->renderTypeListOrder($widget);
				break;
			case 'widget':
				$ret .= $this->renderTypeWidget($widget);
				break;
			case 'method':
				$ret .= $this->renderTypeMethod($widget);
				break;
			default:
				$ret .= $this->renderTypeText($widget, $text);
				break;
		}

		if (isset($widget->postText)) {
			$ret .= '<span class="-post-text">' . $widget->postText . '</span>';
		}
		if ($widget->description) {
			$ret .= '<div class="-description">';
			$ret .= $this->renderChildren([$widget->description]);
			$ret .= '</div>';
		}

		if (is_array($this->debug) && in_array('rawItem', $this->debug)) {
			$debugMsg = new DebugMsg($widget, '$widget');
			$ret .= $debugMsg->build();
		}

		return $ret;
	}

	protected function renderLabel($widget, $postfix = '') {
		if (empty($widget->label)) {
			return;
		}

		$widget = (object) array_replace(
			[
				'inputName' => null,
				'labelClass' => null,
				'labelStyle' => null,
				'unit' => null
			],
			(array) $widget
		);

		$options = (object) array_merge(
			[
				'numbering' => null,
				'labelPrefix' => null,
				'labelSuffix' => null
			],
			(array) ($widget->options ?? [])
		);
		$parts = ['<label class="-label'];
		if ($widget->labelClass) {
			$parts[] = ' ' . $widget->labelClass;
		}
		$parts[] = '"';
		if ($widget->labelStyle) {
			$parts[] = ' style="' . $widget->labelStyle . '"';
		}
		$parts[] = ' for="input-name-' . $widget->inputName . '"' . '>';

		if ($options->numbering) {
			$parts[] = '<span class="-numbering">' . ++$this->numbering . '.</span>';
		}
		if ($options->labelPrefix) {
			$parts[] =
				'<span class="-label-prefix">' . $options->labelPrefix . '</span>';
		}

		$parts[] = '<span class="-label-text">' . $widget->label . '</span>';

		if ($options->labelSuffix) {
			$parts[] =
				'<span class="-label-suffix">' . $options->labelSuffix . '</span>';
		}
		if ($widget->unit) {
			$parts[] = '<span class="-unit"> (' . $widget->unit . ')</span>';
		}

		$parts[] = '<span class="-postfix">' . $postfix . '</span>';
		$parts[] = '</label>' . _NL;

		return implode('', $parts);
	}

	protected function renderTypeTextField($widget) {
		return $this->renderLabel($widget)
			. (isset($widget->text)
				? '<span>' . parent::renderEachChildWidget($widget->text) . '</span>'
				: '');
	}

	protected function renderTypeLabel($widget) {
		return $this->renderLabel($widget);
	}

	protected function renderTypeText($widget, $text) {
		$childEditMode = $this->editMode || $widget->editMode;

		$ret = $this->renderLabel($widget);

		if ($childEditMode) {
			$ret .=
				'<span class="-for-input">'
				. ($text === ''
					? '<span class="placeholder -no-print">'
						. ($widget->options->placeholder ?? '')
						. '</span>'
					: $text)
				. '</span>'
				. _NL;
		} else {
			$ret .= '<span class="-for-view">' . $text . '</span>' . _NL;
		}
		return $ret;
	}

	protected function renderTypeSelect($widget) {
		$childEditMode = $this->editMode || $widget->editMode;
		$widget->data = $this->processChoice(
			\SG\getFirst($widget->choices, $widget->data ?? null)
		);

		$ret = $this->renderLabel($widget, ':');

		$placeholder = $widget->options->placeholder ?? null;
		$value = isset($widget->value)
			? $widget->data[$widget->value] ?? null
			: null;
		$text =
			$value ??
			($placeholder
				? '<span class="placeholder -no-print">' . $placeholder . '</span>'
				: null);

		$ret .=
			'<span class="'
			. ($childEditMode ? '-for-input' : '-for-view')
			. '">'
			. $text
			. '</span>'
			. _NL;
		return $ret;
	}

	private function processChoice($choices) {
		if (is_array($choices) || is_object($choices)) {
			return (array) $choices;
		}

		if (preg_match('/^\{/', $choices)) {
			return $choices;
		}

		if (preg_match('/^(BC|DC):([0-9a-z]*)\.\.([0-9a-z]*)/i', $choices, $m)) {
			$yearType = $m[1];
			$start = (int) $m[2];
			$end = $m[3] === 'NOW' ? (int) date('Y') : (int) $m[3];
			$offset = $yearType === 'BC' ? 543 : 0;
			$result = [];
			for ($i = $start; $i <= $end; $i++) {
				$result[$i] = $i + $offset;
			}
			return $result;
		}

		if (str_contains($choices, '..')) {
			[$start, $end] = explode('..', $choices, 2);
			$result = range((int) $start, (int) $end);
			return array_combine($result, $result);
		}

		return [];
	}

	protected function renderRadioItem($widget) {
		$valueIsArray = is_array($widget->value);
		$widgetValue = $widget->value;
		$type = $widget->type;
		$inputName = $widget->inputName;

		$parts = [];
		foreach ((array) ($widget->choices ?? []) as $key => $choiceText) {
			if (
				is_string($choiceText) &&
				$choiceText !== '' &&
				$choiceText[0] === '<'
			) {
				$parts[] = $choiceText;
				continue;
			}

			if (is_object($choiceText)) {
				$choiceText = $choiceText->text;
			}

			$isCheck = $this->isChoiceChecked(
				$key,
				$widgetValue,
				isset($widget->options->valueLength)
					? (int) $widget->options->valueLength
					: null
			);

			$parts[] =
				'<abbr class="'
				. $type
				. ' -block">'
				. '<label>'
				. '<input class="-for-input" type="'
				. $type
				. '"'
				. ' name="'
				. $inputName
				. '"'
				. ' value="'
				. $key
				. '"'
				. ($isCheck ? ' checked="checked"' : '')
				. ' />'
				. '<span>'
				. $choiceText
				. '</span>'
				. '</label>'
				. '</abbr>';
		}

		return implode('', $parts);
	}

	/**
	 * Is Choice was checked
	 *
	 * @param [type] $choiceKey
	 * @param [type] $widgetValue
	 * @param integer|null $valueLength
	 * @return boolean
	 */
	private function isChoiceChecked(
		$choiceKey,
		$widgetValue,
		?int $valueLength = null
	): bool {
		if (is_array($widgetValue)) {
			return in_array(
				(string) $choiceKey,
				array_map('strval', $widgetValue),
				true
			);
		}

		$widgetValue = (string) ($widgetValue ?? '');
		$compareLength = $valueLength ?? strlen($widgetValue);

		return (string) $choiceKey === substr($widgetValue, 0, $compareLength);
	}

	/**
	 * Render type radio
	 *
	 * @param object $widget
	 * @return string
	 */
	protected function renderTypeRadio(object $widget): string {
		$childEditMode = $this->editMode || $widget->editMode;
		$items = $this->renderRadioItem($widget);

		return $this->renderLabel($widget, ':')
			. ($childEditMode
				? $items . _NL
				: '<span class="-for-view">' . $items . '</span>' . _NL);
	}

	/**
	 * Render type multiple items
	 *
	 * @param object $widget
	 * @return string
	 */
	protected function renderTypeListOrder(object $widget): string {
		$childEditMode = $this->editMode || $widget->editMode;
		$inputName = $widget->inputName;
		// $result = $this->renderRadioItem($widget);

		$result = '';
		// Render child with data
		foreach ($widget->value as $childKey => $value) {
			$result .=
				'<li>'
				. '<div class="-list-item-menu"><a class="widget-button -link -delete-button sg-action" data-input-name="'
				. $inputName
				. '.'
				. $childKey
				. '" data-remove-on-empty="yes" data-rel="none" data-done="remove:parent li" data-title="ลบรายการ" data-confirm="ต้องการลบรายการนี้ กรุณายืนยัน?"><i class="icon -material">cancel</i></a></div>';
			foreach ($widget->items as $child) {
				$child = clone $child;
				$child->value = $value->{$child->inputName}; // Must init value before set net input name
				$child->inputName =
					$inputName . '.' . $childKey . '.' . $child->inputName;
				$result .=
					''
					. $this->renderChildContainerStart(null, null, (array) $child) // . $this->renderEachChildWidget($child) // . $this->renderChildren($child)
					. $this->renderChildType(null, $child)
					. $this->renderChildContainerEnd((array) $child);
				// . (new DebugMsg($child, '$child'))->build()
				// . (new DebugMsg($value, '$value'))->build()
			}
			$result .= '</li>';
		}

		// Render new input item with no data
		$result .=
			'<li>'
			. '<div class="widget-row -list-item-menu"><a class="widget-button -secondary -add-button"><i class="icon -material">add</i></a><a class="widget-button -link -delete-button sg-action" data-input-name="'
			. $inputName
			. '._'
			. date('U')
			. '" data-remove-on-empty="yes" data-rel="none" data-done="remove:parent li" data-title="ลบรายการ" data-confirm="ต้องการลบรายการนี้ กรุณายืนยัน?"><i class="icon -material">cancel</i></a></div>';
		foreach ($widget->items as $key => $child) {
			$child->inputName =
				$inputName . '.' . '_' . date('U') . '.' . $child->inputName;
			$result .=
				''
				. $this->renderChildContainerStart(null, null, (array) $child) // . $this->renderEachChildWidget($child) // . $this->renderChildren($child)
				. $this->renderChildType(null, $child)
				. $this->renderChildContainerEnd((array) $child);
		}
		$result .= '</li>';

		return $this->renderLabel($widget, ':')
			. '<ol>'
			. $result // . $this->renderChildren($widget->items) // . $this->renderEachChildWidget($widget->items[1]) // . $this->renderEachChildWidget($widget->items[2]) // . '</li>' // . ($childEditMode // 	? $result . _NL // 	: '<span class="-for-view">' . $result . '</span>' . _NL)
			. '</ol>';
		// . (new DebugMsg($this, '$this'))->build()
		// . (new DebugMsg($widget, '$widget'))->build()
	}

	/**
	 * Render type widget
	 *
	 * @param object $widget
	 * @return string
	 */
	protected function renderTypeWidget(object $widget): string {
		$ret = $this->renderLabel($widget);

		$widgetName = $widget->widget;
		$widgetArgs = (array) \SG\getFirst(
			$widget->args ?? null,
			$widget->children ?? null
		);

		// Children widget :: group of inline-edit fields
		if (is_string($widgetName) && strtolower($widgetName) === 'children') {
			$ret .= $this->renderChildrenWidget($widget, $widgetArgs);
			return $ret;
		}

		// Build widget instance from class name
		if (is_string($widgetName) && class_exists($widgetName)) {
			$widgetInstance = new $widgetName($widgetArgs);
			if (method_exists($widgetInstance, 'build')) {
				$ret .= $widgetInstance->build();
			} else {
				$ret .= (string) $widgetInstance;
			}
		} elseif (is_object($widgetName) && method_exists($widgetName, 'build')) {
			// Widget is already an object instance
			$ret .= $widgetName->build();
		} else {
			$ret .= $this->renderEachChildWidget($widgetArgs);
		}

		return $ret;
	}

	/**
	 * Render Children widget as a group of inline-edit fields
	 *
	 * @param object $widget
	 * @param array $children
	 * @return string
	 */
	protected function renderChildrenWidget(
		object $widget,
		array $children
	): string {
		$tagName = \SG\getFirst($widget->tagName, 'div');
		$class = \SG\getFirst($widget->class);

		$ret =
			'<'
			. $tagName
			. ($widget->id ? ' id="' . $widget->id . '"' : '')
			. ($class ? ' class="' . $class . '"' : '')
			. '>'
			. _NL;

		foreach ($children as $childKey => $child) {
			if (is_string($child)) {
				$ret .= $child . _NL;
				continue;
			}
			if (is_object($child) && method_exists($child, 'build')) {
				$ret .= $child->build() . _NL;
				continue;
			}
			$child = (array) $child;
			if (isset($child['widget'])) {
				$ret .= $this->renderTypeWidget((object) $child) . _NL;
				continue;
			}
			$ret .= $this->renderChildContainerStart($childKey, [], $child);
			$ret .= $this->renderChildType($childKey, (object) $child);
			$ret .= $this->renderChildContainerEnd($child, $childKey) . _NL;
		}

		$ret .= '</' . $tagName . '>' . _NL;
		return $ret;
	}

	/**
	 * Render type method
	 *
	 * @param object $widget
	 * @return string
	 */
	protected function renderTypeMethod($widget): string {
		$ret = $this->renderLabel($widget);
		$ret .= $this->renderEachChildWidget($widget->method);

		return $ret;
	}

	// TODO: not used method, should delete
	protected function renderNotField() {
		$ret =
			'<span class="inline-edit-view -'
			. $this->type
			. ($this->inputClass ? ' ' . $this->inputClass : '')
			. '">';

		$ret .= match ($this->dataType) {
			'html' => trim(sg_text2html($this->text)),
			'text' => trim(str_replace("\n", '<br />', $this->text)),
			default => str_starts_with((string) $this->dataType, 'date')
				? ($this->text
					? sg_date($this->text, substr($this->dataType, 5))
					: '')
				: $this->text
		};

		$ret .= '</span>';
		return $ret;
	}

	/**
	 * Set text with format
	 *
	 * @param [type] $widget
	 * @param [type] $text
	 * @return void
	 */
	private function formatTextByDataType($widget, $text) {
		if ((is_null($text) || $text === '') && $this->editMode) {
			return '<span class="placeholder -no-print">'
				. \SG\getFirst(
					$widget->options->placeholder ?? null,
					$widget->placeholder ?? null
				)
				. '</span>';
		}

		return match ($widget->dataType ?? '') {
			'nl2br' => trim(nl2br($text)),
			'html' => trim(sg_text2html($text)),
			'text' => trim(str_replace("\n", '<br />', $text)),
			'money' => $text !== '' ? number_format(sg_strip_money($text), 2) : $text,
			default => preg_match('/^date/i', $widget->dataType ?? '') && $text
				? $this->formatDateText($widget, $text)
				: $text
		};
	}

	/**
	 * Set text with date format
	 *
	 * @param [type] $widget
	 * @param [type] $text
	 * @return string
	 */
	private function formatDateText($widget, $text): string {
		$retFormat = 'ว ดดด ปปปป';
		if (str_contains($widget->dataType, ':')) {
			[, $retFormat] = explode(':', $widget->dataType, 2);
		}
		return sg_date($widget->value, $retFormat);
	}
} // End of class InlineEdit
?>
