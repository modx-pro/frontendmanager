const frontendManager = {
	config: {
		panel: '.fm-panel',
		modal: {
			id: 'fm-modal',
			cookieKey: 'fm-hide',
			className: {
				general: 'fm-modal',
				iframeWrapper: 'fm-iframe-wrapper',
				closeButton: 'fm-btn-close',
				modeButton: 'fm-mode',
			},
		},
	},
	initialize() {
		const { cookieKey, className } = this.config.modal;
		if (typeof frontendManagerConfig === 'undefined') return;

		this.panel = document.querySelector(this.config.panel);

		document.body.classList.add('fm', `fm-pos-${frontendManagerConfig.position}`);
		if (this.getCookie(cookieKey)) {
			document.body.classList.add(cookieKey);
		}

		this.panel.querySelectorAll(':scope a[data-action="iframe"]')
			.forEach((i) => i.addEventListener('click', (e) => {
				e.preventDefault();
				this.open(i.getAttribute('href'));
			}));

		this.panel.querySelectorAll(':scope a[data-action="cache"]')
			.forEach((i) => i.addEventListener('click', (e) => {
				e.preventDefault();
				this.clearCache();
			}));

		document.querySelectorAll(`.${className.modeButton}`)
			.forEach((i) => i.addEventListener('click', (e) => {
				// Ctrl/Cmd/Shift+click and Enter (detail 0) follow the manager link.
				if (e.detail === 0 || e.ctrlKey || e.metaKey || e.shiftKey) {
					return;
				}
				e.preventDefault();
				const hidden = document.body.classList.contains(cookieKey);
				this.setCookie(cookieKey, hidden ? '' : '1');
				document.body.classList.toggle(cookieKey);
				if (frontendManagerConfig.offset) {
					this.updatePanelHeight();
				}
			}));

		this.createModal();
		this.panel.classList.add('fm-panel--show');

		if (frontendManagerConfig.hover) {
			document.body.classList.add('fm-hover');
			this.initHoverReveal();
		}

		if (frontendManagerConfig.offset) {
			document.body.classList.add('fm-offset');
			this.updatePanelHeight();
			if (window.ResizeObserver) {
				new ResizeObserver(() => this.updatePanelHeight()).observe(this.panel);
			}
			else {
				window.addEventListener('resize', () => this.updatePanelHeight());
			}
		}
	},
	updatePanelHeight() {
		const height = this.panel.getBoundingClientRect().height;
		document.documentElement.style.setProperty('--fm-panel-height', `${height}px`);
	},
	initHoverReveal() {
		const mode = this.panel.querySelector('.fm-mode');
		const row = this.panel.querySelector('.fm-row');
		if (!mode || !row) return;

		const reveal = (state) => this.panel.classList.toggle('fm-reveal', state);

		mode.addEventListener('mouseenter', () => reveal(true));
		this.panel.addEventListener('mouseleave', () => reveal(false));
		row.addEventListener('focusin', () => reveal(true));
		row.addEventListener('focusout', () => {
			requestAnimationFrame(() => reveal(row.contains(document.activeElement)));
		});
	},
	createModal() {
		const { className, id: modalId } = this.config.modal;

		this.modal = document.createElement('div');
		this.modal.id = modalId;
		this.modal.classList.add(className.general);
		this.modal.setAttribute('role', 'dialog');
		this.modal.setAttribute('aria-modal', 'true');
		this.modal.setAttribute('aria-label', frontendManagerConfig.modal.textModalTitle);

		this.closeButton = document.createElement('button');
		this.closeButton.classList.add(className.closeButton);
		this.closeButton.setAttribute('aria-label', frontendManagerConfig.modal.textModalClose);

		this.iframe = document.createElement('iframe');
		this.iframe.title = frontendManagerConfig.modal.textModalTitle;
		this.iframeWrapper = document.createElement('div');
		this.iframeWrapper.classList.add(className.iframeWrapper);
		this.iframeWrapper.append(this.iframe);
		this.iframeWrapper.dataset.textLoad = frontendManagerConfig.modal.textModalLoad;

		this.modal.append(this.closeButton, this.iframeWrapper);

		this.iframe.addEventListener('load', () => {
			try {
				this.iframe.contentDocument.addEventListener('keydown', (e) => {
					if (e.key === 'Escape') {
						this.close();
					}
				}, true);
			}
			catch {
				// Cross-origin iframe: the Escape handler stays on the parent document.
			}
		});

		document.addEventListener('click', ({ target }) => {
			if (target !== this.modal && target !== this.closeButton) {
				return;
			}

			this.close();
		});

		document.addEventListener('keydown', (e) => {
			if (!document.body.contains(this.modal)) {
				return;
			}
			if (e.key === 'Escape') {
				this.close();
				return;
			}
			if (e.key !== 'Tab') {
				return;
			}

			const focusable = [...this.modal.querySelectorAll('button, iframe, a[href], [tabindex]:not([tabindex="-1"])')]
				.filter((el) => !el.disabled);
			if (!focusable.length) {
				return;
			}
			const first = focusable[0];
			const last = focusable[focusable.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			}
			else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		});
	},
	clearCache() {
		fetch(frontendManagerConfig.connectorUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				'X-Requested-With': 'XMLHttpRequest',
			},
			body: 'action=clearCache',
			credentials: 'same-origin',
		})
			.then((response) => response.json())
			.then((data) => {
				if (!data.success) {
					throw new Error(data.message || 'Clear cache failed');
				}
				window.location.reload();
			})
			.catch((error) => window.alert(error.message));
	},
	addFrameParam(url) {
		const hashIndex = url.indexOf('#');
		const hash = hashIndex === -1 ? '' : url.slice(hashIndex);
		const base = hashIndex === -1 ? url : url.slice(0, hashIndex);

		return base + (base.indexOf('?') === -1 ? '?' : '&') + 'frame=1' + hash;
	},
	open(url) {
		if (document.body.contains(this.modal)) {
			return;
		}

		const scrollPadding = window.innerWidth - document.documentElement.clientWidth;

		this.previousFocus = document.activeElement;
		this.iframe.src = this.addFrameParam(url);
		// Keep the keyboard focus inside the dialog in browsers that support inert.
		this.inertElements = [];
		[...document.body.children].forEach((el) => {
			this.inertElements.push([el, el.inert]);
			el.inert = true;
		});
		document.body.style.overflow = 'hidden';
		document.body.append(this.modal);
		this.closeButton.focus();

		if(scrollPadding) {
			document.body.style.paddingRight = `${scrollPadding}px`;
		}
	},
	close() {
		document.body.removeChild(this.modal);
		document.body.style.overflow = '';
		document.body.style.paddingRight = '';
		this.iframe.src = '';
		(this.inertElements || []).forEach(([el, inert]) => {
			el.inert = inert;
		});
		this.inertElements = [];
		if (this.previousFocus && this.previousFocus.focus) {
			this.previousFocus.focus();
		}
		this.previousFocus = null;
	},
	setCookie(name, value) {
		if (value) {
			document.cookie = `${name}=${value}; path=/; SameSite=Lax`;
		}
		else {
			document.cookie = `${name}=; path=/; max-age=0`;
		}

		// Drop a cookie scoped to the current directory by an earlier version.
		const dir = window.location.pathname.replace(/[^/]*$/, '');
		if (dir !== '/') {
			document.cookie = `${name}=; path=${dir}; max-age=0`;
		}
	},
	getCookie(name) {
		const prefix = name + '=';
		const cookie = document.cookie.split(';')
			.map((entry) => entry.trim())
			.find((entry) => entry.indexOf(prefix) === 0);
		const value = cookie ? decodeURIComponent(cookie.slice(prefix.length)) : '';
		return value || undefined;
	}
};

frontendManager.initialize();
