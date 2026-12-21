/*
 * iBuy Admin Dashboard :: Google Charts (lazy load)
 * Draws the dashboard line/donut charts when the fragment is inserted
 * into the DOM (initial PageLoader load, Refresh, or direct page view).
 * Ibuy     :: Admin Sidebar Widget
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-10
 * Modified :: 2026-12-10
 * Version  :: 1
 */

(function () {
	'use strict';

	var LOADER_URL = 'https://www.gstatic.com/charts/loader.js';
	var loading = null;
	console.log('LOAD CHART');
	function loadGoogleCharts() {
		if (window.google && google.charts && google.charts.load) {
			return Promise.resolve();
		}
		if (!loading) {
			loading = new Promise(function (resolve, reject) {
				var script = document.createElement('script');
				script.src = LOADER_URL;
				script.onload = resolve;
				script.onerror = reject;
				document.head.appendChild(script);
			});
		}
		return loading;
	}

	function drawDashboardCharts(root) {
		var charts = (root || document).querySelectorAll(
			'.ibuy-dashboard-chart[data-chart]',
		);
		if (!charts.length) return;

		loadGoogleCharts()
			.then(function () {
				google.charts.load('current', { packages: ['corechart'] });
				google.charts.setOnLoadCallback(function () {
					charts.forEach(function (el) {
						if (el.dataset.chartDrawn) return;
						var payload;
						try {
							payload = JSON.parse(
								decodeURIComponent(escape(atob(el.dataset.chartData || ''))),
							);
						} catch (e) {
							return;
						}
						var data = google.visualization.arrayToDataTable(
							[payload.columns || []].concat(payload.rows || []),
						);
						var options = {
							colors: payload.colors || [],
							legend: { position: 'bottom' },
							height: 320,
						};
						var chart;
						if (el.dataset.chart === 'donut') {
							chart = new google.visualization.PieChart(el);
							options.pieHole = 0.4;
							options.pieSliceText = 'percentage';
						} else {
							chart = new google.visualization.LineChart(el);
							options.curveType = 'function';
							options.vAxis = { minValue: 0 };
						}
						chart.draw(data, options);
						el.dataset.chartDrawn = '1';
					});
				});
			})
			.catch(function () {
				/* Charts are decorative; cards above remain usable. */
			});
	}

	function init() {
		drawDashboardCharts(document);
		if (window.MutationObserver) {
			var observer = new MutationObserver(function (mutations) {
				mutations.forEach(function (mutation) {
					mutation.addedNodes.forEach(function (node) {
						if (node.nodeType === 1) drawDashboardCharts(node);
					});
				});
			});
			observer.observe(document.body, { childList: true, subtree: true });
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
