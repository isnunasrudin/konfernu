(function () {
	const sidebar = document.getElementById('admin-sidebar');
	const openButton = document.getElementById('admin-menu-open');
	const closeButton = document.getElementById('admin-menu-close');
	const backdrop = document.getElementById('admin-menu-backdrop');
	const content = document.getElementById('admin-content');
	const desktop = window.matchMedia('(min-width: 48rem)');

	const setOpen = function (requested) {
		const open = requested && !desktop.matches;
		const wasOpen = document.body.hasAttribute('data-menu-open');
		document.body.toggleAttribute('data-menu-open', open);
		openButton.setAttribute('aria-expanded', String(open));
		backdrop.hidden = !open;
		content.inert = open;
		sidebar.inert = !open && !desktop.matches;
		if (open) {
			sidebar.setAttribute('role', 'dialog');
			sidebar.setAttribute('aria-modal', 'true');
			sidebar.setAttribute('aria-label', 'Menu admin');
			closeButton.focus();
		} else {
			sidebar.removeAttribute('role');
			sidebar.removeAttribute('aria-modal');
			sidebar.removeAttribute('aria-label');
			if (wasOpen && !desktop.matches) openButton.focus();
			if (wasOpen && desktop.matches && document.activeElement === closeButton) sidebar.querySelector('nav a').focus();
		}
	};

	openButton.addEventListener('click', function () { setOpen(true); });
	closeButton.addEventListener('click', function () { setOpen(false); });
	backdrop.addEventListener('click', function () { setOpen(false); });
	desktop.addEventListener('change', function () { setOpen(false); });
	window.addEventListener('pageshow', function () { setOpen(false); });
	sidebar.addEventListener('keydown', function (event) {
		if (!document.body.hasAttribute('data-menu-open')) return;
		if (event.key === 'Escape') {
			event.preventDefault();
			setOpen(false);
		} else if (event.key === 'Tab') {
			const items = Array.from(sidebar.querySelectorAll('a[href], button')).filter(function (item) {
				return item.getClientRects().length;
			});
			const first = items[0];
			const last = items[items.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});
	setOpen(false);
}());
