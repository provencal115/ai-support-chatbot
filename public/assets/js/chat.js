(function () {
    var app = document.getElementById('chatApp');
    if (!app) {
        return;
    }

    var log = document.getElementById('chat-log');
    var typing = document.getElementById('typing');
    var alertBox = document.getElementById('chatAlert');
    var textarea = document.getElementById('message');
    var sendButton = document.getElementById('sendBtn');
    var list = document.getElementById('conversationList');
    var search = document.getElementById('historySearch');
    var historyEmpty = document.getElementById('historyEmpty');
    var title = document.getElementById('conversationTitle');
    var collapseButton = document.querySelector('[data-sidebar-collapse]');
    var sending = false;
    var sidebarKey = 'ai-support-sidebar';

    function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showAlert(message) {
        alertBox.hidden = false;
        alertBox.textContent = message;
    }

    function hideAlert() {
        alertBox.hidden = true;
        alertBox.textContent = '';
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function inline(parent, text) {
        var source = String(text || '');
        var pattern = /(`[^`]+`|\*\*[^*]+\*\*|\[[^\]]+\]\(https?:\/\/[^\s)]+\))/g;
        var last = 0;
        var match;
        while ((match = pattern.exec(source)) !== null) {
            if (match.index > last) {
                parent.appendChild(document.createTextNode(source.slice(last, match.index)));
            }
            var token = match[0];
            if (token.charAt(0) === '`') {
                parent.appendChild(el('code', '', token.slice(1, -1)));
            } else if (token.slice(0, 2) === '**') {
                parent.appendChild(el('strong', '', token.slice(2, -2)));
            } else {
                var link = token.match(/^\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)$/);
                if (link) {
                    var anchor = el('a', '', link[1]);
                    anchor.href = link[2];
                    anchor.rel = 'noopener noreferrer';
                    parent.appendChild(anchor);
                }
            }
            last = match.index + token.length;
        }
        if (last < source.length) {
            parent.appendChild(document.createTextNode(source.slice(last)));
        }
    }

    function renderMarkdown(container, markdown) {
        var lines = String(markdown || '').replace(/\r\n/g, '\n').split('\n');
        var paragraph = [];
        var list = null;
        var table = [];

        function flushParagraph() {
            if (!paragraph.length) {
                return;
            }
            var p = el('p');
            inline(p, paragraph.join(' '));
            container.appendChild(p);
            paragraph = [];
        }

        function flushList() {
            if (!list) {
                return;
            }
            var node = el(list.type);
            list.items.forEach(function (item) {
                var li = el('li');
                inline(li, item);
                node.appendChild(li);
            });
            container.appendChild(node);
            list = null;
        }

        function flushTable() {
            if (!table.length) {
                return;
            }
            var wrap = el('div', 'md-table-wrap');
            var tableNode = el('table', 'md-table');
            var head = el('thead');
            var headRow = el('tr');
            table[0].forEach(function (cell) {
                var th = el('th');
                inline(th, cell);
                headRow.appendChild(th);
            });
            head.appendChild(headRow);
            tableNode.appendChild(head);
            var body = el('tbody');
            table.slice(1).forEach(function (row) {
                var tr = el('tr');
                row.forEach(function (cell) {
                    var td = el('td');
                    inline(td, cell);
                    tr.appendChild(td);
                });
                body.appendChild(tr);
            });
            tableNode.appendChild(body);
            wrap.appendChild(tableNode);
            container.appendChild(wrap);
            table = [];
        }

        var index = 0;
        while (index < lines.length) {
            if (lines[index].trim().indexOf('```') === 0) {
                flushParagraph();
                flushList();
                flushTable();
                var code = [];
                index += 1;
                while (index < lines.length && lines[index].trim() !== '```') {
                    code.push(lines[index]);
                    index += 1;
                }
                var pre = el('pre', 'md-pre');
                pre.appendChild(el('code', '', code.join('\n')));
                container.appendChild(pre);
                index += 1;
                continue;
            }
            var trim = lines[index].trim();
            if (trim === '') {
                flushParagraph();
                flushList();
                flushTable();
                index += 1;
                continue;
            }
            if (/^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/.test(trim)) {
                index += 1;
                continue;
            }
            if ((trim.match(/\|/g) || []).length >= 2) {
                flushParagraph();
                flushList();
                table.push(trim.replace(/^\|/, '').replace(/\|$/, '').split('|').map(function (cell) {
                    return cell.trim();
                }));
                index += 1;
                continue;
            }
            if (table.length) {
                flushTable();
            }
            var heading = trim.match(/^(#{1,3})\s+(.+)$/);
            if (heading) {
                flushParagraph();
                flushList();
                var h = el('h' + heading[1].length);
                inline(h, heading[2]);
                container.appendChild(h);
                index += 1;
                continue;
            }
            var bullet = trim.match(/^[-*]\s+(.+)$/);
            if (bullet) {
                flushParagraph();
                if (!list || list.type !== 'ul') {
                    flushList();
                    list = { type: 'ul', items: [] };
                }
                list.items.push(bullet[1]);
                index += 1;
                continue;
            }
            var numbered = trim.match(/^\d+\.\s+(.+)$/);
            if (numbered) {
                flushParagraph();
                if (!list || list.type !== 'ol') {
                    flushList();
                    list = { type: 'ol', items: [] };
                }
                list.items.push(numbered[1]);
                index += 1;
                continue;
            }
            flushList();
            paragraph.push(trim);
            index += 1;
        }
        flushParagraph();
        flushList();
        flushTable();
    }

    function suggestions() {
        try {
            var parsed = JSON.parse(app.dataset.suggestions || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function isWelcome(messages) {
        return messages.length === 1
            && messages[0].sender === 'assistant'
            && messages[0].response_mode === 'system';
    }

    function renderWelcome() {
        var screen = el('section', 'welcome');
        var lockup = el('div', 'product-lockup');
        lockup.appendChild(el('span', 'sigil'));
        lockup.appendChild(el('span', '', app.dataset.businessName || 'Support'));
        screen.appendChild(lockup);
        screen.appendChild(el('h2', '', app.dataset.welcome || 'Hello. How can I help today?'));
        screen.appendChild(el('p', '', (app.dataset.assistantName || 'The assistant') + ' answers from the published knowledge base. It will not invent prices, policies, or contact details.'));
        var grid = el('div', 'prompt-grid');
        var icons = ['bi-grid', 'bi-tag', 'bi-telephone', 'bi-truck', 'bi-calendar-event'];
        suggestions().forEach(function (question, index) {
            var button = el('button', 'prompt-card');
            button.type = 'button';
            button.setAttribute('data-question', question);
            var icon = el('i', 'bi ' + (icons[index] || 'bi-chat'));
            icon.setAttribute('aria-hidden', 'true');
            button.appendChild(icon);
            button.appendChild(el('span', '', question));
            grid.appendChild(button);
        });
        screen.appendChild(grid);
        log.appendChild(screen);
    }

    function supportHref(question) {
        return app.dataset.supportUrl
            + '?conversation_id=' + encodeURIComponent(app.dataset.conversationId || '')
            + '&question=' + encodeURIComponent(String(question || '').slice(0, 300));
    }

    function renderMessages(messages) {
        log.textContent = '';
        app.classList.toggle('is-welcome', isWelcome(messages));
        if (isWelcome(messages)) {
            renderWelcome();
            return;
        }
        if (!messages.length) {
            var empty = el('div', 'empty-state');
            empty.appendChild(el('p', '', 'No messages in this conversation yet.'));
            log.appendChild(empty);
            return;
        }
        var previousQuestion = '';
        var regenerateId = 0;
        for (var i = messages.length - 1; i >= 0; i -= 1) {
            if (messages[i].sender === 'assistant' && messages[i].response_mode !== 'system') {
                regenerateId = Number(messages[i].id);
                break;
            }
        }
        messages.forEach(function (message) {
            var isCustomer = message.sender === 'customer';
            if (isCustomer) {
                previousQuestion = message.content || '';
            }
            var row = el('article', 'turn ' + (isCustomer ? 'turn-customer' : 'turn-assistant'));
            var bubble = el('div', 'turn-main');
            var meta = el('header', 'turn-meta');
            meta.appendChild(el('span', '', isCustomer ? 'You' : 'Assistant'));
            var time = el('time', '', message.created_label || '');
            time.dateTime = message.created_at || '';
            meta.appendChild(time);
            if (!isCustomer && message.response_mode === 'development') {
                meta.appendChild(el('span', 'mode-badge', 'Development test mode'));
            }
            if (!isCustomer && message.response_mode === 'error') {
                meta.appendChild(el('span', 'mode-badge mode-badge-warn', 'Not an AI answer'));
            }
            bubble.appendChild(meta);
            var body = el('div', 'message-body');
            if (isCustomer) {
                var paragraph = el('p');
                String(message.content || '').split('\n').forEach(function (line, index) {
                    if (index > 0) {
                        paragraph.appendChild(document.createElement('br'));
                    }
                    paragraph.appendChild(document.createTextNode(line));
                });
                body.appendChild(paragraph);
            } else {
                renderMarkdown(body, message.content || '');
            }
            bubble.appendChild(body);
            var source = el('span', 'copy-source', message.content || '');
            source.setAttribute('aria-hidden', 'true');
            bubble.appendChild(source);

            if (!isCustomer && Array.isArray(message.sources) && message.sources.length) {
                var sources = el('ul', 'sources');
                message.sources.forEach(function (source) {
                    sources.appendChild(el('li', '', source.title));
                });
                bubble.appendChild(sources);
            }

            if (!isCustomer && message.suggest_human) {
                var link = el('a', 'human-link', 'Contact support about this');
                link.href = supportHref(previousQuestion);
                bubble.appendChild(link);
            }

            if (!isCustomer) {
                var actions = el('div', 'message-actions');
                var copy = el('button', 'text-button', 'Copy');
                copy.type = 'button';
                copy.setAttribute('data-copy', '');
                actions.appendChild(copy);
                if (Number(message.id) === regenerateId) {
                    var again = el('button', 'text-button', 'Regenerate');
                    again.type = 'button';
                    again.setAttribute('data-regenerate', '');
                    actions.appendChild(again);
                }
                if (message.response_mode !== 'system') {
                    var up = el('button', 'text-button' + (Number(message.feedback) === 1 ? ' is-selected' : ''), 'Helpful');
                    up.type = 'button';
                    up.setAttribute('data-feedback', '1');
                    up.setAttribute('data-message-id', String(message.id));
                    up.setAttribute('aria-pressed', Number(message.feedback) === 1 ? 'true' : 'false');
                    var down = el('button', 'text-button' + (Number(message.feedback) === -1 ? ' is-selected' : ''), 'Not helpful');
                    down.type = 'button';
                    down.setAttribute('data-feedback', '-1');
                    down.setAttribute('data-message-id', String(message.id));
                    down.setAttribute('aria-pressed', Number(message.feedback) === -1 ? 'true' : 'false');
                    actions.appendChild(up);
                    actions.appendChild(down);
                }
                bubble.appendChild(actions);
            }

            row.appendChild(bubble);
            log.appendChild(row);
        });
        var last = log.lastElementChild;
        if (last) {
            last.scrollIntoView({ block: 'end' });
        }
    }

    function renderHistory(conversations, activeId) {
        list.textContent = '';
        if (!conversations.length) {
            list.appendChild(el('p', 'history-empty', 'Your conversations will appear here.'));
        }
        var activeTitle = 'New conversation';
        conversations.forEach(function (item) {
            if (Number(item.id) === Number(activeId)) {
                activeTitle = item.title;
            }
            var button = el('button', 'history-item' + (Number(item.id) === Number(activeId) ? ' is-current' : ''));
            button.type = 'button';
            button.dataset.switch = String(item.id);
            button.appendChild(el('span', '', item.title));
            button.appendChild(el('small', '', item.updated_label || ''));
            list.appendChild(button);
        });
        if (title) {
            title.textContent = activeTitle;
        }
        filterHistory();
    }

    function filterHistory() {
        var query = search ? search.value.trim().toLowerCase() : '';
        var visible = 0;
        list.querySelectorAll('.history-item').forEach(function (button) {
            var show = query === '' || button.textContent.toLowerCase().indexOf(query) !== -1;
            button.hidden = !show;
            if (show) {
                visible += 1;
            }
        });
        if (historyEmpty) {
            historyEmpty.hidden = query === '' || visible > 0;
        }
    }

    function updateBanner(mode) {
        var note = document.getElementById('assistantStatus');
        if (!note) {
            return;
        }
        if (mode === 'development') {
            note.textContent = 'Development test mode. Answers come from the knowledge base. OpenAI is not called.';
        } else if (mode === 'unconfigured') {
            note.textContent = 'The assistant is not configured. Add an OpenAI API key. This installation will not invent live AI replies.';
        } else if (mode === 'live') {
            note.textContent = 'Live assistant. Replies are checked against the knowledge base.';
        } else {
            note.textContent = '';
        }
    }

    function applyState(state) {
        app.dataset.conversationId = String(state.conversation_id);
        app.dataset.mode = state.mode || app.dataset.mode;
        document.querySelectorAll('input[name="conversation_id"]').forEach(function (input) {
            input.value = String(state.conversation_id);
        });
        renderMessages(state.messages || []);
        renderHistory(state.conversations || [], state.conversation_id);
        updateBanner(state.mode);
    }

    async function post(url, fields) {
        var body = new FormData();
        body.set('_csrf', token());
        Object.keys(fields).forEach(function (key) {
            body.set(key, fields[key]);
        });
        var response = await fetch(url, {
            method: 'POST',
            body: body,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        var data = await response.json().catch(function () {
            return { ok: false, message: 'The server returned an unexpected response.' };
        });
        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'The request could not be completed.');
        }
        return data;
    }

    function setBusy(busy) {
        sending = busy;
        sendButton.disabled = busy;
        textarea.disabled = busy;
        log.setAttribute('aria-busy', busy ? 'true' : 'false');
        typing.hidden = !busy;
    }

    async function sendMessage(message) {
        if (sending) {
            return;
        }
        hideAlert();
        setBusy(true);
        try {
            var state = await post(app.dataset.sendUrl, {
                conversation_id: app.dataset.conversationId,
                message: message
            });
            textarea.value = '';
            textarea.style.height = 'auto';
            applyState(state);
        } catch (error) {
            showAlert(error.message || 'The message could not be sent.');
        } finally {
            setBusy(false);
            textarea.focus();
        }
    }

    function setCollapsed(collapsed) {
        app.classList.toggle('is-collapsed', collapsed);
        if (collapseButton) {
            collapseButton.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
            collapseButton.setAttribute('aria-label', collapsed ? 'Show conversation history' : 'Collapse conversation history');
        }
        try {
            localStorage.setItem(sidebarKey, collapsed ? 'collapsed' : 'open');
        } catch (error) {
            /* The sidebar still changes for this page view. */
        }
    }

    try {
        if (localStorage.getItem(sidebarKey) === 'collapsed') {
            setCollapsed(true);
        }
    } catch (error) {
        /* Keep the sidebar open when storage is unavailable. */
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !app.contains(form) || sending) {
            if (sending && form instanceof HTMLFormElement && app.contains(form)) {
                event.preventDefault();
            }
            return;
        }
        event.preventDefault();
        if (form.id === 'chatForm') {
            var message = textarea.value.trim();
            if (!message) {
                showAlert('Write a message before sending.');
                return;
            }
            sendMessage(message);
            return;
        }
        var fields = {};
        new FormData(form).forEach(function (value, key) {
            if (key !== '_csrf') {
                fields[key] = String(value);
            }
        });
        setBusy(true);
        post(form.action, fields).then(function (state) {
            applyState(state);
            var modalElement = document.getElementById('clearModal');
            if (modalElement && window.bootstrap) {
                var modal = window.bootstrap.Modal.getInstance(modalElement);
                if (modal) {
                    modal.hide();
                }
            }
            app.classList.remove('history-open');
        }).catch(function (error) {
            showAlert(error.message || 'That action could not be completed.');
        }).finally(function () {
            setBusy(false);
        });
    });

    textarea.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!sending) {
                document.getElementById('chatForm').requestSubmit();
            }
        }
    });

    textarea.addEventListener('input', function () {
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 160) + 'px';
    });

    app.addEventListener('click', function (event) {
        var question = event.target.closest('[data-question]');
        if (question && app.contains(question)) {
            if (sending) {
                return;
            }
            textarea.value = question.getAttribute('data-question') || '';
            document.getElementById('chatForm').requestSubmit();
            return;
        }
        var copy = event.target.closest('[data-copy]');
        if (copy) {
            var source = copy.closest('.turn').querySelector('.copy-source');
            var text = source ? source.textContent : '';
            var done = function () {
                copy.textContent = 'Copied';
                window.setTimeout(function () {
                    copy.textContent = 'Copy';
                }, 1200);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    showAlert('The reply could not be copied.');
                });
            }
            return;
        }
        if (event.target.closest('[data-regenerate]')) {
            if (sending) {
                return;
            }
            hideAlert();
            setBusy(true);
            post(app.dataset.regenerateUrl, { conversation_id: app.dataset.conversationId }).then(applyState).catch(function (error) {
                showAlert(error.message || 'The reply could not be regenerated.');
            }).finally(function () {
                setBusy(false);
            });
            return;
        }
        var feedback = event.target.closest('[data-feedback]');
        if (feedback) {
            if (sending) {
                return;
            }
            hideAlert();
            setBusy(true);
            post(app.dataset.feedbackUrl, {
                conversation_id: app.dataset.conversationId,
                message_id: feedback.getAttribute('data-message-id'),
                rating: feedback.getAttribute('data-feedback')
            }).then(applyState).catch(function (error) {
                showAlert(error.message || 'That rating could not be saved.');
            }).finally(function () {
                setBusy(false);
            });
        }
    });

    list.addEventListener('click', function (event) {
        var button = event.target.closest('[data-switch]');
        if (!button || sending) {
            return;
        }
        hideAlert();
        post(app.dataset.switchUrl, { conversation_id: button.dataset.switch }).then(function (state) {
            applyState(state);
            app.classList.remove('history-open');
        }).catch(function (error) {
            showAlert(error.message || 'That conversation could not be opened.');
        });
    });

    if (search) {
        search.addEventListener('input', filterHistory);
    }
    if (collapseButton) {
        collapseButton.addEventListener('click', function () {
            setCollapsed(!app.classList.contains('is-collapsed'));
        });
    }

    var openHistory = document.querySelector('[data-history-open]');
    var closeHistory = document.querySelector('[data-history-close]');
    if (openHistory) {
        openHistory.addEventListener('click', function () {
            app.classList.add('history-open');
            if (closeHistory) {
                closeHistory.hidden = false;
            }
        });
    }
    if (closeHistory) {
        closeHistory.addEventListener('click', function () {
            app.classList.remove('history-open');
            closeHistory.hidden = true;
        });
    }
})();
