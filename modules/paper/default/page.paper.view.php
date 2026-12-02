<?php
/**
 * Paper    :: View
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-06-04
 * Modified :: 2026-12-02
 * Version  :: 9
 *
 * @param object $nodeInfo
 *
 * @uses paper/{nodeId}/edit.docs
 */

use Paper\Model\PaperModel;

function paper_view($self, $tpid = null) {
	$para = (object) [
		'commentPage' => post('page')
	];

	$ret = '';

	event_tricker('paper.view.init', $self, $topicInfo, $para);

	$topicInfo = is_object($tpid) ? $tpid : PaperModel::get($tpid);
	$tpid = $topicInfo->tpid;

	if (empty($tpid)) {
		return error(_HTTP_ERROR_NOT_FOUND, 'ไม่มีข้อมูลตามที่ระบุ');
	}

	$body = (object) [];

	$isAdminPaper = user_access('administer contents,administer papers');
	$isEditPaper = user_access(
		'administer contents,administer papers',
		'edit own paper',
		$topicInfo->uid
	);
	// debugMsg($self,'$self');

	// $self = (Object) [
	// 	'theme' => $topicInfo->property->option,
	// 	'header' => (Object) [],
	// 	'ribbon' => (Object) [],
	// ];
	$self->theme->option = $topicInfo->property->option;
	if ($topicInfo->property->option->secondary === false) {
		cfg('web.secondary', false);
	}
	if ($topicInfo->property->option->fullpage === true) {
		cfg('web.fullpage', true);
	}
	event_tricker('paper.view.load', $self, $topicInfo, $para);
	// debugMsg($self,'$self');
	// debugMsg($topicInfo,'$topicInfo');

	// Trick method __view_load of content type
	if (
		function_exists('module2classname') &&
		module_exists($topicInfo->info->module, '__view_load')
	) {
		$r = call_user_func(
			[module2classname($topicInfo->info->module), '__view_load'],
			$self,
			$topicInfo,
			$para,
			$body
		);
	}

	if (debug('method')) {
		$body->debug = print_o($para, '$para') . print_o($topicInfo, '$topicInfo');
	}

	if (!$topicInfo) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		return $body->debug . message('error', 'TOPIC NOT FOUND.');
	}

	// echo 'TPID = '.$tpid.'<br />';
	$isTopicUser = null;
	if (\DB::tableExists('%topic_user%')) {
		$isTopicUser = i()->ok
			? \DB::select(
				'SELECT `uid` FROM %topic_user% WHERE `tpid` = :tpid AND `uid` = :uid AND `membership` IN ("Owner","Trainer","Manager") LIMIT 1',
				var: [':tpid' => $tpid, ':uid' => i()->uid]
			)->valueOf('uid')
			: false;
	}

	if (
		in_array($topicInfo->info->status, [_DRAFT, _WAITING]) &&
		!(
			user_access('administer contents,administer papers') ||
			$topicInfo->uid == i()->uid ||
			$isTopicUser
		)
	) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		head('googlead', '<script></script>');
		return error(_HTTP_ERROR_FORBIDDEN, 'Access denied');
	} elseif (
		$topicInfo->info->status == _BLOCK &&
		!user_access(
			'administer contents,administer papers,administer '
				. $topicInfo->info->fid
				. ' paper'
		)
	) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		head('googlead', '<script></script>');
		return $body->debug . message('error', 'This topic was blocked.');
	} elseif (
		$topicInfo->uid &&
		!in_array($topicInfo->info->owner_status, ['enable', 'locked'])
	) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		if (
			!user_access(
				'administer contents,administer papers,administer '
					. $topicInfo->info->fid
					. ' paper'
			)
		) {
			return $body->debug
				. message('error', 'Owner of this topic was blocked.');
		}
	} elseif ($topicInfo->info->access == 'member') {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		return $body->debug . message('error', 'This topic for member only.');
	} elseif ($topicInfo->info->access == 'public') {
		/* do nothing */
	} elseif (!user_access('access papers')) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		return $body->debug . message('error', 'Access denied');
	} elseif (
		cfg('topic.close.day') &&
		$topicInfo->info->created <
			date(
				'Y-m-d H:i:s',
				mktime(
					0,
					0,
					0,
					date('m'),
					date('d') - cfg('topic.close.day'),
					date('Y')
				)
			) &&
		$topicInfo->info->type != 'page'
	) {
		header('HTTP/1.0 404 Not Found');
		head('<meta name="robots" content="noarchive" />');
		if (user_access('administer contents')) {
			$topicInfo->title .= ' - This topic was closed.';
		} else {
			return $body->debug . message('error', 'This topic was closed.');
		}
	}

	// check duplicate content
	if (q() != 'paper/' . $tpid || count($_GET) > 1) {
		head(
			'<link rel="canonical" href="'
				. cfg('domain')
				. url('paper/' . $tpid)
				. '" />'
		);
	}

	if ($topicInfo->tags) {
		foreach ($topicInfo->tags as $tvalue) {
			$tags[$tvalue->tid] = $tvalue->name;
		}
	}

	$self->theme->title = $self->theme->option->header
		? $topicInfo->title
			. ($topicInfo->info->status == _PUBLISH ||
			$topicInfo->info->status > -_LOCK
				? ''
				: ' <em>(' . sg_status_text($topicInfo->info->status) . ')</em>')
		: null;

	$self->theme->id = 'paper-id-' . $tpid;
	$self->theme->class = 'content-paper content-paper-view';
	$self->theme->class .=
		' paper-status-' . sg_status_text($topicInfo->info->status);
	if ($topicInfo->archived) {
		$self->theme->class .= ' paper-archive';
	}
	$self->theme->class .= ' paper-content-' . $topicInfo->info->type;
	if ($topicInfo->tags) {
		foreach ($topicInfo->tags as $tag) {
			$self->theme->class .= ' paper-tag-' . $tag->tid;
		}
	}
	if (!empty($topicInfo->info->category)) {
		$self->theme->class .= ' paper-category-' . $topicInfo->info->category;
	}

	// debugMsg('AAA = '.\SG\getFirst($topicInfo->tags[0]->name,$topicInfo->info->category,$topicInfo->info->forum));
	// $self->theme->header->text = \SG\getFirst($topicInfo->tags[0]->name,$topicInfo->info->category,$topicInfo->info->forum,' ');
	$description = \SG\getFirst(
		$topicInfo->tags[0]->description ?? null,
		$topicInfo->info->type_description
	);
	if ($description) {
		ob_start();
		eval('?>' . $description);
		$self->theme->header->description = ob_get_clean();
	}

	//$self->theme->header->description.='AAA'.$description;

	// set user request comment sort order
	if (array_key_exists('change_comment_order', $_GET)) {
		$comment_order =
			\SG\getFirst($_COOKIE['corder'], cfg('comment.order')) == 'ASC'
				? 'DESC'
				: 'ASC';
		setcookie(
			'corder',
			$comment_order,
			time() + 60 * 60 * 24 * 365 * 10,
			cfg('cookie.path'),
			cfg('cookie.domain')
		);
		cfg('comment.order', $comment_order);
	}

	if ($topicInfo->archived) {
		user_menu(
			'edit',
			'<i class="icon -material -sg-16">archive</i>',
			$isAdminPaper
				? url('paper/' . $tpid . '/edit/archive')
				: 'javascript:void(0)',
			'{title: "' . ($isAdminPaper ? ' Click to Un' : '') . 'Archive topic"}'
		);
	} elseif ($isEditPaper) {
		$self->theme->option->ribbon = true;
		$self->theme->ribbon->class = 'navigator-manage';
		user_menu(
			'edit',
			'<i class="icon -material -gray -sg-16">edit</i>',
			url('paper/' . $tpid . '/edit'),
			'title',
			'Edit topic detail'
		);
		user_menu(
			'edit',
			'edit_main',
			'จัดการเอกสาร',
			url('paper/' . $tpid . '/edit.main'),
			'{"class": "sg-action", "data-rel": "box", "data-width":480}'
		);
		user_menu(
			'edit',
			'edit_detail',
			'รายละเอียด',
			url('paper/' . $tpid . '/edit.detail'),
			'{"class": "sg-action", "data-rel": "box", "data-width": "full"}'
		);

		if (user_access('upload photo')) {
			user_menu(
				'edit',
				'edit_photo',
				'ภาพประกอบ',
				url('paper/' . $tpid . '/edit.photo'),
				'{"class": "sg-action", "data-rel": "box", "data-width": "full"}'
			);
		}

		if (user_access('upload document')) {
			user_menu(
				'edit',
				'add_doc',
				'เอกสารประกอบ',
				url('paper/' . $tpid . '/edit.docs'),
				'{"class": "sg-action", "data-rel": "box", "data-width": "full"}'
			);
		}

		user_menu(
			'edit',
			'edit_property',
			'รูปแบบการแสดงผล',
			url('paper/' . $tpid . '/edit.prop')
		);

		if ($isAdminPaper || user_access('administer paper tags')) {
			user_menu(
				'edit',
				'move_forum',
				'จัดการหมวด',
				url('paper/' . $tpid . '/edit.tag')
			);
		}

		if (module_install('poll') && user_access('administer pools,create poll')) {
			user_menu(
				'edit',
				'make_poll',
				'สร้างแบบสำรวจความคิดเห็น',
				url('paper/' . $tpid . '/edit.makepoll')
			);
		}

		user_menu(
			'edit',
			'edit_comment',
			($topicInfo->info->comment ? 'ไม่ให้มี' : 'อนุญาตให้มี')
				. 'การแสดงความคิดเห็น',
			url('paper/' . $tpid . '/edit.nocomment')
		);

		if ($isAdminPaper && !empty($topicInfo->_content_type_property->revision)) {
			user_menu(
				'edit',
				'revision',
				'Revisions',
				url('paper/' . $tpid . '/revision')
			);
		}

		if ($topicInfo->info->status < _LOCK) {
			user_menu(
				'delete',
				'<i class="icon -material -gray -sg-16">delete</i>',
				url('paper/' . $tpid . '/delete'),
				'{"class": "sg-action", "data-rel": "box", "data-width" : 480, "title": "Delete topic"}'
			);
		}
	}

	user_menu('home', tr('home'), url());

	if ($topicInfo->info->module) {
		user_menu(
			'type',
			$topicInfo->info->type_name,
			url($topicInfo->info->module)
		);
	} elseif ($topicInfo->info->type) {
		user_menu(
			'type',
			$topicInfo->info->type_name,
			url('contents/' . $topicInfo->info->type)
		);
	}

	if (isset($topicInfo->tags[0])) {
		user_menu(
			'tag',
			$topicInfo->tags[0]->name,
			url('tags/' . $topicInfo->tags[0]->tid)
		);
	}
	user_menu('paper_id', $tpid, url('paper/' . $tpid));

	\BasicModel::member_menu();

	if (
		$topicInfo->info->type != 'page' &&
		user_access(
			'administer contents,administer papers,create '
				. $topicInfo->info->type
				. ' paper,create '
				. $topicInfo->info->type
				. ' content'
		)
	) {
		user_menu(
			'new',
			tr('Create new topic'),
			url('paper/post/' . $topicInfo->info->type)
		);
	}
	user_menu(
		'qrcode',
		'<i class="icon -material">qr_code</i>',
		url('qrcode/gen', ['url' => url('paper/' . $tpid)])
	);

	// Process module init
	if ($topicInfo->info->type) {
		\R::on(
			$topicInfo->info->module . '.paper.view.init',
			$self,
			$topicInfo,
			$para,
			$body
		);
	}

	// Start view content

	\R::model('reaction.add', $tpid, 'TOPIC.VIEW');

	if (
		!in_array($topicInfo->info->type, [
			'page',
			'ibuy',
			'project',
			'project-dev'
		])
	) {
		$ret .=
			'<nav class="nav -page -sg-text-right -no-print">'
			. \R::page('paper.like.status', null, $tpid)
			. '</nav>';
	}

	++$topicInfo->info->view;

	// The Open Graph Protocol
	$opengraph = (object) [];
	$opengraph->title = $topicInfo->title;
	$opengraph->type = 'website';
	$opengraph->url = is_home() ? url() : url('paper/' . $tpid);
	if (!empty($topicInfo->photo->items[0]->_url)) {
		$opengraph->image =
			$_SERVER['REQUEST_SCHEME'] . ':' . $topicInfo->photo->items[0]->_url;
	}
	$opengraph->description = sg_summary_text($topicInfo->body ?? '');
	\SG::add_opengraph($opengraph);

	if ($topicInfo->uid && $topicInfo->info->owner_status != 'enable') {
		$body->status .= message('error', 'This owner was block');
	}

	event_tricker('paper.view.start', $self, $topicInfo, $para);

	if ($topicInfo->info->module) {
		\R::manifest($topicInfo->info->module);
	}

	// Prepare paper content
	$body = object_merge(
		$body,
		\R::view('paper.content.prepare', $topicInfo, $para)
	);

	// do external view from module
	if ($topicInfo->info->module) {
		// do external view from file on.module.paper.view
		$onViewResult = \R::on(
			$topicInfo->info->module . '.paper.view',
			$self,
			$topicInfo,
			$para,
			$body
		);
	} elseif (
		function_exists('module2classname') &&
		module_exists($topicInfo->info->module, '__view')
	) {
		call_user_func(
			[module2classname($topicInfo->info->module), '__view'],
			$self,
			$topicInfo,
			$para,
			$body
		);
	}

	// set user menu to theme
	if ($self->theme->option->ribbon) {
		$self->theme->navigator = user_menu();
	}

	if ($topicInfo->archived) {
		unset($body->comment_form);
	}
	foreach ($body as $str) {
		if (is_string($str)) {
			$ret .= $str;
		}
	}

	// do eventricker paper.view.complete
	event_tricker('paper.view.complete', $self, $topicInfo, $para);

	unset($self->theme->body);

	//$ret .= print_o($topicInfo,'$topicInfo');
	// debugMsg($self,'$self');

	return $ret;
}
