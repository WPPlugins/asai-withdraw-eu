/**
 * ASAI WithdrawEU — Live 14-Day Statutory Refund Countdown Ticker & Vault Controls.
 *
 * Uses textContent exclusively (zero innerHTML) and synchronizes against server UTC time.
 */
(function () {
	'use strict';

	var cfg = window.asaiWdAdmin || {};
	var clientBootSec = Math.floor(Date.now() / 1000);
	var serverNowSec = typeof cfg.serverNow === 'number' && cfg.serverNow > 0 ? cfg.serverNow : clientBootSec;
	var clockSkewSec = serverNowSec - clientBootSec;
	var impendingWindowSec = typeof cfg.impendingWindow === 'number' ? cfg.impendingWindow : 259200;

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function formatUtcClock(epochSec) {
		var d = new Date(epochSec * 1000);
		return (
			d.getUTCFullYear() +
			'-' +
			pad2(d.getUTCMonth() + 1) +
			'-' +
			pad2(d.getUTCDate()) +
			' ' +
			pad2(d.getUTCHours()) +
			':' +
			pad2(d.getUTCMinutes()) +
			':' +
			pad2(d.getUTCSeconds()) +
			' UTC'
		);
	}

	function applyTemplate(tpl, days, hours, mins, secs) {
		return String(tpl)
			.replace('{d}', String(days))
			.replace('{h}', pad2(hours))
			.replace('{m}', pad2(mins))
			.replace('{s}', pad2(secs));
	}

	function formatCountdown(diffSec) {
		var abs = Math.abs(diffSec);
		var days = Math.floor(abs / 86400);
		var hours = Math.floor((abs % 86400) / 3600);
		var mins = Math.floor((abs % 3600) / 60);
		var secs = abs % 60;

		if (diffSec < 0) {
			if (days > 0) {
				return {
					state: 'overdue',
					text: applyTemplate(cfg.tplOverdueDays || 'Overdue by {d}d {h}h {m}m {s}s', days, hours, mins, secs)
				};
			}
			return {
				state: 'overdue',
				text: applyTemplate(cfg.tplOverdueHours || 'Overdue by {h}h {m}m {s}s', 0, hours, mins, secs)
			};
		}

		if (diffSec <= impendingWindowSec) {
			if (days > 0) {
				return {
					state: 'impending',
					text: applyTemplate(cfg.tplImpendingDays || 'Impending: {d}d {h}h {m}m {s}s left', days, hours, mins, secs)
				};
			}
			return {
				state: 'impending',
				text: applyTemplate(cfg.tplDueToday || 'Due today: {h}h {m}m {s}s left', 0, hours, mins, secs)
			};
		}

		return {
			state: 'active',
			text: applyTemplate(cfg.tplActive || '{d}d {h}h {m}m {s}s left', days, hours, mins, secs)
		};
	}

	function tick() {
		var nowSec = Math.floor(Date.now() / 1000) + clockSkewSec;

		var utcClockEl = document.querySelector('[data-asai-live-utc]');
		if (utcClockEl) {
			utcClockEl.textContent = formatUtcClock(nowSec);
		}

		var pills = document.querySelectorAll('[data-asai-due-ts]');
		for (var i = 0; i < pills.length; i++) {
			var pill = pills[i];
			var dueTs = parseInt(pill.getAttribute('data-asai-due-ts') || '0', 10);
			if (!dueTs || dueTs <= 0) {
				continue;
			}
			var info = formatCountdown(dueTs - nowSec);
			var textEl = pill.querySelector('.asai-wd-cd-text');
			if (textEl) {
				textEl.textContent = info.text;
			}
			var prevState = pill.getAttribute('data-deadline-state');
			if (prevState !== info.state) {
				pill.setAttribute('data-deadline-state', info.state);
				pill.classList.remove('asai-wd-cd--active', 'asai-wd-cd--impending', 'asai-wd-cd--overdue');
				pill.classList.add('asai-wd-cd--' + info.state);
			}
		}
	}

	function initResolveToggles() {
		document.addEventListener('click', function (e) {
			var target = e.target && e.target.nodeType === 1
				? e.target
				: (e.target && e.target.parentElement ? e.target.parentElement : null);
			if (!target || typeof target.closest !== 'function') {
				return;
			}

			var openBtn = target.closest('[data-asai-resolve-open]');
			if (openBtn) {
				var openId = openBtn.getAttribute('data-asai-resolve-open');
				var box = openId ? document.getElementById(openId) : null;
				if (box) {
					box.hidden = !box.hidden;
					if (!box.hidden) {
						var input = box.querySelector('input[name="resolve_note"]');
						if (input) {
							input.focus();
						}
					}
				}
				return;
			}

			var closeBtn = target.closest('[data-asai-resolve-close]');
			if (closeBtn) {
				var closeId = closeBtn.getAttribute('data-asai-resolve-close');
				var closeBox = closeId ? document.getElementById(closeId) : null;
				if (closeBox) {
					closeBox.hidden = true;
				}
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initResolveToggles();
			tick();
			window.setInterval(tick, 1000);
		});
	} else {
		initResolveToggles();
		tick();
		window.setInterval(tick, 1000);
	}
})();
