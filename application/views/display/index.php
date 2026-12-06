<section class="display-scene" data-station-id="<?= (int) $station['id'] ?>">
	<header class="display-header">
		<div class="display-brand">
			<?php if ($conference_logo): ?>
				<img class="display-logo" src="<?= base_url($conference_logo) ?>" alt="">
			<?php else: ?>
				<img class="display-logo" src="<?= base_url('assets/logo-ui.png') ?>" width="56" height="56" alt="">
			<?php endif; ?>
			<div>
				<p class="display-brand-name"><?= html_escape($conference_name) ?></p>
				<p class="display-brand-caption">Layar sambutan resmi</p>
			</div>
		</div>
		<div class="display-station" aria-label="Pos <?= html_escape($station['name']) ?>">
			<span class="display-live-dot" aria-hidden="true"></span>
			<span class="display-station-label">POS PRESENSI</span>
			<span class="display-station-name"><?= html_escape($station['name']) ?></span>
		</div>
	</header>

	<div class="display-stage">
		<div class="display-halo" aria-hidden="true"><span></span><span></span><span></span></div>
		<div id="display-idle" class="display-message" aria-live="polite">
			<p class="display-kicker"><span></span>Konferensi Cabang PCNU Trenggalek<span></span></p>
			<h1 class="display-title"><span>Selamat</span> <span class="display-title-accent">datang</span></h1>
			<p class="display-subtitle">Selamat bermusyawarah dan mengikuti rangkaian konferensi.</p>
			<div class="display-welcome-note"><i class="fa-solid fa-leaf" aria-hidden="true"></i><span>Khidmah · Musyawarah · Kebersamaan</span></div>
		</div>

		<article id="welcome-card" class="display-message display-arrival-card" aria-live="polite" aria-atomic="true" hidden>
			<div class="display-fanfare" aria-hidden="true"><span></span><span></span><span></span></div>
			<p id="welcome-event" class="display-event"></p>
			<p id="welcome-overline" class="display-person-type"></p>
			<h1 id="welcome-name" class="display-person-name"></h1>
			<p id="welcome-details" class="display-person-details"></p>
			<p id="welcome-mandate" class="display-mandate" hidden><i class="fa-solid fa-file-signature" aria-hidden="true"></i><span></span></p>
			<p id="welcome-queue" class="display-queue" hidden></p>
		</article>
	</div>

	<footer class="display-footer">
		<p>PCNU TRENGGALEK <span>·</span> KONFERENSI CABANG</p>
		<p><i class="fa-solid fa-handshake" aria-hidden="true"></i> Sugeng rawuh, selamat bermusyawarah</p>
	</footer>
</section>

<script>
(function () {
	const root = document.querySelector('[data-station-id]');
	if (!root) {
		console.error('[Konfernu:display] station root not found; display listener was not started.');
		return;
	}
	if (typeof BroadcastChannel === 'undefined') {
		console.error('[Konfernu:display] BroadcastChannel is unavailable; this browser cannot receive operator announcements.');
		return;
	}

	const stationId = root.dataset.stationId;
	const channelName = 'konfernu-monitor-' + stationId;
	const channel = new BroadcastChannel(channelName);
	const queue = [];
	let playing = false;
	const idle = document.getElementById('display-idle');
	const card = document.getElementById('welcome-card');
	const eventName = document.getElementById('welcome-event');
	const personType = document.getElementById('welcome-overline');
	const personName = document.getElementById('welcome-name');
	const details = document.getElementById('welcome-details');
	const mandate = document.getElementById('welcome-mandate');
	const queueLabel = document.getElementById('welcome-queue');
	const displayDuration = <?= (int) $duration_ms ?>;
	console.info('[Konfernu:display] initialized', { origin: window.location.origin, stationId: stationId, channel: channelName, displayDurationMs: displayDuration });

	const announce = function () {
		try {
			channel.postMessage({ type: 'display-ready' });
		} catch (error) {
			console.error('[Konfernu:display] failed to announce readiness', error);
		}
	};
	const updateQueueLabel = function () {
		const waiting = queue.length;
		queueLabel.hidden = waiting === 0;
		queueLabel.textContent = waiting === 1 ? '1 sambutan berikutnya' : waiting + ' sambutan berikutnya';
	};
	const showNext = function () {
		if (playing || !queue.length) return;
		playing = true;
		const item = queue.shift();
		console.info('[Konfernu:display] showing attendance', { attendanceId: item.attendance_id, eventId: item.event_id, stationId: stationId, queuedRemaining: queue.length });
		idle.hidden = true;
		card.hidden = false;
		card.classList.remove('display-arrival');
		card.dataset.status = item.status === 'already' ? 'already' : 'new';
		void card.offsetWidth;
		card.classList.add('display-arrival');
		eventName.textContent = item.event_name || 'Konferensi Cabang';
		personType.textContent = item.status === 'already' ? 'SUDAH TERCATAT HADIR' : item.kind === 'committee' ? 'PANITIA' : item.kind === 'participant' ? 'PESERTA KONFERENSI' : 'TAMU UNDANGAN';
		personName.textContent = item.name || '';
		if (item.kind !== 'guest') {
			details.textContent = [item.title, item.delegation_name].filter(Boolean).join('  ·  ');
		} else {
			details.textContent = 'Tamu undangan Konferensi Cabang';
		}
		if (item.attendance_type === 'mandate') {
			mandate.querySelector('span').textContent = 'Dimandatkan · ' + (item.representative_name || '');
			mandate.hidden = false;
		} else {
			mandate.hidden = true;
		}
		updateQueueLabel();
		window.requestAnimationFrame(function () {
			const style = window.getComputedStyle(card);
			const bounds = card.getBoundingClientRect();
			const presentation = {
				attendanceId: item.attendance_id,
				eventId: item.event_id,
				visible: !card.hidden && style.display !== 'none' && bounds.width > 0 && bounds.height > 0,
				animationName: style.animationName,
				width: Math.round(bounds.width),
				height: Math.round(bounds.height)
			};
			if (!presentation.visible) console.error('[Konfernu:display] attendance card is not visible', presentation);
			else if (presentation.animationName === 'none') console.error('[Konfernu:display] attendance card is visible but its entrance animation is missing', presentation);
			else console.info('[Konfernu:display] presentation state', presentation);
		});
		window.setTimeout(function () {
			playing = false;
			if (queue.length) showNext();
			else {
				card.hidden = true;
				card.classList.remove('display-arrival');
				idle.hidden = false;
			}
		}, displayDuration);
	};

	channel.onmessage = function (message) {
		const data = message.data;
		const payload = data && data.payload;
		if (data && data.type === 'operator-ready') {
			console.info('[Konfernu:display] operator detected on this channel', { origin: window.location.origin, stationId: stationId, channel: channelName });
			return;
		}
		if (!data || data.type !== 'attendance') {
			if (data && data.type) console.debug('[Konfernu:display] ignored channel message', { type: data.type, stationId: stationId });
			return;
		}
		if (!payload || !payload.attendance_id) {
			console.warn('[Konfernu:display] ignored attendance message without an attendance id', {
				stationId: stationId,
				channel: channelName,
				messageKeys: data ? Object.keys(data).sort() : [],
				payloadKeys: payload && typeof payload === 'object' ? Object.keys(payload).sort() : [],
				payloadType: payload === null ? 'null' : typeof payload
			});
			return;
		}
		queue.push(payload);
		console.info('[Konfernu:display] attendance received', { attendanceId: payload.attendance_id, eventId: payload.event_id, stationId: stationId, queued: queue.length });
		updateQueueLabel();
		showNext();
		channel.postMessage({ type: 'attendance-received', message_id: data.message_id, attendance_id: payload.attendance_id, event_id: payload.event_id, station_id: stationId });
		console.info('[Konfernu:display] receipt acknowledgment sent', { attendanceId: payload.attendance_id, eventId: payload.event_id, stationId: stationId });
	};
	announce();
	window.setInterval(announce, 3000);
}());
</script>
