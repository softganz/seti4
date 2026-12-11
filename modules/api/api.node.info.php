<?php
/**
 * Node     :: Node Info API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2023-07-26
 * Modified :: 2026-12-11
 * Version  :: 4
 *
 * @param int $nodeId
 * @param string $action
 * @param int $tranId
 *
 * @uses api/node/info/{nodeId}/{action}[/{tranId}]
 */

use Softganz\DB;

class NodeInfoApi extends PageApi {
	public $nodeId;
	public $tranId;

	function __construct($nodeId = null, $action = null, $tranId = null) {
		parent::__construct([
			'action' => $action,
			'tranId' => $tranId,
			'nodeInfo' => ($nodeInfo = is_numeric($nodeId)
				? \NodeModel::get($nodeId)
				: null),
			'nodeId' => $nodeInfo->nodeId
		]);
	}

	function build() {
		if (empty($this->nodeId)) {
			return error(_HTTP_ERROR_NOT_FOUND, 'PROCESS ERROR');
		}
		// if (!$this->right->access) return error(_HTTP_ERROR_NOT_ALLOWED, 'Access Denied');
		// if (!$this->right->edit) return error(_HTTP_ERROR_FORBIDDEN, 'Access Denied');

		return parent::build();
	}

	function bookmark() {
		$bookmarkLabel = $this->tranId;
		if (!i()->ok) {
			return error(_HTTP_ERROR_FORBIDDEN, 'Access Denied');
		}
		if (empty($bookmarkLabel)) {
			return error(_HTTP_ERROR_NOT_ACCEPTABLE, 'ไม่มีข้อมูลประเภท Bookmark');
		}
		R::model(
			'reaction.add',
			$this->nodeId,
			$bookmarkLabel,
			'{addType: "toggle"}'
		);
		return apiSuccess('บันทึกเรียบร้อย');
		// return \ReactionModel::get(['id' => $this->nodeId, 'bookmark' => $bookmarkLabel]);
	}

	function like() {
		$likeLabel = $this->tranId;
		if (!i()->ok) {
			return error(_HTTP_ERROR_FORBIDDEN, 'Access Denied');
		}
		if (empty($this->tranId)) {
			return error(_HTTP_ERROR_NOT_ACCEPTABLE, 'ไม่มีข้อมูลประเภท Like');
		}

		$result = R::model(
			'reaction.add',
			$this->nodeId,
			$likeLabel,
			'{addType: "toggle", count: "topic:liketimes"}'
		);

		$likeTimes = \DB::select(
			'SELECT `likeTimes` FROM %topic% WHERE `tpid` = :nodeId LIMIT 1',
			var: [':nodeId' => $this->nodeId]
		)->valueOf('likeTimes');

		return apiSuccess([
			'likeTimes' => (int) $likeTimes
		]);
	}

	function reviewSave() {
		$getRating = SG\getFirstInt(post('rate'));
		if (!i()->ok) {
			return error(_HTTP_ERROR_FORBIDDEN, 'Access Denied');
		}

		if (empty($getRating)) {
			return error(_HTTP_ERROR_NOT_ACCEPTABLE, 'ไม่มีข้อมูลการให้คะแนน');
		}

		if ($this->nodeInfo->info->ratetimes) {
			$reviewInfo = DB::select([
				'SELECT * FROM %topic_comments% WHERE `tpid` = :tpid AND `uid` = :uid AND `subject` = "REVIEW" LIMIT 1',
				'var' => [':tpid' => $this->nodeId, ':uid' => i()->uid]
			]);

			$currentRating =
				$this->nodeInfo->info->rating * $this->nodeInfo->info->ratetimes;
			$currentTimes = $this->nodeInfo->info->ratetimes;
			if ($reviewInfo->_num_rows) {
				$currentRating -= $reviewInfo->giverating;
				$currentTimes--;
			}
			$rateTimes = $currentTimes + 1;
			$newRating = round(($currentRating + $getRating) / $rateTimes, 1);
		} else {
			$newRating = $getRating;
			$rateTimes = 1;
		}

		DB::query([
			'UPDATE %topic% SET `rating` = :rating, `ratetimes` = :ratetimes WHERE `tpid` = :tpid LIMIT 1',
			'var' => [
				':tpid' => $this->nodeId,
				':rating' => $newRating,
				':ratetimes' => $rateTimes
			]
		]);
		// debugMsg(R('query'));

		$data = (object) [
			'cid' => post('cid') ? post('cid') : null,
			'tpid' => $this->nodeId,
			'uid' => i()->uid,
			'giverating' => $getRating,
			'status' => _PUBLISH,
			'subject' => 'REVIEW',
			'comment' => post('msg') ? post('msg') : '',
			'thread' => $this->nodeInfo->title,
			'name' => i()->name,
			'ip' => ip2long(getenv('REMOTE_ADDR'))
		];

		DB::query([
			'INSERT INTO %topic_comments%
			(`cid`, `tpid`, `uid`, `status`, `giverating`, `subject`, `comment`, `thread`, `name`, `ip`)
			VALUES
			(:cid, :tpid, :uid, :status, :giverating, :subject, :comment, :thread, :name, :ip)
			ON DUPLICATE KEY UPDATE
			`giverating` = :giverating
			, `comment` = :comment',
			'var' => $data
		]);
		// debugMsg(R('query'));
		return apiSuccess('บันทึกเรียบร้อย');
	}
}
?>
