/* Xê Dịch Journal – time-trap stamp for the contact, newsletter and quote forms (CR-03, QC-LK-005).
   Pages are served from the WP Super Cache, so a stamp printed in the HTML would be frozen in the cached
   copy. The forms print an empty `xdj_ts` field with the URL of GET /wp-json/xdj/v1/form-token (never
   cached); right after the page loads we fetch a stamp signed now. A form sent before the stamp arrived
   waits for it (at most 3 s); the server rejects anything sent less than 3 s after the stamp.
   Without JavaScript the field stays empty: the form is still accepted and the inquiry is flagged no_js.
   No library, deferred, in the footer. Not printed on the static copy (no REST API there). */
(function () {
	'use strict';
	var fields = document.querySelectorAll('input[data-xdj-ts]');
	if (!fields.length || !window.fetch || !window.Promise) {
		return;
	}
	var settled = false;
	var job = fetch(fields[0].getAttribute('data-xdj-ts'), { credentials: 'omit', cache: 'no-store' })
		.then(function (r) {
			return r.ok ? r.json() : null;
		})
		.then(function (d) {
			if (d && typeof d.ts === 'string') {
				fields.forEach(function (f) {
					f.value = d.ts;
				});
			}
		})
		.catch(function () {})
		.then(function () {
			settled = true;
		});

	// Capture phase: only while the stamp is still on its way, hold the submit until it arrives.
	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (settled || !form.querySelector || !form.querySelector('input[data-xdj-ts]') || form.getAttribute('data-xdj-held')) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		form.setAttribute('data-xdj-held', '1');
		var submitter = e.submitter;
		Promise.race([job, new Promise(function (r) { setTimeout(r, 3000); })]).then(function () {
			// New task: a form cannot be submitted again while its first submit event is being dispatched.
			setTimeout(function () {
				if (form.requestSubmit) {
					form.requestSubmit(submitter || undefined);
				} else {
					form.submit();
				}
			}, 0);
		});
	}, true);
}());
