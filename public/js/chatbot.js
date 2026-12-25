/* Public chat assistant: posts the question (plus the last turns) and renders the streamed answer.
   All text is inserted with textContent; only http(s) links become <a> elements (other sites open in a new tab).
   The conversation is kept in this tab's sessionStorage, so it stays when the visitor follows a link or reloads.
   Minimise (—) hides the window and keeps the chat; close (×) asks first, then ends the chat and clears it here.
   The server saves each question and answer; a random id per conversation ties them together. */
(function () {
    'use strict';

    var HISTORY_MAX = 10;
    var STORE = 'shop-chat';
    var LOG_MAX = 60; // messages shown again after a page change

    /** This site, with or without "www." */
    function sameSite(host) {
        var strip = function (h) { return h.replace(/^www\./i, '').toLowerCase(); };
        return strip(host) === strip(window.location.host);
    }

    /** An <a> for an http(s) URL (null for anything else): this site in the same tab, other sites in a new one. */
    function linkTo(url, label) {
        var link;
        try { link = new URL(url); } catch (e) { return null; }
        if (link.protocol !== 'http:' && link.protocol !== 'https:') return null;
        var a = document.createElement('a');
        a.href = link.href;
        a.textContent = label;
        if (!sameSite(link.host)) {
            a.target = '_blank';
            a.rel = 'noopener noreferrer nofollow';
        }
        return a;
    }

    /** Text → DocumentFragment: plain text, with http(s) URLs and [text](url) links as clickable links. */
    function render(text) {
        var fragment = document.createDocumentFragment();
        var pattern = /\[([^\]\n]{1,200})\]\(([^)\s]+)\)|https?:\/\/[^\s<>"')\]]+/g;
        var last = 0, match;
        while ((match = pattern.exec(text)) !== null) {
            var whole = match[1] !== undefined ? match[0] : match[0].replace(/[.,;:!?]+$/, '');
            var a = match[1] !== undefined ? linkTo(match[2], match[1]) : linkTo(whole, whole);
            fragment.appendChild(document.createTextNode(text.slice(last, match.index)));
            fragment.appendChild(a || document.createTextNode(match[1] !== undefined ? match[1] : whole));
            last = match.index + whole.length;
            pattern.lastIndex = last;
        }
        fragment.appendChild(document.createTextNode(text.slice(last)));
        return fragment;
    }

    function init() {
        var root = document.getElementById('shop-chat');
        if (!root) return;

        var bubble = root.querySelector('.shop-chat__bubble');
        var panel = root.querySelector('.shop-chat__panel');
        var log = root.querySelector('.shop-chat__log');
        var form = root.querySelector('.shop-chat__form');
        var input = form.querySelector('textarea');
        var send = form.querySelector('.shop-chat__send');
        var suggestions = root.querySelector('.shop-chat__suggestions');
        var avatar = root.querySelector('.shop-chat__avatar--small');
        var texts = JSON.parse(root.querySelector('.shop-chat__texts').textContent);
        var fileInput = root.querySelector('.shop-chat__file');
        var attach = root.querySelector('.shop-chat__attach');
        var preview = root.querySelector('.shop-chat__preview');
        var confirmBox = root.querySelector('.shop-chat__confirm');
        var image = null; // the attached File, sent with the next message only
        var conversation = null; // random id of this conversation, made with its first message
        var history = [];
        var shown = []; // the messages on screen, [{role: 'user'|'bot', text, image}], kept for the next page
        var busy = false;
        var chat = 0; // bumped by "new chat", so an answer still streaming for the old chat is dropped

        /** This tab's saved chat (sessionStorage: gone when the tab is closed; private browsing may refuse it). */
        function load() {
            try { return JSON.parse(window.sessionStorage.getItem(STORE)) || {}; } catch (e) { return {}; }
        }
        function save() {
            try {
                window.sessionStorage.setItem(STORE, JSON.stringify({ conversation: conversation, history: history, shown: shown.slice(-LOG_MAX), open: !panel.hidden }));
            } catch (e) { /* storage full or refused: the chat still works on this page */ }
        }
        /** A random UUID (crypto.randomUUID exists on https pages only). */
        function newId() {
            if (window.crypto.randomUUID) return window.crypto.randomUUID();
            var b = window.crypto.getRandomValues(new Uint8Array(16));
            b[6] = (b[6] & 0x0f) | 0x40;
            b[8] = (b[8] & 0x3f) | 0x80;
            var hex = Array.prototype.map.call(b, function (n) { return ('0' + n.toString(16)).slice(-2); }).join('');
            return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
        }
        function forget() {
            try { window.sessionStorage.removeItem(STORE); } catch (e) { /* nothing saved */ }
        }

        /** Tawk.to's own bubble would sit on top of the open window. */
        function otherChats(show) {
            var tawk = window.Tawk_API, action = show ? 'showWidget' : 'hideWidget';
            if (tawk && typeof tawk[action] === 'function') tawk[action]();
        }

        function toggle(open, quiet) {
            panel.hidden = !open;
            bubble.setAttribute('aria-expanded', open ? 'true' : 'false');
            root.classList.toggle('is-open', open);
            otherChats(!open);
            if (open) {
                log.scrollTop = log.scrollHeight;
                if (!quiet) input.focus({ preventScroll: true });
            }
            if (!open) askEnd(false);
            if (shown.length) save();
        }
        function minimise() { toggle(false); bubble.focus(); }

        /** Close (×): an empty chat just closes; a conversation asks first, and ending it deletes it. */
        function askEnd(open) {
            if (!confirmBox) return;
            confirmBox.hidden = !open;
            if (open) confirmBox.querySelector('.shop-chat__confirm-cancel').focus();
        }
        function endChat() {
            askEnd(false);
            newChat();
            forget();
            toggle(false);
            bubble.focus();
        }
        bubble.addEventListener('click', function () { toggle(panel.hidden); });
        root.querySelector('.shop-chat__minimize').addEventListener('click', minimise);
        root.querySelector('.shop-chat__close').addEventListener('click', function () {
            if (shown.length || busy) askEnd(true); else endChat();
        });
        if (confirmBox) {
            confirmBox.querySelector('.shop-chat__confirm-cancel').addEventListener('click', function () { askEnd(false); input.focus(); });
            confirmBox.querySelector('.shop-chat__confirm-end').addEventListener('click', endChat);
        }
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || panel.hidden) return;
            if (confirmBox && !confirmBox.hidden) { askEnd(false); input.focus(); } else minimise();
        });

        /** The message box grows with its text (up to the CSS max-height). */
        function grow() {
            input.style.height = 'auto';
            input.style.height = input.scrollHeight + 'px';
        }
        function updateSend() { send.disabled = busy || (!input.value.trim() && !image); }

        /** Attach / remove the image (JPG, PNG or WebP within the size limit; checked again on the server). */
        function setImage(file) {
            var old = preview.querySelector('img').src;
            if (old && old.indexOf('blob:') === 0) URL.revokeObjectURL(old);
            image = file;
            preview.hidden = !file;
            preview.querySelector('img').src = file ? URL.createObjectURL(file) : '';
            updateSend();
        }
        if (attach && fileInput) {
            attach.addEventListener('click', function () { fileInput.click(); });
            fileInput.addEventListener('change', function () {
                var file = fileInput.files && fileInput.files[0];
                fileInput.value = '';
                if (!file) return;
                if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1 || file.size > texts.imageMaxBytes) {
                    show(rowFor('bot'), texts.imageInvalid);
                    return;
                }
                setImage(file);
                input.focus();
            });
            preview.querySelector('.shop-chat__preview-remove').addEventListener('click', function () { setImage(null); input.focus(); });
        }
        input.addEventListener('input', function () { grow(); updateSend(); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); ask(input.value); }
        });
        updateSend();

        function rowFor(role) {
            var row = document.createElement('div');
            row.className = 'shop-chat__row shop-chat__row--' + role;
            if (role === 'bot' && avatar) row.appendChild(avatar.cloneNode(true));
            var p = document.createElement('p');
            p.className = 'shop-chat__msg shop-chat__msg--' + role;
            row.appendChild(p);
            log.appendChild(row);
            log.scrollTop = log.scrollHeight;
            return p;
        }
        function show(p, text) {
            p.classList.remove('is-typing');
            p.textContent = '';
            p.appendChild(render(text));
            log.scrollTop = log.scrollHeight;
        }
        function typing(p) {
            p.classList.add('is-typing');
            p.textContent = '';
            for (var i = 0; i < 3; i++) p.appendChild(document.createElement('span'));
        }

        if (suggestions) {
            suggestions.addEventListener('click', function (e) {
                var button = e.target.closest('[data-suggestion]');
                if (button) ask(button.getAttribute('data-suggestion'));
            });
        }

        /** A fresh conversation: greeting and suggestions only. */
        function newChat() {
            chat++;
            conversation = null;
            history = [];
            shown = [];
            busy = false;
            log.textContent = '';
            show(rowFor('bot'), texts.greeting);
            if (suggestions) { suggestions.hidden = false; log.appendChild(suggestions); }
            input.value = '';
            grow();
            if (preview) setImage(null); else updateSend();
        }
        root.querySelector('.shop-chat__reset').addEventListener('click', function () {
            newChat();
            forget();
            save();
            input.focus();
        });

        /** The message as the visitor sent it (an image is not kept, only that there was one). */
        function showMine(message, file) {
            var mine = rowFor('user');
            show(mine, message);
            if (file && file !== true) {
                var pic = document.createElement('img');
                pic.className = 'shop-chat__msg-img';
                pic.alt = '';
                pic.src = URL.createObjectURL(file);
                mine.insertBefore(pic, mine.firstChild);
            } else if (file === true && !message) {
                show(mine, '\uD83D\uDDBC\uFE0F');
            }
            return mine;
        }

        // The conversation from the previous page of this tab
        (function restore() {
            var saved = load();
            if (!saved.shown || !saved.shown.length) return;
            conversation = saved.conversation || null;
            history = Array.isArray(saved.history) ? saved.history.slice(-HISTORY_MAX) : [];
            shown = saved.shown.slice(-LOG_MAX);
            if (suggestions) suggestions.hidden = true;
            shown.forEach(function (item) {
                if (item.role === 'user') showMine(item.image && item.text ? '\uD83D\uDDBC\uFE0F ' + item.text : item.text, item.image ? true : null);
                else show(rowFor('bot'), item.text);
            });
            // On a phone the window covers the whole page: stay closed there, so a followed link shows its page
            if (saved.open && !window.matchMedia('(max-width: 767px)').matches) toggle(true, true);
        })();

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            ask(input.value);
        });

        /** One finished exchange: into the model's history and the saved conversation (the image itself is not kept). */
        function remember(message, file, answerForModel, answerShown) {
            history.push({ role: 'user', content: (message || '') + (file ? ' [image]' : '') }, { role: 'assistant', content: answerForModel.slice(0, 2000) });
            history = history.slice(-HISTORY_MAX);
            shown.push({ role: 'user', text: message, image: !!file }, { role: 'bot', text: answerShown });
            save();
        }

        function ask(raw) {
            var message = (raw || '').trim();
            var file = image;
            if ((!message && !file) || busy) return;
            var thisChat = chat;
            busy = true;
            conversation = conversation || newId();
            input.value = '';
            grow();
            if (file) setImage(null); else updateSend();
            if (suggestions) suggestions.hidden = true;
            showMine(message, file);
            var answer = rowFor('bot');
            typing(answer);
            answer.setAttribute('aria-busy', 'true'); // screen readers read the answer once, when it is complete
            var text = '';

            var headers = Object.assign({ 'Accept': 'text/event-stream' }, { 'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') || {}).content || '' });
            var body;
            if (file) { // a form, so the image travels as a file (the browser sets the Content-Type)
                body = new FormData();
                body.append('message', message);
                body.append('conversation_id', conversation);
                body.append('history', JSON.stringify(history.slice(-HISTORY_MAX)));
                body.append('image', file);
            } else {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify({ message: message, conversation_id: conversation, history: history.slice(-HISTORY_MAX) });
            }

            fetch(root.dataset.endpoint, {
                method: 'POST', headers: headers, credentials: 'same-origin', body: body
            }).then(function (response) {
                if (response.status === 429) throw new Error('limit');
                if (response.status === 422 && file) throw new Error('image');
                if (response.status === 419) throw new Error('reload'); // session expired: the page's token is stale
                if (!response.ok || !response.body) throw new Error('http');
                var reader = response.body.getReader();
                var decoder = new TextDecoder();
                var buffer = '';
                function pump() {
                    return reader.read().then(function (chunk) {
                        if (chunk.done || thisChat !== chat) return;
                        buffer += decoder.decode(chunk.value, { stream: true });
                        var parts = buffer.split('\n\n');
                        buffer = parts.pop();
                        parts.forEach(function (part) {
                            var data = part.replace(/^data: ?/, '');
                            if (!data || data === '[DONE]') return;
                            var event;
                            try { event = JSON.parse(data); } catch (err) { return; }
                            if (event.type === 'text') text += event.text;
                            if (event.type === 'busy') text = event.text;
                            if (text) show(answer, text);
                        });
                        return pump();
                    });
                }
                return pump();
            }).then(function () {
                if (thisChat !== chat) return;
                if (!text) throw new Error('empty');
                remember(message, file, text, text);
            }).catch(function (err) {
                if (thisChat !== chat) return;
                var reason = err && err.message;
                var shownText = reason === 'limit' ? texts.limit : (reason === 'reload' ? texts.reload : (reason === 'image' ? texts.imageInvalid : texts.error));
                show(answer, shownText);
                // the question stays in the history, so "try again" knows what to answer
                remember(message, file, '[no answer: technical error]', shownText);
            }).then(function () {
                answer.removeAttribute('aria-busy');
                if (thisChat !== chat) return;
                busy = false;
                updateSend();
                input.focus();
            });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
