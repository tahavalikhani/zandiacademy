/**
 * صرف فعل — the conjugation tool's own script, loaded on /conjugation/ only.
 *
 * Every feature here is an addition to a page that already works without it:
 * the search form submits and the server answers. So each control this file
 * drives ships `hidden` in the markup and is revealed here, only once it is
 * known to work (CLAUDE.md, «A control that only works with JavaScript ships
 * hidden»). It holds no user-facing words: every label is in the markup.
 *
 *   1. Suggestions while typing — from ONE static file, the list of every verb
 *      (assets/conjugation/verbs.json, 64 KB, about 20 KB compressed),
 *      fetched straight from the web server on the first keystroke and never
 *      again. Typing never runs PHP and never leaves the site.
 *   2. A row of French letters for people without a French keyboard.
 *   3. «شنیدن تلفظ» — the browser's own French voice (speechSynthesis), shown
 *      only when the device actually has one. No audio files, no third party.
 *
 * No dependencies, passive listeners, nothing on scroll.
 */
(function () {
	'use strict';

	var form = document.querySelector('.conj-search');

	if (!form) {
		return;
	}

	var input = form.querySelector('.conj-search__input');
	var list = form.querySelector('.conj-suggest');
	var source = form.getAttribute('data-verbs') || '';
	var verbUrl = form.getAttribute('data-verb-url') || '';

	/* ------------------------------------------------------------------
	 * Keys and addresses — the same rules as zandi_dict_norm_fr() and
	 * zandi_conjugation_path() in PHP.
	 * ---------------------------------------------------------------- */

	function norm(text) {
		return text
			.trim()
			.toLowerCase()
			.replace(/œ/g, 'oe')
			.replace(/æ/g, 'ae')
			.normalize('NFD')
			.replace(/[̀-ͯ]/g, '')
			.replace(/[’‘ʼ]/g, "'")
			.replace(/\s+/g, ' ');
	}

	function path(verb) {
		if (verb.indexOf('se ') === 0) {
			return 'se-' + verb.slice(3);
		}

		if (verb.indexOf('s’') === 0) {
			return 's-' + verb.slice(2);
		}

		return verb;
	}

	function urlFor(verb) {
		return verbUrl.replace('__VERB__', encodeURIComponent(path(verb)));
	}

	/* ------------------------------------------------------------------
	 * 1. Suggestions
	 * ---------------------------------------------------------------- */

	var verbs = null;
	var keys = [];
	var active = -1;
	var timer = 0;

	function load() {
		if (!verbs) {
			verbs = fetch(source, { credentials: 'omit' })
				.then(function (response) {
					return response.ok ? response.json() : [];
				})
				.then(function (rows) {
					keys = rows.map(norm);
					return rows;
				})
				.catch(function () {
					verbs = null;
					return [];
				});
		}

		return verbs;
	}

	function close() {
		list.hidden = true;
		list.textContent = '';
		input.setAttribute('aria-expanded', 'false');
		input.removeAttribute('aria-activedescendant');
		active = -1;
	}

	function render(rows) {
		list.textContent = '';
		active = -1;

		if (!rows.length) {
			close();
			return;
		}

		rows.forEach(function (verb, index) {
			var item = document.createElement('li');
			var link = document.createElement('a');

			item.id = 'conj-suggest-' + index;
			item.className = 'conj-suggest__item';
			item.setAttribute('role', 'option');

			link.href = urlFor(verb);
			link.tabIndex = -1;
			link.lang = 'fr';
			link.dir = 'ltr';
			link.textContent = verb;

			item.appendChild(link);
			list.appendChild(item);
		});

		list.hidden = false;
		input.setAttribute('aria-expanded', 'true');
	}

	function suggest() {
		var key = norm(input.value);

		if (key.length < 2) {
			close();
			return;
		}

		load().then(function (rows) {
			if (norm(input.value) !== key) {
				return; // The reader has typed on since this was asked.
			}

			var out = [];
			// «lever» should also offer «se lever»: match the start of the verb,
			// or the start of what follows its reflexive pronoun.
			for (var i = 0; i < rows.length && out.length < 8; i++) {
				var k = keys[i];

				if (k.indexOf(key) === 0 || k.replace(/^(se |s')/, '').indexOf(key) === 0) {
					out.push(rows[i]);
				}
			}

			render(out);
		});
	}

	function move(step) {
		var items = list.querySelectorAll('.conj-suggest__item');

		if (!items.length) {
			return;
		}

		if (active >= 0) {
			items[active].classList.remove('is-active');
		}

		active = (active + step + items.length) % items.length;
		items[active].classList.add('is-active');
		input.setAttribute('aria-activedescendant', items[active].id);
	}

	if (input && list && source && verbUrl && window.fetch) {
		input.addEventListener('input', function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(suggest, 60);
		});

		input.addEventListener('keydown', function (event) {
			if (list.hidden) {
				return;
			}

			if (event.key === 'ArrowDown') {
				event.preventDefault();
				move(1);
			} else if (event.key === 'ArrowUp') {
				event.preventDefault();
				move(-1);
			} else if (event.key === 'Escape') {
				close();
			} else if (event.key === 'Enter' && active >= 0) {
				event.preventDefault();
				window.location.href = list.querySelectorAll('.conj-suggest__item a')[active].href;
			}
		});

		// Close when focus leaves the search, after a click on a suggestion lands.
		form.addEventListener('focusout', function () {
			window.setTimeout(function () {
				if (!form.contains(document.activeElement)) {
					close();
				}
			}, 150);
		});
	}

	/* ------------------------------------------------------------------
	 * 2. French letters
	 * ---------------------------------------------------------------- */

	var accents = form.querySelector('.conj-accents');

	if (accents && input && typeof input.setRangeText === 'function') {
		accents.hidden = false;

		accents.addEventListener('mousedown', function (event) {
			// Keep the caret in the field: a button would otherwise take focus.
			if (event.target.closest('.conj-accents__key')) {
				event.preventDefault();
			}
		});

		accents.addEventListener('click', function (event) {
			var key = event.target.closest('.conj-accents__key');

			if (!key) {
				return;
			}

			var start = input.selectionStart === null ? input.value.length : input.selectionStart;
			var end = input.selectionEnd === null ? input.value.length : input.selectionEnd;

			input.setRangeText(key.getAttribute('data-letter'), start, end, 'end');
			input.focus();
			input.dispatchEvent(new Event('input', { bubbles: true }));
		});
	}

	/* ------------------------------------------------------------------
	 * 3. Pronunciation
	 * ---------------------------------------------------------------- */

	var buttons = document.querySelectorAll('.conj-listen');

	function frenchVoice() {
		var voices = window.speechSynthesis.getVoices();

		for (var i = 0; i < voices.length; i++) {
			if (/^fr(-|_|$)/i.test(voices[i].lang)) {
				return voices[i];
			}
		}

		return null;
	}

	function enableSpeech() {
		var voice = frenchVoice();

		if (!voice) {
			return false;
		}

		buttons.forEach(function (button) {
			if (!button.hidden) {
				return;
			}

			button.hidden = false;
			button.addEventListener('click', function () {
				var utterance = new window.SpeechSynthesisUtterance(button.getAttribute('data-say') || '');

				utterance.lang = voice.lang;
				utterance.voice = voice;
				utterance.rate = 0.9;
				window.speechSynthesis.cancel();
				window.speechSynthesis.speak(utterance);
			});
		});

		return true;
	}

	if (buttons.length && 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window) {
		// Voices arrive asynchronously in most browsers.
		if (!enableSpeech() && 'onvoiceschanged' in window.speechSynthesis) {
			window.speechSynthesis.addEventListener('voiceschanged', function once() {
				if (enableSpeech()) {
					window.speechSynthesis.removeEventListener('voiceschanged', once);
				}
			});
		}
	}
})();
