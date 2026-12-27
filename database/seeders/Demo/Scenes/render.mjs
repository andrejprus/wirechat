// Optional source for the demo's silent clips. Never loaded by the application.
import { spawn } from 'node:child_process'
import { once } from 'node:events'
import { mkdir } from 'node:fs/promises'
import { join } from 'node:path'
import { pipeline } from 'node:stream/promises'
import { chromium } from 'playwright'

const [directory, number] = process.argv.slice(2)
if (!directory || process.argv.length > 4 || (number !== undefined && !/^([1-9]|10)$/.test(number))) {
    throw new Error('Usage: node render.mjs NEW_OUTPUT_DIRECTORY [TOPIC_NUMBER]')
}

const topics = number ? [Number(number)] : Array.from({ length: 10 }, (_, i) => i + 1)
await mkdir(directory)
const browser = await chromium.launch()
try {
    const page = await browser.newPage({ offline: true })
    await page.evaluate(setup)
    for (const topic of topics) {
        const path = join(directory, String(topic), 'motion.mp4')
        await mkdir(join(directory, String(topic)))
        const encoder = spawn('ffmpeg', [
            '-nostdin', '-n', '-v', 'error', '-f', 'image2pipe', '-r', '24', '-c:v', 'png', '-i', 'pipe:0',
            '-an', '-vf', 'scale=640:360:flags=lanczos', '-c:v', 'libx264', '-pix_fmt', 'yuv420p',
            '-crf', '20', '-preset', 'slow', '-movflags', '+faststart', path,
        ], { stdio: ['pipe', 'ignore', 'inherit'] })
        await once(encoder, 'spawn')
        const [[code]] = await Promise.all([
            once(encoder, 'close'),
            pipeline(frames(page, topic), encoder.stdin),
        ])
        if (code !== 0) throw new Error('Could not render ' + path)
        console.log(path)
    }
} finally {
    await browser.close()
}

async function* frames(page, topic) {
    for (let frame = 0; frame < 120; frame++) {
        const png = await page.evaluate(([scene, time]) => window.draw(scene, time), [topic, frame / 120])
        yield Buffer.from(png, 'base64')
    }
}

// Frame time runs from 0 to 1. Draw at twice final resolution for smooth edges.
function setup() {
    const canvas = document.createElement('canvas')
    canvas.width = 1280
    canvas.height = 720
    const ctx = canvas.getContext('2d', { alpha: false })
    ctx.scale(2, 2)
    ctx.lineJoin = ctx.lineCap = 'round'
    const { sin, cos, PI, atan2 } = Math
    const turn = PI * 2
    const navy = '#193248', cream = '#fff6db', coral = '#f27150', ochre = '#ffbd45', teal = '#28b6ae'

    function gradient(top, bottom, height = 360) {
        const color = ctx.createLinearGradient(0, 0, 0, height)
        color.addColorStop(0, top)
        color.addColorStop(1, bottom)
        return color
    }

    function group(x, y, angle, draw) {
        ctx.save()
        ctx.translate(x, y)
        ctx.rotate(angle)
        draw()
        ctx.restore()
    }

    function rect(x, y, w, h, color, radius = 0) {
        ctx.fillStyle = color
        ctx.beginPath()
        ctx.roundRect(x, y, w, h, radius)
        ctx.fill()
    }

    function oval(x, y, rx, ry, color) {
        ctx.fillStyle = color
        ctx.beginPath()
        ctx.ellipse(x, y, rx, ry, 0, 0, turn)
        ctx.fill()
    }

    function path(d, color, width = 0) {
        const shape = new Path2D(d)
        if (width) {
            ctx.lineWidth = width
            ctx.strokeStyle = color
            ctx.stroke(shape)
        } else {
            ctx.fillStyle = color
            ctx.fill(shape)
        }
    }

    function line(x1, y1, x2, y2, color, width) {
        ctx.beginPath()
        ctx.moveTo(x1, y1)
        ctx.lineTo(x2, y2)
        ctx.strokeStyle = color
        ctx.lineWidth = width
        ctx.stroke()
    }

    function sky(time, sunX, sunY) {
        rect(0, 0, 640, 360, gradient('#65bcd6', '#fff1be', 205))
        oval(sunX, sunY, 42, 42, '#ffefac')
        for (let i = 0; i < 7; i++) {
            group(i * 156 - time * 156 - 85, 52 + i % 2 * 36, 0, () => {
                path('M0 8Q5 -7 18 -5C25 -33 62 -28 65 -9Q81 -10 88 8Z', '#fff9e2ca')
            })
        }
    }

    function wheel(x, y, r, angle) {
        oval(x, y, r, r, navy)
        oval(x, y, r * .64, r * .64, '#cedadf')
        for (let i = 0; i < 5; i++) {
            const a = i / 5 * turn + angle
            line(x, y, x + cos(a) * r / 2, y + sin(a) * r / 2, '#4e6478', 3)
        }
        oval(x, y, 3, 3, cream)
    }

    function riverBus(t) {
        sky(t, 125, 68)
        path('M0 180Q200 143 300 154C400 151 440 62 538 128L640 163V220H0Z', '#5e9074')
        group(455, 68, 0, () => {
            rect(0, 0, 56, 49, '#bc5941')
            rect(0, 0, 18, 49, '#99423b')
            rect(-2, -3, 60, 5, '#713b39')
            for (const x of [6, 24, 42]) for (const y of [8, 24]) rect(x, y, 6, 9, navy, 2)
            line(28, -2, 28, -33, navy, 2)
            for (const [i, color] of [ochre, '#168664', '#dd4941'].entries()) rect(29, -33 + i * 5, 23, 5, color)
        })
        for (let i = 0; i < 13; i++) {
            group(52 * i, 144 + 10 * sin(i * 1.4), 0, () => {
                rect(0, 0, 52, 48, [cream, '#efc184', '#ffd6bd'][i % 3])
                path('M-3 0L26 -23L55 0Z', i % 2 ? '#ad5140' : '#d66d4e')
                for (const x of [9, 23, 37]) rect(x, 6, 7, 15, '#537084', 2)
            })
        }
        rect(0, 175, 640, 62, '#348f9e')
        for (let i = 0; i < 24; i++) {
            rect((i * 193) % 625 + 12 * sin(turn * t + i), 181 + i % 5 * 9, 20 + i % 4 * 8, 3, '#90dbca', 2)
        }
        rect(0, 233, 640, 127, '#4c6974')
        rect(0, 229, 640, 12, '#def0ce')
        for (let i = 0; i < 7; i++) rect(105 * i, 319, 69, 5, cream)
        group(105 + 430 * t, 284, 0, () => {
            oval(0, 9, 105, 9, '#354b59')
            rect(-97, -76, 195, 79, '#d92e39', 11)
            rect(-97, -66, 195, 43, navy, 4)
            for (let i = 0; i < 5; i++) rect(i * 32 - 92, -61, 28, 32, '#6092a8', 3)
            for (const x of [-35, 62]) {
                rect(x, -64, 22, 62, navy, 3)
                for (const offset of [2, 12]) rect(x + offset, -60, 8, 52, '#82afba', 1)
            }
            rect(88, -61, 10, 34, '#d2eaeb', 3)
            rect(-96, -14, 53, 4, '#fa8470', 2)
            rect(89, -12, 9, 6, cream, 2)
            for (const x of [-65, 36]) wheel(x, -2, 15, t * 430 / 15)
        })
    }

    function webRequest(t) {
        rect(0, 0, 640, 360, gradient('#193e58', '#102238'))
        for (let x = 0; x < 640; x += 22) for (let y = 0; y < 360; y += 22) {
            oval(x, y, 1, 1, '#34516b')
        }
        rect(48, 101, 173, 132, '#e1e9ee', 11)
        rect(55, 108, 159, 117, '#101e32', 6)
        for (const [i, color] of [coral, ochre, teal].entries()) oval(69 + i * 12, 121, 3, 3, color)
        for (let i = 0; i < 6; i++) {
            const left = 68 + (i % 3) * 10
            rect(left, 139 + i * 14, 27 + i % 3 * 7, 5, [coral, ochre, teal][i % 3], 3)
            rect(left + 46, 139 + i * 14, 44 + (i * 13) % 34, 5, '#96b8d7', 3)
        }
        path('M48 233H221L239 245Q240 251 227 251H42Q29 251 30 245Z', '#98b1c6')
        for (let i = 0; i < 3; i++) {
            rect(435, 92 + i * 60, 154, 52, '#89aabc', 10)
            rect(441, 98 + i * 60, 142, 39, navy, 6)
            oval(462, 117 + i * 60, 6, 6, t * 9 % 3 < i + .4 ? '#92f5a1' : teal)
            for (let j = 0; j < 5; j++) rect(509 + j * 13, 108 + i * 60, 5, 19, '#4c7188', 3)
        }
        for (const [i, color] of [ochre, '#51ece0'].entries()) {
            group(328, 175, i * PI, () => {
                line(-92, -21, 92, -21, '#46718d', 3)
                path('M82 -29L92 -21L82 -13', color, 3)
                const x = -88 * cos(turn * t + i * PI)
                if (Math.floor(t * 2) === i) {
                    rect(x - 13, -31, 26, 20, color, 4)
                    for (const edge of [-8, 8]) line(x + edge, i ? -15 : -27, x, i ? -22 : -20, navy, 2)
                }
            })
        }
    }

    function lakeDrive(t) {
        sky(t, 498, 64)
        path('M0 148Q100 88 215 136Q342 72 470 136Q580 106 640 122V170H0Z', '#5f8682')
        rect(0, 153, 640, 115, '#55adba')
        for (let i = 0; i < 19; i++) {
            rect((i * 197 + 760 - t * 170) % 760 - 80, 161 + i * 31 % 57, 57, 3, '#b8e4d9', 2)
        }
        rect(0, 243, 640, 117, '#485b69')
        rect(0, 231, 640, 18, '#b4c85f')
        for (let i = 0; i < 6; i++) {
            group((i * 233 + 1398 - t * 870) % 1398 - 180, 236, 0, () => {
                rect(-5, -81, 10, 81, '#70503b')
                path('M0 -155L-46 -36H46Z', '#12504e')
                path('M0 -155L-46 -36H0Z', '#387865')
            })
        }
        for (let i = 0; i < 8; i++) rect(i * 110 - t * 870 % 110, 329, 73, 5, cream)
        group(264 + t * 112, 290 + sin(t * turn * 6), 0, () => {
            oval(0, 13, 135, 10, '#293a48')
            path('M-126 0V-39L-112 -74Q-108 -87 -94 -87H13Q35 -87 76 -51L116 -44Q139 -39 131 0Z', '#1966b7')
            path('M-116 -44L-105 -74Q-104 -80 -94 -80H13Q31 -80 63 -48Z', navy)
            path('M-98 -75H-36V-52H-106ZM-27 -75H12Q28 -75 50 -53H-27Z', '#99cfdc')
            path('M-126 -36H128Q140 -26 131 -10H-126Z', '#2685df')
            rect(-127, -36, 12, 14, coral, 3)
            rect(108, -35, 25, 11, cream, 5)
            rect(-19, -31, 16, 4, '#144884', 2)
            line(-30, -40, -30, -9, '#185caa', 2)
            for (const x of [-82, 83]) wheel(x, -6, 24, 982 * t / 24)
        })
    }

    function flight(t) {
        sky(t, 523, 75)
        path('M0 243L105 177L212 271L317 194L433 272L577 193L640 208V360H0Z', '#96b8b8')
        path('M0 276L153 216L246 295L391 240L480 300L640 217V360H0Z', '#63989a')
        path('M0 337Q76 255 170 309Q291 351 393 311Q502 273 640 325V360H0Z', '#31737d')
        ctx.setLineDash([6, 10])
        path('M69 227Q320 -56 571 227', '#285873', 3)
        ctx.setLineDash([])
        for (const x of [69, 571]) {
            oval(x, 227, 11, 11, cream)
            oval(x, 227, 7, 7, coral)
        }
        group(69 + 502 * t, 227 - 566 * t * (1 - t), atan2(566 * (t - .5), 251), () => {
            path('M19 0L-13 51H-26L-8 0L-26 -51H-13Z', '#df5637')
            path('M-30 0L-44 19H-51L-48 0L-51 -19H-44Z', '#b03c32')
            path('M-50 0Q-48 -8 -19 -9H28Q45 -9 51 0Q45 9 28 9H-19Q-48 8 -50 0', cream)
            path('M31 -6L40 -3V3L31 6L34 0Z', navy)
            for (let i = 0; i < 7; i++) oval(-18 + i * 7, 0, 2, 2, teal)
        })
    }

    function furnishing(t) {
        rect(0, 0, 640, 360, gradient('#e9c398', '#fce5c8'))
        rect(0, 266, 640, 94, '#ca8b57')
        for (let i = -4; i <= 4; i++) line(320 + i * 80, 266, 320 + i * 112, 360, '#ad7242', 2)
        rect(0, 253, 640, 15, '#fdf2d9')
        rect(37, 34, 123, 141, '#fff3d4')
        rect(45, 42, 107, 125, gradient('#7cc8ca', '#e4f2dc', 154))
        rect(95, 37, 7, 136, '#fff3d4')
        rect(43, 102, 117, 6, '#fff3d4')
        path('M160 175L399 287L204 287L37 175Z', '#fff6db55')
        oval(324, 302, 209, 34, '#dfc197')
        oval(323, 294, 177, 19, '#93674977')
        function add(index, x, y, draw) {
            const amount = Math.min(1, Math.max(0, (t * 5 - index) * 1.4))
            if (amount === 0) return
            group(x, y, 0, () => {
                const scale = 1 - (1 - amount) ** 3
                ctx.scale(scale, scale)
                draw()
            })
        }
        add(0, 320, 292, () => {
            for (const x of [-102, 102]) rect(x - 5, -29, 10, 29, '#5e4034', 3)
            rect(-111, -128, 222, 90, '#25615f', 22)
            for (const x of [-104, 3]) rect(x, -122, 102, 71, '#41867f', 18)
            rect(-131, -72, 262, 53, '#266d68', 14)
            rect(-104, -71, 208, 29, '#57a094', 11)
            for (const x of [-131, 103]) rect(x, -89, 28, 54, '#337b77', 10)
            group(-69, -92, -.17, () => rect(-23, -23, 46, 46, ochre, 7))
            group(69, -92, .17, () => rect(-23, -23, 46, 46, coral, 7))
        })
        add(1, 504, 290, () => {
            line(0, -180, 0, -3, '#725039', 6)
            rect(-26, -8, 52, 8, navy, 4)
            oval(0, -146, 13, 14, cream)
            path('M-41 -142L-29 -198H29L41 -142Z', '#f5ae45')
        })
        add(2, 125, 287, () => {
            for (let i = -2; i <= 2; i++) {
                group(0, -41, i * .61, () => {
                    line(0, 0, 0, -40, '#345849', 4)
                    oval(0, -53, 12, 34, i % 2 ? '#447653' : '#71a66b')
                })
            }
            path('M-28 -49H28L20 0H-20Z', '#c95436')
            rect(-30, -51, 60, 10, coral, 3)
        })
        add(3, 320, 134, () => {
            rect(-73, -99, 146, 99, '#784931')
            rect(-68, -94, 136, 89, cream)
            oval(17, -63, 20, 20, ochre)
            path('M-58 -16V-42Q-36 -69 -8 -33Q30 -55 58 -39V-16Z', '#478477')
        })
    }

    function fetchBall(t) {
        sky(t, 516, 75)
        path('M0 204Q200 141 356 197Q460 136 640 181V360H0Z', '#8eb55b')
        path('M0 280Q160 198 420 258Q515 205 640 242V360H0Z', '#659d56')
        for (let i = 0; i < 17; i++) {
            group((i * 193 + 712 - t * 225) % 712 - 35, 278 + i * 19 % 65, 0, () => {
                path('M-8 -8L0 0L7 -14', '#b9d674', 3)
            })
        }
        // The bounce follows a parabola. The shadow shrinks as the ball rises.
        const bounce = t * 5 % 1
        const rise = 4 * bounce * (1 - bounce) * (139 - 43 * t)
        const ballX = 247 + t * 333
        oval(ballX, 269, 18 - rise / 13, 4, '#37664491')
        group(ballX, 254 - rise, turn * 6 * t, () => {
            oval(0, 0, 15, 15, '#e2f550')
            path('M-11 -9Q0 0 -11 9M11 -9Q0 0 11 9', cream, 2)
        })
        const stride = t * 8 * turn
        const dogX = 98 + 377 * t
        const dogY = 213 - 11 * cos(stride * 2)
        oval(dogX, 269, 60 - 10 * cos(stride), 7, '#37664491')
        group(dogX, dogY, .035 * sin(stride), () => {
            const fur = '#cc7341'
            function legs(phase, color) {
                for (const hip of [-28, 29]) {
                    const a = stride + phase + (hip > 0 ? 2 : 0)
                    const paw = hip + 20 * sin(a)
                    const height = 265 - dogY - 17 * Math.max(0, cos(a))
                    const knee = hip + (hip > 0 ? -6 : 6) + 10 * sin(a)
                    line(hip, 5, knee, height / 2, color, 15)
                    line(knee, height / 2, paw, height - 4, color, 10)
                    oval(paw + 3, height - 3, 10, 6, cream)
                }
            }
            legs(PI, '#975238')
            group(-29, -7, .24 * sin(stride), () => {
                path('M0 0Q-28 -7 -36 -33', fur, 13)
                path('M-35 -31L-38 -40', cream, 12)
            })
            oval(0, 0, 49, 26, fur)
            oval(-5, -8, 29, 17, '#6d3d2c')
            oval(35, -6, 19, 26, cream)
            legs(0, fur)
            group(45, -28, .12 * sin(stride), () => {
                rect(-18, 12, 31, 8, '#d33136', 4)
                oval(0, -4, 25, 24, fur)
                oval(9, -11, 6, 15, cream)
                oval(21, 3, 21, 12, cream)
                oval(38, -1, 6, 5, navy)
                oval(16, -12, 3.8, 4.2, navy)
                oval(17, -13, 1, 1, 'white')
                group(-14, -18, .77 + .23 * cos(stride), () => oval(0, 16, 11, 22, '#633529'))
            })
        })
    }

    function aperture(t) {
        rect(0, 0, 640, 360, gradient('#e9b675', '#cf7258'))
        rect(120, 78, 400, 221, navy, 26)
        rect(125, 92, 390, 58, '#acbabe', 13)
        rect(126, 276, 388, 17, '#81929a', 8)
        rect(159, 61, 58, 19, navy, 4)
        rect(164, 52, 48, 10, '#acbabe', 4)
        path('M232 99L261 38H379L408 99Z', '#374c5b')
        rect(433, 105, 61, 29, '#eff0d4', 6)
        oval(166, 120, 10, 10, coral)
        for (const [radius, color] of [[121, '#0f2436'], [112, '#7b909a'], [108, navy], [94, '#0a1c2a']]) {
            oval(320, 186, radius, radius, color)
        }
        const amount = (1 - cos(turn * t)) / 2
        group(320, 186, t * turn / 8, () => {
            for (let i = 0; i < 48; i++) {
                const a = turn * i / 48
                line(99 * cos(a), 99 * sin(a), 104 * cos(a), 104 * sin(a), '#91abad', 2)
            }
            // Eight blades move tangentially to the central opening.
            const r = 62 - amount * 54
            const a = .55 + amount * .72
            for (let i = 0; i < 8; i++) {
                group(0, 0, i * turn / 8, () => {
                    ctx.beginPath()
                    ctx.moveTo(r, 0)
                    ctx.lineTo(91 * cos(a), 91 * sin(a))
                    ctx.arc(0, 0, 91, a, a + PI / 4)
                    ctx.lineTo(r * cos(PI / 4), r * sin(PI / 4))
                    ctx.closePath()
                    ctx.fillStyle = i % 2 ? '#496476' : '#587687'
                    ctx.fill()
                    ctx.lineWidth = 2
                    ctx.strokeStyle = '#29485b'
                    ctx.stroke()
                })
            }
            oval(-r * .33, -r * .38, r * .26, r * .15, '#77dbdd99')
            oval(r * .36, r * .31, r * .11, r * .11, '#efdfb6a8')
        })
    }

    function coffee(t) {
        rect(0, 0, 640, 360, gradient('#204153', '#599292'))
        rect(0, 235, 640, 125, '#d08454')
        for (const y of [267, 327]) line(0, y, 640, y, '#be7147', 3)
        oval(329, 289, 204, 29, '#82423370')
        oval(302, 280, 170, 35, '#d69d4b')
        oval(302, 270, 178, 37, '#ffdc91')
        oval(302, 270, 110, 22, '#f4aa56')
        path('M397 180C491 127 489 247 386 242', '#f7d8b3', 18)
        path('M201 154Q204 275 282 278H320Q394 273 405 154Z', '#ffedca')
        path('M201 154Q204 275 282 278H320Q248 265 243 161Z', '#e7c89e')
        oval(303, 154, 102, 27, cream)
        oval(303, 156, 92, 19, '#b36734')
        oval(303, 158, 85, 16, '#6f3827')
        for (let i = 0; i < 6; i++) {
            const u = (2 * t + i / 6) % 1
            group(276 + i % 3 * 28 + sin(9 * u) * 7, 147 - 115 * u, 0, () => {
                ctx.globalAlpha = .68 * sin(PI * u)
                path('M0 8C-19 -9 16 -13 -3 -32', cream, 4 + 5 * u)
            })
        }
        for (let i = 0; i < 4; i++) {
            group(481 + i * 28, 311 - i % 2 * 18, i * 1.3, () => {
                oval(0, 0, 13, 8, '#6b3528')
                path('M-10 0Q0 -4 10 0', '#a9593b', 2)
            })
        }
    }

    function neuralNetwork(t) {
        rect(0, 0, 640, 360, gradient('#0b1c34', '#16375e'))
        const layers = [3, 5, 6, 4, 2].map((count, i) => Array.from({ length: count }, (_, j) => ({
            x: 65 + i * 128, y: 180 + (j - (count - 1) / 2) * 52,
        })))
        for (let i = 0; i < layers.length - 1; i++) {
            for (const a of layers[i]) for (const b of layers[i + 1]) {
                line(a.x, a.y, b.x, b.y, '#305876', 1.4)
            }
        }
        for (const [i, layer] of layers.entries()) {
            const pulse = (t * 3 - i / 5 + 1) % 1
            for (const [j, node] of layer.entries()) {
                const color = j % 3 === 0 ? '#ffd364' : '#5be3db'
                if (pulse < .2 && i < layers.length - 1) {
                    const f = pulse * 5
                    for (const [k, next] of layers[i + 1].entries()) {
                        if ((k + j) % 2) continue
                        const x = node.x + f * (next.x - node.x)
                        const y = node.y + f * (next.y - node.y)
                        oval(x, y, 5, 5, color + '64')
                        oval(x, y, 2.8, 2.8, color)
                    }
                }
                oval(node.x, node.y, 13, 13, color)
                oval(node.x, node.y, 10.5, 10.5, navy)
                const r = 4 + 5 * Math.max(0, 1 - pulse * 5)
                oval(node.x, node.y, r, r, color)
            }
        }
    }

    function bicycle(t) {
        rect(0, 0, 640, 360, gradient('#fbe7c2', '#f8ae69'))
        oval(318, 308, 241, 17, '#c77a5366')
        for (const x of [193, 447]) {
            group(x, 221, turn * 2 * t, () => {
                for (let i = 0; i < 18; i++) {
                    const a = turn * i / 18
                    line(0, 0, cos(a) * 84, sin(a) * 84, '#b37558', 1.4)
                }
                ctx.beginPath()
                ctx.arc(0, 0, 84, 0, turn)
                ctx.strokeStyle = navy
                ctx.lineWidth = 11
                ctx.stroke()
                oval(0, 0, 11, 11, navy)
                rect(62, -3, 14, 6, '#ea553f', 3)
            })
        }
        path('M258 83L308 232M385 68L447 221', '#25655e', 10)
        path('M193 221L270 120H404L308 232L193 221M270 120L308 232M404 120L447 221', '#008b82', 9)
        path('M239 86Q231 74 245 72L284 77Q297 80 285 86L254 90Z', '#884631')
        path('M393 81L415 55H450', navy, 7)
        line(434, 55, 460, 55, '#884631', 11)
        path('M193 211L308 212M193 231L308 252', '#495159', 3)
        oval(308, 232, 21, 21, navy)
        oval(308, 232, 14, 14, '#e6bd8b')
        const angle = turn * t
        for (const side of [-1, 1]) {
            const x = 308 + cos(angle) * 34 * side
            const y = 232 + sin(angle) * 34 * side
            line(308, 232, x, y, '#425061', 6)
            rect(x - 12, y - 4, 24, 8, navy, 3)
        }
    }

    const scenes = [riverBus, webRequest, lakeDrive, flight, furnishing, fetchBall, aperture, coffee, neuralNetwork, bicycle]
    window.draw = (scene, time) => {
        scenes[scene - 1](time)
        return canvas.toDataURL('image/png').split(',')[1]
    }
}
