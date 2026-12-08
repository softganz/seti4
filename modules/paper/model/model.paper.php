<?php
/**
 * Paper    :: Paper Model
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2007-11-21
 * Modified :: 2026-12-08
 * Version  :: 17
 *
 * @uses import('model:paper.php');
 * @uses new PaperModel([])
 * @uses PaperModel::function()
 */

namespace Paper\Model;

class PaperModel extends \NodeModel {

	/**
	 * Get node by conditions
	 *
	 * @param array $conditions
	 * @return ?object
	 */
	public static function get($conditions): ?object {
		$defaults = (object) ['debug' => false, 'data' => 'info,all', 'initTemplate' => false];
		$options = sg_json_decode('', $defaults);
		$debug = $options->debug;
		$archived = false;

		$result = (Object) [];
		if (is_object($conditions)) ;
		else if (is_array($conditions)) $conditions = (object)$conditions;
		else {
			$tpid = $conditions;
			$conditions = (Object)[
				'RIGHT' => 0,
				'RIGHTBIN' => '',
			];
			$conditions->tpid = $tpid;
		}

		$conditions = (object) array_merge(
			[
				'tpid' => null,
				'revid' => null,
			],
			(array) $conditions
		);

		$tpid = $conditions->tpid;

		$rs = \DB::select(
			$stmt = 'SELECT
				  t.`tpid` `nodeId`
				, t.*
				, ty.`name` `type_name`
				, ty.`module`
				, ty.`description` `type_description`
				, u.`username` as `username`
				, u.`name` as `owner`
				, u.`status` `owner_status`
				, r.`format`
				, r.`body`
				, r.`property`
				, r.`email`
				, r.`homepage`
				, r.`redirect`
			FROM %topic% t
				LEFT JOIN %topic_revisions% r ON r.`revid` = t.`revid`
				LEFT JOIN %users% u ON t.`uid` = u.`uid`
			LEFT JOIN %topic_types% ty ON ty.`type` = t.`type`
			%WHERE%
			LIMIT 1',
			where: [
				['t.`tpid` = :tpid', ':tpid' => $conditions->tpid],
			],
			var: [
				':revid' => \SG\getFirst($conditions->revid, 't.revid')
			]
		);

		if (empty($rs->nodeId) && \DB::tableExists('%archive_topic%')) {
			$stmt = preg_replace(
				['#%topic%#s', '#%topic_revisions%#s'],
				['%archive_topic%', '%archive_topic_revisions%'],
				$stmt
			);
			$rs = \DB::select(
				$stmt,
				where: [
					['t.`tpid` = :tpid', ':tpid' => $conditions->tpid],
				],
				var: [
					':revid' => \SG\getFirst($conditions->revid, 't.revid')
				]
			);
			if ($rs->nodeId) $archived = true;
		}

		if (empty($rs->nodeId)) return NULL;

		if ($rs->orgid && $options->initTemplate) \R::module('org.template', $rs->orgid);

		$result->nodeId = $rs->nodeId;
		$result->tpid = $rs->tpid;
		$result->orgid = $rs->orgid;
		$result->title = $rs->title;
		$result->uid = $rs->uid;
		$result->RIGHT = NULL;
		$result->RIGHTBIN = NULL;
		$result->archived = $archived;
		$result->info = $rs;
		$result->membership = NULL;
		$result->officers = NULL;
		$result->right = $right = (Object) [
			'admin' => false,
			'owner' => false,
			'edit' => false,
			'editBackend' => is_admin(),
			'editCss' => is_admin(),
			'editScript' => is_admin(),
			'editData' => is_admin(),
			'isAdmin' => false,
			'isOwner' => false,
			'isTrainer' => false,
			'isEdit' => false,
			'isEditDetail' => false,
			'isRight' => false,
		];
		$result->options = NULL;
		$result->is = NULL;


		// Check no post comment on topic was created more than comment.close.day
		if (cfg('comment.close.day')) {
			$dateclose = date('Y-m-d H:i:s',mktime(0,0,0,date('m'),date('d') - cfg('comment.close.day'),date('Y')));
			if ($result->info->created < $dateclose) {
				$result->info->comment = _COMMENT_READ;
			}
		}


		if ($result->info->uid) $result->membership[$result->info->uid] = 'OWNER';

		foreach (\DB::select(
			'SELECT `uid`, UPPER(`membership`) `membership` FROM %topic_user% WHERE `tpid` = :tpid',
			var: [':tpid' => $tpid]
		)->items as $item) {
			$result->membership[$item->uid] = $item->membership;
		}

		if ($result->orgid && \DB::tableExists('%org_officer%')) {
			foreach (\DB::select(
				'SELECT `uid`, `membership` FROM %org_officer% WHERE `orgId` = :orgId',
				var: [':orgId' => $result->orgid]
			)->items as $item) {
				$result->officers[$item->uid] = strtoupper($item->membership);
			}
		}

		$right->admin = $right->isAdmin = user_access('administer papers,administer contents');
		$right->owner = $right->isOwner = i()->ok && ($result->info->uid == i()->uid || in_array($result->membership[i()->uid] ?? null, ['OWNER']));

		if ($right->isAdmin) $result->membership[i()->uid] = 'ADMIN';

		$result->info->membershipType = i()->ok ? ($result->membership[i()->uid] ?? null) : null;
		$result->info->orgMemberShipType = i()->ok && $result->orgid ? \DB::select(
			'SELECT `membership` FROM %org_officer% WHERE `orgId` = :orgId AND `uid` = :userId LIMIT 1',
			var: [':orgId' => $result->orgid, ':userId' => i()->uid]
		)->valueOf('membership') : null;

		$right->edit = $right->isEdit = $right->isAdmin
			|| $right->isOwner
			|| in_array($result->info->membershipType ?? null, ['ADMIN','MANAGER','TRAINER','OWNER'])
			|| in_array($result->info->orgMembershipType ?? null, ['ADMIN','MANAGER','TRAINER','OFFICER']);

		if ($right->isAdmin) $result->RIGHT = $result->RIGHT | _IS_ADMIN;
		if ($right->isOwner) $result->RIGHT = $result->RIGHT | _IS_OWNER;
		if ($right->isTrainer) $result->RIGHT = $result->RIGHT | _IS_TRAINER;
		if ($right->isRight) $result->RIGHT = $result->RIGHT | _IS_ACCESS;
		if ($right->isEdit) $result->RIGHT = $result->RIGHT | _IS_EDITABLE;
		if ($right->isEditDetail) $result->RIGHT = $result->RIGHT | _IS_EDITDETAIL;

		$result->RIGHTBIN = decbin($result->RIGHT ?? 0);

		if ($options->data == 'info') return $result;


		// Get tags of topic
		$result->tags = \DB::select(
			'SELECT
				tt.`tid`
				, tt.`vid`
				, t.`name`
				, t.`description`
				, v.`name` vocab_name
			FROM $TAG_TOPIC$ tt
				LEFT JOIN %tag% t ON t.`tid` = tt.`tid`
				LEFT JOIN %vocabulary% v ON tt.`vid` = v.`vid`
			WHERE tpid = :tpid',
			var: [
				':tpid' => $tpid,
				'$TAG_TOPIC$' => '%'.($archived ? 'archive_':'').'tag_topic%'
			],
			key: 'tid'
		)->items;


		// Get photos
		$result->photos = \DB::select(
			'SELECT *
			FROM $TOPIC_FILES$
			WHERE `tpid` = :tpid AND (`cid` = 0 OR `cid` IS NULL) AND `type` = "photo"
			ORDER BY fid',
			var: [
				':tpid' => $tpid,
				'$TOPIC_FILES$' => '%'.($archived ? 'archive_':'').'topic_files%'
			],
			key: 'fid'
		)->items;

		foreach ($result->photos as $key => $photo) {
			$result->photos[$key] = object_merge($result->photos[$key],\FileModel::photoProperty($photo->file, $photo->folder));
		}

		// Get docs
		$result->docs = \DB::select(
			'SELECT *
			FROM $TOPIC_FILES$
			WHERE `tpid` = :tpid AND (`cid` = 0 OR `cid` IS NULL) AND `type` = "doc"
			ORDER BY fid',
			var: [
				':tpid' => $tpid,
				'$TOPIC_FILES$' => '%'.($archived ? 'archive_':'').'topic_files%'
			],
			key: 'fid'
		)->items;

		foreach ($result->docs as $key => $doc) {
			$result->docs[$key] = object_merge($result->docs[$key],\FileModel::docProperty($doc->file, $doc->folder));
		}

		// Get Videos
		if (cfg('topic.video.allow')) {
			$result->video = \DB::select(
				'SELECT f.*, u.`username`
				FROM %topic_files% f
					LEFT JOIN %users% u ON u.`uid` = f.`uid`
				WHERE tpid = :tpid AND type = "movie"
				LIMIT 1',
				var: [':tpid' => $tpid]
			);
			if ($result->video->file) {
				if (preg_match('/^http\:\/\//',$result->video->file)) {
					$result->video->_url = $result->video->file;
					$result->video->_location = NULL;
				} else {
					//$result->video->_url=cfg('domain').cfg('upload.url').$result->video->username.'/'.$result->video->file;
					$result->video->_url = cfg('upload.url').$result->video->username.'/'.$result->video->file;
					$result->video->_location = sg_user_folder($result->info->username).$result->video->file;
				}
			}
		}


		// Set topic property
		$result->property = sg_json_decode($result->info->property, cfg('topic.property'));

		//debugMsg($result->info->property);

		// Update old property to json
		if (substr($result->info->property ?? '',0,1) == 'O') {
			\DB::query(
				'UPDATE %topic_revisions% SET `property` = :property WHERE `tpid` = :tpid AND `revid` = :revid LIMIT 1',
				var: [
					':tpid' => $tpid,
					':revid' => $result->info->revid,
					':property' => sg_json_encode(unserialize($result->info->property))
				]
			);
		}

		if (module_install('poll')) {
			$poll = \DB::select(
				'SELECT * FROM %poll% WHERE `tpid` = :tpid LIMIT 1',
				var: [':tpid' => $tpid]
			);
			if ($poll->_num_rows) {
				$result->poll = $poll->items;
				foreach (\DB::select(
					'SELECT * FROM %poll_choice% WHERE `tpid` = :tpid ORDER BY `choice` ASC',
					var: [':tpid' => $tpid]
				)->items as $pollrs) {
					$result->poll->{$pollrs->choice} = $pollrs;
				}
			}
		}

		return $result;
	}

	/**
	 * Delete paper
	 *
	 * @param int $tpid
	 * @return void
	 */
	public static function delete($tpid) {
		$result = (Object) [
			'complete' => false,
			'error' => false,
			'process' => ['PaperModel::delete request'],
		];

		if (empty($tpid)) {
			$result->error = 'Empty topic';
			return $result;
		}

		// if set to true , simulate sql (not insert ) and show sql command
		$simulate = debug('simulate');

		// Delete paper topic
		$result->process[] = 'Delete paper topic';
		\DB::query(
			'DELETE FROM %topic% WHERE `tpid` = :tpid LIMIT 1',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete paper revision
		$result->process[] = 'Delete paper revision';
		\DB::query(
			'DELETE FROM %topic_revisions% WHERE `tpid` = :tpid LIMIT 1',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete topic user
		$result->process[] = 'Delete Topic User';
		\DB::query(
			'DELETE FROM %topic_user% WHERE `tpid` = :tpid',
			var: [':tpid' => $tpid]
		);
		$result->process[]=R('query');

		// Delete tag topic
		$result->process[] = 'Delete Tag Topic';
		\DB::query(
			'DELETE FROM %tag_topic% WHERE `tpid` = :tpid',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete all child/parent of topic
		$result->process[] = 'Delete Topic Parent';
		\DB::query(
			'DELETE FROM %topic_parent% WHERE `tpid` = :tpid OR `parent` = :tpid',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete topic property
		$result->process[]='Delete topic property';
		\DB::query(
			'DELETE FROM %property% WHERE `module` = "paper" AND `propId` = :tpid',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete comment post
		$result->process[] = 'Delete comment';

		\DB::query(
			'DELETE FROM %topic_comments% WHERE tpid = :tpid',
			var: [':tpid' => $tpid]
		);
		$result->process[] = R('query');

		// Delete all files
		$topicFiles = \DB::select(
			'SELECT f.*, u.`username` FROM %topic_files% f LEFT JOIN %users% u ON u.`uid` = f.`uid` WHERE `tpid` = :tpid',
			var: [':tpid' => $tpid]
		);

		if ($topicFiles->items) {
			$result->process[] = 'Start delete all files';
			\DB::query(
				'DELETE FROM %topic_files% WHERE tpid = :tpid',
				var: [':tpid' => $tpid]
			);
			$result->process[] = R('query');

			foreach ($topicFiles->items as $file) {
				switch ($file->type) {
					case 'photo':
						$filename = cfg('folder.abs').cfg('upload_folder').'pics/'.$file->file;
						if (file_exists($filename) and is_file($filename)) {
							$is_photo_inused = \DB::select(
								'SELECT `fid` FROM %topic_files% WHERE `file` = :file AND `fid` != :fid LIMIT 1',
								var: [
									':file' => $file->file,
									':fid' => $file->fid
								]
							)->valueOf('fid');
							$result->process[] = R('query');

							if ($is_photo_inused) {
								$result->process[] = 'File <em>'.$file->_file.'</em> was used by other item';
							} else {
								$result->process[] = '<em>Delete file '.$filename.'</em>';
								if (!$simulate) unlink($filename);
							}
						}
						break;

					case 'doc':
						$filename = cfg('folder.abs').cfg('upload_folder').'forum/'.$file->file;
						$result->process[]= '<em>Delete document '.$filename.'</em>';
						if (!$simulate && file_exists($filename) && is_file($filename)) unlink($filename);
						break;

					case 'audio':
					case 'movie':
						$movieLocation = sg_user_folder($file->username).$file->file;

						if ($movieLocation && file_exists($movieLocation) && is_file($movieLocation)) {
							if (!$simulate) unlink($movieLocation);
							$result->process[]='<em>Delete video file '.$movieLocation.'</em>';
						}
						break;

					default:
						$result->process[] = 'Invalid file type "'.$file->type.'" of '.$file->file;
				}
			}
		}

		// Save delete log
		\LogModel::save([
			'module' => 'paper',
			'keyword' => 'Paper delete',
			'message' => 'Paper/'.$tpid.' was delete'
		]);

		// delete was complete
		$result->complete = true;
		$result->process[] = 'PaperModel::delete completed';
		return $result;
	}

	/**
	 * Update Create archive
	 *
	 * @return void
	 */
	public static function createArchive() {
		/*
		SELECT tpid,created  FROM `sgz_topic` WHERE DATE_FORMAT(`created`,"%Y-%m-%d")<"2008-07-01" ORDER BY created DESC LIMIT 1

		DELETE FROM `sgz_topic` WHERE tpid<=10845;
		DELETE FROM `sgz_tag_topic` WHERE tpid<=10845;
		DELETE FROM `sgz_topic_revisions` WHERE tpid<=10845;
		DELETE FROM `sgz_topic_comments` WHERE tpid<=10845;
		DELETE FROM `sgz_topic_files` WHERE tpid<=10845;

		DELETE FROM `sgz_archive_topic` WHERE tpid>10845;
		DELETE FROM `sgz_archive_tag_topic` WHERE tpid>10845;
		DELETE FROM `sgz_archive_topic_revisions` WHERE tpid>10845;
		DELETE FROM `sgz_archive_topic_comments` WHERE tpid>10845;
		DELETE FROM `sgz_archive_topic_files` WHERE tpid>10845;
		*/
	}

	/**
	 * Update info
	 *
	 * @param object $topicInfo
	 * @param object $data
	 * @return void
	 */
	public static function updateInfo($topicInfo, $data) {
		$simulate = debug('simulate');

		$result = (Object) [
			'title' => 'R::paper.info.update '.($simulate?'<strong>simulation</strong> ':'').'request',
			'process' => [],
			'query' => [],
			'data' => NULL,
		];

		// Update detail in revision
		if ($data->detail) {
			$result->process[] = 'Update detail';

			if (is_array($data->detail)) $data->detail = (Object) $data->detail;
			$data->detail->uid = i()->uid;
			$data->detail->timestamp = 'func.NOW()';
			$topic_options = cfg('topic_options_'.$topicInfo->info->type);
			$cols = '`'.implode('`,`',array_keys(\mydb::columns('topic_revisions'))).'`';
			$cols = str_replace('`revid`','NULL',$cols);

			if ($topic_options->revision) {
				\mydb::query('INSERT INTO %topic_revisions% SELECT '.$cols.' FROM %topic_revisions% WHERE revid='.$topicInfo->info->revid.' LIMIT 1',$simulate);
				$result->query[] = \R('query');

				$data->topic->revid = \mydb()->insert_id;
				\mydb::query(\mydb::create_update_cmd('%topic_revisions%',$data->detail,'revid='.$data->topic->revid),$data->detail);
				$result->query[] = \R('query');

			} else {
				$stmt = \mydb::create_update_cmd('%topic_revisions%',$data->detail,'tpid='.$topicInfo->tpid.' and revid='.$topicInfo->info->revid.' LIMIT 1');
				//$stmt='UPDATE %topic_revisions% SET `body`=:body, `property`=:property, `timestamp`=:timestamp, `uid`=:uid WHERE `tpid`=:tpid AND `revid`=:revid';
				\mydb::query($stmt,':tpid',$topicInfo->tpid,':revid',$topicInfo->info->revid,$data->detail);
				$result->query[] = \R('query');
			}
		}

		// Update topic
		if ($data->topic) {
			$result->process[] = 'Update topic';
			// check for clear sticky
			if ($data->clear_sticky && $data->topic['sticky'] && user_access('administer contents')) {
				$sticky = cfg('sticky');
				$result->process[] = 'Clear sticky of '.$sticky[$data->topic->sticky];
				\DB::query(
					$stmt = 'UPDATE %topic% SET sticky = 0 WHERE sticky = :sticky',
					var: [':sticky' => $data->topic['sticky']]
				);
				$result->query[] = \R('query');
			}

			//unset($data->topic->uid);
			$data->topic['changed'] = date('Y-m-d H:i:d');
			$stmt = \mydb::create_update_cmd('%topic%', $data->topic, 'tpid = '.$topicInfo->tpid.' LIMIT 1');
			\mydb::query($stmt,$simulate);
			$result->query[] = \R('query');
		}

		// Update photo
		if ($data->photoinfo) {
			$result->process[] = 'Update photo information';
			$stmt = \mydb::create_update_cmd('%topic_files%', $data->photoinfo, 'fid = :fid LIMIT 1');
			\mydb::query($stmt, $data->photoinfo);
			$result->query[] = \R('query');
		}

		$result->data = $data;

		if ($simulate) {
			return print_o($result,'$result');
		}

		return $result;
	}
} // end of class PaperModel
?>