<?php
/**
 * System   :: Save New Issue
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2022-10-14
 * Modified :: 2026-12-08
 * Version  :: 6
 *
 * @uses system/issue/new
 *	Example call:
 * http://localhost/seti/softganz.com/system/issue/new?file=/Users/httpdocs/cms/seti4.00/modules/project/info/page.project.info.view.php&line=32&date=2022-10-14%2008:52:34user=&url=http://localhost/hsmi/localfund.com/project/141880&type=Test%20Log
 */

declare(strict_types=1);

namespace System;

class SystemIssueNew extends \Page {
	public ?string $reportUrl = null;
	public ?string $host = null;
	public ?string $path = null;
	public ?string $query = null;
	public ?int $issueType = null;
	public ?string $file = null;
	public ?int $line = null;
	public ?string $reportDate = null;
	public ?int $reportUser = null;
	public ?string $reportBy = null;
	public ?string $referer = null;
	public ?string $agent = null;
	public ?string $description = null;

	function __construct() {
		// $post = json_decode(post());
		$reportUrl = \Request::all('url');
		[$scheme, $host] = $hosts = parse_url($reportUrl);

		parent::__construct([
			'reportUrl' => $reportUrl,
			'host' => urldecode($hosts['scheme'] . '://' . $hosts['host']),
			'path' => urldecode($hosts['path'] ?? ''),
			'query' => urldecode($hosts['query'] ?? ''),
			'issueType' => \Request::all('type', 'int'),
			'file' => \Request::all('file'),
			'line' => \Request::all('line', 'int'),
			'reportDate' => \Request::all('date'),
			'reportUser' => \Request::all('user', 'int'),
			'reportBy' => \Request::all('name'),
			'referer' => \Request::all('referer'),
			'agent' => \Request::all('agent'),
			'description' => \Request::all('description'),
			'data' => \Request::all('data', null, '{}')
		]);
	}

	function build() {
		$insertId = \DB::query(
			'INSERT INTO %system_issue%
			(
				`host`
				, `path`
				, `query`
				, `file`
				, `line`
				, `issueType`
				, `reportDate`
				, `reportUser`
				, `reportBy`
				, `referer`
				, `agent`
				, `description`
				, `data`
				, `created`
			)
			VALUES
			(
				:host
				, :path
				, :query
				, :file
				, :line
				, :issueType
				, :reportDate
				, :reportUser
				, :reportBy
				, :referer
				, :agent
				, :description
				, :data
				, :created
			)',
			var: [
				':host' => $this->host,
				':path' => $this->path,
				':query' => $this->query,
				':issueType' => $this->issueType,
				':file' => $this->file,
				':line' => $this->line,
				':reportDate' => $this->reportDate,
				':reportUser' => $this->reportUser,
				':reportBy' => $this->reportBy,
				':referer' => $this->referer,
				':agent' => $this->agent,
				':description' => $this->description,
				':data' => $this->data,
				':created' => date('U')
			]
		)->insertId();

		// debugMsg(R('query'));
		// debugMsg($this, '$this');

		return [
			'issueId' => $insertId,
			'url' => $this->reportUrl
			// 'post' => post(),
			// 'this'=> $this,
			// 'query' => '<pre>'.R('query').'</pre>'
		];
	}
}
?>
