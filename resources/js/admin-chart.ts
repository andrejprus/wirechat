/// <reference types="google.visualization" />
import type { Stop } from './wirechat/alpine';
import { disposer } from './wirechat/disposer';

/** How long Google may take before the table is shown instead. */
const patience = 15000;
let library: Promise<void> | undefined;

// The npm package is only Google's loader: it adds https://www.gstatic.com/charts/loader.js.
// Google does not allow the charts to be served from here. The language can be set once per page.
function charts(): Promise<void> {
    library ??= new Promise((resolve, reject) => {
        const timer = window.setTimeout(reject, patience);
        import('@google-web-components/google-chart/loader.js')
            .then(({ load }) => load({ packages: ['corechart'], language: document.documentElement.lang || 'en' }))
            .then(() => {
                clearTimeout(timer);
                resolve();
            }, reject);
    });
    return library;
}

let confined = false;

/** Google's scripts stay in the window, so leaving the administration loads a new one. */
function confine(area: string) {
    if (confined) return;
    confined = true;
    const root = new URL(area, location.href).pathname.replace(/\/$/, '');
    document.addEventListener('livewire:navigate', event => {
        const { url } = (event as CustomEvent<{ url: URL }>).detail;
        if (url.pathname === root || url.pathname.startsWith(root + '/')) return;
        event.preventDefault();
        location.assign(url.href);
    });
}

const pixel = Object.assign(document.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true });

/** Google Charts reads no oklch(): paint the colour and read it back. */
function hex(color: string): string {
    if (!pixel) return '#71717a';
    pixel.clearRect(0, 0, 1, 1);
    pixel.fillStyle = color;
    pixel.fillRect(0, 0, 1, 1);
    return '#' + [...pixel.getImageData(0, 0, 1, 1).data.slice(0, 3)].map(part => part.toString(16).padStart(2, '0')).join('');
}

function draw(root: HTMLElement, canvas: HTMLElement): google.visualization.CoreChartBase {
    const rows = JSON.parse(root.dataset.rows ?? '[]') as [string, number, string][];
    const type = root.dataset.type;
    const bars = type === 'bar';
    const height = bars ? Math.max(160, rows.length * 32 + 24) : 256;
    canvas.style.height = height + 'px';

    const table = new google.visualization.DataTable();
    table.addColumn('string', '');
    table.addColumn('number', root.dataset.title ?? '');
    if (bars) table.addColumn({ type: 'string', role: 'annotation' });
    for (const [label, value, written] of rows) {
        const cell = { v: value, f: written };
        table.addRow(bars ? [label, cell, written] : [label, cell]);
    }

    const style = getComputedStyle(root);
    const text = { color: hex(style.color) };
    const grid = hex(getComputedStyle(canvas).borderTopColor);
    const values = {
        textStyle: text,
        textPosition: bars ? 'none' : 'out',
        minValue: 0,
        maxValue: Math.max(4, ...rows.map(row => row[1])),
        format: 'short',
        gridlines: { color: bars ? 'transparent' : grid },
        minorGridlines: { count: 0 },
        baselineColor: grid,
    } as const;
    const names = { textStyle: text };
    const options = {
        width: canvas.clientWidth,
        height,
        backgroundColor: 'transparent',
        colors: [hex(getComputedStyle(canvas).color)],
        fontName: style.fontFamily,
        legend: { position: 'none' },
        chartArea: bars
            ? { left: '35%', right: 64, top: 8, bottom: 8 }
            : { left: 48, right: 8, top: 8, bottom: 80 },
        annotations: { alwaysOutside: true, stem: { color: 'transparent' }, textStyle: { ...text, auraColor: 'transparent' } },
        hAxis: bars ? values : names,
        vAxis: bars ? names : values,
    };

    const chart = bars ? new google.visualization.BarChart(canvas)
        : type === 'line' ? new google.visualization.LineChart(canvas)
        : new google.visualization.ColumnChart(canvas);
    chart.draw(table, options as google.visualization.ColumnChartOptions);
    return chart;
}

/** Draws the chart of one card and redraws it for new figures, a new width or another theme. */
export function mountChart(root: HTMLElement, canvas: HTMLElement, failed: () => void): Stop {
    const stops = disposer();
    let alive = true;
    stops.add(() => { alive = false; });
    // Going back can restore the drawing of an earlier visit.
    canvas.replaceChildren();
    confine(root.dataset.area ?? '/');
    // Grey in place of the chart until Google's library has drawn it.
    const waiting = ['wc-delay-in', 'motion-safe:animate-pulse', 'rounded-lg', 'bg-zinc-200', 'dark:bg-zinc-800'];
    canvas.classList.add(...waiting);
    const arrived = () => canvas.classList.remove(...waiting);
    const fail = () => { arrived(); failed(); };

    charts().then(() => {
        if (!alive) return;
        let chart: google.visualization.CoreChartBase | undefined;
        let frame = 0;
        let width = 0;
        const render = () => {
            width = canvas.clientWidth;
            // Hidden: the size observer asks again once there is room.
            if (!width) return;
            try {
                chart?.clearChart();
                chart = draw(root, canvas);
                arrived();
            } catch {
                fail();
            }
        };
        const redraw = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(render);
        };

        const changes = new MutationObserver(redraw);
        changes.observe(root, { attributeFilter: ['data-rows', 'data-type', 'data-title'] });
        // The theme is a class of <html>.
        changes.observe(document.documentElement, { attributeFilter: ['class'] });
        const size = new ResizeObserver(() => { if (canvas.clientWidth !== width) redraw(); });
        size.observe(canvas);
        stops.add(() => {
            changes.disconnect();
            size.disconnect();
            cancelAnimationFrame(frame);
            chart?.clearChart();
        });
        redraw();
    }).catch(() => { if (alive) fail(); });

    return () => stops.dispose();
}
