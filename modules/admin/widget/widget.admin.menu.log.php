<?php
/**
 * Admin    :: Log Menu
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2016-11-08
 * Modified :: 2026-10-19
 * Version  :: 6
 *
 * @uses new AdminMenuLogWidget()
 */

namespace Admin\Widgets;

class AdminMenuLogWidget extends \Widget {
	function build() {
		return new \Column(
			children: [
				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/user/ban..list'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Ban List',
						subTitle: 'View IP ban list.',
						leading: new \Icon('block'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/user/ban..list'),
							text: 'Ban List',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/cache'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Cache Viewer',
						subTitle: 'View cache log.',
						leading: new \Icon('cached'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/cache'),
							text: 'Cache Viewer',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/clear'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Clear Log',
						subTitle: 'Clear old log.',
						leading: new \Icon('delete_history'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/clear'),
							text: 'Clear Log',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/partition'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Log Partition',
						subTitle: 'Manage log partition.',
						leading: new \Icon('splitscreen_bottom'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/partition'),
							text: 'Log Partition',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Log Analysis',
						subTitle: 'Log analysis.',
						leading: new \Icon('analytics'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis'),
							text: 'Log Analysis',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/counter/count'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Log Counter Count',
						subTitle: 'Log counter couter by minute',
						leading: new \Icon('counter_1'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/counter/count'),
							text: 'Log Counter Count',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/rate/access'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Rate Limit For Access',
						subTitle: 'List of rate limit for access',
						leading: new \Icon('lock_clock'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/rate/access'),
							text: 'More Information',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('admin/log/rate/signin'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Rate Limit For User Sign In',
						subTitle: 'List of rate limit for user sign in',
						leading: new \Icon('lock_clock'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('admin/log/rate/signin'),
							text: 'More Information',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('stats'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Web Statistics',
						leading: new \Icon('bar_chart'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('stats'),
							text: 'Web Statistics',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						),
						subTitle: 'Show web statistics'
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis..logs'),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Recent log entries',
						subTitle: 'View recent log entries.',
						leading: new \Icon('format_list_bulleted'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis..logs'),
							text: 'Recent log entries',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis..logs', [
						'keyword' => 'access denied'
					]),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Last "access denied" errors',
						subTitle: 'Last of "Access denied" url address',
						leading: new \Icon('format_list_bulleted'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis..logs', [
								'keyword' => 'access denied'
							]),
							text: 'View access denied',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis..logs', [
						'keyword' => 'page not found'
					]),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Last "page not found" errors',
						subTitle: 'Last of error "Page not found" url address',
						leading: new \Icon('format_list_bulleted'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis..logs', [
								'keyword' => 'page not found'
							]),
							text: 'Last "page not found" errors',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis..logs', [
						'keyword' => 'access denied'
					]),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Top "access denied" errors',
						subTitle: 'Top of Access denied url address',
						leading: new \Icon('format_list_bulleted'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis..logs', [
								'keyword' => 'access denied'
							]),
							text: 'Top "access denied" errors',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				), // Card

				new \Card(
					class: 'sg-action',
					href: \Url::link('watchdog/analysis..logs', [
						'keyword' => 'page not found'
					]),
					child: new \ListTile(
						crossAxisAlignment: 'start',
						title: 'Top "page not found" errors',
						subTitle: 'Top "page not found" errors',
						leading: new \Icon('format_list_bulleted'),
						trailing: new \Button(
							type: 'secondary',
							href: \Url::link('watchdog/analysis..logs', [
								'keyword' => 'page not found'
							]),
							text: 'Top "page not found" errors',
							icon: new \Icon('arrow_circle_right'),
							iconPosition: 'right'
						)
					)
				) // Card
			] // children
		);
	}
}
?>
