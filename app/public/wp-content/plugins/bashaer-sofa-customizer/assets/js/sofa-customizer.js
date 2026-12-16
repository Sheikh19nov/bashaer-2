/**
 * SofaCustomizer. Three-layer fabric preview on a 1264 canvas.
 *
 * 1. base/{sofaId}.webp with source-over
 * 2. mask luminance becomes alpha, the chosen hex is clipped with destination-in
 * 3. shading/{sofaId}_shading.png with multiply
 *
 * @package Bashaer_Sofa
 */
(function () {
	'use strict';

	var SIZE = 1264;

	/**
	 * @param {HTMLElement} root Stage root.
	 * @constructor
	 */
	function SofaCustomizer(root) {
		this.root = root;
		this.key = root.getAttribute('data-bsc-key') || '';
		this.assetBase = root.getAttribute('data-asset-base') || '';
		this.canvas = root.querySelector('canvas');
		this.ctx = this.canvas ? this.canvas.getContext('2d', { willReadFrequently: true }) : null;
		this.controls = this.key ? document.querySelector('[data-sofa-controls][data-bsc-key="' + this.key + '"]') : null;
		this.switcher = this.key ? document.querySelector('[data-sofa-switcher][data-bsc-key="' + this.key + '"]') : null;
		this.field = document.querySelector('form.cart input[name="custom_sofa_color"]');
		this.status = root.querySelector('[data-sofa-status]');
		this.images = {};
		this.alphaMasks = {};
		this.token = 0;
		this.sofaId = String(root.getAttribute('data-sofa-id') || '');
		this.colorName = 'Original Off-White';
		this.colorHex = '';
		this.state = {
			sofaId: this.sofaId,
			colorName: this.colorName,
			colorHex: this.colorHex
		};

		var canvas = this.canvas;
		Object.defineProperty(this.state, 'previewDataUrl', {
			enumerable: true,
			get: function () {
				return canvas ? canvas.toDataURL('image/png') : '';
			}
		});

		root.sofaState = this.state;

		if (!this.canvas || !this.ctx) {
			return;
		}

		this.readInitialColor();
		this.bind();
		this.render();
	}

	SofaCustomizer.prototype.readInitialColor = function () {
		if (!this.controls) {
			return;
		}

		var checked = this.controls.querySelector('input[data-sofa-swatch]:checked');

		if (!checked) {
			return;
		}

		this.colorName = checked.getAttribute('data-name') || this.colorName;
		this.colorHex = checked.value === 'custom' ? (this.controls.querySelector('[data-sofa-color]') || {}).value || '' : (checked.getAttribute('data-hex') || '');

		if (checked.value !== 'custom') {
			this.colorHex = checked.getAttribute('data-hex') || '';
		}
	};

	SofaCustomizer.prototype.bind = function () {
		var self = this;

		if (this.controls) {
			this.controls.addEventListener('change', function (event) {
				var swatch = event.target.closest('input[data-sofa-swatch]');
				var picker = event.target.closest('[data-sofa-color]');

				if (swatch) {
					if (swatch.value === 'custom') {
						var input = self.controls.querySelector('[data-sofa-color]');
						self.setColor('Custom', input ? input.value : '#1B4D3E');
						return;
					}

					self.setColor(swatch.getAttribute('data-name') || '', swatch.getAttribute('data-hex') || '');
					return;
				}

				if (picker) {
					var custom = self.controls.querySelector('input[data-sofa-swatch][value="custom"]');

					if (custom) {
						custom.checked = true;
					}

					self.setColor('Custom', picker.value);
				}
			});

			var download = this.controls.querySelector('[data-sofa-download]');

			if (download) {
				download.addEventListener('click', function () {
					self.download();
				});
			}
		}

		if (this.switcher) {
			this.switcher.addEventListener('click', function (event) {
				var link = event.target.closest('[data-sofa-id]');

				if (!link) {
					return;
				}

				event.preventDefault();
				self.setSofa(link.getAttribute('data-sofa-id') || '');
				self.markSwitcher(link);
				self.pointCartAt(link.getAttribute('data-product-id') || '');

				if (link.href) {
					window.history.replaceState(null, '', link.href);
				}
			});
		}

		var form = document.querySelector('form.cart');

		if (form) {
			form.addEventListener('submit', function () {
				self.syncField();
			});
		}
	};

	/**
	 * @param {string} sofaId Sofa id.
	 */
	SofaCustomizer.prototype.setSofa = function (sofaId) {
		sofaId = String(sofaId || '');

		if (!sofaId || sofaId === this.sofaId) {
			return;
		}

		this.sofaId = sofaId;
		this.root.setAttribute('data-sofa-id', sofaId);
		this.syncField();
		this.render();
	};

	/**
	 * @param {string} name Colour name.
	 * @param {string} hex  #RRGGBB, or empty for the photographed cloth.
	 */
	SofaCustomizer.prototype.setColor = function (name, hex) {
		this.colorName = name || 'Custom';
		this.colorHex = /^#[0-9A-Fa-f]{6}$/.test(hex || '') ? hex.toUpperCase() : '';
		this.paintLabel();
		this.syncField();
		this.render();
	};

	SofaCustomizer.prototype.paintLabel = function () {
		if (!this.controls) {
			return;
		}

		var name = this.controls.querySelector('[data-sofa-color-name]');
		var code = this.controls.querySelector('[data-sofa-color-hex]');

		if (name) {
			name.textContent = this.colorName;
		}

		if (code) {
			code.hidden = this.colorHex === '';
			code.textContent = this.colorHex;
		}
	};

	SofaCustomizer.prototype.syncField = function () {
		this.state.sofaId = this.sofaId;
		this.state.colorName = this.colorName;
		this.state.colorHex = this.colorHex;

		var value = this.sofaId + '|' + this.colorName + '|' + this.colorHex;
		var colorName = this.colorName;
		var colorHex = this.colorHex;

		if (this.field) {
			this.field.value = value;
		}

		document.querySelectorAll('form.cart input[data-bsc-field="name"]').forEach(function (input) {
			input.value = colorName;
		});

		document.querySelectorAll('form.cart input[data-bsc-field="hex"]').forEach(function (input) {
			input.value = colorHex;
		});
	};

	/**
	 * @param {HTMLElement} current Link for the active sofa.
	 */
	SofaCustomizer.prototype.markSwitcher = function (current) {
		if (!this.switcher) {
			return;
		}

		this.switcher.querySelectorAll('[data-sofa-id]').forEach(function (link) {
			var on = link === current;
			link.classList.toggle('is-current', on);

			if (on) {
				link.setAttribute('aria-current', 'page');
			} else {
				link.removeAttribute('aria-current');
			}
		});
	};

	/**
	 * @param {string} productId WooCommerce product id.
	 */
	SofaCustomizer.prototype.pointCartAt = function (productId) {
		if (!productId) {
			return;
		}

		var button = document.querySelector('form.cart button[name="add-to-cart"], form.cart input[name="add-to-cart"]');

		if (button) {
			button.value = productId;
		}
	};

	SofaCustomizer.prototype.urlFor = function (kind, sofaId) {
		var base = this.assetBase.charAt(this.assetBase.length - 1) === '/' ? this.assetBase : this.assetBase + '/';

		if (kind === 'base') {
			return base + 'base/' + sofaId + '.webp';
		}

		if (kind === 'mask') {
			return base + 'masks/' + sofaId + '_mask.png';
		}

		return base + 'shading/' + sofaId + '_shading.png';
	};

	/**
	 * @param {string} url Image URL.
	 * @return {Promise<HTMLImageElement>}
	 */
	SofaCustomizer.prototype.load = function (url) {
		if (this.images[url]) {
			return Promise.resolve(this.images[url]);
		}

		var self = this;

		return new Promise(function (resolve, reject) {
			var image = new Image();
			image.onload = function () {
				self.images[url] = image;
				resolve(image);
			};
			image.onerror = function () {
				reject(new Error(url));
			};
			image.src = url;
		});
	};

	/**
	 * Grayscale luminance of the mask, written into the alpha channel.
	 *
	 * @param {HTMLImageElement} mask Mask image.
	 * @return {HTMLCanvasElement}
	 */
	SofaCustomizer.prototype.alphaMask = function (mask) {
		if (this.alphaMasks[this.sofaId]) {
			return this.alphaMasks[this.sofaId];
		}

		var canvas = document.createElement('canvas');
		canvas.width = SIZE;
		canvas.height = SIZE;
		var context = canvas.getContext('2d', { willReadFrequently: true });
		context.drawImage(mask, 0, 0, SIZE, SIZE);

		var image = context.getImageData(0, 0, SIZE, SIZE);
		var data = image.data;
		var index;

		for (index = 0; index < data.length; index += 4) {
			var luminance = (0.2126 * data[index]) + (0.7152 * data[index + 1]) + (0.0722 * data[index + 2]);
			data[index] = 255;
			data[index + 1] = 255;
			data[index + 2] = 255;
			data[index + 3] = luminance;
		}

		context.putImageData(image, 0, 0);
		this.alphaMasks[this.sofaId] = canvas;
		return canvas;
	};

	SofaCustomizer.prototype.render = function () {
		var self = this;
		var sofaId = this.sofaId;
		var token = ++this.token;
		var hex = this.colorHex;

		this.setStatus('');

		Promise.all([
			this.load(this.urlFor('base', sofaId)),
			this.load(this.urlFor('mask', sofaId)),
			this.load(this.urlFor('shading', sofaId))
		]).then(function (layers) {
			if (token !== self.token) {
				return;
			}

			self.composite(layers[0], layers[1], layers[2], hex);
			self.syncField();
		}).catch(function () {
			if (token !== self.token) {
				return;
			}

			self.setStatus('The sofa preview could not be loaded.');
		});
	};

	/**
	 * @param {HTMLImageElement} base    Studio base.
	 * @param {HTMLImageElement} mask    Fabric mask.
	 * @param {HTMLImageElement} shading Fold shading.
	 * @param {string}           hex     Selected colour, or empty.
	 */
	SofaCustomizer.prototype.composite = function (base, mask, shading, hex) {
		var ctx = this.ctx;

		ctx.clearRect(0, 0, SIZE, SIZE);
		ctx.globalCompositeOperation = 'source-over';
		ctx.drawImage(base, 0, 0, SIZE, SIZE);

		if (hex) {
			var tint = document.createElement('canvas');
			tint.width = SIZE;
			tint.height = SIZE;
			var tintCtx = tint.getContext('2d');
			tintCtx.fillStyle = hex;
			tintCtx.fillRect(0, 0, SIZE, SIZE);
			tintCtx.globalCompositeOperation = 'destination-in';
			tintCtx.drawImage(this.alphaMask(mask), 0, 0);
			ctx.globalCompositeOperation = 'source-over';
			ctx.drawImage(tint, 0, 0);
		}

		ctx.globalCompositeOperation = 'multiply';
		ctx.drawImage(shading, 0, 0, SIZE, SIZE);
		ctx.globalCompositeOperation = 'source-over';
	};

	SofaCustomizer.prototype.download = function () {
		var link = document.createElement('a');
		var slug = (this.colorName || 'sofa').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
		link.href = this.canvas.toDataURL('image/png');
		link.download = 'sofa-' + this.sofaId + '-' + slug + '.png';
		link.click();
	};

	/**
	 * @param {string} message Status text. Empty hides the line.
	 */
	SofaCustomizer.prototype.setStatus = function (message) {
		if (!this.status) {
			return;
		}

		this.status.hidden = message === '';
		this.status.textContent = message;
	};

	function boot() {
		document.querySelectorAll('[data-sofa-customizer]').forEach(function (root) {
			if (root.sofaCustomizer) {
				return;
			}

			root.sofaCustomizer = new SofaCustomizer(root);
		});
	}

	window.SofaCustomizer = SofaCustomizer;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
}());
