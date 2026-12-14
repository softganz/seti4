<?php
/**
 * Widget   :: Inline Project Action Widget
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2013-06-17
 * Modified :: 2026-12-14
 * Version  :: 4
 *
 * @param Argument list in many format
 *
 * @param Integer data-limit							Default = 5
 * @param String data-show-style					Value = ul					Default = ul
 * @param String sdata-how-readall				Format = text:url , 	Example show-readall=text:url
 * @param String data-show-dateformat			Value = d-m-Y H:i		Default = config date format
 * @param Integer data-show-photo-width		Default = 100
 * @param Integer data-show-photo-height	Default = 80
 *
 * @return String $ret
 * @uses widget::content(['para1=value1'[,[para2=value2][para3,value3]...)
 * @example <div class="widget project" data-limit="20" data-header="Project Activities" data-footer="By SoftGanz"></div>
 */

use Softganz\DB;
use Softganz\SetDataModel;

function widget_project() {
	$para = para(
		func_get_args(),
		'data-limit=5',
		'data-show-style=ul',
		'data-show-photo-width=100',
		'data-show-photo-height=80'
	);
	$dateformat = \SG\getFirst(
		$para->{'data-show-dateformat'},
		cfg('dateformat')
	);

	$projectId = \SG\getFirst(
		$para->{'data-projectId'},
		$para->{'data-projectid'}
	);
	$projectSet = \SG\getFirst($para->{'data-set'});

	try {
		$dbs = \DB::select(
			'SELECT
			action.`trid`, action.`calid`, action.`tpid`
			, p.`projectset`, t.`title`
			, c.`title` `actionTitle`
			, action.`gallery`
			, action.`outputOutcome`, action.`actionDetail`
			, action.`created`
			, GROUP_CONCAT(DISTINCT f.`file`) photos
			FROM (
				SELECT tr.*
					, tr.`text4` `outputOutcome`, tr.`text2` `actionDetail`
				FROM %project_tr% tr
					LEFT JOIN %topic% t ON t.`tpid` = tr.`tpid`
				%WHERE%
				ORDER BY tr.`trid` DESC
				::LIMIT::
			) `action`
				LEFT JOIN %topic% t ON t.`tpid` = action.`tpid`
				LEFT JOIN %project% p ON p.`tpid` = t.`tpid`
				LEFT JOIN %calendar% c ON c.`tpid` = action.`tpid` AND c.`id` = action.`calid`
				LEFT JOIN %topic_files% f ON f.`tpid` = action.`tpid`
					AND f.`gallery` = action.`gallery` AND f.`type` = "photo"
					AND (f.`tagname` IS NULL OR f.`tagname` LIKE "project,action")
			GROUP BY `trid`
			ORDER BY `trid` DESC',
			where: [
				['tr.`formid` = "activity" AND tr.`part` IN ("owner","trainer")'],
				[
					't.`status` IN ( :status )',
					':status' => new SetDataModel([_PUBLISH, _LOCK])
				],
				$projectId
					? [
						'tr.`tpid` IN ( :projectId )',
						':projectId' => new SetDataModel($projectId)
					]
					: null,
				$projectSet
					? [
						't.`parent` IN ( :projectset )',
						':projectset' => new SetDataModel($projectSet)
					]
					: null
			],
			var: [
				'::LIMIT::' => 'LIMIT ' . $para->{"data-limit"}
			]
		);
	} catch (\Exception $exception) {
		return ['', $para];
	}

	if (empty($dbs->count)) {
		return ['', $para];
	}

	$tagName = $para->{'data-show-style'};

	$cardUi = new Ui([
		'tagName' => $tagName,
		'class' =>
			'ui-card topic-list'
			. ($para->{'data-class'} ? ' ' . $para->{'data-class'} : ''),
		'children' => array_map(function ($rs) {
			[$photo] = explode(',', $rs->photos);
			$linkUrl = url('project/' . $rs->tpid . '/info.action.view/' . $rs->trid);
			$linkTitle = htmlspecialchars($rs->title);

			return [
				'text' =>
					($photo
						? '<a href="'
							. $linkUrl
							. '" title="'
							. $linkTitle
							. '"><img class="photo" src="'
							. cfg('paper.upload.photo.url')
							. $photo
							. '" width="'
							. $para->{"data-show-photo-width"}
							. '" height="'
							. $para->{"data-show-photo-height"}
							. '" alt="'
							. $linkTitle
							. '" /></a>'
						: '')
					. '<h3><a href="'
					. $linkUrl
					. '" title="'
					. $linkTitle
					. '">'
					. $rs->title
					. '</a></h3>'
					. '<span class="summary">'
					. ($rs->actionTitle
						? '<span class="-subtitle">' . $rs->actionTitle . ' : </span>'
						: '')
					. '<span class="-output">'
					. trim(
						strip_tags(
							sg_text2html(
								$rs->outputOutcome ? $rs->outputOutcome : $rs->actionDetail
							)
						)
					)
					. '</span>'
					. '<span class="timestamp">@'
					. sg_date($rs->created, 'd ดด ปป H:i')
					. '</span>'
					. _NL,
				'options' => [
					'class' =>
						'sg-action'
						. ($para->{'data-item-class'}
							? ' ' . $para->{'data-item-class'}
							: ''),
					'href' => $linkUrl
				]
			];
		}, $dbs->items) // children
	]);

	$ret .= $cardUi->build() . _NL;

	if ($para->{'show-readall'}) {
		[$readalltext, $readallurl] = explode(':', $para->{'show-readall'});
		$ret .=
			'<p class="readall"><a href="'
			. url($readallurl)
			. '">'
			. $readalltext
			. '</a></p>';
	}
	if ($para->{'data-footer'}) {
		$ret .= $para->{'data-footer'} . _NL;
	}
	return [$ret, $para];
}
?>
