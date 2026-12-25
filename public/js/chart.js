// Draws the line chart from the JSON embedded in the page. Without JavaScript the
// table below the chart carries the same data.
(() => {
    const plot = document.getElementById('chart');
    if (!plot) return;

    const points = JSON.parse(document.getElementById('chart-data').textContent)
        .map(([date, value]) => ({ date, value, time: Date.parse(date) }));
    const last = points.length - 1;
    const DAY = 86400000;
    const HEIGHT = 320;
    const TOP = 16;
    const BOTTOM = HEIGHT - 32;

    const full = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const compact = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 2 });
    const plain = new Intl.NumberFormat('en-US', { maximumFractionDigits: 4 });
    const dateFormat = (options) => new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', ...options });
    const longDate = dateFormat({ year: 'numeric', month: 'short', day: 'numeric' });

    const svg = (name, attributes, parent, text) => {
        const element = document.createElementNS('http://www.w3.org/2000/svg', name);
        for (const [key, value] of Object.entries(attributes)) element.setAttribute(key, value);
        if (text !== undefined) element.textContent = text;
        parent?.append(element);
        return element;
    };

    const root = svg('svg', { height: HEIGHT, 'aria-hidden': 'true' }, plot);
    const tooltip = document.createElement('div');
    const tooltipValue = document.createElement('strong');
    const tooltipDate = document.createElement('span');
    tooltip.className = 'chart-tooltip';
    tooltip.hidden = true;
    tooltip.append(tooltipValue, tooltipDate);
    plot.append(tooltip);

    // Round-numbered ticks that enclose the data.
    const valueTicks = () => {
        let low = Infinity;
        let high = -Infinity;
        for (const { value } of points) {
            low = Math.min(low, value);
            high = Math.max(high, value);
        }
        if (low === high) {
            const pad = Math.abs(low) * 0.1 || 1;
            low -= pad;
            high += pad;
        }
        const rough = (high - low) / 4;
        const power = 10 ** Math.floor(Math.log10(rough));
        const step = [1, 2, 5, 10].map((n) => n * power).find((n) => n >= rough);
        const first = Math.floor(low / step);
        const count = Math.ceil(high / step) - first;
        return Array.from({ length: count + 1 }, (_, i) => Number(((first + i) * step).toPrecision(12)));
    };

    // Ticks on calendar boundaries, at the finest spacing that leaves room for the labels.
    const dateTicks = (start, end, max) => {
        const from = new Date(start);
        const year = from.getUTCFullYear();
        const months = (end - start) / DAY / 30.4;

        if (months < 3) {
            const step = Math.max(1, Math.ceil((end - start) / DAY / max));
            const format = dateFormat({ month: 'short', day: 'numeric' });
            const ticks = [];
            for (let time = start; time <= end; time += step * DAY) ticks.push([time, format.format(time)]);
            return ticks;
        }

        const step = [1, 3, 6, 12, 24, 60, 120, 240, 600, 1200].find((n) => months / n <= max) ?? 1200;
        const format = step < 12 ? dateFormat({ month: 'short', year: 'numeric' }) : dateFormat({ year: 'numeric' });
        const ticks = [];
        const base = step < 12 ? year : Math.floor(year / (step / 12)) * (step / 12);
        for (let i = 0; ; i++) {
            const time = Date.UTC(base, i * step, 1);
            if (time > end) return ticks;
            if (time >= start) ticks.push([time, format.format(time)]);
        }
    };

    let x;
    let y;
    let cursor;
    let cursorDot;
    let active = last;

    const draw = () => {
        const width = plot.clientWidth;
        root.setAttribute('width', width);
        root.replaceChildren();

        const ticks = valueTicks();
        const big = Math.max(...ticks.map(Math.abs)) >= 10000;
        const tickLabels = ticks.map((tick) => (big ? compact : plain).format(tick));
        const endText = (big ? compact : full).format(points[last].value);
        const left = Math.max(...tickLabels.map((label) => label.length)) * 8 + 12;
        const right = width - endText.length * 8 - 16;

        const start = points[0].time;
        const end = points[last].time;
        const bottomValue = ticks[0];
        const topValue = ticks[ticks.length - 1];
        x = (time) => (end === start ? (left + right) / 2 : left + ((time - start) / (end - start)) * (right - left));
        y = (value) => BOTTOM - ((value - bottomValue) / (topValue - bottomValue)) * (BOTTOM - TOP);

        ticks.forEach((tick, i) => {
            svg('line', { class: i ? 'grid' : 'axis', x1: left, x2: right, y1: y(tick), y2: y(tick) }, root);
            svg('text', { x: left - 8, y: y(tick), dy: '.32em', 'text-anchor': 'end' }, root, tickLabels[i]);
        });
        for (const [time, label] of dateTicks(start, end, Math.max(2, Math.floor((right - left) / 85)))) {
            svg('line', { class: 'axis', x1: x(time), x2: x(time), y1: BOTTOM, y2: BOTTOM + 5 }, root);
            svg('text', { x: x(time), y: BOTTOM + 22, 'text-anchor': 'middle' }, root, label);
        }

        const path = points.map((p, i) => `${i ? 'L' : 'M'}${x(p.time).toFixed(1)} ${y(p.value).toFixed(1)}`).join('');
        svg('path', { class: 'series', d: path }, root);
        const endPoint = { cx: x(end), cy: y(points[last].value) };
        svg('circle', { class: 'dot', r: 5, ...endPoint }, root);
        svg('text', { class: 'end', x: endPoint.cx + 11, y: endPoint.cy, dy: '.32em' }, root, endText);

        cursor = svg('line', { class: 'cursor', y1: TOP, y2: BOTTOM, visibility: 'hidden' }, root);
        cursorDot = svg('circle', { class: 'dot', r: 5, visibility: 'hidden' }, root);
    };

    const select = (index) => {
        active = Math.max(0, Math.min(last, index));
        const { date, value, time } = points[active];
        const px = x(time);

        cursor.setAttribute('x1', px);
        cursor.setAttribute('x2', px);
        cursorDot.setAttribute('cx', px);
        cursorDot.setAttribute('cy', y(value));
        cursor.setAttribute('visibility', 'visible');
        cursorDot.setAttribute('visibility', 'visible');

        tooltipValue.textContent = full.format(value);
        tooltipDate.textContent = longDate.format(time);
        tooltip.hidden = false;
        const flip = px + tooltip.offsetWidth + 14 > plot.clientWidth;
        tooltip.style.left = `${flip ? Math.max(0, px - tooltip.offsetWidth - 14) : px + 14}px`;

        plot.setAttribute('aria-valuenow', active);
        plot.setAttribute('aria-valuetext', `${longDate.format(time)}: ${full.format(value)} ${plot.dataset.unit}`);
    };

    const hide = () => {
        tooltip.hidden = true;
        cursor.setAttribute('visibility', 'hidden');
        cursorDot.setAttribute('visibility', 'hidden');
    };

    const nearest = (clientX) => {
        const px = clientX - plot.getBoundingClientRect().left;
        let low = 0;
        let high = last;
        while (high - low > 1) {
            const middle = (low + high) >> 1;
            if (x(points[middle].time) < px) low = middle;
            else high = middle;
        }
        return px - x(points[low].time) < x(points[high].time) - px ? low : high;
    };

    plot.hidden = false;
    plot.setAttribute('aria-valuemax', last);
    draw();
    select(last);
    hide();

    for (const type of ['pointermove', 'pointerdown']) {
        plot.addEventListener(type, (event) => select(nearest(event.clientX)));
    }
    plot.addEventListener('pointerleave', () => { if (!plot.matches(':focus-visible')) hide(); });
    plot.addEventListener('focus', () => { if (plot.matches(':focus-visible')) select(active); });
    plot.addEventListener('blur', hide);
    plot.addEventListener('keydown', (event) => {
        const page = Math.max(1, Math.round(last / 10));
        const target = {
            ArrowLeft: active - 1, ArrowDown: active - 1, ArrowRight: active + 1, ArrowUp: active + 1,
            PageDown: active - page, PageUp: active + page, Home: 0, End: last,
        }[event.key];
        if (event.key === 'Escape') hide();
        if (target === undefined) return;
        event.preventDefault();
        select(target);
    });

    let drawnWidth = plot.clientWidth;
    new ResizeObserver(() => {
        if (plot.clientWidth === drawnWidth) return;
        drawnWidth = plot.clientWidth;
        draw();
        hide();
    }).observe(plot);
})();
