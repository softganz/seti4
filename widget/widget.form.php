<?php
/**
 * Widget   :: Form Widget
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2020-10-01
 * Modified :: 2026-12-31
 * Version  :: 78
 *
 * @uses new Form(key: value,...)
 *	Form Attribute: id, class, method, variable, enctype, readonly, title, checkValid, action, rel, done, children, style, description, footer, trailing, onSubmit, onFormSubmit, attribute
 *	Form Children: Array of
 *		- Text
 *		- new Widget()
 *		- inputName => Array
 *    - new Children()
 */

class Form extends \Widget {
	protected string $widgetName = 'Form';
	protected string $version = '0.0.41';
	protected ?string $tagName = 'form';
	public string $method = 'POST';
	public ?string $enctype = null;
	public ?string $action = null;
	public ?string $variable = null;
	public bool $readonly = false;
	public bool $checkValid = false;
	public bool $disableOnSubmit = false;
	public mixed $title = null;
	public mixed $description = null;
	public mixed $footer = null;
	public bool $debug = false;
	public mixed $onSubmit = null;
	public mixed $onFormSubmit = null;
	public mixed $leading = null; // @deprecated
	public mixed $trailing = null; // @deprecated
	public ?object $config = null; // @deprecated
	public array $formArray = []; // @deprecated

	function __construct(
		array|string|null $args = [],
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $method = null,
		?string $action = null,
		?string $variable = null,
		?string $enctype = null,
		?bool $checkValid = false,
		?bool $disableOnSubmit = false,
		?string $rel = null,
		?string $done = null,
		?bool $debug = false,
		mixed $footer = null,
		?array $children = [],
		?array $attributes = []
	) {
		$this->initConfig();
		// Named argument parameter, so $args will be array by default
		if (is_object($args) || is_array($args)) {
			parent::__construct(
				array_replace(
					[
						'id' => $id,
						'class' => $class,
						'style' => $style,
						'method' => $method ?? $this->method,
						'action' => $action,
						'variable' => $variable,
						'enctype' => $enctype,
						'checkValid' => $checkValid,
						'disableOnSubmit' => $disableOnSubmit,
						'rel' => $rel,
						'done' => $done,
						'footer' => $footer,
						'debug' => $debug,
						'children' => $children,
						'attribute' => $attributes
					],
					(array) $args
				)
			);
		} else {
			// @deprecated, use argument as array
			$args = func_get_args();
			$this->variable = $args[0] ?? null;
			$this->action = $args[1] ?? null;
			$this->id = $args[2] ?? null;
			$this->class = $args[3] ?? null;
		}

		// self::changeOptionsToChoice($this->children);
		unset($this->child);
	}

	// private static function changeOptionsToChoice(array &$children) {
	// 	foreach ($children as $key => $value) {
	// 		if (
	// 			is_array($value) &&
	// 			in_array($value['type'] ?? null, ['radio', 'checkbox', 'select']) &&
	// 			!empty($value['options']) &&
	// 			!array_key_exists('choices', $value)
	// 		) {
	// 			$children[$key]['choices'] = $value['options'];
	// 			unset($children[$key]['options']);
	// 		}
	// 	}
	// }

	// Form elements

	/**
	 * Form type text
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $label
	 * @param boolean $require
	 * @param string|null $name
	 * @param string|integer|float|null|null $value
	 * @param array $attributes
	 * @return array
	 */
	public static function hidden(
		?string $id = null,
		?string $class = null,
		?string $label = null,
		bool $require = false,
		?string $name = null,
		string|int|float|null $value = null,
		array $attributes = []
	): array {
		return [
			'type' => 'hidden',
			'id' => $id,
			'class' => $class,
			'label' => $label,
			'require' => $require,
			'name' => $name,
			'value' => $value,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type text
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $label
	 * @param string|null $style
	 * @param boolean $require
	 * @param string|null $name
	 * @param string|integer|float|null|null $value
	 * @param integer|null $maxLength
	 * @param string|null $placeholder
	 * @param string|null $autocomplete
	 * @param string|null $autocompleteUrl
	 * @param integer|null $size
	 * @param boolean $readonly
	 * @param array $attributes
	 * @return array
	 */
	public static function text(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $label = null,
		bool $require = false,
		?string $name = null,
		string|int|float|null $value = null,
		?int $maxLength = null,
		?string $placeholder = null,
		?string $autocomplete = null,
		?string $autocompleteUrl = null,
		?int $size = null,
		bool $readonly = false,
		?string $onEnter = null,
		mixed $description = null,
		mixed $preText = null,
		mixed $postText = null,
		?array $container = [],
		array $attributes = []
	): array {
		return [
			'type' => 'text',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'name' => $name,
			'value' => $value,
			'maxLength' => $maxLength,
			'placeholder' => $placeholder,
			'autocomplete' => $autocomplete,
			'autocompleteUrl' => $autocompleteUrl,
			'size' => $size,
			'readonly' => $readonly,
			'onEnter' => $onEnter,
			'description' => $description,
			'preText' => $preText,
			'postText' => $postText,
			'container' => $container,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type password
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $label
	 * @param boolean $require
	 * @param string|null $name
	 * @param string|integer|float|null|null $value
	 * @param integer|null $maxLength
	 * @param string|null $placeholder
	 * @param integer|null $size
	 * @param boolean $readonly
	 * @param array $attributes
	 * @return array
	 */
	public static function password(
		?string $id = null,
		?string $class = null,
		?string $label = null,
		?string $style = null,
		bool $require = false,
		?string $name = null,
		string|int|float|null $value = null,
		?int $maxLength = null,
		?string $placeholder = null,
		?int $size = null,
		bool $readonly = false,
		mixed $description = null,
		mixed $postText = null,
		?array $container = [],
		array $attributes = []
	): array {
		return [
			'type' => 'password',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'name' => $name,
			'value' => $value,
			'maxLength' => $maxLength,
			'placeholder' => $placeholder,
			'size' => $size,
			'readonly' => $readonly,
			'description' => $description,
			'postText' => $postText,
			'container' => $container,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type textarea
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $label
	 * @param boolean $require
	 * @param string|null $name
	 * @param string|integer|float|null|null $value
	 * @param string|null $placeholder
	 * @param integer|null $cols
	 * @param integer|null $rows
	 * @param boolean $readonly
	 * @param array $attributes
	 * @return array
	 */
	public static function textarea(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $label = null,
		bool $require = false,
		?string $name = null,
		string|int|float|null $value = null,
		?string $placeholder = null,
		?int $cols = null,
		?int $rows = null,
		bool $readonly = false,
		mixed $preText = null,
		mixed $postText = null,
		mixed $description = null,
		array $attributes = []
	): array {
		return [
			'type' => 'textarea',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'name' => $name,
			'value' => $value,
			'placeholder' => $placeholder,
			'cols' => $cols,
			'rows' => $rows,
			'readonly' => $readonly,
			'preText' => $preText,
			'postText' => $postText,
			'description' => $description,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type radio
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $label
	 * @param boolean $require
	 * @param string|null $name
	 * @param mixed $value
	 * @param mixed $choices
	 * @param boolean $readonly
	 * @param string|null $display
	 * @param string|null $namePrefix
	 * @param string|null $onChange
	 * @param array $attributes
	 * @return array
	 */
	public static function radio(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $label = null,
		bool $require = false,
		?string $name = null,
		mixed $value = null,
		mixed $choices = [],
		bool $readonly = false,
		mixed $description = null,
		?string $display = null,
		?string $namePrefix = null,
		?string $onChange = null,
		array $attributes = []
	): array {
		return [
			'type' => 'radio',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'name' => $name,
			'value' => $value,
			'choices' => $choices,
			'display' => $display,
			'namePrefix' => $namePrefix,
			'onChange' => $onChange,
			'readonly' => $readonly,
			'description' => $description,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type checkbox
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $label
	 * @param boolean $require
	 * @param boolean $multiple
	 * @param string|null $name
	 * @param mixed $value
	 * @param mixed $choices
	 * @param boolean $readonly
	 * @param string|null $display
	 * @param string|null $namePrefix
	 * @param string|null $onChange
	 * @param array $attributes
	 * @return array
	 */
	public static function checkbox(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $label = null,
		bool $require = false,
		bool $multiple = false,
		?string $name = null,
		mixed $value = null,
		mixed $choices = [],
		bool $readonly = false,
		mixed $description = null,
		?string $display = null,
		?string $namePrefix = null,
		?string $onChange = null,
		array $attributes = []
	): array {
		return [
			'type' => 'checkbox',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'multiple' => $multiple,
			'name' => $name,
			'value' => $value,
			'choices' => $choices,
			'display' => $display,
			'namePrefix' => $namePrefix,
			'onChange' => $onChange,
			'readonly' => $readonly,
			'description' => $description,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type select
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $label
	 * @param boolean $require
	 * @param boolean $multiple
	 * @param string|null $name
	 * @param mixed $value
	 * @param mixed $choices
	 * @param boolean $readonly
	 * @param string|null $onChange
	 * @param array $attributes
	 * @return array
	 */
	public static function select(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $label = null,
		bool $require = false,
		bool $multiple = false,
		?string $name = null,
		mixed $value = null,
		mixed $choices = [],
		bool $readonly = false,
		mixed $description = null,
		?string $onChange = null,
		array $attributes = []
	): array {
		return [
			'type' => 'select',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'label' => $label,
			'require' => $require,
			'multiple' => $multiple,
			'name' => $name,
			'value' => $value,
			'choices' => $choices,
			'onChange' => $onChange,
			'readonly' => $readonly,
			'description' => $description,
			'attribute' => $attributes
		];
	}

	/**
	 * Form type button
	 *
	 * @param string|null $id
	 * @param string|null $class
	 * @param string|null $style
	 * @param string|null $name
	 * @param object|null $icon
	 * @param string|null $text
	 * @param string|null $value
	 * @param boolean $readonly
	 * @param string|null $onChange
	 * @param array $attributes
	 * @return array
	 */
	public static function button(
		?string $id = null,
		?string $class = null,
		?string $style = null,
		?string $name = null,
		?object $icon = null,
		?string $text = null,
		?string $value = null,
		bool $readonly = false,
		mixed $description = null,
		?array $items = [],
		mixed $preText = null,
		mixed $postText = null,
		array $container = [],
		?string $onChange = null,
		array $attributes = []
	): array {
		return [
			'type' => 'button',
			'id' => $id,
			'class' => $class,
			'style' => $style,
			'name' => $name,
			'icon' => $icon,
			'text' => $text,
			'value' => $value,
			'preText' => $preText,
			'postText' => $postText,
			'container' => $container,
			'onChange' => $onChange,
			'readonly' => $readonly,
			'description' => $description,
			'items' => $items,
			'attribute' => $attributes
		];
	}

	function count() {
		return count($this->children);
	}

	function addText(?string $text) {
		$this->children[uniqid()] = $text;
	}

	// @deprecated, use children
	function addField(?string $key, mixed $value) {
		$children = [$value];
		// self::changeOptionsToChoice($children);
		$this->children[$key] = $children[0];
	}

	function field($key = null) {
		return $this->children;
	}

	//TODO:: Move form item to array $this->formArray
	function renderForm() {
		$ret = '';

		// Backward compattible
		if (empty($this->children)) {
			foreach ($this as $fieldKey => $value) {
				if (
					is_null($value) ||
					in_array($fieldKey, [
						'id',
						'class',
						'method',
						'action',
						'variable',
						'readonly',
						'checkValid',
						'disableOnSubmit',
						'config',
						'widgetName',
						'tagName',
						'children',
						'header',
						'enctype',
						'title',
						'description',
						'footer',
						'leading',
						'trailing',
						'debug'
					])
				) {
					continue;
				}

				$this->children[$fieldKey] = $value;
				unset($this->{$fieldKey});
			}
		}

		$this->config = is_array($this->config)
			? (object) $this->config
			: $this->config;
		$this->readonly = \SG\getFirst(
			$this->readonly,
			$this->config->readonly ?? null
		);
		$this->variable = \SG\getFirst(
			$this->variable,
			$this->config->variable ?? null
		);
		$this->enctype = \SG\getFirst(
			$this->enctype,
			$this->config->enctype ?? null
		);
		$this->method = \SG\getFirst($this->method, $this->config->method ?? null);
		$this->action = \SG\getFirst($this->action, $this->config->action ?? null);
		$this->checkValid = \SG\getFirst(
			$this->checkValid,
			$this->data['data-checkValid'] ?? false,
			$this->data['data-checkvalid'] ?? false
		);
		$this->title = \SG\getFirst($this->title, $this->config->title ?? null);

		unset($this->config->data['rel']);

		$ret .= _NL . '<!-- sg-form -->' . _NL;

		$formStr =
			'<form'
			. ' id="'
			. $this->id
			. '"'
			. ' class="widget-form form '
			. ($this->class ? $this->class : '')
			. ($this->readonly ? ' -readonly' : '')
			. ($this->mainAxisAlignment
				? ' -main-axis-' . strtolower($this->mainAxisAlignment)
				: '')
			. ($this->crossAxisAlignment
				? ' -cross-axis-' . strtolower($this->crossAxisAlignment)
				: '')
			. '"' // class
			. ' method="'
			. $this->method
			. '"'
			. ($this->enctype ? ' enctype="multipart/form-data"' : '')
			. ($this->action ? ' action="' . $this->action . '"' : '')
			. (isset($this->checkValid) && $this->checkValid
				? ' data-checkvalid="true"'
				: '')
			. ($this->disableOnSubmit
				? ' data-disable-on-submit="'
					. htmlspecialchars($this->disableOnSubmit)
					. '"'
				: '')
			. (isset($this->attribute)
				? ' '
					. (is_array($this->attribute)
						? sg_implode_attr($this->attribute)
						: $this->attribute)
				: '')
			. (isset($this->config->attr)
				? ' '
					. (is_array($this->config->attr)
						? sg_implode_attr($this->config->attr)
						: $this->config->attr)
				: '')
			. (isset($this->config->data)
				? ' '
					. (is_array($this->config->data)
						? sg_implode_attr($this->config->data)
						: $this->config->data)
				: '')
			. ($this->onSubmit
				? ' onSubmit = \'return ' . $this->onSubmit . '(event)\''
				: '')
			. ($this->onFormSubmit
				? ' data-onformsubmit = \'' . $this->onFormSubmit . '\''
				: '')
			. ($this->style ? ' style="' . $this->style . '"' : '')
			. ' >';

		$ret .= $formStr . _NL . _NL;

		$this->formArray['form'] = $formStr;

		$ret .= $this->debug
			? $this->renderEachChildWidget(new DebugMsg($this, '$form'))
			: '';

		// Render form title
		$ret .= $this->title
			? $this->renderEachChildWidget($this->title, null, null, [
				'prefix' => '<div class="-title">',
				'subfix' => '</div>'
			])
			: '';

		// Render form description
		$ret .= $this->description
			? $this->renderEachChildWidget($this->description, null, null, [
				'prefix' => '<div class="-description">',
				'subfix' => '</div>'
			])
			: '';

		// Render form children
		$ret .= $this->renderFormChild($this->children);

		// Render form footer
		$ret .= $this->footer
			? $this->renderEachChildWidget($this->footer, null, null, [
				'prefix' => '<div class="-footer">',
				'subfix' => '</div>'
			])
			: '';

		$ret .= '</form>' . _NL;

		return $ret;
	}

	protected function renderFormChild(array $childrens) {
		$ret = '';

		foreach ($childrens as $fieldKey => $formElement) {
			if (is_object($formElement) && method_exists($formElement, 'build')) {
				// Form element is widget
				$ret .= $formElement->build();
			} elseif (is_object($formElement)) {
				// Form element is object
				// self::changeOptionsToChoice($formElement->children);
				if (!empty($formElement->tagName)) {
					$ret .=
						'<'
						. $formElement->tagName
						. ' id="'
						. $formElement->id
						. '" class="form-container -type-'
						. $formElement->tagName
						. ($formElement->class ? ' ' . $formElement->class : '')
						. '">'
						. (isset($formElement->label)
							? '<label>' . $formElement->label . '</label>'
							: '');
				}
				$ret .= $this->renderFormChild($formElement->children);
				if (!empty($formElement->tagName)) {
					$ret .= '</' . $formElement->tagName . '>';
				}
			} elseif (is_array($formElement) and is_array(reset($formElement))) {
				// @deprecated
				// Form element is array and children is array, Render each children as form element
				foreach ($formElement as $groupKey => $groupItem) {
					if (is_object($groupItem) && method_exists($groupItem, 'build')) {
						// Item is widget
						$ret .= $groupItem->build();
					} else {
						// Item is array or string
						[$tag_id, $renderChildrenResult] = $this->renderChild(
							$groupKey,
							$groupItem
						);
						$this->formArray[$tag_id] = $renderChildrenResult;
						$ret .= $renderChildrenResult;
					}
				}
			} elseif (
				is_array($formElement) &&
				array_key_exists('children', $formElement)
			) {
				// @deprecated
				// Form element is array and has key children
				foreach ($formElement['children'] as $groupKey => $groupItem) {
					if (is_object($groupItem) && method_exists($groupItem, 'build')) {
						// Item is widget
						$ret .= $groupItem->build();
					} else {
						// Item is array or string
						[$tag_id, $renderChildrenResult] = $this->renderChild(
							$groupKey,
							$groupItem
						);
						$this->formArray[$tag_id] = $renderChildrenResult;
						$ret .= $renderChildrenResult;
					}
				}
			} else {
				$renderChild = $this->renderChild($fieldKey, $formElement);
				if ($renderChild) {
					[$tag_id, $renderChildrenResult] = $renderChild;
					if ($tag_id) {
						$this->formArray[$tag_id] = $renderChildrenResult;
					}
					$ret .= $renderChildrenResult;
				}
			}
		}
		return $ret;
	}

	protected function renderChild(?string $fieldKey, mixed $formElement) {
		$ret = '';

		if (is_string($formElement)) {
			if ($formElement === '<spacer>') {
				$formElement = '<div class="form-item -spacer"></div>';
			}
			return [null, $formElement . _NL . _NL];
		}

		$formElement = (object) array_replace(
			[
				'type' => null,
				'id' => null,
				'class' => null,
				'name' => null,
				'label' => null,
				'require' => null,
				'preText' => null,
				'postText' => null,
				'description' => null,
				'value' => null,
				'readonly' => false,
				'style' => null,
				'autocomplete' => null,
				'autocompleteUrl' => null,
				'attribute' => null,
				'config' => null,
				'container' => [],
				'containerclass' => null,
				// Type text,password
				'maxLength' => null,
				'size' => null,
				// Type text, password, textarea
				'placeholder' => null,
				// Type textarea
				'cols' => null,
				'rows' => null,
				// Type select
				'multiple' => false,
				// Type button
				'icon' => null
			],
			(array) $formElement
		);

		// Fallback attribute
		$formElement->preText = \SG\getFirst(
			$formElement->preText,
			$formElement->pretext ?? null
		);
		$formElement->attribute = \SG\getFirst(
			$formElement->attribute,
			$formElement->attr ?? null,
			[]
		);
		$formElement->postText = \SG\getFirst(
			$formElement->postText,
			$formElement->posttext ?? null
		);
		$formElement->maxLength = \SG\getFirst(
			$formElement->maxLength,
			$formElement->maxlength ?? null
		);

		// Remove fallback attribute
		unset(
			$formElement->pretext,
			$formElement->attr,
			$formElement->posttext,
			$formElement->maxlength
		);

		$name = '';
		$tag_id = '';
		$containerClass = '';

		if ($formElement->config) {
			$formElement->config = \SG\json_decode($formElement->config);
		}

		if ($formElement->id) {
			$tag_id = $formElement->id;
		} else {
			$tag_id = $formElement->name
				? $formElement->name
				: ($this->variable ? $this->variable . '-' : '') . $fieldKey;
			$tag_id =
				'edit-'
				. preg_replace(['/([\W]+$)+/', '/([\W])+/'], ['', '-'], $tag_id);
		}

		$tag_id = strtolower($tag_id);

		if ($formElement->name !== false) {
			$name = $formElement->name
				? $formElement->name
				: ($this->variable
					? $this->variable . '[' . $fieldKey . ']'
					: $fieldKey);
		}

		if (is_object($formElement->container)) {
			$formElement->container = (array) $formElement->container;
		} elseif (
			is_string($formElement->container) &&
			substr($formElement->container, 0, 1) == '{'
		) {
			$formElement->container = (array) \SG\json_decode(
				$formElement->container
			);
		}

		$isFormGroup = preg_match(
			'/-group/',
			$formElement->container['class'] ?? ''
		);

		$containerClass = $formElement->containerclass;
		if ($formElement->container) {
			if (!empty($formElement->container['class'])) {
				$containerClass .= trim(' ' . $formElement->container['class']);
			}
		}

		$containerTagName = $formElement->container['tagName'] ?? 'div';

		unset($formElement->container['class'], $formElement->container['tagName']);

		// Add open container tag when type is not hidden
		if ($formElement->type != 'hidden') {
			$ret .=
				'<'
				. $containerTagName
				. ' id="form-item-'
				. $tag_id
				. '" '
				. 'class="form-'
				. (in_array($formElement->type, [''])
					? $formElement->type
					: 'item ' . '-' . $tag_id)
				. ($containerClass ? ' ' . $containerClass : '')
				. ($formElement->type === 'hidden' ? ' -hidden' : '')
				. (empty($formElement->type) ? '' : ' -type-' . $formElement->type)
				. '"'
				. ' '
				. sg_implode_attr($formElement->container)
				. '>'
				. _NL;
			if ($formElement->label) {
				$ret .=
					'	<label for="'
					. $tag_id
					. '" class="'
					. ($formElement->config?->label === 'hide' ? '-hidden' : '')
					. '">'
					. $formElement->label
					. (in_array($formElement->type, ['select', 'radio', 'checkbox']) &&
					!preg_match('/\:$/', $formElement->label)
						? ':'
						: '')
					. ($formElement->require
						? ' <span class="form-required" title="This field is required.">*</span>'
						: '')
					. '</label>'
					. _NL;
			}
		}

		if ($isFormGroup) {
			$ret .= '<span class="form-group">' . _NL;
		}

		$ret .= $this->renderAttribute($formElement->preText);

		// Item attribute from key attribute, if not define use key attr
		// Implode attribute to string
		if (!is_scalar($formElement->attribute)) {
			$formElement->attribute = sg_implode_attr($formElement->attribute);
		}

		switch ($formElement->type) {
			case 'textfield':
				$ret .= $this->renderTextField($tag_id, $name, $formElement);
				break;
			case 'hidden':
				$ret .= $this->renderHidden($tag_id, $name, $formElement);
				break;
			case 'text':
			case 'number':
			case 'date':
			// case 'time':
			case 'email':
			case 'search':
			case 'tel':
			case 'datetime-local':
			case 'color':
			case 'password':
				$ret .= $this->renderTextPassword($tag_id, $name, $formElement);
				break;
			case 'textarea':
				$ret .= $this->renderTextArea($tag_id, $name, $formElement);
				break;
			case 'radio':
			case 'checkbox':
				$ret .= $this->renderRadioCheckbox($tag_id, $name, $formElement);
				break;
			case 'select':
				$ret .= $this->renderSelect($tag_id, $name, $formElement);
				break;
			case 'file':
				$ret .= $this->renderFile($tag_id, $name, $formElement);
				break;
			case 'button':
				$ret .= $this->renderButton($tag_id, $name, $formElement);
				break;
			case 'submit':
				$ret .= $this->renderSubmit($tag_id, $name, $formElement);
				break;
			case 'day':
				$ret .= $this->renderDate($tag_id, $name, $formElement);
				break;
			case 'time':
				$ret .= $this->renderTime($tag_id, $name, $formElement);
				break;
			case 'hour':
				$ret .= $this->renderHour($tag_id, $name, $formElement);
				break;
			case 'colorpicker':
				$ret .= $this->renderColorPicker($tag_id, $name, $formElement);
				break;
		}

		$ret .= $this->renderAttribute($formElement->postText);

		if ($isFormGroup) {
			$ret .= '</span><!-- form-group -->' . _NL;
		}
		if ($formElement->description) {
			$ret .=
				_NL
				. '<div class="description">'
				. $formElement->description
				. '</div>';
		}

		// Add class container tag when type is not hidden
		if ($formElement->type != 'hidden') {
			$ret .= _NL . '</' . $containerTagName . '>';
		}

		$ret .= _NL . _NL;
		return [$tag_id, $ret];
	}

	protected function renderAttribute(mixed $attribute) {
		if (is_object($attribute) && method_exists($attribute, 'build')) {
			// Item is widget
			$ret = $attribute->build();
		} else {
			// Item is array or string
			$ret = $attribute;
		}
		return $ret;
	}

	protected function onElementEvent(?string $event, ?string $onChangeValue) {
		if (empty($onChangeValue)) {
			return '';
		}
		switch ($onChangeValue) {
			case 'submit':
				$result = ' ' . $event . ' = \'$(this).closest(form).submit()\'';
				break;

			default:
				$result = ' ' . $event . ' = \'' . $onChangeValue . '\'';
				break;
		}
		return $result;
	}

	// Render Field
	protected function renderTextField(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		return '<div id="' . $tag_id . '">' . $formElement->value . '</div>';
	}

	protected function renderHidden(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		return '<input type="hidden" name="'
			. $name
			. '" id="'
			. $tag_id
			. '"'
			. ' class="'
			. ($formElement->require ? '-require' : '')
			. '"'
			. ' value="'
			. htmlspecialchars($formElement->value ?? '')
			. '"'
			. ' placeholder="'
			. $formElement->placeholder
			. '"'
			. ($formElement->attribute ? ' ' . $formElement->attribute : '')
			. ' >'
			. _NL
			. _NL;
	}

	protected function renderTextPassword(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$ret =
			'<input'
			. ($this->readonly || $formElement->readonly
				? ' readonly="readonly"'
				: '')
			. ($formElement->autocomplete
				? ' autocomplete="' . $formElement->autocomplete . '"'
				: '')
			. ($formElement->maxLength
				? ' maxlength="' . $formElement->maxLength . '"'
				: '')
			. ($formElement->size ? ' size="' . $formElement->size . '"' : '')
			. ($name ? ' name="' . $name . '"' : ' ')
			. ' id="'
			. $tag_id
			. '"'
			. ' class="'
			. ($formElement->type != 'text' ? 'form-text ' : '')
			. 'form-'
			. $formElement->type
			. ' '
			. ($formElement->class ? $formElement->class . ' ' : '')
			. ($formElement->require ? '-require ' : '')
			. ($formElement->readonly ? '-readonly ' : '')
			. '"'
			. ' type="'
			. $formElement->type
			. '"'
			. ($formElement->attribute ? ' ' . $formElement->attribute : '')
			. ($formElement->style ? ' style="' . $formElement->style . '"' : '')
			. ($formElement->autocompleteUrl
				? ' autocomplete-url="' . $formElement->autocompleteUrl . '"'
				: '')
			. ' value="'
			. htmlspecialchars($formElement->value ?? '')
			. '"'
			. (!empty($formElement->onEnter)
				? ' data-on-enter="' . $formElement->onEnter . '"'
				: '')
			. (isset($formElement->placeholder)
				? ' placeholder="' . $formElement->placeholder . '"'
				: '')
			. '>';
		return $ret;
	}

	protected function renderTextArea(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$ret =
			'	<div class="resizable-textarea">'
			. '<textarea'
			. ($this->readonly || $formElement->readonly
				? ' readonly="readonly"'
				: '')
			. ' cols="'
			. ($formElement->cols ? $formElement->cols : '60')
			. '"'
			. ' rows="'
			. ($formElement->rows ? $formElement->rows : 10)
			. '"'
			. ' name="'
			. $name
			. '"'
			. ' id="'
			. $tag_id
			. '"'
			. ' class="form-textarea resizable processed'
			. ($formElement->require ? ' -require' : '')
			. ($formElement->readonly ? ' -readonly' : '')
			. ($formElement->class ? ' ' . $formElement->class : '')
			. '"'
			. ($formElement->attribute ? ' ' . $formElement->attribute : '')
			. (isset($formElement->placeholder)
				? ' placeholder="' . $formElement->placeholder . '"'
				: '')
			. '>'
			. $formElement->value
			. '</textarea>'
			. '<div style="margin-right: -4px;" class="grippie"></div>'
			. '</div>';
		return $ret;
	}

	/*
	 * Options format:
	 * 	[key1 => value1, key2 => value2, groupObject, groupArray, ...]
	 * 		groupArray: [['key' => 'xxx', value'=>'xxx'], ...]
	 *			groupObject: [[key1 => value1], [key2 => value2], ...]
	 * Option value format: LABEL:, SEPARATOR, &nbsp;, space, tab
	 */
	protected function renderRadioCheckbox(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		static $itemIndex = 0;
		$choices = $formElement->choices ?? [];

		$ret = '';
		if (!isset($formElement->display)) {
			$formElement->display = '-block';
		}

		// choice begin with RANGE:
		if (is_string($choices) && preg_match('/^RANGE\:(.*)/', $choices, $out)) {
			$choices = [];
			if (preg_match('/\.\./', $out[1])) {
				// TODO: range from start to end
			} else {
				foreach (explode(',', $out[1]) as $value) {
					$choices[trim($value)] = trim($value);
				}
			}
		}

		foreach ($choices as $optionKey => $optionValue) {
			if (is_null($optionValue)) {
				continue;
			}

			if (is_array($optionValue) || is_object($optionValue)) {
				$optionValue = (array) $optionValue;

				if (isset($optionValue['key'])) {
					// Option format is [['key' => 'xxx', value'=>'xxx'],...]
					$itemFormElement = clone $formElement;
					$itemFormElement->choices = [
						$optionValue['key'] => $optionValue['value']
					];
					$ret .= $this->renderRadioCheckbox($tag_id, $name, $itemFormElement);
				} else {
					// Option format is ['value'=>'label',...]
					$ret .=
						'<span class="options-group"><span class="options-group-label">'
						. $optionKey
						. ':</span>'
						. _NL;
					$itemFormElement = clone $formElement;
					$itemFormElement->choices = $optionValue;
					$ret .= $this->renderRadioCheckbox($tag_id, $name, $itemFormElement);
					$ret .= '</span>' . _NL;
				}
			} else {
				// option value is string
				if (!empty($formElement->separate)) {
					$name = $formElement->name
						? $formElement->name . $optionKey
						: ($this->variable
							? $this->variable . '[' . $name . $optionKey . ']'
							: $name);
				}

				if (!empty($formElement->config->capsule)) {
					$ret .=
						'<'
						. $formElement->config->capsule->tag
						. ' class="'
						. $formElement->config->capsule->class
						. '">';
				}
				if (preg_match('/^(LABEL\:)(.*)/', $optionValue, $out)) {
					$ret .= '<div>' . $out[2] . '</div>';
				} elseif (preg_match('/^SEPARATOR$/', $optionValue)) {
					$ret .= '<hr class="-sep" />';
				} elseif (preg_match('/^(\&nbsp\;)(.*)/', $optionValue, $out)) {
					// Show label only
					$ret .= '<div>' . $out[2] . '</div>';
				} else {
					$itemIndex++;
					$ret .=
						'<abbr class="'
						. $formElement->type
						. '"><label class="option'
						. ($formElement->display ? ' ' . $formElement->display : '')
						. '">';
					if (preg_match('/^\s/', $optionValue)) {
						$ret .= '&nbsp;&nbsp;&nbsp;&nbsp;';
					}
					$ret .=
						'<input id="'
						. $tag_id
						. '-'
						. $optionKey
						. '"'
						. ($this->readonly || $formElement->readonly
							? ' readonly="readonly" disabled="disabled"'
							: '')
						. ' name="'
						. (!empty($formElement->namePrefix)
							? $formElement->namePrefix . $optionKey
							: '')
						. $name
						. ($formElement->multiple ? '[' . $optionKey . ']' : '')
						. '"'
						. ' value="'
						. $optionKey
						. '"';
					if (is_array($formElement->value)) {
						$optionValue_key = array_keys($formElement->value);
						$ret .= in_array(
							$optionKey,
							array_intersect(
								array_keys((array) $choices),
								(array) $formElement->value
							)
						)
							? ' checked="checked"'
							: '';
					} elseif (
						isset($formElement->value) &&
						$optionKey == $formElement->value
					) {
						$ret .= ' checked="checked"';
					}
					$ret .=
						' class="form-'
						. $formElement->type
						. ($formElement->class ? ' ' . $formElement->class : '')
						. ($formElement->require ? ' -require' : '')
						. '"'
						. ' type="'
						. $formElement->type
						. '"'
						. ($formElement->attribute ? ' ' . $formElement->attribute : '')
						. $this->onElementEvent('onChange', $formElement->onChange ?? null)
						. '> ';
					$ret .= '<span>' . $optionValue . '</span>';
					$ret .= '</label></abbr>' . _NL;
				}
				if (!empty($formElement->config->capsule)) {
					$ret .= '</' . $formElement->config->capsule->tag . '>';
				}
			}
		}
		return $ret;
	}

	protected function renderSelect(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$choices = $formElement->choices ?? [];

		if (!is_array($formElement->value)) {
			$formElement->value = (array) $formElement->value;
		}
		$ret =
			'	<select '
			. ($this->readonly || $formElement->readonly
				? 'readonly="readonly" '
				: '')
			. ' '
			. ($formElement->multiple ? 'multiple="multiple" ' : '')
			. ($formElement->size ? 'size="' . $formElement->size . '" ' : '')
			. 'name="'
			. $name
			. '" '
			. 'id="'
			. $tag_id
			. '" '
			. 'class="form-'
			. $formElement->type
			. ($formElement->class ? ' ' . $formElement->class : '')
			. ($formElement->require ? ' -require' : '')
			. ($this->readonly || $formElement->readonly ? ' -disabled' : '')
			. '"'
			. (!empty($formElement->onChange)
				? $this->onElementEvent('onChange', $formElement->onChange)
				: '')
			. ($formElement->style ? 'style="' . $formElement->style . '"' : '')
			. ($formElement->attribute ? ' ' . $formElement->attribute : '')
			. '>'
			. _NL;

		if (is_string($choices) && preg_match('/^\</', $choices)) {
			// Option is HTML Tag
			$ret .= $choices;
			unset($choices);
		} elseif (is_string($choices)) {
			// Option is string and contain ,
			$selectOptions = [];
			foreach (explode(',', $choices) as $eachOption) {
				if (preg_match('/(.*)\=\>(.*)/', $eachOption, $out)) {
					// Option format key=value
					$selectOptions[
						strtoupper(trim($out[1])) === 'NULL' ? '' : trim($out[1])
					] = trim($out[2]);
				} elseif (
					preg_match('/^([0-9\-]+)\.\.([0-9\-]+)/', $eachOption, $out)
				) {
					// Option format 1..10
					for ($i = $out[1]; $i <= $out[2]; $i++) {
						$selectOptions[$i] = $i;
					}
				} else {
					$selectOptions[$eachOption] = $eachOption;
				}
			}
			$choices = $selectOptions;
		}
		if ($choices) {
			$ret .= $this->renderSelectOption($choices, $formElement->value);
		}
		$ret .= '	</select>';
		return $ret;
	}

	protected function renderSelectOption(array $choices, mixed $inputValue) {
		$ret = '';
		// debugMsg($choices, '$choices');
		foreach ($choices as $optionKey => $optionValue) {
			if ($optionValue === null) {
				continue;
			}

			if (is_object($optionValue)) {
				$optionValue = (array) $optionValue;
			}

			// Code below effect to infinity recusive
			// if (is_array($optionValue)) {
			// 	$optionValue['attribute'] =
			// 		$optionValue['attribute'] ?? ($optionValue['attr'] ?? []);
			// }
			if (is_array($optionValue) && array_key_exists('label', $optionValue)) {
				// Option is array has key label : [1=>"label", attr=>["data-key"=>"data-key-value",...]]
				$ret .=
					'	<option'
					. ' value="'
					. $optionKey
					. '"'
					. (in_array($optionKey, $inputValue) ? ' selected="selected"' : '')
					. (!empty($optionValue['attribute'])
						? ' ' . sg_implode_attr($optionValue['attribute'])
						: '')
					. '>'
					. $optionValue['label']
					. '</option>'
					. _NL;
			} elseif (is_array($optionValue)) {
				// Option is array, then make option group
				$ret .=
					'	<optgroup label="'
					. $optionKey
					. '">'
					. _NL
					. $this->renderSelectOption($optionValue, $inputValue)
					. '	</optgroup>'
					. _NL;
			} elseif (preg_match('/^LABEL\:/', $optionValue)) {
				// Show as label
				$ret .=
					'<option class="-choice-label" disabled="disabled">'
					. preg_replace('/^LABEL\:/', '', $optionValue)
					. '</option>'
					. _NL;
			} elseif (preg_match('/^SEPARATOR$/', $optionValue)) {
				// Option is seperatpr
				$ret .=
					'<option class="-choice-sep -sep" disabled="disabled" style="height: 1px; display: block;">---</option>'
					. _NL;
			} elseif (preg_match('/^DISABLED\:/', $optionValue)) {
				// Option is disabled
				$ret .=
					'<option class="-choice-disabled" disabled="disabled">'
					. preg_replace('/^DISABLED\:/', '', $optionValue)
					. '</option>'
					. _NL;
			} elseif (preg_match('/^HIDE\:/', $optionValue)) {
				// Option is hide
				$ret .=
					'<option class="-choice-hide -hidden">'
					. preg_replace('/^HIDE\:/', '', $optionValue)
					. '</option>'
					. _NL;
			} elseif (preg_match('/^</', $optionValue)) {
				$ret .= $optionValue . _NL;
			} elseif (
				preg_match('/^([0-9\-]+)\.\.([0-9\-]+)$/', $optionValue, $out)
			) {
				// Option format 1..10
				for ($i = $out[1]; $i <= $out[2]; $i++) {
					$ret .=
						'<option value="'
						. $i
						. '"'
						. (in_array($i, $inputValue) ? ' selected="selected"' : '')
						. '>'
						. $i
						. '</option>'
						. _NL;
				}
			} elseif (is_int($optionKey) && preg_match('/\,/', $optionValue)) {
				// debugMsg($optionKey . ' IS ' . gettype($optionKey));
				// debugMsg(ctype_digit((string)$key));
				// Option format 1,5,10
				foreach (explode(',', $optionValue) as $value) {
					$ret .=
						'<option value="'
						. $value
						. '"'
						. (in_array($value, $inputValue) ? ' selected="selected"' : '')
						. '>'
						. $value
						. '</option>'
						. _NL;
				}
			} else {
				// Option is string
				$ret .=
					'<option value="'
					. $optionKey
					. '"'
					. (in_array($optionKey, $inputValue) ? ' selected="selected"' : '')
					. '>'
					. $optionValue
					. '</option>'
					. _NL;
			}
		}
		return $ret;
	}

	protected function renderFile(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$formElement = (object) array_replace(
			[
				'count' => null,
				'size' => null,
				'multiple' => null,
				'accept' => null
			],
			(array) $formElement
		);

		$ret = '';

		if ($formElement->count) {
			for ($i = 1; $i <= $formElement->count; $i++) {
				$ret .=
					'<input '
					. ($formElement->size ? 'size="' . $formElement->size . '" ' : '')
					. 'name="'
					. $name
					. '['
					. $i
					. ']" '
					. 'id="'
					. $tag_id
					. '-'
					. $i
					. '" '
					. 'class="form-'
					. $formElement->type
					. ($formElement->require ? ' -require' : '')
					. '" '
					. 'type="'
					. $formElement->type
					. '" '
					. '>';
			}
		} else {
			$ret .=
				'<input '
				. ($formElement->size ? 'size="' . $formElement->size . '" ' : '')
				. 'name="'
				. $name
				. '" '
				. 'id="'
				. $tag_id
				. '" '
				. 'class="form-'
				. $formElement->type
				. ($formElement->class ? ' ' . $formElement->class : '')
				. ($formElement->require ? ' -require' : '')
				. '" '
				. 'type="'
				. $formElement->type
				. '" '
				. ($formElement->multiple ? 'multiple="multiple"' : '')
				. ($formElement->accept ? 'accept="' . $formElement->accept . '" ' : '')
				. ($formElement->attribute ? ' ' . $formElement->attribute : '')
				. '>';
		}
		return $ret;
	}

	protected function renderButton(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$ret = '';
		$text = isset($formElement->text)
			? $formElement->text
			: $formElement->value;
		if (empty($formElement->items) && !empty($text)) {
			// Single button
			$ret .=
				'<button type="submit" '
				. (empty($formElement->name) ? '' : 'name="' . $name . '"')
				. ' class="btn '
				. ($formElement->class ? $formElement->class : '-primary')
				. '"'
				. ' value="'
				. htmlspecialchars(strip_tags($formElement->value ?? ''))
				. '"'
				. ($this->readonly || $formElement->readonly
					? ' disabled="disabled" '
					: '')
				. ($formElement->attribute ? ' ' . $formElement->attribute : '')
				. '>' // Have parameter icon, show icon and text
				. ($formElement->icon
					? (function ($icon, $text) {
						return ($icon ? $this->renderEachChildWidget($icon) : '')
							. ($text ? '<span>' . $text . '</span>' : '');
					})($formElement->icon, $text)
					: $text)
				. '</button>';
		} elseif (
			is_array($formElement->items) &&
			!empty($formElement->items['value'])
		) {
			$ret .=
				'<button'
				. (isset($formElement->items['type'])
					? ' type="' . $formElement->items['type'] . '"'
					: '')
				. ' name="'
				. (isset($formElement->items['name'])
					? $formElement->items['name']
					: $name)
				. '"'
				. ' class="btn'
				. ($formElement->items['class']
					? ' ' . $formElement->items['class']
					: '')
				. '"'
				. ' value="'
				. htmlspecialchars(strip_tags($formElement->items['value']))
				. '"'
				. ($this->readonly || $formElement->readonly
					? ' disabled="disabled"'
					: '')
				. $formElement->attribute
				. ' >'
				. $formElement->items['value']
				. '</button>';
		} else {
			// Multiple button
			foreach ($formElement->items as $key => $button) {
				if (is_null($button)) {
					continue;
				}

				$button = array_replace(
					[
						'type' => null,
						'name' => null,
						'class' => null,
						'value' => null,
						'btnvalue' => null,
						'attribute' => null
					],
					(array) $button
				);

				if ($button['type'] === 'text') {
					$ret .= $button['value'];
				} else {
					$ret .=
						'<button'
						. (isset($button['type']) ? ' type="' . $button['type'] . '"' : '')
						. ' name="'
						. \SG\getFirst($button['name'], is_string($key) ? $key : $name)
						. '"'
						. ' class="btn'
						. ($button['class'] ? ' ' . $button['class'] : '')
						. '"'
						. ' value="'
						. \SG\getFirst(
							$button['btnvalue'],
							htmlspecialchars(strip_tags($button['value']))
						)
						. '"'
						. ($this->readonly || $formElement->readonly
							? ' disabled="disabled"'
							: '')
						. ($button['attribute'] &&
						(is_array($button['attribute']) || is_object($button['attribute']))
							? ' ' . sg_implode_attr($button['attribute'])
							: $button['attribute'])
						. ' >'
						. $button['value']
						. '</button>';
				}
			}
		}
		return $ret;
	}

	protected function renderSubmit(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$ret = '';
		foreach ($formElement->items as $key => $value) {
			if (substr($key, 0, 4) === 'text') {
				$ret .= $value;
			} else {
				$ret .=
					'	<input '
					. 'name="'
					. $key
					. '" '
					. ($this->isReadOnly || $formElement->readonly
						? 'readonly="readonly" '
						: '')
					. 'class="btn'
					. ($key === 'save' ? ' -primary' : '')
					. ' -'
					. $key
					. ($formElement->class ? ' ' . $formElement->class : '')
					. '" '
					. 'type="'
					. $formElement->type
					. '" '
					. 'value="'
					. $value
					. '">';
			}
		}
		return $ret;
	}

	protected function renderDate(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$months['BC'] = [
			'มกราคม',
			'กุมภาพันธ์',
			'มีนาคม',
			'เมษายน',
			'พฤษภาคม',
			'มิถุนายน',
			'กรกฎาคม',
			'สิงหาคม',
			'กันยายน',
			'ตุลาคม',
			'พฤศจิกายน',
			'ธันวาคม'
		];
		$months['DC'] = [
			'Jan',
			'Feb',
			'Apr',
			'March',
			'May',
			'June',
			'July',
			'Aug',
			'Sep',
			'Oct',
			'Nov',
			'Dec'
		];

		[$year_from, $year_no, $year_sort] = explode(
			',',
			$formElement->year->range
		);
		if (empty($year_from)) {
			$year_from = date('Y');
		} elseif (in_array(substr($year_from, 0, 1), ['-', '+'])) {
			$year_from = date('Y') + $year_from;
		}
		if (empty($year_no)) {
			$year_no = 5;
		}

		$ret =
			'<select '
			. 'id="'
			. $tag_id
			. '-date" '
			. 'class="form-select'
			. ($formElement->class ? ' ' . $formElement->class : '')
			. '" '
			. 'name="'
			. $name
			. '[date]" '
			. ($this->readonly || $formElement->readonly
				? 'readonly="readonly" disabled="disabled" '
				: '')
			. '>'
			. _NL;
		$ret .=
			'<option value="">'
			. ($formElement->year->type === 'BC' ? 'วันที่' : 'Date')
			. '</option>'
			. _NL;
		for ($i = 1; $i <= 31; $i++) {
			$ret .=
				'<option value="'
				. sprintf('%02d', $i)
				. '"'
				. ($formElement->value->date == $i ? ' selected' : '')
				. '>'
				. sprintf('%02d', $i)
				. '</option>'
				. _NL;
		}
		$ret .= '</select>' . _NL;
		$ret .=
			'<select '
			. 'id="'
			. $tag_id
			. '-month" '
			. 'class="form-select'
			. ($formElement->class ? ' ' . $formElement->class : '')
			. '" '
			. 'name="'
			. $name
			. '[month]" '
			. ($this->readonly || $formElement->readonly
				? 'readonly="readonly" disabled="disabled" '
				: '')
			. '>'
			. _NL;
		$ret .=
			'<option value="">'
			. ($formElement->year->type === 'BC' ? 'เดือน' : 'Month')
			. '</option>'
			. _NL;
		for ($i = 1; $i <= 12; $i++) {
			$ret .=
				'<option value="'
				. sprintf('%02d', $i)
				. '"'
				. ($formElement->value->month == $i ? ' selected' : '')
				. '>'
				. sprintf('%02d', $i)
				. '-'
				. ($formElement->year->type === 'BC'
					? $months['BC'][$i - 1]
					: $months['DC'][$i - 1])
				. '</option>'
				. _NL;
		}
		$ret .= '</select>' . _NL;
		$ret .=
			'<select '
			. 'id="'
			. $tag_id
			. '-year" '
			. 'class="form-select'
			. ($formElement->class ? ' ' . $formElement->class : '')
			. '" '
			. 'name="'
			. $name
			. '[year]" '
			. ($this->readonly || $formElement->readonly
				? 'readonly="readonly" disabled="disabled" '
				: '')
			. '>'
			. _NL;
		$ret .=
			'<option value="">'
			. ($formElement->year->type === 'BC' ? 'ปี พ.ศ.' : 'Year')
			. '</option>'
			. _NL;
		if ($year_sort === 'DESC') {
			for ($i = $year_from; $i > $year_from - $year_no; $i--) {
				$ret .=
					'<option value="'
					. $i
					. '"'
					. ($formElement->value->year == $i ? ' selected' : '')
					. '>'
					. ($formElement->year->type === 'BC' ? $i + 543 : $i)
					. '</option>'
					. _NL;
			}
		} else {
			for ($i = $year_from; $i < $year_from + $year_no; $i++) {
				$ret .=
					'<option value="'
					. $i
					. '"'
					. ($formElement->value->year == $i ? ' selected' : '')
					. '>'
					. ($formElement->year->type === 'BC' ? $i + 543 : $i)
					. '</option>'
					. _NL;
			}
		}
		$ret .= '</select>' . _NL;
		return $ret;
	}

	protected function renderTime(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$times = [];
		$start_time = \SG\getFirst($formElement->start, 0);
		$end_time = \SG\getFirst($formElement->end, 24);
		$step_time = \SG\getFirst($formElement->step, 15);
		for ($hr = $start_time; $hr < $end_time; $hr++) {
			for ($min = 0; $min < 60; $min += $step_time) {
				$times[] = sprintf('%02d', $hr) . ':' . sprintf('%02d', $min);
			}
		}
		$ret =
			'<select id="'
			. $tag_id
			. '" '
			. 'class="form-select'
			. ($formElement->class ? ' ' . $formElement->class : '')
			. '" '
			. 'name="'
			. $name
			. '"'
			. '>'
			. _NL;
		foreach ($times as $time) {
			$ret .=
				'<option value="'
				. $time
				. '"'
				. ($time == $formElement->value ? ' selected="selected"' : '')
				. '>'
				. $time
				. '</option>';
		}
		$ret .= '</select>';
		return $ret;
	}

	protected function renderHour(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$start_time = \SG\getFirst($formElement->start, 0);
		$end_time = \SG\getFirst($formElement->end, 24);
		$step_time = \SG\getFirst($formElement->step, 15);
		$ret =
			'<select id="'
			. $tag_id
			. '" '
			. 'class="form-select" '
			. 'name="'
			. $name
			. '[hour]">'
			. _NL;
		for ($hr = $start_time; $hr < $end_time; $hr++) {
			$ret .=
				'<option value="'
				. sprintf('%02d', $hr)
				. '"'
				. ($hr == $formElement->value->hour ? ' selected="selected"' : '')
				. '>'
				. sprintf('%02d', $hr)
				. '</option>';
		}
		$ret .= '</select> : ';
		$ret .=
			'<select id="'
			. $tag_id
			. '" class="form-select" name="'
			. $name
			. '[min]">'
			. _NL;
		for ($min = 0; $min < 60; $min++) {
			$ret .=
				'<option value="'
				. sprintf('%02d', $min)
				. '"'
				. ($min == $formElement->value->min ? ' selected="selected"' : '')
				. '>'
				. sprintf('%02d', $min)
				. '</option>';
		}
		$ret .= '</select>';
		return $ret;
	}

	protected function renderColorPicker(
		?string $tag_id,
		?string $name,
		?object $formElement
	) {
		$ret = '';
		if (empty($formElement->color)) {
			$formElement->color =
				'#ffffff, #cccccc, #c0c0c0, #999999, #666666, #333333, #000000, #ffcccc, #ff6666, #ff0000, #cc0000, #990000, #660000, #330000, #ffcc99, #ff9966, #ff9900, #ff6600, #cc6600, #993300, #663300, #ffff99, #ffff66, #ffcc66, #ffcc33, #cc9933, #996633, #663333, #ffffcc, #ffff33, #ffff00, #ffcc00, #999900, #666600, #333300, #99ff99, #66ff99, #33ff33, #33cc00, #009900, #006600, #003300, #99ffff, #33ffff, #66cccc, #00cccc, #339999, #336666, #003333, #ccffff, #66ffff, #33ccff, #3366ff, #3333ff, #000099, #000066, #ccccff, #9999ff, #6666cc, #6633ff, #6600cc, #333399, #330099, #ffccff, #ff99ff, #cc66cc, #cc33cc, #993399, #663366, #330033';
		}
		foreach (explode(',', $formElement->color) as $color) {
			$color = trim($color);
			$ret .=
				'<span '
				. 'style="background:'
				. $color
				. '; display:inline-block; padding: 6px; border-radius: 4px; width: 3.2rem; height: 3.2rem;">'
				. '<input type="radio" name="'
				. $name
				. '" value="'
				. $color
				. '"'
				. ($color == $formElement->value ? ' checked="checked"' : '')
				. ' style="outline: none; box-shadow: none; margin: 0; padding: 0; height: 2rem; width: 2rem; border: none;">'
				. '</span>'
				. _NL;
		}
		return $ret;
	}

	function build() {
		return $this->renderForm();
	}

	function get($id = null) {
		$this->renderForm();
		return $id ? $this->formArray[$id] : $this->formArray;
	}
} // End of class Form
?>
