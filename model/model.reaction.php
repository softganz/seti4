<?php
/**
 * Reaction :: Reaction Model
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2021-09-29
 * Modified :: 2026-12-11
 * Version  :: 5
 *
 * @uses new ReactionModel([])
 * @uses ReactionModel::function($conditions, $options)
 */

class ReactionModel {
	public static function get($conditions = [], $options = '{}') {
		$defaults = '{debug: false}';
		$options = \SG\json_decode($options, $defaults);
		$debug = $options->debug;

		if (is_string($conditions) && preg_match('/^{/', $conditions)) {
			$conditions = \SG\json_decode($conditions);
		} elseif (is_object($conditions)) {
			//
		} elseif (is_array($conditions)) {
			$conditions = (object) $conditions;
		} else {
			$conditions = (object) ['id' => $conditions];
		}

		if (!$conditions->id) {
			return null;
		}

		$result = \DB::select(
			'SELECT
			`tpid` `topicId`, `approve`
			, `rating`, `rateTimes`, `likeTimes`
			, `comment`, `view` `views`, `reply`
			FROM %topic%
			WHERE `tpid` = :topicId
			LIMIT 1',
			var: [':topicId' => $conditions->id]
		);

		if ($conditions->bookmark) {
			$result->bookmarks = \DB::select(
				'SELECT COUNT(*) `totals`
				FROM %reaction%
				WHERE `refid` = :topicId AND `action` = :action LIMIT 1',
				var: [
					':topicId' => $conditions->id,
					':action' => $conditions->bookmark
				]
			)->totals;
		}

		return $result;
	}

	public static function items($conditions, $options = '{}') {
		$defaults = '{debug: false}';
		$options = \SG\json_decode($options, $defaults);
		$debug = $options->debug;

		$result = null;

		if (is_string($conditions) && preg_match('/^{/', $conditions)) {
			$conditions = \SG\json_decode($conditions);
		} elseif (is_object($conditions)) {
			//
		} elseif (is_array($conditions)) {
			$conditions = (object) $conditions;
		} else {
			$conditions = (object) ['id' => $conditions];
		}

		$result = (object) ['count' => 0, 'items' => []];

		$result->items = \DB::select([
			'SELECT *, FROM_UNIXTIME(`dateact`, "%Y-%m-%d %H:%i:%s") `dateact`
			FROM %reaction% r
			%WHERE%',
			'%WHERE%' => [
				$conditions->id
					? ['r.`refid` = :refId', ':refId' => $conditions->id]
					: null,
				$conditions->userId
					? ['r.`uid` = :userId', ':userId' => $conditions->userId]
					: null,
				$conditions->action
					? ['r.`action` LIKE :action', ':action' => $conditions->action]
					: null
			]
		])->items;

		$result->count = count($result->items);

		return $result;
	}

	public static function add($refid, $action, $options = '{}') {
		$defaults =
			'{debug: false, updateView: true, addType: "insert", toggle: false, count: false}';
		$options = sg_json_decode($options, $defaults);
		$debug = $options->debug;

		$result = null;

		//debugMsg('refid = '.$refid.' , action = '.$action);
		// Add reaction to table reaction
		if (i()->ok) {
			$data = (object) [
				'refid' => $refid,
				'uid' => i()->uid,
				'action' => $action,
				'dateact' => date('U')
			];

			$stmt = 'INSERT INTO %reaction%
				(`refid`,`uid`,`action`,`dateact`)
				VALUES
				(:refid,:uid,:action,:dateact)';

			if ($options->addType == 'toggle') {
				$hasReaction = \DB::select(
					'SELECT `actid` FROM %reaction% WHERE `refid` = :refid AND `uid` = :uid AND `action` = :action LIMIT 1',
					var: [
						':refid' => $data->refid,
						':uid' => $data->uid,
						':action' => $data->action
					]
				)->valueOf('actid');
				//debugMsg($hasReaction. R('query'));
				if ($hasReaction) {
					\DB::query(
						'DELETE FROM %reaction% WHERE `actid` = :actid LIMIT 1',
						var: [':actid' => $hasReaction]
					);
					$result = false;
					//debugMsg(R('query'));
					$stmt = null;
				} else {
					$result = true;
				}
			}

			try {
				if ($stmt) {
					\DB::query($stmt, var: $data);
				}
			} catch (Exception $exception) {
				\DB::query(
					'CREATE TABLE %reaction% (
						`actid` int(11) NOT NULL AUTO_INCREMENT,
						`refid` int(11) NULL,
						`uid` int(11) NULL,
						`action` varchar(10) NULL,
						`dateact` bigint(20) NULL,
						PRIMARY KEY (`actid`),
						KEY `refid` (`refid`),
						KEY `uid` (`uid`),
						KEY `action` (`action`),
						KEY `dateact` (`dateact`)
					);'
				);
				// Requery add
				\DB::query($stmt, var: $data);
				$result = true;
			}

			if ($options->count == 'topic:liketimes') {
				\DB::query(
					'UPDATE %topic% SET `liketimes` = IF(`liketimes` >= 0, `liketimes` '
						. ($hasReaction ? '-' : '+')
						. ' 1, 0) WHERE `tpid` = :tpid LIMIT 1',
					var: [':tpid' => $refid]
				);
				//debugMsg(R('query'));
			} elseif ($options->count == 'msg:liketimes') {
				\DB::query(
					'UPDATE %msg% SET `liketimes` = IF(`liketimes` >= 0, `liketimes` '
						. ($hasReaction ? '-' : '+')
						. ' 1, 0) WHERE `msgid` = :msgid LIMIT 1',
					var: [':msgid' => $refid]
				);
				if ($debug) {
					debugMsg(R('query'));
				}
			}
		}

		// Update topic view count
		if ($action == 'TOPIC.VIEW' && $options->updateView) {
			\DB::query(
				'UPDATE %topic% SET `view` = `view` + 1, `last_view` = :last_view WHERE `tpid` = :tpid LIMIT 1',
				var: [
					':tpid' => $refid,
					':last_view' => date('Y-m-d H:i:s')
				]
			);
		}
		return $result;
	}

	public static function user($topicId, $userId = null) {
		$userId = \SG\getFirst($userId, i()->uid);
		if (empty($userId)) {
			return null;
		}
		return \DB::select(
			'SELECT DISTINCT
			  `refid`, `action`
			FROM %reaction%
			WHERE `refid` = :topicId AND `uid` = :userId',
			var: [':topicId' => $topicId, ':userId' => $userId],
			key: 'refid',
			value: 'action'
		)->items;
	}
}
?>
