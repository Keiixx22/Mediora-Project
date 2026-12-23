(() => {
    const grid = document.getElementById('display-grid');
    const connection = document.getElementById('connection-status');
    const voice = document.getElementById('audio-toggle');
    const fullscreen = document.getElementById('fullscreen-toggle');
    const url = document.getElementById('display-script').dataset.url;
    let snapshot = JSON.parse(document.getElementById('display-snapshot').textContent);
    let audioEnabled = false;
    let refreshing = false;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text;
        return node;
    }

    function render(data) {
        const cards = data.queues.map(queue => {
            const card = element('article', 'queue-card', '');
            const upcoming = element('div', 'upcoming', 'Up next');
            const numbers = element('div', 'next-numbers', '');
            (queue.upcoming.length ? queue.upcoming : ['—']).forEach(number => numbers.append(element('span', '', number)));
            upcoming.append(numbers);
            const serving = element('p', 'serving-number', queue.serving || '—');
            serving.style.setProperty('--code-length', String(queue.serving?.length || 5));
            card.append(element('div', 'department', queue.department),
                element('h2', '', queue.doctor), element('p', 'small-label', 'Now serving'),
                serving, upcoming,
                element('p', 'waiting', queue.waiting + ' waiting'));
            return card;
        });
        grid.replaceChildren(...(cards.length ? cards : [element('p', '', 'No doctors are available on the display.')]));
        document.getElementById('display-time').textContent = data.time;
        document.getElementById('display-date').textContent = data.date + ' · WIB';
    }

    function announce(data) {
        if (!audioEnabled || !window.speechSynthesis) return;
        const previous = new Map(snapshot.queues.map(queue => [queue.key, queue.serving]));
        for (const queue of data.queues) {
            if (!queue.serving || (snapshot.date === data.date && previous.get(queue.key) === queue.serving)) continue;
            const code = queue.serving.replace('-', ' ').split('').join(' ');
            const message = new SpeechSynthesisUtterance(`Queue number ${code}, please proceed to ${queue.department}, ${queue.doctor}.`);
            message.lang = 'en-US';
            window.speechSynthesis.speak(message);
        }
    }

    async function refresh() {
        if (refreshing || document.hidden) return;
        refreshing = true;
        try {
            const response = await fetch(url, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Queue data unavailable');
            const data = await response.json();
            announce(data);
            if (JSON.stringify(data.queues) !== JSON.stringify(snapshot.queues) || data.date !== snapshot.date) render(data);
            else document.getElementById('display-time').textContent = data.time;
            snapshot = data;
            connection.textContent = 'Live · updates every 5s';
            connection.classList.remove('stale');
        } catch {
            connection.textContent = 'Connection lost · showing last update';
            connection.classList.add('stale');
        } finally {
            refreshing = false;
        }
    }

    voice.addEventListener('click', () => {
        if (!window.speechSynthesis) {
            voice.textContent = 'Voice unavailable';
            voice.disabled = true;
            return;
        }
        audioEnabled = !audioEnabled;
        voice.setAttribute('aria-pressed', String(audioEnabled));
        voice.textContent = audioEnabled ? 'Mute voice' : 'Enable voice';
        if (audioEnabled) {
            const message = new SpeechSynthesisUtterance('Queue announcements enabled.');
            message.lang = 'en-US';
            window.speechSynthesis.speak(message);
        } else window.speechSynthesis.cancel();
    });
    fullscreen.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await document.documentElement.requestFullscreen();
        } catch { fullscreen.textContent = 'Full screen unavailable'; }
    });
    document.addEventListener('fullscreenchange', () => {
        fullscreen.textContent = document.fullscreenElement ? 'Exit full screen' : 'Full screen';
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    setInterval(refresh, 5000);
})();
